<?php
declare(strict_types=1);
function last_id():int{global $db;return (int)$db->lastInsertId();}
function purchase_lock(int $id):array{
 $r=one('SELECT * FROM purchase_requests WHERE id=? FOR UPDATE',[$id]);
 if(!$r)throw new DomainException('Solicitação inexistente.');return $r;
}
function installments(float $total,int $n,string $first):array{
 $cents=(int)round($total*100);if($n<1||$n>36||$cents<$n)throw new DomainException('Confira o valor e o número de parcelas (1 a 36).');
 $d=new DateTimeImmutable($first);$day=(int)$d->format('d');$base=intdiv($cents,$n);$rest=$cents%$n;$out=[];
 for($i=0;$i<$n;$i++){$month=$d->modify('first day of this month')->modify("+$i months");$due=$month->setDate((int)$month->format('Y'),(int)$month->format('m'),min($day,(int)$month->format('t')));$out[]=[($base+($i<$rest?1:0))/100,$due->format('Y-m-d')];}
 return $out;
}
function payable_create(int $supplier,int $center,?int $purchase,string $doc,string $desc,string $category,float $total,string $issued,string $due,int $n):void{
 if($issued>date('Y-m-d')||$due<$issued)throw new DomainException('Confira emissão e primeiro vencimento.');
 $parts=installments($total,$n,$due);
 q('INSERT INTO payable_documents(supplier_id,center_id,purchase_id,document,description,category,total,issued_on) VALUES(?,?,?,?,?,?,?,?)',[$supplier,$center,$purchase,$doc,$desc,$category,round($total,2),$issued]);$id=last_id();
 foreach($parts as $i=>$part)q('INSERT INTO payable_titles(document_id,installment,amount,due_on) VALUES(?,?,?,?)',[$id,$i+1,$part[0],$part[1]]);
 audit('CONTAS A PAGAR','Documento #'.$id.' '.$doc.' - '.$n.' parcela(s)');
}
function industrial_action(string $a):string{
 global $user;
 $uid=(int)$user['id'];
 switch($a){
 case 'purchase_request':
  $p=ident('product_id');$c=ident('center_id');$qty=dec('quantity',3,true);$needed=valid_date('needed_on');$reason=field('reason',255);
  tx(function()use($p,$c,$qty,$needed,$reason,$uid){q('INSERT INTO purchase_requests(product_id,center_id,quantity,needed_on,reason,requested_by) VALUES(?,?,?,?,?,?)',[$p,$c,$qty,$needed,$reason,$uid]);audit('COMPRAS','Solicitação SC-'.last_id());});return 'purchases';
 case 'purchase_quote':
  $id=ident('id');$supplier=ident('supplier_id');$cost=dec('unit_cost',4,true);$days=filter_var($_POST['delivery_days']??null,FILTER_VALIDATE_INT);if($days===false||$days<0)throw new DomainException('Prazo inválido.');$ref=field('reference',120);
  if($days>365)throw new DomainException('Prazo máximo: 365 dias.');
  tx(function()use($id,$supplier,$cost,$days,$ref){$r=purchase_lock($id);if($r['status']!=='Solicitada')throw new DomainException('Solicitação encerrada para cotação.');q('INSERT INTO purchase_quotes(request_id,supplier_id,unit_cost,delivery_days,reference) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE unit_cost=VALUES(unit_cost),delivery_days=VALUES(delivery_days),reference=VALUES(reference)',[$id,$supplier,$cost,$days,$ref]);audit('COMPRAS','Cotação SC-'.$id);});return 'purchases';
 case 'purchase_approve':
  require_role(['admin']);$id=ident('id');$quote=ident('quote_id');
  tx(function()use($id,$quote,$uid){$r=purchase_lock($id);if($r['status']!=='Solicitada'||!one('SELECT id FROM purchase_quotes WHERE id=? AND request_id=?',[$quote,$id]))throw new DomainException('Cotação ou situação inválida.');q("UPDATE purchase_requests SET status='Aprovada',chosen_quote_id=?,approved_by=? WHERE id=?",[$quote,$uid,$id]);audit('COMPRAS','Pedido PC-'.$id.' aprovado');});return 'purchases';
 case 'purchase_cancel':
  require_role(['admin']);$id=ident('id');
  tx(function()use($id){$r=purchase_lock($id);if(!in_array($r['status'],['Solicitada','Aprovada'],true))throw new DomainException('Pedido já encerrado.');q("UPDATE purchase_requests SET status='Cancelada' WHERE id=?",[$id]);audit('COMPRAS','SC/PC-'.$id.' cancelado');});return 'purchases';
 case 'purchase_receive':
  $id=ident('id');$doc=field('document',80);$issued=valid_date('issued_on');$due=valid_date('due_on');$n=ident('installments');
  tx(function()use($id,$doc,$issued,$due,$n){
   $r=purchase_lock($id);if($r['status']!=='Aprovada')throw new DomainException('Somente pedido aprovado pode ser recebido.');
   $quote=one('SELECT * FROM purchase_quotes WHERE id=? AND request_id=?',[$r['chosen_quote_id'],$id]);if(!$quote)throw new DomainException('Cotação não encontrada.');
   $p=lock_product((int)$r['product_id']);$lot=null;
   if($p['track_lot']){$code=field('lot_code',60);$expiry=valid_date('expires_on');if($expiry<date('Y-m-d'))throw new DomainException('Lote vencido.');$lot=one('SELECT * FROM lots WHERE product_id=? AND code=? FOR UPDATE',[$p['id'],$code]);if($lot&&$lot['expires_on']!==$expiry)throw new DomainException('Validade divergente.');if(!$lot){q('INSERT INTO lots(product_id,code,expires_on) VALUES(?,?,?)',[$p['id'],$code,$expiry]);$lot=one('SELECT * FROM lots WHERE id=? FOR UPDATE',[last_id()]);}}
   $mid=stock_move($p,$lot,'IN',(float)$r['quantity'],(float)$quote['unit_cost'],(int)$quote['supplier_id'],(int)$r['center_id'],$doc,'','Pedido PC-'.$id);
   payable_create((int)$quote['supplier_id'],(int)$r['center_id'],$id,$doc,'Compra PC-'.$id.' / '.$p['sku'],'Materiais',(float)$r['quantity']*(float)$quote['unit_cost'],$issued,$due,$n);
   q("UPDATE purchase_requests SET status='Recebida',received_at=NOW(),invoice=?,movement_id=? WHERE id=?",[$doc,$mid,$id]);audit('COMPRAS','PC-'.$id.' recebido; estoque e títulos gerados');
  });return 'purchases';
 case 'expense':
  $s=ident('supplier_id');$c=ident('center_id');$doc=field('document',80);$desc=field('description',150);$cat=field('category',80);$total=dec('total',2,true);$issued=valid_date('issued_on');$due=valid_date('due_on');$n=ident('installments');
  tx(fn()=>payable_create($s,$c,null,$doc,$desc,$cat,$total,$issued,$due,$n));return 'payables';
 case 'pay_title':
  require_role(['admin']);$id=ident('id');$date=valid_date('paid_on');$method=field('payment_method',40);$ref=field('payment_reference',120);
  if($date>date('Y-m-d'))throw new DomainException('Pagamento não pode ter data futura.');
  tx(function()use($id,$date,$method,$ref,$uid){$t=one('SELECT t.*,d.issued_on FROM payable_titles t JOIN payable_documents d ON d.id=t.document_id WHERE t.id=? FOR UPDATE',[$id]);if(!$t||$t['paid_on']||$date<$t['issued_on'])throw new DomainException('Título indisponível ou data anterior à emissão.');q('UPDATE payable_titles SET paid_on=?,payment_method=?,payment_reference=?,paid_by=? WHERE id=?',[$date,$method,$ref,$uid,$id]);audit('PAGAMENTO','Baixa integral título #'.$id);});return 'payables';
 case 'loan':
  $id=ident('asset_id');$c=ident('center_id');$borrower=field('borrower');$reg=field('registration',40);$due=valid_date('due_on');
  if($due<date('Y-m-d'))throw new DomainException('Prazo anterior a hoje.');
  tx(function()use($id,$c,$borrower,$reg,$due,$uid){$asset=one('SELECT * FROM assets WHERE id=? FOR UPDATE',[$id]);if(!$asset||$asset['status']!=='Reserva'||scalar('SELECT COUNT(*) FROM tool_loans WHERE asset_id=? AND returned_at IS NULL',[$id]))throw new DomainException('Ferramenta não disponível.');q('INSERT INTO tool_loans(asset_id,center_id,borrower,registration,due_on,checkout_by,previous_location,previous_custodian,previous_center) VALUES(?,?,?,?,?,?,?,?,?)',[$id,$c,$borrower,$reg,$due,$uid,$asset['location'],$asset['custodian'],$asset['center_id']]);$center=one('SELECT name FROM cost_centers WHERE id=?',[$c]);q("UPDATE assets SET status='Em uso',custodian=?,center_id=?,location=? WHERE id=?",[$borrower,$c,$center['name'],$id]);audit('FERRAMENTAS','Entrega '.$asset['tag'].' para '.$borrower);});return 'tools';
 case 'loan_return':
  $id=ident('id');$status=field('return_condition',30);if(!in_array($status,['Reserva','Manutenção'],true))throw new DomainException('Condição inválida.');
  tx(function()use($id,$status,$uid){$pre=one('SELECT asset_id FROM tool_loans WHERE id=?',[$id]);if(!$pre)throw new DomainException('Empréstimo inexistente.');$asset=one('SELECT * FROM assets WHERE id=? FOR UPDATE',[$pre['asset_id']]);$l=one('SELECT * FROM tool_loans WHERE id=? FOR UPDATE',[$id]);if(!$l||$l['returned_at'])throw new DomainException('Ferramenta já devolvida.');q('UPDATE assets SET status=?,location=?,custodian=?,center_id=? WHERE id=?',[$status,$l['previous_location'],$l['previous_custodian'],$l['previous_center'],$asset['id']]);q('UPDATE tool_loans SET returned_at=NOW(),returned_by=?,return_condition=? WHERE id=?',[$uid,$status,$id]);audit('FERRAMENTAS','Devolução '.$asset['tag']);});return 'tools';
 case 'material_return':
  $id=ident('id');$qty=dec('quantity',3,true);$doc=field('document',80);$notes=field('notes',255);
  tx(function()use($id,$qty,$doc,$notes){$pre=one("SELECT product_id FROM movements WHERE id=? AND kind='OUT'",[$id]);if(!$pre)throw new DomainException('Saída inexistente.');$p=lock_product((int)$pre['product_id']);$m=one("SELECT * FROM movements WHERE id=? AND kind='OUT' FOR UPDATE",[$id]);$returned=(float)scalar('SELECT COALESCE(SUM(quantity),0) FROM movements WHERE origin_move_id=?',[$id]);if(round($returned+$qty,3)>(float)$m['quantity'])throw new DomainException('Quantidade superior ao saldo da requisição.');$l=lock_lot($p,(int)$m['lot_id']);$mid=stock_move($p,$l,'RETURN',$qty,(float)$m['unit_cost'],null,(int)$m['center_id'],$doc,$m['recipient'],$notes);q('UPDATE movements SET origin_move_id=? WHERE id=?',[$id,$mid]);});return 'returns';
 }
 throw new DomainException('Operação desconhecida.');
}
