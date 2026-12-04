CREATE DATABASE IF NOT EXISTS campusmarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campusmarket;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_number VARCHAR(9) NOT NULL UNIQUE,
 first_name VARCHAR(50) NOT NULL, middle_name VARCHAR(50) NULL, family_name VARCHAR(50) NOT NULL,
 name_extension VARCHAR(10) NULL, birthdate DATE NOT NULL,
 purok_street VARCHAR(50) NOT NULL, barangay VARCHAR(50) NOT NULL,
 municipality VARCHAR(50) NOT NULL, province VARCHAR(50) NOT NULL, country VARCHAR(50) NOT NULL,
 zip_code CHAR(4) NOT NULL, email VARCHAR(100) NOT NULL UNIQUE,
 username VARCHAR(20) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 program_course VARCHAR(100) NOT NULL, year_level VARCHAR(20) NOT NULL,
 marketplace_role ENUM('Buyer','Seller','Both') NOT NULL,
 mobile_encrypted TEXT NOT NULL, mobile_iv VARCHAR(64) NOT NULL,
 role ENUM('user','admin') NOT NULL DEFAULT 'user',
 is_verified TINYINT(1) NOT NULL DEFAULT 0,
 privacy_consent_at DATETIME NOT NULL,
 failed_attempts INT NOT NULL DEFAULT 0, locked_until DATETIME NULL,
 last_alert_tier INT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS answers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 question_1 VARCHAR(255) NOT NULL, answer_1_hash VARCHAR(255) NOT NULL,
 question_2 VARCHAR(255) NOT NULL, answer_2_hash VARCHAR(255) NOT NULL,
 question_3 VARCHAR(255) NOT NULL, answer_3_hash VARCHAR(255) NOT NULL,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS otps (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, purpose ENUM('register','login','reset') NOT NULL,
 otp_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL,
 attempts INT NOT NULL DEFAULT 0, resend_count INT NOT NULL DEFAULT 0,
 last_sent_at DATETIME NOT NULL, consumed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(user_id,purpose,consumed_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 event_type VARCHAR(60) NOT NULL, username_typed VARCHAR(100) NULL,
 user_id BIGINT UNSIGNED NULL, ip_address VARCHAR(45) NOT NULL,
 user_agent VARCHAR(255) NULL, details TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(created_at), INDEX(event_type), INDEX(ip_address), INDEX(username_typed)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS security_flags (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 pattern_name VARCHAR(80) NOT NULL, target VARCHAR(120) NOT NULL,
 severity VARCHAR(20) NOT NULL, details TEXT NOT NULL,
 flag_date DATE NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_flag(pattern_name,target,flag_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, password_hash VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX(user_id,created_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ip_blocks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ip_address VARCHAR(45) NOT NULL UNIQUE,
 blocked_until DATETIME NOT NULL,
 reason VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Create an administrator only after registering a verified account.
-- Then run (replace the username):
-- UPDATE users SET role='admin' WHERE username='YOUR_ADMIN_USERNAME';
