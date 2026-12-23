<?php
declare(strict_types=1);
// Chamado exclusivamente dentro de uma transação, com produto bloqueado primeiro.
function lock_product(int $id): array {
    $p=one('SELECT * FROM products WHERE id=? FOR UPDATE',[$id]);
    if(!$p) throw new DomainException('Produto não encontrado.'); return $p;
}
function lock_lot(array $p,int $lotId): ?array {
    if(!$p['track_lot']) {if($lotId)throw new DomainException('Produto sem controle por lote.');return null;}
    $l=one('SELECT * FROM lots WHERE id=? AND product_id=? FOR UPDATE',[$lotId,$p['id']]);
    if(!$l)throw new DomainException('Selecione um lote válido para o produto.');return $l;
}
function stock_move(array $p,?array $lot,string $kind,float $quantity,float $unitCost,?int $supplier,?int $center,string $document,string $recipient,string $notes): int {
    $in=in_array($kind,['IN','ADJ_IN','RETURN'],true);
    $old=(float)$p['stock']; $avg=(float)$p['avg_cost'];
    $new=round($old+($in?$quantity:-$quantity),3);
    if($quantity<=0 || $new<0)throw new DomainException('Saldo insuficiente ou quantidade inválida.');
    if(!$in && $kind==='OUT' && $lot && $lot['expires_on']<date('Y-m-d'))throw new DomainException('Lote vencido. Para descarte, use inventário físico com justificativa.');
    if($lot){
        $lotNew=round((float)$lot['stock']+($in?$quantity:-$quantity),3);
        if($lotNew<0)throw new DomainException('Saldo insuficiente no lote.');
        q('UPDATE lots SET stock=? WHERE id=?',[$lotNew,$lot['id']]);
    }
    if(!$in || $kind==='ADJ_IN')$unitCost=$avg;
    $newAvg=$in?round(($old*$avg+$quantity*$unitCost)/$new,4):$avg;
    q('UPDATE products SET stock=?,avg_cost=? WHERE id=?',[$new,$newAvg,$p['id']]);
    q('INSERT INTO movements(product_id,lot_id,kind,quantity,unit_cost,total,stock_after,avg_after,supplier_id,center_id,document,recipient,notes,user_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
      [$p['id'],$lot['id']??null,$kind,$quantity,$unitCost,round($quantity*$unitCost,4),$new,$newAvg,$supplier,$center,$document,$recipient,$notes,$_SESSION['uid']]);
    global $db; $id=(int)$db->lastInsertId(); audit('MOVIMENTO',$kind.' #'.$id.' '.$p['sku'].' qtd '.$quantity); return $id;
}
