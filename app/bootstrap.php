<?php
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');
$config = require __DIR__.'/config.php';
if(is_file(__DIR__.'/config.local.php')) $config = array_replace($config,require __DIR__.'/config.local.php');
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
$secure = !empty($config['https_only']) || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('ELETROGESTAO_SID');
session_set_cookie_params(['lifetime'=>0,'path'=>rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/').'/', 'secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('Cache-Control: no-store');
try {
    $db = new PDO('mysql:host='.$config['host'].';port='.$config['port'].';dbname='.$config['database'].';charset=utf8mb4', $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false
    ]);
    $db->exec("SET time_zone = '-03:00'");
} catch (Throwable $e) {
    error_log($e->getMessage()); http_response_code(503);
    exit('Banco indisponível. Confira a importação de database/schema.sql e os dados em app/config.php. Consulte o manual.');
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function q(string $sql,array $args=[]): PDOStatement { global $db; $s=$db->prepare($sql); $s->execute($args); return $s; }
function all(string $sql,array $args=[]): array {return q($sql,$args)->fetchAll();}
function one(string $sql,array $args=[]): ?array {return q($sql,$args)->fetch() ?: null;}
function scalar(string $sql,array $args=[]){return q($sql,$args)->fetchColumn();}
function brl($v): string {return 'R$ '.number_format((float)$v,2,',','.');}
function qty($v): string {return rtrim(rtrim(number_format((float)$v,3,',','.'),'0'),',');}
function datebr($v): string {return $v ? date('d/m/Y',strtotime($v)) : '—';}
function csrf(): string {return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));}
function token(): string {return '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function check_csrf(): void {if (!hash_equals(csrf(),(string)($_POST['csrf']??''))) {http_response_code(403); exit('Sessão expirada ou solicitação inválida. Atualize a página.');}}
function go(string $page='dashboard'): never {header('Location: index.php?p='.rawurlencode($page)); exit;}
function flash(string $msg,string $type='ok'): void {$_SESSION['flash']=[$msg,$type];}
function audit(string $action,string $detail,?int $uid=null): void {q('INSERT INTO audit_log(user_id,action,detail) VALUES(?,?,?)',[$uid??($_SESSION['uid']??null),$action,(preg_match('/^.{0,240}/us',$detail,$m)?$m[0]:'Detalhe indisponível')]);}
function field(string $k,int $max=120,bool $required=true): string { $v=trim((string)($_POST[$k]??'')); if (($required && $v==='') || strlen($v)>$max) throw new DomainException('Confira o campo: '.$k.'.'); return $v; }
function dec(string $k,int $scale=3,bool $positive=false): float {
    $v=str_replace(',','.',trim((string)($_POST[$k]??'')));
    if(!preg_match('/^\d{1,9}(?:\.\d{1,'.$scale.'})?$/D',$v)) throw new DomainException('Número inválido: '.$k.'. Use até '.$scale.' casas decimais.');
    $n=(float)$v; if($positive && $n<=0) throw new DomainException('Quantidade ou valor deve ser positivo.'); return $n;
}
function ident(string $k): int { $v=filter_var($_POST[$k]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); if($v===false) throw new DomainException('Selecione '.$k.'.'); return $v;}
function valid_date(string $k): string { $v=field($k,10); $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v); if(!$d || $d->format('Y-m-d')!==$v) throw new DomainException('Data inválida.'); return $v;}
function require_role(array $roles): void {global $user; if(!in_array($user['role']??'', $roles,true)) throw new DomainException('Você não tem permissão para esta operação.');}
function tx(callable $fn) {global $db; $db->beginTransaction(); try {$out=$fn(); $db->commit(); return $out;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
function current_user(): ?array {
    if(empty($_SESSION['uid'])) return null;
    if(time()-($_SESSION['last_seen']??0)>3600){unset($_SESSION['uid']);return null;}
    $u=one('SELECT id,name,email,role FROM users WHERE id=? AND active=1',[$_SESSION['uid']]);
    if($u) $_SESSION['last_seen']=time(); else unset($_SESSION['uid']);
    return $u;
}
function password_ok(string $p): bool {return strlen($p)>=12 && strlen($p)<=72;}
function depreciation(array $a,?string $today=null): array {
    $d=new DateTimeImmutable($a['acquired_on']); $end=new DateTimeImmutable($today??date('Y-m-d'));
    if(!empty($a['disposed_on']) && new DateTimeImmutable($a['disposed_on'])<$end) $end=new DateTimeImmutable($a['disposed_on']);
    $m=$end<$d?0:($d->diff($end)->y*12+$d->diff($end)->m);
    $base=(float)$a['acquisition_cost']-(float)$a['residual_value'];
    $dep=round($base*min(1,$m/(int)$a['useful_months']),2);
    return [$dep,round((float)$a['acquisition_cost']-$dep,2),$m];
}
