<?php
require 'config.php'; require 'layout.php'; require_role(['approver']);
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check(); $a=$_POST['action']??''; $id=(int)($_POST['id']??0); $pdo=db();
  try{
    $r=$pdo->prepare('SELECT * FROM requests WHERE id=?'); $r->execute([$id]); $req=$r->fetch();
    if(!$req) throw new Exception('Request not found');
    $rem=trim($_POST['remarks']??'');
    if($a==='approve' && $req['status']==='pending'){
      $t=str_replace('T',' ',$_POST['issue_at']??''); if(!strtotime($t)) throw new Exception('Goods issuing date/time is required');
      $pdo->beginTransaction();
      foreach(request_lines($id) as $l){
        $q=max(0,min((int)($_POST['qa'][$l['id']]??0),(int)$l['qty_requested']));
        $pdo->prepare('UPDATE request_items SET qty_approved=? WHERE id=?')->execute([$q,$l['id']]);
      }
      $pdo->prepare("UPDATE requests SET status='approved',approver_id=?,decided_at=NOW(),issue_at=?,approver_remarks=? WHERE id=?")
          ->execute([user()['id'],date('Y-m-d H:i:s',strtotime($t)),$rem,$id]);
      $pdo->commit(); flash('Approved. Issuing time recorded.');
    }elseif($a==='reject' && $req['status']==='pending'){
      $pdo->prepare("UPDATE requests SET status='rejected',approver_id=?,decided_at=NOW(),approver_remarks=? WHERE id=?")->execute([user()['id'],$rem,$id]);
      flash('Request rejected.');
    }elseif($a==='retime' && $req['status']==='approved'){
      $t=str_replace('T',' ',$_POST['issue_at']??''); if(!strtotime($t)) throw new Exception('Invalid date/time');
      $pdo->prepare('UPDATE requests SET issue_at=? WHERE id=?')->execute([date('Y-m-d H:i:s',strtotime($t)),$id]); flash('Issuing time updated.');
    }
  }catch(Exception $e){ if($pdo->inTransaction())$pdo->rollBack(); flash('Error: '.$e->getMessage()); }
  header('Location: approvals.php');exit;
}
page_head('Approvals — අනුමත කිරීම්');
$dt=function($v){return $v?date('Y-m-d\TH:i',strtotime($v)):'';};
echo '<h3>Pending</h3>';
$p=db()->query("SELECT r.*,u.full_name,u.division FROM requests r JOIN users u ON u.id=r.user_id WHERE r.status='pending' ORDER BY r.id");
$any=false; foreach($p as $r): $any=true; ?>
<div class="card"><b><?=h($r['req_no'])?></b> · <?=h($r['req_date'])?> · <?=h($r['full_name'])?> (<?=h($r['division'])?>)
<?php if($r['remarks']): ?><br>Remarks: <?=h($r['remarks'])?><?php endif; ?>
<form method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>">
<table><tr><th>Item</th><th>In stock</th><th>Requested</th><th>Approve qty</th></tr>
<?php foreach(request_lines($r['id']) as $l): ?><tr><td><?=h($l['code'].' - '.$l['name'].' ('.$l['unit'].')')?></td><td><?=$l['stock_qty']?></td><td><?=$l['qty_requested']?></td>
<td><input type="number" min="0" max="<?=$l['qty_requested']?>" name="qa[<?=$l['id']?>]" value="<?=min($l['qty_requested'],$l['stock_qty'])?>" style="width:90px"></td></tr><?php endforeach; ?></table><br>
<div class="inline"><div><label>Goods issuing date &amp; time</label><input type="datetime-local" name="issue_at"></div>
<div><label>Remarks</label><input name="remarks" size="30"></div>
<button name="action" value="approve">Approve</button><button name="action" value="reject" class="red" onclick="return confirm('Reject this request?')">Reject</button></div></form></div>
<?php endforeach; if(!$any) echo '<div class="card">No pending requests.</div>';

echo '<h3>Approved — sent to Issuer</h3>';
$p=db()->query("SELECT r.*,u.full_name,u.division FROM requests r JOIN users u ON u.id=r.user_id WHERE r.status='approved' ORDER BY r.issue_at");
$any=false; foreach($p as $r): $any=true; ?>
<div class="card"><b><?=h($r['req_no'])?></b> · <?=h($r['full_name'])?> (<?=h($r['division'])?>)
<table><tr><th>Item</th><th>Approved qty</th><th>In stock</th></tr>
<?php foreach(request_lines($r['id']) as $l): ?><tr><td><?=h($l['code'].' - '.$l['name'])?></td><td><?=$l['qty_approved']?> <?=h($l['unit'])?></td><td><?=$l['stock_qty']?></td></tr><?php endforeach; ?></table><br>
<form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>">
<div><label>Issuing time</label><input type="datetime-local" name="issue_at" value="<?=$dt($r['issue_at'])?>"></div>
<button name="action" value="retime" class="gray">Update time</button></form></div>
<?php endforeach; if(!$any) echo '<div class="card">Nothing awaiting issue.</div>';
page_foot();
