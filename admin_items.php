<?php
require 'config.php'; require 'layout.php'; require_role(['admin']);
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check(); $a=$_POST['action']??'';
  try{
    if($a==='add'){
      db()->prepare('INSERT INTO items (code,name,unit,stock_qty) VALUES (?,?,?,?)')
        ->execute([trim($_POST['code']),trim($_POST['name']),trim($_POST['unit']),max(0,(int)$_POST['stock_qty'])]); flash('Item added.');
    }elseif($a==='stock'){
      db()->prepare('UPDATE items SET stock_qty=? WHERE id=?')->execute([max(0,(int)$_POST['stock_qty']),$_POST['id']]); flash('Stock updated.');
    }elseif($a==='toggle'){
      db()->prepare('UPDATE items SET active=1-active WHERE id=?')->execute([$_POST['id']]); flash('Updated.');
    }
  }catch(Exception $e){ flash('Error: '.$e->getMessage()); }
  header('Location: admin_items.php');exit;
}
page_head('Items / Stock — භාණ්ඩ'); ?>
<div class="card"><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="action" value="add">
<div><label>Code</label><input name="code" required size="10"></div>
<div><label>Item name</label><input name="name" required></div>
<div><label>Unit</label><input name="unit" value="Nos" size="8"></div>
<div><label>Opening stock</label><input type="number" name="stock_qty" value="0" min="0"></div>
<button>Add item</button></form></div>
<div class="card"><table><tr><th>Code</th><th>Name</th><th>Unit</th><th>Stock</th><th>Status</th><th></th></tr>
<?php foreach(db()->query('SELECT * FROM items ORDER BY name') as $i): ?>
<tr><td><?=h($i['code'])?></td><td><?=h($i['name'])?></td><td><?=h($i['unit'])?></td>
<td><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="id" value="<?=$i['id']?>">
<input type="number" name="stock_qty" value="<?=$i['stock_qty']?>" min="0" style="width:90px"><button name="action" value="stock">Save</button></form></td>
<td><?=$i['active']?'Active':'Hidden'?></td>
<td><form method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=$i['id']?>"><button name="action" value="toggle" class="gray"><?=$i['active']?'Hide':'Show'?></button></form></td></tr>
<?php endforeach; ?></table></div>
<?php page_foot();
