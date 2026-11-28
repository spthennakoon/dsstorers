<?php
require 'config.php'; require 'layout.php'; require_role(['issuer','admin','approver']);
$from=$_GET['from']??date('Y-m-01'); $to=$_GET['to']??date('Y-m-d'); $div=$_GET['division']??'';
$divs=db()->query("SELECT DISTINCT division FROM users WHERE division<>'' ORDER BY division")->fetchAll(PDO::FETCH_COLUMN);
$sql="SELECT u.division,i.code,i.name,i.unit,SUM(ri.qty_approved) qty,COUNT(DISTINCT r.id) reqs
 FROM requests r JOIN users u ON u.id=r.user_id JOIN request_items ri ON ri.request_id=r.id JOIN items i ON i.id=ri.item_id
 WHERE r.status='issued' AND DATE(r.issued_at)>=? AND DATE(r.issued_at)<=?".($div!==''?' AND u.division=?':'')." GROUP BY u.division,i.id ORDER BY u.division,i.name";
$p=[$from,$to]; if($div!=='')$p[]=$div; $s=db()->prepare($sql); $s->execute($p);
$by=[]; foreach($s as $r) $by[$r['division']?:'(No division)'][]=$r;
$q=http_build_query(['from'=>$from,'to'=>$to,'status'=>'issued','division'=>$div]);
page_head('Division-wise Issued Goods — ඒකක අනුව වාර්තාව'); ?>
<div class="card noprint"><form class="inline"><div><label>From (issued)</label><input type="date" name="from" value="<?=h($from)?>"></div>
<div><label>To</label><input type="date" name="to" value="<?=h($to)?>"></div>
<div><label>Division</label><select name="division"><option value="">All divisions</option>
<?php foreach($divs as $d): ?><option <?=$div===$d?'selected':''?>><?=h($d)?></option><?php endforeach; ?></select></div>
<button>Show</button>
<a class="btn gray" href="export.php?format=pdf&<?=$q?>">PDF</a><a class="btn gray" href="export.php?format=xlsx&<?=$q?>">Excel</a>
<a class="btn gray" href="export.php?format=csv&<?=$q?>">CSV</a><a class="btn gray" href="#" onclick="window.print();return false">Print</a></form></div>
<?php foreach($by as $d=>$rows): ?><div class="card"><h3><?=h($d)?></h3>
<table><tr><th>Code</th><th>Item</th><th>Unit</th><th>Total issued qty</th><th>Requests</th></tr>
<?php foreach($rows as $r): ?><tr><td><?=h($r['code'])?></td><td><?=h($r['name'])?></td><td><?=h($r['unit'])?></td><td><?=$r['qty']?></td><td><?=$r['reqs']?></td></tr><?php endforeach; ?></table></div>
<?php endforeach; if(!$by) echo '<div class="card">No issued goods in this period.</div>'; page_foot();
