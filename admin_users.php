<?php
require 'config.php'; require 'layout.php'; require_role(['admin']);
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check(); $a=$_POST['action']??'';
  try{
    if($a==='add'){
      if(strlen($_POST['password'])<6) throw new Exception('Password must be at least 6 characters');
      if(!in_array($_POST['role'],['admin','user','approver','issuer'],true)) throw new Exception('Invalid role');
      db()->prepare('INSERT INTO users (username,password_hash,full_name,division,role) VALUES (?,?,?,?,?)')
        ->execute([trim($_POST['username']),password_hash($_POST['password'],PASSWORD_DEFAULT),trim($_POST['full_name']),trim($_POST['division']),$_POST['role']]);
      flash('User added.');
    }elseif($a==='toggle' && (int)$_POST['id']!==user()['id']){
      db()->prepare('UPDATE users SET active=1-active WHERE id=?')->execute([$_POST['id']]); flash('Updated.');
    }elseif($a==='reset'){
      if(strlen($_POST['password'])<6) throw new Exception('Password must be at least 6 characters');
      db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($_POST['password'],PASSWORD_DEFAULT),$_POST['id']]); flash('Password reset.');
    }
  }catch(Exception $e){ flash('Error: '.$e->getMessage()); }
  header('Location: admin_users.php');exit;
}
page_head('Users / පරිශීලකයින්'); ?>
<div class="card"><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="action" value="add">
<div><label>Username</label><input name="username" required></div>
<div><label>Full name</label><input name="full_name" required></div>
<div><label>Division / Unit</label><input name="division"></div>
<div><label>Password</label><input name="password" required></div>
<div><label>Role</label><select name="role"><option value="user">User</option><option value="approver">Approver</option><option value="issuer">Issuer (Store)</option><option value="admin">Admin</option></select></div>
<button>Add user</button></form></div>
<div class="card"><table><tr><th>Username</th><th>Name</th><th>Division</th><th>Role</th><th>Status</th><th>Actions</th></tr>
<?php foreach(db()->query('SELECT * FROM users ORDER BY id') as $u): ?>
<tr><td><?=h($u['username'])?></td><td><?=h($u['full_name'])?></td><td><?=h($u['division'])?></td><td><?=h($u['role'])?></td><td><?=$u['active']?'Active':'Disabled'?></td>
<td><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="id" value="<?=$u['id']?>">
<button name="action" value="toggle" class="gray"><?=$u['active']?'Disable':'Enable'?></button>
<input name="password" placeholder="New password" size="12"><button name="action" value="reset">Reset</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php page_foot();
