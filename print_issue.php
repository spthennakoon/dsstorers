<?php
require 'config.php'; require_role(['issuer','admin']);
$s=db()->prepare("SELECT r.*,u.full_name,u.division,a.full_name approver,i.full_name issuer FROM requests r JOIN users u ON u.id=r.user_id
  LEFT JOIN users a ON a.id=r.approver_id LEFT JOIN users i ON i.id=r.issuer_id WHERE r.id=? AND r.status='issued'");
$s->execute([(int)($_GET['id']??0)]); $r=$s->fetch();
if(!$r) exit('Issued request not found (print is available only after goods are issued).');
?><!DOCTYPE html><html lang="si"><head><meta charset="utf-8"><title>Issue Note <?=h($r['req_no'])?></title>
<style>
body{font-family:"Iskoola Pota","Noto Sans Sinhala",Arial,sans-serif;margin:0;padding:25mm 18mm;color:#000}
h1,h2{text-align:center;margin:2px 0}h2{font-size:15px;font-weight:normal}
.meta{display:grid;grid-template-columns:1fr 1fr;gap:4px 20px;margin:18px 0;font-size:14px}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{border:1px solid #000;padding:6px 8px;text-align:left}
.sign{display:flex;justify-content:space-between;margin-top:90px;font-size:14px}
.sign div{width:42%}.sign .line{border-top:1px solid #000;margin-top:48px;padding-top:4px}
.np{text-align:center;margin-bottom:14px}@media print{.np{display:none}}
</style></head><body>
<div class="np"><button onclick="window.print()">Print</button></div>
<h1>ගල්ගමුව ප්‍රාදේශීය ලේකම් කාර්යාලය</h1>
<h2>Galgamuwa Divisional Secretariat — Goods Issue Note / භාණ්ඩ නිකුත් කිරීමේ පත්‍රිකාව</h2>
<div class="meta">
<div><b>Request No:</b> <?=h($r['req_no'])?></div><div><b>Request date:</b> <?=h($r['req_date'])?></div>
<div><b>Division:</b> <?=h($r['division'])?></div><div><b>Requested by:</b> <?=h($r['full_name'])?></div>
<div><b>Approved by:</b> <?=h($r['approver'])?></div><div><b>Issued by:</b> <?=h($r['issuer'])?></div>
<div><b>Planned issue time:</b> <?=h($r['issue_at'])?></div><div><b>Issued at:</b> <?=h($r['issued_at'])?></div>
</div>
<table><tr><th>#</th><th>Code</th><th>Item</th><th>Unit</th><th>Requested</th><th>Issued</th></tr>
<?php $n=0; foreach(request_lines($r['id']) as $l): if((int)$l['qty_approved']<=0) continue; ?>
<tr><td><?=++$n?></td><td><?=h($l['code'])?></td><td><?=h($l['name'])?></td><td><?=h($l['unit'])?></td><td><?=$l['qty_requested']?></td><td><?=$l['qty_approved']?></td></tr><?php endforeach; ?></table>
<div class="sign"><div><div class="line">Accountant / ගණකාධිකාරී</div></div><div><div class="line">Date / දිනය</div></div></div>
</body></html>
