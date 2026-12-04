<?php
require 'includes/bootstrap.php'; csrf_check();
$uid=(int)($_SESSION['reset_authorized_uid']??0);
if(!$uid || time()-(int)($_SESSION['reset_authorized_at']??0)>600) { unset($_SESSION['reset_authorized_uid'],$_SESSION['reset_authorized_at']); redirect('forgot_password.php'); }
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $p=$_POST['password']??''; $p2=$_POST['password2']??'';
 if(!valid_password_strength($p)) $msg='Password must be strong: 12+ characters and at least 3 character groups.';
 elseif($p!==$p2) $msg='Mismatch Password.';
 else {
  $h=$pdo->prepare("SELECT password_hash FROM password_history WHERE user_id=? ORDER BY id DESC LIMIT 3");$h->execute([$uid]);$old=$h->fetchAll();
  $u=$pdo->prepare("SELECT password_hash,email FROM users WHERE id=?");$u->execute([$uid]);$user=$u->fetch(); $reuse=password_verify($p,$user['password_hash']);
  foreach($old as $row) if(password_verify($p,$row['password_hash'])) $reuse=true;
  if($reuse) $msg='You cannot reuse a recent password.';
  else {
   $new=password_hash($p,PASSWORD_DEFAULT);
   $pdo->prepare("INSERT INTO password_history(user_id,password_hash) VALUES(?,?)")->execute([$uid,$user['password_hash']]);
   $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$new,$uid]);
   log_event('PASSWORD_CHANGED',null,$uid); send_mail($user['email'],'Your password was changed',"Your CampusMarket password was changed. If this was not you, contact the administrator.");
   unset($_SESSION['reset_authorized_uid'],$_SESSION['reset_authorized_at']); $msg='Successfully Change Password.';
  }
 }
}
require 'includes/header.php'; ?>
<div class="form-wrap"><h1>Change Password</h1><?php if($msg) echo '<p class="notice">'.e($msg).'</p>'; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Enter Password*</label><input type="password" name="password" required><label>Re-enter Password*</label><input type="password" name="password2" required><button class="btn">Change Password</button></form></div>
<?php require 'includes/footer.php'; ?>
