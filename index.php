<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/stock.php';
require __DIR__.'/app/industrial.php';
require __DIR__.'/app/actions.php';
$page=(string)($_GET['p']??'dashboard');
if((int)scalar('SELECT COUNT(*) FROM users')===0){header('Location: setup.php');exit;}
$user=current_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();$action=(string)($_POST['action']??'');
 if($action==='login'){
  $email=trim((string)($_POST['email']??''));$pw=(string)($_POST['password']??'');
  $key=hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown');
  try{
   $account=tx(function()use($key,$email,$pw){
    q('INSERT INTO login_limits(client_key,failures,window_start) VALUES(?,0,NOW()) ON DUPLICATE KEY UPDATE client_key=client_key',[$key]);
    $limit=one('SELECT * FROM login_limits WHERE client_key=? FOR UPDATE',[$key]);
    if(time()-strtotime($limit['window_start'])>=60){q('UPDATE login_limits SET failures=0,window_start=NOW() WHERE client_key=?',[$key]);$limit['failures']=0;}
    if((int)$limit['failures']>=5)return null;
    $account=one('SELECT * FROM users WHERE email=? AND active=1',[$email]);
    // Hash fictício para evitar diferença óbvia de tempo entre e-mails existentes e inexistentes.
    $hash=$account['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    $valid=password_verify($pw,$hash);
    if($account && $valid){q('DELETE FROM login_limits WHERE client_key=?',[$key]);return $account;}
    q('UPDATE login_limits SET failures=failures+1 WHERE client_key=?',[$key]);return null;
   });
   if($account){session_regenerate_id(true);$_SESSION['uid']=(int)$account['id'];$_SESSION['last_seen']=time();unset($_SESSION['csrf']);audit('LOGIN','Acesso autorizado',(int)$account['id']);go();}
  }catch(Throwable $x){error_log($x->getMessage());}
  flash('E-mail ou senha inválidos, ou limite de tentativas atingido. Aguarde um minuto.','error');go('login');
 }
 if(!$user)go('login');
 if($action==='logout'){audit('LOGOUT','Sessão encerrada');$_SESSION=[];session_destroy();go('login');}
 try{$next=handle_action($action);flash('Operação registrada com sucesso.');go($next);}
 catch(DomainException $x){flash($x->getMessage(),'error');}
 catch(PDOException $x){error_log($x->getMessage());flash('Não foi possível salvar. Confira códigos duplicados, referências e valores.','error');}
 catch(Throwable $x){error_log($x->getMessage());flash('Não foi possível concluir a operação.','error');}
 go($page);
}
$flash=$_SESSION['flash']??null;unset($_SESSION['flash']);
if(!$user){require __DIR__.'/app/login.php';exit;}
$pages=['dashboard'=>'Visão geral','products'=>'Materiais','suppliers'=>'Fornecedores','centers'=>'Centros de custo','entry'=>'Entradas','exit'=>'Saídas','lots'=>'Lotes e validade','inventory'=>'Inventário físico','financial'=>'Inventário financeiro','assets'=>'Patrimônio','reports'=>'Relatórios','purchases'=>'Compras','payables'=>'Contas a pagar','tools'=>'Ferramentas','returns'=>'Devoluções','users'=>'Usuários','audit'=>'Auditoria','account'=>'Minha conta'];
if(!isset($pages[$page]))$page='dashboard';
if(in_array($page,['users','audit'],true)&&$user['role']!=='admin'){
 http_response_code(403);
 exit(<<<'HTML'
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Acesso restrito | EletroGestão</title><link rel="stylesheet" href="assets/style.css?v=1.0"></head><body class="auth"><main class="auth-card"><div class="brand"><span class="logo">E</span>EletroGestão</div><h1>Acesso restrito</h1><p>Acesso reservado ao administrador. Seu perfil atual não tem permissão para esta página.</p><a class="button" href="index.php">Voltar à visão geral</a></main></body></html>
HTML
 );
}
$canWrite=$user['role']!=='viewer';
require __DIR__.'/app/views.php';
if(isset($_GET['csv']) && in_array($page,['financial','reports','assets','purchases','payables','tools'],true)){export_csv($page);exit;}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($pages[$page])?> | EletroGestão</title><link rel="stylesheet" href="assets/style.css?v=1.0"><script src="assets/app.js" defer></script></head>
<body><aside class="sidebar"><a class="brand" href="?"><span class="logo">E</span><span>EletroGestão<small>OBRAS ELÉTRICAS INDUSTRIAIS</small></span></a><nav>
<?php foreach(['Gestão'=>['dashboard','products','suppliers','centers'],'Operações'=>['entry','exit','lots','inventory'],'Compras e financeiro'=>['purchases','payables'],'Ferramentas'=>['tools','returns'],'Análise'=>['financial','assets','reports'],'Administração'=>['users','audit','account']] as $section=>$keys):?>
<div class="nav-label"><?=e($section)?></div><?php foreach($keys as $k): if(in_array($k,['users','audit'],true)&&$user['role']!=='admin')continue;?>
<a class="<?=$page===$k?'active':''?>" href="?p=<?=e($k)?>"><span><?=e(['dashboard'=>'▦','products'=>'▤','entry'=>'↓','exit'=>'↑','financial'=>'$','assets'=>'◈','reports'=>'▥','inventory'=>'✓','lots'=>'◷'][$k]??'·')?></span><?=e($pages[$k])?></a><?php endforeach;endforeach;?>
</nav><div class="sidebar-foot">EletroGestão · versão 1.0</div></aside>
<div class="workspace"><header class="topbar"><button class="menu-toggle secondary" type="button" data-menu>☰ Menu</button><div class="breadcrumb">Almoxarifado / <?=e($pages[$page])?></div><div class="profile"><span class="avatar"><?=e(strtoupper(substr($user['name'],0,1)))?></span><span><?=e($user['name'])?><small><?=e(['admin'=>'Administrador','operator'=>'Operador','viewer'=>'Consulta'][$user['role']])?></small></span><form method="post"><?=token()?><input type="hidden" name="action" value="logout"><button class="secondary small">Sair</button></form></div></header><main><div class="print-brand"><strong>EletroGestão</strong><span>Controle de estoque e patrimônio · <?=date('d/m/Y')?></span></div><div class="page-heading"><div><div class="eyebrow">GESTÃO DE OBRAS ELÉTRICAS</div><h1><?=e($pages[$page])?></h1></div><span class="date-label"><?=date('d/m/Y')?></span></div>
<?php if($flash):?><div role="status" class="alert <?=e($flash[1])?>"><?=e($flash[0])?></div><?php endif;?>
<?php render_page($page); ?>
<footer>Controle de estoque e patrimônio · EletroGestão</footer></main></div></body></html>
