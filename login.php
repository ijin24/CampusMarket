<?php
require 'includes/bootstrap.php'; csrf_check(); $msg=''; $forgot=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 $username=trim($_POST['username']??''); $ip=ip_addr();
 $b=$pdo->prepare("SELECT blocked_until FROM ip_blocks WHERE ip_address=? AND blocked_until>NOW()");$b->execute([$ip]);
 if($b->fetch()) $msg='Invalid username or password.';
 else {
  $s=$pdo->prepare("SELECT * FROM users WHERE username=? LIMIT 1");$s->execute([$username]);$u=$s->fetch();
  $ok=$u && $u['is_verified'] && (!$u['locked_until'] || strtotime($u['locked_until'])<=time()) && password_verify($_POST['password']??'',$u['password_hash']);
  if($ok && !empty($_POST['captcha']) && hash_equals($_SESSION['captcha']??'',strtoupper(trim($_POST['captcha'])))){
   issue_otp((int)$u['id'],'login',$u['email']); $_SESSION['pending_uid']=(int)$u['id']; $_SESSION['pending_purpose']='login'; redirect('verify_otp.php');
  } else {
   if(empty($_POST['captcha']) || !hash_equals($_SESSION['captcha']??'',strtoupper(trim($_POST['captcha'])))) log_event('CAPTCHA_FAILED',$username,$u?(int)$u['id']:null);
   if($u){
    $n=(int)$u['failed_attempts']+1; $tier=0; $seconds=0;
    if($n>=9){$tier=3;$seconds=60;} elseif($n>=6){$tier=2;$seconds=30;} elseif($n>=3){$tier=1;$seconds=15;}
    $until=$seconds?date('Y-m-d H:i:s',time()+$seconds):null;
    $pdo->prepare("UPDATE users SET failed_attempts=?,locked_until=? WHERE id=?")->execute([$n,$until,$u['id']]);
    if($tier && $tier>(int)$u['last_alert_tier']){
     $pdo->prepare("UPDATE users SET last_alert_tier=? WHERE id=?")->execute([$tier,$u['id']]);
     log_event('LOCKOUT_TIER_'.$tier,$username,(int)$u['id']);
     $body="Failed attempts: {$n}\nDate/time: ".date('Y-m-d h:i:s A')." PHT\nIP: {$ip}\nBrowser/device: ".ua()."\nIf this was not you, reset your password now: ".$CFG['app']['base_url']."/forgot_password.php";
     if(send_mail($u['email'],'Failed sign-in attempts on your account',$body)) log_event('ALERT_EMAIL_SENT',$username,(int)$u['id']);
    }
   }
   log_event('LOGIN_FAILED',$username,$u?(int)$u['id']:null);
   $msg='Invalid username or password.';
  }
 }
}
$_SESSION['captcha']=(string)random_int(1000,9999);
require 'includes/header.php'; ?>
<div class="form-wrap"><h1>Log in</h1><?php if($msg) echo '<p class="error">'.e($msg).'</p>'; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Username*</label><input name="username" required><label>Password*</label><input type="password" name="password" id="pw" required><label class="check"><input type="checkbox" onclick="document.getElementById('pw').type=this.checked?'text':'password'"> Show Password</label><label>Security check: enter <?=e($_SESSION['captcha'])?>*</label><input name="captcha" required><button class="btn">Log-in</button></form><p><a href="forgot_password.php">Forgot Password? Reset Here</a></p><p><a href="register.php">Please register here</a></p></div>
<?php require 'includes/footer.php'; ?>
