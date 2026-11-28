<?php
require 'config.php'; require 'layout.php'; require_role();
$from=$_GET['from']??date('Y-m-01'); $to=$_GET['to']??date('Y-m-d'); $st=$_GET['status']??'';
$uid=user()['role']==='user'?user()['id']:null;
$rows=report_rows($from,$to,$st,$uid);
$q=http_build_query(['from'=>$from,'to'=>$to,'status'=>$st]);
page_head('Reports — වාර්තා'); ?>
<div class="card noprint"><form class="inline"><div><label>From</label><input type="date" name="from" value="<?=h($from)?>"></div>
<div><label>To</label><input type="date" name="to" value="<?=h($to)?>"></div>
<div><label>Status</label><select name="status"><option value="">All</option>
<?php foreach(['pending','approved','rejected','issued'] as $s): ?><option value="<?=$s?>" <?=$st===$s?'selected':''?>><?=$s?></option><?php endforeach; ?></select></div>
<button>Filter</button>
<a class="btn gray" href="export.php?format=pdf&<?=$q?>">PDF</a>
<a class="btn gray" href="export.php?format=xlsx&<?=$q?>">Excel</a>
<a class="btn gray" href="export.php?format=csv&<?=$q?>">CSV</a>
<a class="btn gray" href="#" onclick="window.print();return false">Print (Sinhala-safe PDF)</a></form></div>
<div class="card" style="overflow-x:auto"><table><tr><th>Req No</th><th>Date</th><th>Requested by</th><th>Item</th><th>Unit</th><th>Req.</th><th>Appr.</th><th>Status</th><th>Approver</th><th>Issue time</th></tr>
<?php foreach($rows as $r): ?><tr><td><?=h($r['req_no'])?></td><td><?=h($r['req_date'])?></td><td><?=h($r['requester'])?></td><td><?=h($r['item'])?></td><td><?=h($r['unit'])?></td>
<td><?=$r['qty_requested']?></td><td><?=$r['qty_approved']??'-'?></td><td><?=h($r['status'])?></td><td><?=h($r['approver'])?></td><td><?=h($r['issued_at']?:$r['issue_at'])?></td></tr>
<?php endforeach; if(!$rows) echo '<tr><td colspan="10">No records.</td></tr>'; ?></table></div>
<?php page_foot();
