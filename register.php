<?php
require 'includes/bootstrap.php'; csrf_check();
$errors=[]; $old=$_POST;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!empty($_POST['website'])) { http_response_code(400); exit; } // honeypot
 $required=['id_number','first_name','family_name','birthdate','purok_street','barangay','municipality','province','country','zip_code','email','username','password','password2','program_course','year_level','marketplace_role','mobile','answer1','answer2','answer3'];
 foreach($required as $f) if(trim($_POST[$f]??'')==='') $errors[$f]='This field is required.';
 if(!preg_match('/^\d{4}-\d{4}$/',$_POST['id_number']??'')) $errors['id_number']='ID Number must follow the format xxxx-xxxx.';
 $nameRule='/^[A-Z][a-z]+(?: [A-Z][a-z]+)*$/u';
 foreach(['first_name','family_name'] as $f) if(!preg_match($nameRule,$_POST[$f]??'')) $errors[$f]='Use Title Case letters only; no double spaces.';
 if(($_POST['middle_name']??'')!=='' && !preg_match($nameRule,$_POST['middle_name'])) $errors['middle_name']='Use Title Case letters only; no double spaces.';
 $dob=$_POST['birthdate']??''; $age=$dob? (new DateTime($dob))->diff(new DateTime('today'))->y:0;
 if(!$dob || $dob>date('Y-m-d')) $errors['birthdate']='Birthdate cannot be in the future.';
 elseif($age<18) $errors['birthdate']='You must be at least 18 years old to register.';
 if(!preg_match('/^\d{4}$/',$_POST['zip_code']??'')) $errors['zip_code']='ZIP Code must be exactly 4 digits.';
 if(!filter_var($_POST['email']??'',FILTER_VALIDATE_EMAIL) || strlen($_POST['email']??'')>100 || preg_match('/\s/',$_POST['email']??'')) $errors['email']='Please enter a valid email address.';
 if(!preg_match('/^[A-Za-z][A-Za-z0-9]{5,19}$/',$_POST['username']??'')) $errors['username']='Username must start with a letter and contain 6–20 letters and numbers only.';
 if(!valid_password_strength($_POST['password']??'')) $errors['password']='Password must be strong: 12+ characters and at least 3 character groups.';
 if(($_POST['password']??'')!==($_POST['password2']??'')) $errors['password2']='Passwords do not match.';
 if(!in_array($_POST['program_course']??'',['BSIT','BS Entrepreneurship','Other'],true)) $errors['program_course']='Please select a valid Program / Course.';
 if(!in_array($_POST['year_level']??'',['1st Year','2nd Year','3rd Year','4th Year','5th Year'],true)) $errors['year_level']='Please select a valid Year Level.';
 if(!in_array($_POST['marketplace_role']??'',['Buyer','Seller','Both'],true)) $errors['marketplace_role']='Please select Buyer, Seller, or Both.';
 if(!preg_match('/^09\d{9}$/',$_POST['mobile']??'')) $errors['mobile']='Mobile Number must be 11 digits and start with 09.';
 foreach(['answer1','answer2','answer3'] as $f) if(!preg_match('/^[A-Za-z ]{2,50}$/',$_POST[$f]??'')) $errors[$f]='Security answers must be 2–50 letters and spaces only.';
 if(empty($_POST['consent'])) $errors['consent']='You must agree to the Privacy Notice to register.';
 if(!$errors){
  try{
   $email=strtolower(trim($_POST['email'])); $username=trim($_POST['username']);
   $q=$pdo->prepare("SELECT id_number FROM users WHERE id_number=? OR email=? OR username=?"); $q->execute([$_POST['id_number'],$email,$username]);
   if($q->fetch()) $errors['duplicate']='This ID Number, email, or username is already registered.';
   else{
    [$mobileEnc,$mobileIv]=encrypt_mobile($_POST['mobile']);
    $pdo->beginTransaction();
    $s=$pdo->prepare("INSERT INTO users(id_number,first_name,middle_name,family_name,name_extension,birthdate,purok_street,barangay,municipality,province,country,zip_code,email,username,password_hash,program_course,year_level,marketplace_role,mobile_encrypted,mobile_iv,privacy_consent_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())");
    $s->execute([$_POST['id_number'],$_POST['first_name'],$_POST['middle_name']?:null,$_POST['family_name'],$_POST['name_extension']?:null,$dob,$_POST['purok_street'],$_POST['barangay'],$_POST['municipality'],$_POST['province'],$_POST['country'],$_POST['zip_code'],$email,$username,password_hash($_POST['password'],PASSWORD_DEFAULT),$_POST['program_course'],$_POST['year_level'],$_POST['marketplace_role'],$mobileEnc,$mobileIv]);
    $uid=(int)$pdo->lastInsertId();
    $questions=['What was the name of your first pet?','Who was your favorite teacher in high school?','What was the name of your elementary school?'];
    $a=$pdo->prepare("INSERT INTO answers(user_id,question_1,answer_1_hash,question_2,answer_2_hash,question_3,answer_3_hash) VALUES(?,?,?,?,?,?,?)");
    $a->execute([$uid,$questions[0],password_hash(strtolower(trim($_POST['answer1'])),PASSWORD_DEFAULT),$questions[1],password_hash(strtolower(trim($_POST['answer2'])),PASSWORD_DEFAULT),$questions[2],password_hash(strtolower(trim($_POST['answer3'])),PASSWORD_DEFAULT)]);
    $pdo->commit(); log_event('REGISTERED',$username,$uid);
    issue_otp($uid,'register',$email); $_SESSION['pending_uid']=$uid; $_SESSION['pending_purpose']='register'; redirect('verify_otp.php');
   }
  }catch(Throwable $e){ if($pdo->inTransaction())$pdo->rollBack(); error_log((string)$e); $errors['general']='Registration could not be completed. Please try again.'; }
 }
}
require 'includes/header.php';
?>
<div class="form-wrap"><h1>Create your student account</h1><p>Fields marked * are required.</p>
<?php if(isset($errors['general'])) echo '<p class="error">'.e($errors['general']).'</p>'; if(isset($errors['duplicate'])) echo '<p class="error">'.e($errors['duplicate']).'</p>'; ?>
<form method="post" novalidate><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input class="trap" name="website" tabindex="-1" autocomplete="off">
<?php
$fields=[
['id_number','ID Number*','text','xxxx-xxxx'],['first_name','First Name*','text',''],['middle_name','Middle Name (optional)','text',''],['family_name','Family Name*','text',''],['name_extension','Name Extension (optional)','text','Jr., Sr. or I, II, III'],['birthdate','Birthdate*','date',''],
['purok_street','Purok / Street*','text',''],['barangay','Barangay*','text',''],['municipality','Municipality / City*','text',''],['province','Province*','text',''],['country','Country*','text','Philippines'],['zip_code','ZIP Code*','text','4 digits'],['email','Email*','email',''],['username','Username*','text','6–20 characters'],['password','Password*','password',''],['password2','Re-enter Password*','password',''],['mobile','Mobile Number*','text','09XXXXXXXXX'],['answer1','Security Answer 1*','text',''],['answer2','Security Answer 2*','text',''],['answer3','Security Answer 3*','text','']
];
foreach($fields as [$n,$label,$type,$ph]) { echo '<label>'.e($label).'</label><input name="'.e($n).'" type="'.e($type).'" placeholder="'.e($ph).'" value="'.($type==='password'?'':e($old[$n]??'')).'">'; if(isset($errors[$n])) echo '<small class="error">'.e($errors[$n]).'</small>'; }
?>
<label>Program / Course*</label><select name="program_course"><option value="">Select</option><option>BSIT</option><option>BS Entrepreneurship</option><option>Other</option></select><?php if(isset($errors['program_course'])) echo '<small class="error">'.e($errors['program_course']).'</small>';?>
<label>Year Level*</label><select name="year_level"><option value="">Select</option><?php foreach(['1st Year','2nd Year','3rd Year','4th Year','5th Year'] as $v) echo '<option>'.e($v).'</option>';?></select>
<label>Marketplace Role*</label><select name="marketplace_role"><option value="">Select</option><option>Buyer</option><option>Seller</option><option>Both</option></select>
<label class="check"><input type="checkbox" name="consent"> I have read the <a href="privacy.php" target="_blank">Privacy Notice</a> and agree to the collection and processing of my personal data under RA 10173.</label><?php if(isset($errors['consent'])) echo '<small class="error">'.e($errors['consent']).'</small>';?>
<button class="btn">Register</button></form></div>
<?php require 'includes/footer.php'; ?>
