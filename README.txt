CAMPUSMARKET – IT 107 STARTER PROJECT
======================================

REQUIREMENTS
- XAMPP with PHP 8.1+ and MySQL/MariaDB
- Composer (for PHPMailer)
- Apache and MySQL enabled in XAMPP

INSTALLATION
1. Extract this folder to C:\xampp\htdocs\CampusMarket
2. Open phpMyAdmin: http://localhost/phpmyadmin
3. Import database/campusmarket.sql
4. Copy config.sample.php to config.php and update database + SMTP settings.
   For Gmail, use a Gmail App Password, NOT your normal Gmail password.
5. Open Command Prompt in C:\xampp\htdocs\CampusMarket and run:
      composer install
6. Open http://localhost/CampusMarket/
7. Register a student account. Verify the email OTP.
8. To create an administrator, use the SQL instructions at the bottom of database/campusmarket.sql.
9. Run monitoring script from command line:
      php scripts/monitor.php

IMPORTANT
- This is a learning starter implementation. Test each flow and complete the instructor's
  live-demo checklist before submission.
- The sample CAPTCHA is a simple server-side session challenge for local development.
  The handout's final choice must be implemented and tested; use Google reCAPTCHA v2
  or a GD image CAPTCHA if your instructor requires that exact option.
- Keep config.php and all real secrets out of GitHub.
- The database app account should be restricted in a real deployment. The SQL dump
  includes append-only log guidance; do not grant UPDATE/DELETE on activity_log.
