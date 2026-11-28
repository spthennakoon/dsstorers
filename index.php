<?php
require 'config.php'; require 'layout.php';
// First run: create default admin
if((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn()===0){
  db()->prepare('INSERT INTO users (username,password_hash,full_name,role) VALUES (?,?,?,?)')
     ->execute(['admin',password_hash('Admin@123',PASSWORD_DEFAULT),'System Administrator','admin']);
}
if(user()){header('Location: dashboard.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $s=db()->prepare('SELECT * FROM users WHERE username=? AND active=1');$s->execute([trim($_POST['username']??'')]);
  $u=$s->fetch();
  if($u && password_verify($_POST['password']??'',$u['password_hash'])){
    session_regenerate_id(true);
    $_SESSION['user']=['id'=>$u['id'],'username'=>$u['username'],'name'=>$u['full_name'],'role'=>$u['role']];
    header('Location: dashboard.php');exit;
  }
  $err='පරිශීලක නාමය හෝ මුරපදය වැරදියි / Invalid username or password';
}
page_head('Login'); ?>
<div class="card" style="max-width:380px;margin:40px auto">
<?php if($err): ?><div class="flash err"><?=h($err)?></div><?php endif; ?>
<form method="post"><?=csrf_field()?>
<label>Username</label><input name="username" required style="width:100%"><br><br>
<label>Password</label><input type="password" name="password" required style="width:100%"><br><br>
<button>Login</button></form></div>
<?php page_foot();
