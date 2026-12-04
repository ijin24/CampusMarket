<?php
// CLI only: php scripts/monitor.php
if(PHP_SAPI!=='cli'){http_response_code(404);exit('Page Not Found');}
require __DIR__.'/../includes/bootstrap.php';
$since=date('Y-m-d H:i:s',time()-86400);
$q=$pdo->prepare("SELECT * FROM activity_log WHERE created_at>=? ORDER BY id");$q->execute([$since]);$rows=$q->fetchAll();
$flags=[];
$ip=[];$account=[];$otp=[];
foreach($rows as $r){
 if($r['event_type']==='LOGIN_FAILED'){ $ip[$r['ip_address']][]=$r; $account[$r['username_typed']][$r['ip_address']]=true; }
 if($r['event_type']==='OTP_FAILED') $otp[$r['username_typed']][]=$r;
 if($r['event_type']==='LOGIN_SUCCESS' && (int)date('G',strtotime($r['created_at']))<5) $flags[]=['Off-hours log-in',$r['username_typed']?:$r['ip_address'],'MED','Successful login between midnight and 5 AM PHT'];
}
foreach($ip as $addr=>$events) if(count($events)>=10) $flags[]=['IP over threshold',$addr,'HIGH',count($events).' failures across usernames'];
foreach($account as $name=>$ips) if(count($ips)>=3) $flags[]=['Account targeted',$name,'MED','Failures from '.count($ips).' different IPs'];
foreach($otp as $name=>$events){$times=array_map(fn($r)=>strtotime($r['created_at']),$events);foreach($times as $t){$n=count(array_filter($times,fn($x)=>$x>=$t-600 && $x<=$t));if($n>=5){$flags[]=['OTP guessing',$name,'MED',$n.' wrong OTPs within 10 minutes'];break;}}}
$written=0;
foreach($flags as [$pattern,$target,$severity,$details]){
 $s=$pdo->prepare("INSERT IGNORE INTO security_flags(pattern_name,target,severity,details,flag_date) VALUES(?,?,?,?,CURDATE())");
 $s->execute([$pattern,(string)$target,$severity,$details]); if($s->rowCount())$written++;
}
echo "CampusMarket Monitoring Report - ".date('Y-m-d H:i:s')." PHT\nScanned: ".count($rows)." events (last 24 hours)\nNew flags written: {$written}\n";
