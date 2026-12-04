<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_admin(); log_event('ADMIN_VIEWED_DASHBOARD',null,(int)$_SESSION['user_id']);
$today=$pdo->query("SELECT event_type,COUNT(*) c FROM activity_log WHERE DATE(created_at)=CURDATE() GROUP BY event_type")->fetchAll(); $counts=[];foreach($today as $r)$counts[$r['event_type']]=$r['c'];
$events=$pdo->query("SELECT * FROM activity_log ORDER BY id DESC LIMIT 50")->fetchAll();
$ips=$pdo->query("SELECT ip_address,COUNT(*) failures FROM activity_log WHERE event_type='LOGIN_FAILED' AND created_at>=NOW()-INTERVAL 24 HOUR GROUP BY ip_address ORDER BY failures DESC LIMIT 5")->fetchAll();
$flags=$pdo->query("SELECT * FROM security_flags ORDER BY id DESC LIMIT 20")->fetchAll();
require __DIR__.'/../includes/header.php'; ?>
<h1>Security Monitoring Dashboard</h1><div class="grid">
<?php foreach(['LOGIN_SUCCESS'=>'Successful log-ins','LOGIN_FAILED'=>'Failed log-ins','OTP_SENT'=>'OTPs sent','OTP_FAILED'=>'Failed OTPs','ALERT_EMAIL_SENT'=>'Alert emails'] as $k=>$label): ?><div class="panel"><small><?=e($label)?></small><h2><?=e($counts[$k]??0)?></h2></div><?php endforeach; ?>
</div><div class="panel"><h2>Top IP addresses – 24 hours</h2><?php foreach($ips as $ip): ?><p><?=e($ip['ip_address'])?> — <?=e($ip['failures'])?> failures</p><?php endforeach; ?></div>
<div class="panel"><h2>Security flags</h2><?php foreach($flags as $f): ?><p><?=e($f['severity'])?> · <?=e($f['pattern_name'])?> · <?=e($f['target'])?> — <?=e($f['details'])?></p><?php endforeach; ?></div>
<div class="panel"><h2>Latest 50 events</h2><div class="table-wrap"><table><tr><th>Time</th><th>Event</th><th>Username</th><th>IP</th><th>Details</th></tr><?php foreach($events as $ev): ?><tr><td><?=e($ev['created_at'])?></td><td><?=e($ev['event_type'])?></td><td><?=e($ev['username_typed'])?></td><td><?=e($ev['ip_address'])?></td><td><?=e($ev['details'])?></td></tr><?php endforeach; ?></table></div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
