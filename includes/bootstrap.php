<?php
declare(strict_types=1);
$cfgFile = __DIR__ . '/../config.php';
if (!file_exists($cfgFile)) { http_response_code(500); exit('Setup required: copy config.sample.php to config.php.'); }
$CFG = require $cfgFile;
date_default_timezone_set($CFG['app']['timezone'] ?? 'Asia/Manila');
ini_set('display_errors','0');
ini_set('log_errors','1');
ini_set('error_log', __DIR__.'/../private-error.log');
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
try {
 $dsn = "mysql:host={$CFG['db']['host']};dbname={$CFG['db']['name']};charset=utf8mb4";
 $pdo = new PDO($dsn,$CFG['db']['user'],$CFG['db']['pass'],[
  PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES=>false
 ]);
} catch(Throwable $e) { error_log((string)$e); http_response_code(500); exit('Service temporarily unavailable.'); }
function e($v): string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function csrf_token(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void { if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){ log_event('CSRF_REJECTED',null,null,'Invalid or missing token'); http_response_code(403); exit('Your request could not be verified. Please refresh the page and try again.'); } }
function ip_addr(): string { return substr($_SERVER['REMOTE_ADDR']??'unknown',0,45); }
function ua(): string { return substr($_SERVER['HTTP_USER_AGENT']??'unknown',0,255); }
function log_event(string $type, ?string $typed=null, ?int $uid=null, string $details=''): void {
 global $pdo;
 $s=$pdo->prepare("INSERT INTO activity_log(event_type,username_typed,user_id,ip_address,user_agent,details) VALUES(?,?,?,?,?,?)");
 $s->execute([$type,$typed,$uid,ip_addr(),ua(),$details]);
}
function require_login(): void {
 if(empty($_SESSION['user_id'])) { header('Location: /CampusMarket/login.php'); exit; }
 $idle=15*60;
 if(time()-(int)($_SESSION['last_activity']??time())>$idle) { session_unset(); session_destroy(); header('Location: /CampusMarket/login.php?expired=1'); exit; }
 $_SESSION['last_activity']=time();
}
function require_admin(): void {
 require_login(); global $pdo;
 $s=$pdo->prepare("SELECT role FROM users WHERE id=?"); $s->execute([$_SESSION['user_id']]); 
 if($s->fetchColumn()!=='admin'){ log_event('ADMIN_ACCESS_DENIED',null,(int)$_SESSION['user_id']); http_response_code(403); exit('Access denied'); }
}
function redirect(string $path): never { header("Location: $path"); exit; }
function send_mail(string $to,string $subject,string $body): bool {
 global $CFG;
 if(file_exists(__DIR__.'/../vendor/autoload.php')) require_once __DIR__.'/../vendor/autoload.php';
 if(!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) { error_log('PHPMailer missing; run composer install.'); return false; }
 try {
  $m=new PHPMailer\PHPMailer\PHPMailer(true); $m->isSMTP(); $m->Host=$CFG['mail']['host']; $m->SMTPAuth=true;
  $m->Username=$CFG['mail']['username']; $m->Password=$CFG['mail']['password']; $m->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
  $m->Port=(int)$CFG['mail']['port']; $m->setFrom($CFG['mail']['from'],$CFG['mail']['from_name']); $m->addAddress($to);
  $m->Subject=$subject; $m->Body=$body; $m->send(); return true;
 } catch(Throwable $e) { error_log((string)$e); return false; }
}
function issue_otp(int $uid,string $purpose,string $email): bool {
 global $pdo;
 $pdo->prepare("UPDATE otps SET consumed_at=NOW() WHERE user_id=? AND purpose=? AND consumed_at IS NULL")->execute([$uid,$purpose]);
 $code=(string)random_int(100000,999999); $hash=password_hash($code,PASSWORD_DEFAULT);
 $pdo->prepare("INSERT INTO otps(user_id,purpose,otp_hash,expires_at,last_sent_at) VALUES(?,?,?,?,NOW())")
     ->execute([$uid,$purpose,$hash,date('Y-m-d H:i:s',time()+300)]);
 $expires=date('h:i A',time()+300);
 $ok=send_mail($email,"{$GLOBALS['CFG']['app']['name']} – verification code","Your {$purpose} code is: {$code}\nIt expires at {$expires} Philippine time.\nIf you did not request this code, ignore this email and consider changing your password.");
 log_event('OTP_SENT',null,$uid,$purpose);
 // Development fallback is intentionally not displayed in the browser.
 if(!$ok) error_log("OTP mail failed for user {$uid}; configure SMTP before demo.");
 return $ok;
}
function encrypt_mobile(string $plain): array {
 global $CFG;
 $key=hash('sha256',$CFG['encryption_key'],true); $iv=random_bytes(16);
 $cipher=openssl_encrypt($plain,'aes-256-cbc',$key,OPENSSL_RAW_DATA,$iv);
 return [base64_encode($cipher),bin2hex($iv)];
}
function valid_password_strength(string $p): bool {
 if(strlen($p)<8 || strlen($p)>64) return false;
 $groups=0; foreach(['/[a-z]/','/[A-Z]/','/[0-9]/','/[^A-Za-z0-9]/'] as $r) if(preg_match($r,$p)) $groups++;
 return strlen($p)>=12 && $groups>=3;
}
