<?php
// Copy to config.php OUTSIDE public web root in a real deployment.
// For XAMPP classroom use, keep config.php local and NEVER commit it.
return [
  'db' => ['host'=>'127.0.0.1','name'=>'campusmarket','user'=>'root','pass'=>''],
  'app' => ['name'=>'CampusMarket','base_url'=>'http://localhost/CampusMarket','timezone'=>'Asia/Manila'],
  'mail' => ['host'=>'smtp.gmail.com','port'=>587,'username'=>'your-email@gmail.com','password'=>'FAKE_APP_PASSWORD','from'=>'your-email@gmail.com','from_name'=>'CampusMarket'],
  'encryption_key' => 'REPLACE_WITH_32_BYTE_RANDOM_SECRET_KEY',
  'captcha' => ['mode'=>'session_text'] // Replace with approved server-verified CAPTCHA for final demo.
];
