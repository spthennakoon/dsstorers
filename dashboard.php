<?php
require 'config.php'; require 'layout.php'; require_role();
$u=user(); $r=$u['role'];
page_head('Dashboard — '.$u['name']);
$cnt=function($sql,$p=[]){$s=db()->prepare($sql);$s->execute($p);return $s->fetchColumn();};
echo '<div class="grid">';
if($r==='user'){
  $o=request_window_open();
  echo '<div class="card"><div>Request window</div><div class="stat">'.($o?'OPEN':'CLOSED').'</div><small>Each month: day '.h(setting('req_start_day')).' – '.h(setting('req_end_day')).'</small></div>';
  foreach(['pending','approved','issued','rejected'] as $s)
    echo '<div class="card"><div>'.status_label($s).'</div><div class="stat">'.$cnt('SELECT COUNT(*) FROM requests WHERE user_id=? AND status=?',[$u['id'],$s]).'</div></div>';
}elseif($r==='approver'){
  echo '<div class="card"><div>Pending approvals</div><div class="stat">'.$cnt("SELECT COUNT(*) FROM requests WHERE status='pending'").'</div></div>';
  echo '<div class="card"><div>Approved – awaiting issue</div><div class="stat">'.$cnt("SELECT COUNT(*) FROM requests WHERE status='approved'").'</div></div>';
  echo '<div class="card"><div>Issued (this month)</div><div class="stat">'.$cnt("SELECT COUNT(*) FROM requests WHERE status='issued' AND DATE_FORMAT(issued_at,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')").'</div></div>';
}elseif($r==='issuer'){
  echo '<div class="card"><div>Approved – awaiting issue</div><div class="stat">'.$cnt("SELECT COUNT(*) FROM requests WHERE status='approved'").'</div></div>';
  echo '<div class="card"><div>Issued (this month)</div><div class="stat">'.$cnt("SELECT COUNT(*) FROM requests WHERE status='issued' AND DATE_FORMAT(issued_at,'%Y-%m')=DATE_FORMAT(NOW(),'%Y-%m')").'</div></div>';
}else{
  echo '<div class="card"><div>Users</div><div class="stat">'.$cnt('SELECT COUNT(*) FROM users').'</div></div>';
  echo '<div class="card"><div>Items</div><div class="stat">'.$cnt('SELECT COUNT(*) FROM items').'</div></div>';
  echo '<div class="card"><div>Total requests</div><div class="stat">'.$cnt('SELECT COUNT(*) FROM requests').'</div></div>';
}
echo '</div>'; page_foot();
