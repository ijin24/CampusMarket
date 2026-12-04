<?php
require 'includes/bootstrap.php'; csrf_check();
$uid=(int)($_SESSION['pending_uid']??0); $purpose=$_SESSION['pending_purpose']??'';
if(!$uid || !in_array($purpose,['register','login','reset'],true)) redirect('login.php');
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $s=$pdo->prepare("SELECT * FROM otps WHERE user_id=? AND purpose=? AND consumed_at IS NULL ORDER BY id DESC LIMIT 1"); $s->execute([$uid,$purpose]); $otp=$s->fetch();
 if(!$otp || strtotime($otp['expires_at'])<time() || (int)$otp['attempts']>=3){ $msg='This OTP is no longer valid. Please request a new code.'; }
 else{
  $pdo->prepare("UPDATE otps SET attempts=attempts+1 WHERE id=?")->execute([$otp['id']]);
  if(password_verify($_POST['otp']??'',$otp['otp_hash'])){
   $pdo->prepare("UPDATE otps SET consumed_at=NOW() WHERE id=?")->execute([$otp['id']]);
   if($purpose==='register'){ $pdo->prepare("UPDATE users SET is_verified=1 WHERE id=?")->execute([$uid]); log_event('ACCOUNT_VERIFIED',null,$uid); unset($_SESSION['pending_uid'],$_SESSION['pending_purpose']); $msg='Account verified. You can now log in.'; }
   elseif($purpose==='login'){ session_regenerate_id(true); $_SESSION['user_id']=$uid; $_SESSION['last_activity']=time(); $pdo->prepare("UPDATE users SET failed_attempts=0,locked_until=NULL,last_alert_tier=0 WHERE id=?")->execute([$uid]); log_event('LOGIN_SUCCESS',null,$uid); unset($_SESSION['pending_uid'],$_SESSION['pending_purpose']); $u=$pdo->prepare("SELECT role FROM users WHERE id=?");$u->execute([$uid]); redirect($u->fetchColumn()==='admin'?'admin/dashboard.php':'user/dashboard.php'); }
   else { $_SESSION['reset_authorized_uid']=$uid; $_SESSION['reset_authorized_at']=time(); unset($_SESSION['pending_uid'],$_SESSION['pending_purpose']); redirect('change_password.php'); }
  } else { log_event('OTP_FAILED',null,$uid); $msg='Invalid or expired OTP. Please request a new code.'; }
 }
}
require 'includes/header.php'; ?>
<div class="form-wrap"><h1>Verify OTP</h1><p>Enter the 6-digit code sent to your email.</p><?php if($msg) echo '<p class="notice">'.e($msg).'</p>'; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>6-digit OTP*</label><input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required><button class="btn">Verify</button></form></div>
<?php require 'includes/footer.php'; ?>
