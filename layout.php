<?php
function page_head($title){
  $u=user();
  $nav=[];
  if($u){
    $nav[]=['dashboard.php','Dashboard'];
    if($u['role']==='admin'){ $nav[]=['admin_users.php','Users'];$nav[]=['admin_items.php','Items / Stock'];$nav[]=['admin_settings.php','Settings']; }
    if($u['role']==='user'){ $nav[]=['request_new.php','New Request'];$nav[]=['my_requests.php','My Requests']; }
    if($u['role']==='approver'){ $nav[]=['approvals.php','Approvals'];}
    if($u['role']==='issuer'){ $nav[]=['issue.php','Issue Goods'];$nav[]=['division_report.php','Division Report'];}
    $nav[]=['reports.php','Reports'];
  } ?>
<!DOCTYPE html><html lang="si"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?> | DS Store</title><link rel="stylesheet" href="style.css"></head><body>
<header><div class="brand">ගල්ගමුව ප්‍රාදේශීය ලේකම් කාර්යාලය <small>Store Request &amp; Issue System</small></div>
<?php if($u): ?><nav><?php foreach($nav as $n): ?><a href="<?=$n[0]?>"><?=$n[1]?></a><?php endforeach; ?>
<a href="logout.php" class="out">Logout (<?=h($u['username'])?> · <?=h($u['role'])?>)</a></nav><?php endif; ?></header>
<main><h2><?=h($title)?></h2>
<?php if($m=flash()): ?><div class="flash"><?=h($m)?></div><?php endif; }
function page_foot(){ echo '</main></body></html>'; }
