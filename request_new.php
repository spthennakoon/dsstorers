<?php
require 'config.php'; require 'layout.php'; require_role(['user']);
$open=request_window_open();
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  try{
    if(!$open) throw new Exception('Requests can only be made between day '.setting('req_start_day').' and '.setting('req_end_day').' of each month.');
    $lines=[];
    foreach(($_POST['item_id']??[]) as $k=>$iid){
      $q=(int)($_POST['qty'][$k]??0);
      if($iid && $q>0) $lines[(int)$iid]=($lines[(int)$iid]??0)+$q;
    }
    if(!$lines) throw new Exception('Add at least one item with quantity.');
    $pdo=db(); $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO requests (user_id,remarks) VALUES (?,?)')->execute([user()['id'],trim($_POST['remarks']??'')]);
    $id=(int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE requests SET req_no=? WHERE id=?')->execute(['REQ-'.date('Ym').'-'.str_pad($id,4,'0',STR_PAD_LEFT),$id]);
    $ins=$pdo->prepare('INSERT INTO request_items (request_id,item_id,qty_requested) VALUES (?,?,?)');
    foreach($lines as $iid=>$q) $ins->execute([$id,$iid,$q]);
    $pdo->commit(); flash('Request submitted.'); header('Location: my_requests.php');exit;
  }catch(Exception $e){ if(db()->inTransaction())db()->rollBack(); flash('Error: '.$e->getMessage()); header('Location: request_new.php');exit; }
}
$items=db()->query('SELECT id,code,name,unit,stock_qty FROM items WHERE active=1 ORDER BY name')->fetchAll();
page_head('New Request — නව ඉල්ලීමක්');
if(!$open){ echo '<div class="flash err">ඉල්ලීම් කළ හැක්කේ සෑම මාසයකම '.h(setting('req_start_day')).' සිට '.h(setting('req_end_day')).' දක්වා පමණි. / Requests are open only from day '.h(setting('req_start_day')).' to '.h(setting('req_end_day')).' of each month.</div>'; page_foot(); exit; } ?>
<div class="card"><form method="post"><?=csrf_field()?>
<table id="t"><tr><th>Item</th><th>Quantity</th><th></th></tr></table><br>
<button type="button" class="gray" onclick="addRow()">+ Add item</button><br><br>
<label>Remarks</label><input name="remarks" style="width:100%" maxlength="250"><br><br>
<button>Submit request</button></form></div>
<script>
const items=<?=json_encode($items,JSON_UNESCAPED_UNICODE)?>;
function addRow(){
  const r=document.getElementById('t').insertRow();
  r.innerHTML='<td><select name="item_id[]" required><option value="">-- select --</option>'+items.map(i=>`<option value="${i.id}">${i.code} - ${i.name} (${i.unit}) [stock ${i.stock_qty}]</option>`).join('')+'</select></td><td><input type="number" name="qty[]" min="1" required style="width:100px"></td><td><button type="button" class="red" onclick="this.closest(\'tr\').remove()">×</button></td>';
}
addRow();
</script>
<?php page_foot();
