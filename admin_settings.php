<?php
require 'config.php'; require 'layout.php'; require_role(['admin']);
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $s=max(1,min(28,(int)$_POST['s'])); $e=max($s,min(28,(int)$_POST['e']));
  set_setting('req_start_day',$s); set_setting('req_end_day',$e);
  flash('Settings saved.'); header('Location: admin_settings.php');exit;
}
page_head('Settings'); ?>
<div class="card"><p>Requests are accepted only between these days of each month (default: 1 – 10).</p>
<form method="post" class="inline"><?=csrf_field()?>
<div><label>From day</label><input type="number" name="s" min="1" max="28" value="<?=h(setting('req_start_day',1))?>"></div>
<div><label>To day</label><input type="number" name="e" min="1" max="28" value="<?=h(setting('req_end_day',10))?>"></div>
<button>Save</button></form></div>
<?php page_foot();
