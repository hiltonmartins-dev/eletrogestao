<?php
require __DIR__.'/app/bootstrap.php';
if((int)scalar('SELECT COUNT(*) FROM users')>0){http_response_code(403);exit('Configuração já realizada. Abra index.php.');}
$local=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true);
if(!$local && strlen($config['setup_key'])<24){http_response_code(403);exit('Defina uma setup_key de pelo menos 24 caracteres em app/config.php.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();
 try{
  if(!$local && !hash_equals($config['setup_key'],(string)($_POST['key']??'')))throw new DomainException('Chave inválida.');
  $email=field('email',190); $name=field('name'); $pw=(string)($_POST['password']??'');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!password_ok($pw))throw new DomainException('Informe e-mail válido e senha entre 12 e 72 bytes.');
  // Trava exclusiva da instalação, inclusive entre sessões diferentes.
  if((int)scalar("SELECT GET_LOCK('eletrogestao_setup',10)")!==1)throw new DomainException('Tente novamente.');
  try {if((int)scalar('SELECT COUNT(*) FROM users')!==0)throw new DomainException('Administrador já criado.');
   tx(function()use($email,$name,$pw){global $db;q("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'admin')",[$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);audit('INSTALAÇÃO','Administrador inicial criado',(int)$db->lastInsertId());});
  } finally {scalar("SELECT RELEASE_LOCK('eletrogestao_setup')");}
  flash('Administrador criado. Entre com seu e-mail e senha.');go('login');
 }catch(DomainException $x){$error=$x->getMessage();}catch(Throwable $x){error_log($x->getMessage());$error='Não foi possível concluir a configuração.';}
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Configuração | EletroGestão</title><link rel="stylesheet" href="assets/style.css"></head><body class="auth"><main class="auth-card"><div class="brand"><span class="logo">E</span>EletroGestão</div><h1>Primeiro acesso</h1><p>Crie sua conta de administrador. Nenhuma senha padrão é instalada.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post"><?=token()?><label>Nome<input name="name" required maxlength="120"></label><label>E-mail<input name="email" type="email" required maxlength="190"></label><label>Senha (mínimo 12 caracteres)<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label><?php if(!$local):?><label>Chave de instalação<input name="key" type="password" required></label><?php endif;?><button>Criar administrador</button></form></main></body></html>
