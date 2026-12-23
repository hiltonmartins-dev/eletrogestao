<?php
declare(strict_types=1);
function handle_action(string $a): string {
    global $db,$user;
    if($a==='password'){
        $old=(string)($_POST['old']??'');$new=(string)($_POST['new']??'');
        if(!password_ok($new)||!password_verify($old,(string)scalar('SELECT password_hash FROM users WHERE id=?',[$user['id']])))throw new DomainException('Senha atual incorreta ou nova senha inválida.');
        tx(function()use($user,$new){q('UPDATE users SET password_hash=? WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$user['id']]);audit('SENHA','Senha alterada');});
        session_regenerate_id(true);return 'account';
    }
    require_role(['admin','operator']);
    if(in_array($a,['purchase_request','purchase_quote','purchase_approve','purchase_receive','purchase_cancel','expense','pay_title','loan','loan_return','material_return'],true))return industrial_action($a);
    switch($a){
      case 'product':
        $sku=field('sku',40);$name=field('name',150);$category=field('category',80);$unit=field('unit',15);$loc=field('location',100,false);$minimum=dec('minimum');$track=isset($_POST['track_lot'])?1:0;
        tx(function()use($sku,$name,$category,$unit,$loc,$minimum,$track){q('INSERT INTO products(sku,name,category,unit,location,minimum,track_lot) VALUES(?,?,?,?,?,?,?)',[$sku,$name,$category,$unit,$loc,$minimum,$track]);audit('PRODUTO','Cadastro '.$sku);});return 'products';
      case 'product_edit':
        $id=ident('id');$name=field('name',150);$category=field('category',80);$loc=field('location',100,false);$minimum=dec('minimum');
        tx(function()use($id,$name,$category,$loc,$minimum){$p=lock_product($id);q('UPDATE products SET name=?,category=?,location=?,minimum=? WHERE id=?',[$name,$category,$loc,$minimum,$id]);audit('PRODUTO','Atualizado '.$p['sku']);});return 'products';
      case 'supplier':
        $name=field('name',150);$doc=field('document',30,false);$contact=field('contact',150,false);$email=field('email',190,false);
        if($email && !filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('E-mail inválido.');
        tx(function()use($name,$doc,$contact,$email){q('INSERT INTO suppliers(name,document,contact,email) VALUES(?,?,?,?)',[$name,$doc,$contact,$email]);audit('FORNECEDOR','Cadastro '.$name);});return 'suppliers';
      case 'center':
        $code=field('code',30);$name=field('name',120);
        tx(function()use($code,$name){q('INSERT INTO cost_centers(code,name) VALUES(?,?)',[$code,$name]);audit('CENTRO','Cadastro '.$code);});return 'centers';
      case 'entry':
        $id=ident('product_id');$amount=dec('quantity',3,true);$cost=dec('unit_cost',4,true);$supplier=ident('supplier_id');$doc=field('document',80);$notes=field('notes',255,false);
        tx(function()use($id,$amount,$cost,$supplier,$doc,$notes){
          $p=lock_product($id);$lot=null;
          if($p['track_lot']){
            $code=field('lot_code',60);$expiry=valid_date('expires_on');if($expiry<date('Y-m-d'))throw new DomainException('Não é permitido receber lote vencido.');
            $lot=one('SELECT * FROM lots WHERE product_id=? AND code=? FOR UPDATE',[$id,$code]);
            if($lot && $lot['expires_on']!==$expiry)throw new DomainException('O lote já possui outra data de validade.');
            if(!$lot){q('INSERT INTO lots(product_id,code,expires_on) VALUES(?,?,?)',[$id,$code,$expiry]);$lot=one('SELECT * FROM lots WHERE product_id=? AND code=? FOR UPDATE',[$id,$code]);}
          }
          stock_move($p,$lot,'IN',$amount,$cost,$supplier,null,$doc,'',$notes);
        });return 'entry';
      case 'exit':
        $id=ident('product_id');$amount=dec('quantity',3,true);$center=ident('center_id');$doc=field('document',80);$recipient=field('recipient');$notes=field('notes',255,false);$lotid=(int)($_POST['lot_id']??0);
        tx(function()use($id,$amount,$center,$doc,$recipient,$notes,$lotid){$p=lock_product($id);$l=lock_lot($p,$lotid);stock_move($p,$l,'OUT',$amount,0,null,$center,$doc,$recipient,$notes);});return 'exit';
      case 'count':
        $id=ident('product_id');$lotid=(int)($_POST['lot_id']??0);$count=dec('counted');$notes=field('notes',255);
        tx(function()use($id,$lotid,$count,$notes,$user){$p=lock_product($id);$l=lock_lot($p,$lotid);$expected=(float)($l['stock']??$p['stock']);$diff=round($count-$expected,3);
          if($diff>0 && (float)$p['avg_cost']<=0)throw new DomainException('Produto sem custo médio: registre uma entrada valorizada antes de ajustar para cima.');
          $mid=$diff==0?null:stock_move($p,$l,$diff>0?'ADJ_IN':'ADJ_OUT',abs($diff),0,null,null,'INVENTÁRIO','',$notes);
          q('INSERT INTO counts(product_id,lot_id,expected,counted,difference,notes,movement_id,user_id) VALUES(?,?,?,?,?,?,?,?)',[$id,$l['id']??null,$expected,$count,$diff,$notes,$mid,$user['id']]);audit('INVENTÁRIO','Contagem '.$p['sku'].' diferença '.$diff);
        });return 'inventory';
      case 'asset':
        $tag=field('tag',40);$name=field('name',150);$serial=field('serial_number',100,false);$date=valid_date('acquired_on');$cost=dec('acquisition_cost',2,true);$res=dec('residual_value',2);$months=ident('useful_months');$loc=field('location');$cust=field('custodian');$center=ident('center_id');
        if($date>date('Y-m-d')||$res>$cost||$months>600)throw new DomainException('Confira data, valor residual e vida útil (1–600 meses).');
        tx(function()use($tag,$name,$serial,$date,$cost,$res,$months,$loc,$cust,$center){q('INSERT INTO assets(tag,name,serial_number,acquired_on,acquisition_cost,residual_value,useful_months,location,custodian,center_id) VALUES(?,?,?,?,?,?,?,?,?,?)',[$tag,$name,$serial,$date,$cost,$res,$months,$loc,$cust,$center]);audit('PATRIMÔNIO','Cadastro '.$tag);});return 'assets';
      case 'asset_edit':
        $id=ident('id');$loc=field('location');$cust=field('custodian');$center=ident('center_id');$status=field('status',30);
        if(!in_array($status,['Em uso','Reserva','Manutenção','Baixado'],true))throw new DomainException('Situação inválida.');
        tx(function()use($id,$loc,$cust,$center,$status){$a=one('SELECT * FROM assets WHERE id=? FOR UPDATE',[$id]);if(!$a||$a['status']==='Baixado')throw new DomainException('Bem inexistente ou já baixado.');if(scalar('SELECT COUNT(*) FROM tool_loans WHERE asset_id=? AND returned_at IS NULL',[$id]))throw new DomainException('Devolva a ferramenta antes de editar o patrimônio.');q('UPDATE assets SET location=?,custodian=?,center_id=?,status=?,disposed_on=? WHERE id=?',[$loc,$cust,$center,$status,$status==='Baixado'?date('Y-m-d'):null,$id]);audit('PATRIMÔNIO','Atualização '.$a['tag'].' para '.$status);});return 'assets';
      case 'user':
        require_role(['admin']);$name=field('name');$email=field('email',190);$role=field('role',20);$pw=(string)($_POST['password']??'');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($role,['admin','operator','viewer'],true)||!password_ok($pw))throw new DomainException('Confira e-mail, perfil e senha de 12 a 72 caracteres.');
        tx(function()use($name,$email,$role,$pw){q('INSERT INTO users(name,email,role,password_hash) VALUES(?,?,?,?)',[$name,$email,$role,password_hash($pw,PASSWORD_DEFAULT)]);audit('USUÁRIO','Cadastro '.$email.' / '.$role);});return 'users';
      case 'user_toggle':
        require_role(['admin']);$id=ident('id');if($id===$user['id'])throw new DomainException('Você não pode desativar sua própria conta.');
        tx(function()use($id){$u=one('SELECT * FROM users WHERE id=? FOR UPDATE',[$id]);if(!$u)throw new DomainException('Usuário inexistente.');if($u['role']==='admin')throw new DomainException('Contas de administrador não podem ser desativadas por esta tela.');q('UPDATE users SET active=1-active WHERE id=?',[$id]);audit('USUÁRIO','Alteração de acesso #'.$id);});return 'users';
      default:throw new DomainException('Operação desconhecida.');
    }
}
