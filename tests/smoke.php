<?php
declare(strict_types=1);
// Execute exclusivamente no terminal, em banco de teste/demonstração.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/stock.php';
require dirname(__DIR__).'/app/industrial.php';
function check(bool $ok,string $message):void{if(!$ok)throw new RuntimeException('FALHOU: '.$message);echo 'OK: '.$message.PHP_EOL;}
function close_to(float $a,float $b):bool{return abs($a-$b)<0.00009;}
$parts=installments(100,3,'2027-01-31');
check(count($parts)===3 && abs(array_sum(array_column($parts,0))-100)<0.0001,'Parcelamento preserva o total');
check($parts[1][1]==='2027-02-28' && $parts[2][1]==='2027-03-31','Vencimento mensal no fim do mês');
$uid=(int)scalar("SELECT id FROM users WHERE role='admin' LIMIT 1");
if(!$uid){fwrite(STDERR,"Crie o administrador antes de executar.\n");exit(1);}
$_SESSION['uid']=$uid;
$db->beginTransaction();
try{
 $code='TEST-'.bin2hex(random_bytes(4));
 q("INSERT INTO products(sku,name,category,unit,track_lot) VALUES(?,'Teste automático','Teste','un',1)",[$code]);
 $pid=(int)$db->lastInsertId();
 q("INSERT INTO lots(product_id,code,expires_on) VALUES(?,'TESTE',DATE_ADD(CURDATE(),INTERVAL 1 DAY))",[$pid]);$lid=(int)$db->lastInsertId();
 $p=lock_product($pid);stock_move($p,lock_lot($p,$lid),'IN',10,10,null,null,'T1','','');
 $p=lock_product($pid);stock_move($p,lock_lot($p,$lid),'IN',10,20,null,null,'T2','','');
 $p=lock_product($pid);check(close_to((float)$p['avg_cost'],15),'Custo médio ponderado 15,00');check(close_to((float)$p['stock'],20),'Saldo após entradas 20');
 stock_move($p,lock_lot($p,$lid),'OUT',4,0,null,null,'T3','','');
 $p=lock_product($pid);check(close_to((float)$p['stock'],16),'Saldo após saída 16');check(close_to((float)$p['avg_cost'],15),'Saída preserva custo médio');check(close_to((float)lock_lot($p,$lid)['stock'],16),'Saldo do lote consistente');
 $blocked=false;try{stock_move($p,lock_lot($p,$lid),'OUT',17,0,null,null,'T4','','');}catch(DomainException $e){$blocked=true;}check($blocked,'Bloqueio de saldo negativo');
 stock_move($p,lock_lot($p,$lid),'ADJ_OUT',2,0,null,null,'INV','','Teste');
 $p=lock_product($pid);check(close_to((float)$p['stock'],14),'Ajuste negativo aplicado');
 q('UPDATE lots SET expires_on=DATE_SUB(CURDATE(),INTERVAL 1 DAY) WHERE id=?',[$lid]);$blocked=false;try{stock_move($p,lock_lot($p,$lid),'OUT',1,0,null,null,'T5','','');}catch(DomainException $e){$blocked=true;}check($blocked,'Lote vencido bloqueado');
 [$dep,$net]=depreciation(['acquired_on'=>'2025-01-01','acquisition_cost'=>1200,'residual_value'=>0,'useful_months'=>12],'2025-07-01');
 check(close_to($dep,600)&&close_to($net,600),'Depreciação linear em seis meses');
 $db->rollBack();check((int)scalar('SELECT COUNT(*) FROM products WHERE sku=?',[$code])===0,'Rollback remove registros de teste');
 echo "Todos os testes de integração deste roteiro passaram.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
