<?php
require 'config.php'; require 'layout.php'; require_role(['user']);
page_head('My Requests — මගේ ඉල්ලීම්');
$s=db()->prepare('SELECT * FROM requests WHERE user_id=? ORDER BY id DESC'); $s->execute([user()['id']]);
foreach($s as $r): ?>
<div class="card"><b><?=h($r['req_no'])?></b> · <?=h($r['req_date'])?> · <span class="badge <?=$r['status']?>"><?=h(status_label($r['status']))?></span>
<?php if($r['issue_at'] && in_array($r['status'],['approved','issued'])): ?><br><b>Goods issuing time / භාණ්ඩ නිකුත් කරන වේලාව:</b> <?=h($r['issue_at'])?><?php endif; ?>
<?php if($r['approver_remarks']): ?><br>Store remarks: <?=h($r['approver_remarks'])?><?php endif; ?>
<table><tr><th>Item</th><th>Unit</th><th>Requested</th><th>Approved</th></tr>
<?php foreach(request_lines($r['id']) as $l): ?><tr><td><?=h($l['code'].' - '.$l['name'])?></td><td><?=h($l['unit'])?></td><td><?=$l['qty_requested']?></td><td><?=$l['qty_approved']??'-'?></td></tr><?php endforeach; ?>
</table></div>
<?php endforeach; page_foot();
