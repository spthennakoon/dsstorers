<?php
require 'config.php'; require 'layout.php'; require_role(['issuer']);
if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check(); $id=(int)($_POST['id']??0); $pdo=db();
  try{
    $r=$pdo->prepare('SELECT * FROM requests WHERE id=?'); $r->execute([$id]); $req=$r->fetch();
    if(!$req || $req['status']!=='approved') throw new Exception('Request is not awaiting issue');
    $pdo->beginTransaction();
    foreach(request_lines($id) as $l){
      $q=(int)$l['qty_approved']; if($q<=0)continue;
      $u=$pdo->prepare('UPDATE items SET stock_qty=stock_qty-? WHERE id=? AND stock_qty>=?'); $u->execute([$q,$l['item_id'],$q]);
      if(!$u->rowCount()) throw new Exception('Insufficient stock for '.$l['name']);
    }
    $pdo->prepare("UPDATE requests SET status='issued',issued_at=NOW(),issuer_id=? WHERE id=?")->execute([user()['id'],$id]);
    $pdo->commit(); flash('Goods issued and stock updated. You can now print the issue note.');
  }catch(Exception $e){ if($pdo->inTransaction())$pdo->rollBack(); flash('Error: '.$e->getMessage()); }
  header('Location: issue.php');exit;
}
page_head('Issue Goods — භාණ්ඩ නිකුත් කිරීම');
echo '<h3>Approved — ready to issue</h3>';
$p=db()->query("SELECT r.*,u.full_name,u.division,a.full_name approver FROM requests r JOIN users u ON u.id=r.user_id LEFT JOIN users a ON a.id=r.approver_id WHERE r.status='approved' ORDER BY r.issue_at,r.id");
$any=false; foreach($p as $r): $any=true; ?>
<div class="card"><b><?=h($r['req_no'])?></b> · <?=h($r['full_name'])?> · <b>Division:</b> <?=h($r['division'])?><br>
Approved by <?=h($r['approver'])?> · <b>Planned issue time:</b> <?=h($r['issue_at'])?>
<?php if($r['approver_remarks']): ?><br>Remarks: <?=h($r['approver_remarks'])?><?php endif; ?>
<table><tr><th>Item</th><th>Approved qty</th><th>In stock</th></tr>
<?php foreach(request_lines($r['id']) as $l): if((int)$l['qty_approved']<=0) continue; ?>
<tr><td><?=h($l['code'].' - '.$l['name'])?></td><td><?=$l['qty_approved']?> <?=h($l['unit'])?></td><td><?=$l['stock_qty']?></td></tr><?php endforeach; ?></table><br>
<form method="post"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>">
<button onclick="return confirm('Mark as issued and deduct stock?')">Mark as Issued</button></form></div>
<?php endforeach; if(!$any) echo '<div class="card">No approved requests waiting.</div>';

echo '<h3>Recently issued</h3><div class="card"><table><tr><th>Req No</th><th>Division</th><th>Requested by</th><th>Issued at</th><th></th></tr>';
foreach(db()->query("SELECT r.*,u.full_name,u.division FROM requests r JOIN users u ON u.id=r.user_id WHERE r.status='issued' ORDER BY r.issued_at DESC LIMIT 30") as $r)
  echo '<tr><td>'.h($r['req_no']).'</td><td>'.h($r['division']).'</td><td>'.h($r['full_name']).'</td><td>'.h($r['issued_at']).'</td><td><a class="btn" target="_blank" href="print_issue.php?id='.$r['id'].'">Print</a></td></tr>';
echo '</table></div>'; page_foot();
