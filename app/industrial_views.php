<?php
declare(strict_types=1);
function purchase_data():array{return all("SELECT r.*,p.sku,p.name,p.track_lot,c.code center,q.unit_cost,s.name supplier FROM purchase_requests r JOIN products p ON p.id=r.product_id JOIN cost_centers c ON c.id=r.center_id LEFT JOIN purchase_quotes q ON q.id=r.chosen_quote_id LEFT JOIN suppliers s ON s.id=q.supplier_id ORDER BY r.id DESC");}
function purchase_rows(array $rows):array{return array_map(fn($r)=>['SC-'.$r['id'],$r['sku'].' '.$r['name'],$r['center'],qty($r['quantity']),datebr($r['needed_on']),$r['status'],$r['supplier']??'—',$r['unit_cost']===null?'—':brl((float)$r['quantity']*(float)$r['unit_cost']),$r['invoice']??'—'],$rows);}
function purchase_headers():array{return ['Solicitação','Material','Frente','Qtd.','Necessidade','Situação','Fornecedor escolhido','Total aprovado','NF'];}
function payable_data():array{
 $status=(string)($_GET['status']??'');$where=match($status){'pending'=>'WHERE t.paid_on IS NULL','overdue'=>'WHERE t.paid_on IS NULL AND t.due_on<CURDATE()','paid'=>'WHERE t.paid_on IS NOT NULL',default=>''};
 return all("SELECT t.*,d.document,d.description,d.category,d.purchase_id,d.issued_on,s.name supplier,c.code center FROM payable_titles t JOIN payable_documents d ON d.id=t.document_id JOIN suppliers s ON s.id=d.supplier_id JOIN cost_centers c ON c.id=d.center_id $where ORDER BY t.due_on,t.id");
}
function payable_status(array $r):string{return $r['paid_on']?'Pago':($r['due_on']<date('Y-m-d')?'Vencido':'Pendente');}
function payable_headers():array{return ['Título','Documento','Parcela','Fornecedor','Descrição','Categoria','Frente','Emissão','Vencimento','Valor','Situação','Baixa','Forma','Comprovante','Pedido'];}
function payable_rows(array $rows):array{return array_map(fn($r)=>[$r['id'],$r['document'],$r['installment'],$r['supplier'],$r['description'],$r['category'],$r['center'],datebr($r['issued_on']),datebr($r['due_on']),brl($r['amount']),payable_status($r),datebr($r['paid_on']),$r['payment_method']??'—',$r['payment_reference']??'—',$r['purchase_id']?'PC-'.$r['purchase_id']:'—'],$rows);}
function loan_data():array{return all('SELECT l.*,a.tag,a.name,c.code center FROM tool_loans l JOIN assets a ON a.id=l.asset_id JOIN cost_centers c ON c.id=l.center_id ORDER BY l.id DESC');}
function loan_headers():array{return ['Registro','Patrimônio','Ferramenta','Colaborador','Matrícula','Frente','Retirada','Prazo','Devolução','Condição','Situação'];}
function loan_rows(array $rows):array{return array_map(fn($r)=>[$r['id'],$r['tag'],$r['name'],$r['borrower'],$r['registration'],$r['center'],datebr($r['checkout_at']),datebr($r['due_on']),datebr($r['returned_at']),$r['return_condition']??'—',$r['returned_at']?'Devolvida':($r['due_on']<date('Y-m-d')?'Atrasada':'Em uso')],$rows);}
function hidden_id($id):void{echo '<input type="hidden" name="id" value="'.e($id).'">';}
function installment_fields():void{input('Emissão da nota / documento','issued_on','date',date('Y-m-d'),'required');input('Primeiro vencimento','due_on','date',date('Y-m-d'),'required');input('Parcelas (1 = à vista)','installments','number','1','required min="1" max="36" step="1"');}
function finance_metrics():void{
 $pending=scalar('SELECT COALESCE(SUM(amount),0) FROM payable_titles WHERE paid_on IS NULL');
 $overdue=scalar('SELECT COALESCE(SUM(amount),0) FROM payable_titles WHERE paid_on IS NULL AND due_on<CURDATE()');
 $paid=scalar("SELECT COALESCE(SUM(amount),0) FROM payable_titles WHERE paid_on>=DATE_FORMAT(CURDATE(),'%Y-%m-01')");
 $orders=scalar("SELECT COUNT(*) FROM purchase_requests WHERE status='Aprovada'");
 $bought=scalar("SELECT COALESCE(SUM(total),0) FROM payable_documents WHERE purchase_id IS NOT NULL AND issued_on>=DATE_FORMAT(CURDATE(),'%Y-%m-01')");
 echo '<div class="metrics">';metric('Pedidos em aberto',(string)$orders,'Aprovados, aguardando entrega');metric('Compras do mês',brl($bought),'Notas vinculadas a compras');metric('Contas em aberto',brl($pending),'Inclui vencidas');metric('Contas vencidas',brl($overdue),'Aguardando baixa','warning');metric('Pagamentos do mês',brl($paid),'Títulos baixados');echo '</div>';
}
function purchase_chart():void{
 card('Compras e pagamentos','Últimos seis meses · compras pela emissão e pagamentos pela data da baixa.');
 $start=date('Y-m-01',strtotime('first day of -5 months'));
 $a=array_column(all("SELECT DATE_FORMAT(issued_on,'%Y-%m') m,SUM(total) total FROM payable_documents WHERE purchase_id IS NOT NULL AND issued_on>=? GROUP BY m",[$start]),'total','m');
 $b=array_column(all("SELECT DATE_FORMAT(paid_on,'%Y-%m') m,SUM(amount) total FROM payable_titles WHERE paid_on>=? GROUP BY m",[$start]),'total','m');
 $max=max(array_merge([1],array_map('floatval',array_merge(array_values($a),array_values($b)))));
 echo '<div class="chart-legend"><span class="dot in"></span> Compras <span class="dot out"></span> Pagamentos</div><div class="bars six">';
 for($i=5;$i>=0;$i--){$m=date('Y-m',strtotime("first day of -$i months"));$v=(float)($a[$m]??0);$w=(float)($b[$m]??0);echo '<div class="bar-day"><div class="bar-pair"><progress class="bar in" max="'.e($max).'" value="'.e($v).'" title="'.e(brl($v)).'"></progress><progress class="bar out" max="'.e($max).'" value="'.e($w).'" title="'.e(brl($w)).'"></progress></div><span>'.e(date('m/Y',strtotime($m.'-01'))).'</span><span>'.e(brl($v)).'</span><span>'.e(brl($w)).'</span></div>';}
 echo '</div>';endcard();
}
function render_industrial(string $page):void{
 global $canWrite,$user;$admin=$user['role']==='admin';
 switch($page){
 case 'purchases':
  if($canWrite){card('Nova solicitação de compra','Uma solicitação por material; o número SC é gerado automaticamente.');form_start('purchase_request');select_field('Material','product_id',options('products'));select_field('Frente de obra / centro','center_id',options('centers'));input('Quantidade','quantity','number','','required min="0.001" step="0.001"');input('Data de necessidade','needed_on','date',date('Y-m-d'),'required');input('Justificativa','reason','text','','required maxlength="255"');form_end('Solicitar compra');endcard();}
  $rows=purchase_data();card('Solicitações e pedidos de compra');report_buttons('purchases');table_view(purchase_headers(),purchase_rows($rows));endcard();
  foreach($rows as $r){
   $id=$r['id'];card('SC-'.$id.' / '.$r['sku'].' — '.$r['name'],$r['reason'].' · '.qty($r['quantity']).' · '.$r['status']);
   $quotes=all('SELECT q.*,s.name supplier FROM purchase_quotes q JOIN suppliers s ON s.id=q.supplier_id WHERE q.request_id=? ORDER BY q.unit_cost,q.delivery_days',[$id]);
   table_view(['Cotação','Fornecedor','Valor unitário','Total','Entrega (dias)','Referência'],array_map(fn($q)=>[$q['id'],$q['supplier'],number_format((float)$q['unit_cost'],4,',','.'),brl((float)$q['unit_cost']*(float)$r['quantity']),$q['delivery_days'],$q['reference']],$quotes));
   if($canWrite&&$r['status']==='Solicitada'){
    echo '<details><summary>Registrar ou atualizar cotação</summary>';form_start('purchase_quote');hidden_id($id);select_field('Fornecedor','supplier_id',options('suppliers'));input('Custo unitário final','unit_cost','number','','required min="0.0001" step="0.0001"');input('Prazo de entrega (dias)','delivery_days','number','0','required min="0" max="365" step="1"');input('Referência da proposta','reference','text','','required maxlength="120"');form_end('Salvar cotação');echo '</details>';
    if($admin&&$quotes){form_start('purchase_approve');hidden_id($id);$opts=[];foreach($quotes as $q)$opts[$q['id']]=$q['supplier'].' — '.brl((float)$q['unit_cost']*(float)$r['quantity']).' — '.$q['delivery_days'].' dias';select_field('Escolher cotação','quote_id',$opts);form_end('Aprovar e emitir PC-'.$id);}
   }
   if($r['status']==='Aprovada'||$r['status']==='Recebida'){echo '<p><strong>Pedido PC-'.e($id).'</strong> · '.e($r['supplier']).' · '.e(brl((float)$r['quantity']*(float)$r['unit_cost'])).'</p>';}
   if($canWrite&&$r['status']==='Aprovada'){
    echo '<details><summary>Receber pedido e gerar contas a pagar</summary><p class="muted">Recebimento integral pelo valor aprovado. A operação gera a entrada e as parcelas juntas. Use documento único por fornecedor.</p>';form_start('purchase_receive');hidden_id($id);input('Nota fiscal / documento','document','text','','required maxlength="80"');installment_fields();if($r['track_lot']){input('Código do lote','lot_code','text','','required maxlength="60"');input('Validade','expires_on','date','','required');}form_end('Confirmar recebimento integral');echo '</details>';
   }
   if($admin&&in_array($r['status'],['Solicitada','Aprovada'],true)){echo '<details><summary>Cancelar solicitação/pedido</summary>';form_start('purchase_cancel');hidden_id($id);form_end('Confirmar cancelamento');echo '</details>';}
   endcard();
  }break;
 case 'payables':
  finance_metrics();
  if($canWrite){card('Cadastrar despesa avulsa','Somente despesas não geradas em Compras. Não altera o saldo de materiais.');form_start('expense');select_field('Fornecedor','supplier_id',options('suppliers'));select_field('Frente / centro','center_id',options('centers'));input('Documento ou fatura','document','text','','required maxlength="80"');input('Descrição','description','text','','required maxlength="150"');select_field('Categoria','category',['Serviços'=>'Serviços','Locação'=>'Locação','Frete'=>'Frete','Energia'=>'Energia','Administrativo'=>'Administrativo','Outros'=>'Outros']);input('Valor total (R$)','total','number','','required min="0.01" step="0.01"');installment_fields();form_end('Gerar títulos');endcard();}
  card('Relação de títulos');echo '<form method="get" class="form-grid"><input type="hidden" name="p" value="payables">';select_field('Situação','status',['pending'=>'Em aberto','overdue'=>'Vencidos','paid'=>'Pagos'],(string)($_GET['status']??''),false);echo '<div class="form-actions"><button>Filtrar</button><a class="button secondary" href="?p=payables">Limpar</a></div></form>';report_buttons('payables');$rows=payable_data();table_view(payable_headers(),payable_rows($rows));endcard();
  if($admin){card('Registrar pagamento integral de parcela','Controle gerencial: não executa transferências bancárias.');$opts=[];foreach($rows as $r)if(!$r['paid_on'])$opts[$r['id']]='#'.$r['id'].' '.$r['supplier'].' / '.$r['document'].' · parcela '.$r['installment'].' · '.brl($r['amount']);if($opts){form_start('pay_title');select_field('Título','id',$opts);input('Data do pagamento','paid_on','date',date('Y-m-d'),'required');select_field('Forma','payment_method',['PIX'=>'PIX','Boleto'=>'Boleto','Transferência'=>'Transferência','Dinheiro'=>'Dinheiro','Outro'=>'Outro']);input('Referência do comprovante','payment_reference','text','','required maxlength="120"');form_end('Confirmar baixa');}else echo '<p>Nenhum título em aberto na seleção.</p>';endcard();}break;
 case 'tools':
  $loans=loan_data();
  if($canWrite){card('Entrega de ferramenta por colaborador','Disponíveis: bens patrimoniais em reserva.');form_start('loan');$opts=array_column(all("SELECT id,CONCAT(tag,' — ',name) label FROM assets WHERE status='Reserva' ORDER BY tag"),'label','id');select_field('Ferramenta / patrimônio','asset_id',$opts);input('Colaborador','borrower','text','','required maxlength="120"');input('Matrícula','registration','text','','required maxlength="40"');select_field('Frente de obra','center_id',options('centers'));input('Previsão de devolução','due_on','date',date('Y-m-d'),'required');form_end('Registrar retirada');endcard();
   card('Devolução de ferramenta');$opts=[];foreach($loans as $l)if(!$l['returned_at'])$opts[$l['id']]=$l['tag'].' — '.$l['borrower'].' / '.$l['registration'];if($opts){form_start('loan_return');select_field('Retirada','id',$opts);select_field('Condição na devolução','return_condition',['Reserva'=>'Em condições de uso','Manutenção'=>'Necessita manutenção']);form_end('Registrar devolução');}else echo '<p>Nenhuma ferramenta emprestada.</p>';endcard();}
  card('Histórico por colaborador');report_buttons('tools');table_view(loan_headers(),loan_rows($loans));endcard();break;
 case 'returns':
  $rows=all("SELECT m.id,m.document,m.recipient,m.quantity,p.sku,p.name,COALESCE((SELECT SUM(r.quantity) FROM movements r WHERE r.origin_move_id=m.id),0) returned FROM movements m JOIN products p ON p.id=m.product_id WHERE m.kind='OUT' ORDER BY m.id DESC");
  if($canWrite){card('Devolução de sobra de material','Vincule à saída original. O saldo volta ao estoque pelo custo da saída.');form_start('material_return');$opts=[];foreach($rows as $r)if((float)$r['quantity']>(float)$r['returned'])$opts[$r['id']]='#'.$r['id'].' / '.$r['document'].' — '.$r['sku'].' / saldo devolvível '.qty((float)$r['quantity']-(float)$r['returned']);select_field('Saída original','id',$opts);input('Quantidade devolvida','quantity','number','','required min="0.001" step="0.001"');input('Documento de devolução','document','text','','required maxlength="80"');input('Motivo','notes','text','','required maxlength="255"');form_end('Registrar devolução');endcard();}
  card('Controle de requisições e devoluções');table_view(['Saída','Requisição','Material','Responsável','Retirado','Devolvido','Saldo devolvível'],array_map(fn($r)=>[$r['id'],$r['document'],$r['sku'].' '.$r['name'],$r['recipient'],qty($r['quantity']),qty($r['returned']),qty((float)$r['quantity']-(float)$r['returned'])],$rows));endcard();break;
 }
}
