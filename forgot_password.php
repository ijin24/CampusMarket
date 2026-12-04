<?php
require 'includes/bootstrap.php'; csrf_check(); $msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $username=trim($_POST['username']??''); $s=$pdo->prepare("SELECT * FROM users WHERE username=? AND is_verified=1");$s->execute([$username]);$u=$s->fetch();
 if($u){
  $a=$pdo->prepare("SELECT * FROM answers WHERE user_id=?");$a->execute([$u['id']]);$ans=$a->fetch();
  $idx=(int)($_POST['question']??1); $qfield='question_'.$idx; $hfield='answer_'.$idx.'_hash';
  if($ans && in_array($idx,[1,2,3],true) && password_verify(strtolower(trim($_POST['answer']??'')),$ans[$hfield])){
   issue_otp((int)$u['id'],'reset',$u['email']); $_SESSION['pending_uid']=(int)$u['id']; $_SESSION['pending_purpose']='reset'; log_event('RESET_REQUESTED',$username,(int)$u['id']); redirect('verify_otp.php');
  }
 }
 $msg='If the account details are valid, recovery instructions will be sent.';
}
require 'includes/header.php'; ?>
<div class="form-wrap"><h1>Forgot Password</h1><?php if($msg) echo '<p class="notice">'.e($msg).'</p>'; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Username*</label><input name="username" required><label>Security question*</label><select name="question"><option value="1">What was the name of your first pet?</option><option value="2">Who was your favorite teacher in high school?</option><option value="3">What was the name of your elementary school?</option></select><label>Your Answer*</label><input name="answer" required><button class="btn">Continue</button></form></div>
<?php require 'includes/footer.php'; ?>
