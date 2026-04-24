-- ============================================================
-- SecureStart Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10+
-- ============================================================

CREATE DATABASE IF NOT EXISTS securestart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE securestart;

-- -------------------------------------------------------
-- Table: users
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(50)  NOT NULL UNIQUE,
  `email`         VARCHAR(150) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(100) DEFAULT NULL,
  `bio`           TEXT         DEFAULT NULL,
  `avatar_color`  VARCHAR(7)   DEFAULT '#6366f1',
  `is_verified`   TINYINT(1)   NOT NULL DEFAULT 0,
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `role`          ENUM('user','admin') NOT NULL DEFAULT 'user',
  `remember_token` VARCHAR(64) DEFAULT NULL,
  `remember_expires` DATETIME  DEFAULT NULL,
  `last_login`    DATETIME     DEFAULT NULL,
  `last_login_ip` VARCHAR(45)  DEFAULT NULL,
  `login_count`   INT UNSIGNED DEFAULT 0,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email`),
  INDEX `idx_remember_token` (`remember_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: otp_codes
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT UNSIGNED NOT NULL,
  `otp_code`    VARCHAR(6)   NOT NULL,
  `purpose`     ENUM('verify_account','forgot_password') NOT NULL DEFAULT 'verify_account',
  `attempts`    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `is_used`     TINYINT(1)   NOT NULL DEFAULT 0,
  `expires_at`  DATETIME     NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_user_purpose` (`user_id`, `purpose`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: login_attempts
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `identifier`   VARCHAR(150) NOT NULL COMMENT 'Username or email used',
  `ip_address`   VARCHAR(45)  NOT NULL,
  `attempted_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `success`      TINYINT(1)   NOT NULL DEFAULT 0,
  INDEX `idx_ip_time` (`ip_address`, `attempted_at`),
  INDEX `idx_identifier` (`identifier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: password_resets
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT UNSIGNED NOT NULL,
  `token`      VARCHAR(64)  NOT NULL UNIQUE,
  `is_used`    TINYINT(1)   NOT NULL DEFAULT 0,
  `expires_at` DATETIME     NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Table: sessions (optional persistent sessions)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`      INT UNSIGNED NOT NULL,
  `session_token` VARCHAR(128) NOT NULL UNIQUE,
  `ip_address`   VARCHAR(45)  DEFAULT NULL,
  `user_agent`   VARCHAR(255) DEFAULT NULL,
  `expires_at`   DATETIME     NOT NULL,
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- Demo admin user (password: Admin@1234)
-- -------------------------------------------------------
INSERT INTO `users` (`username`, `email`, `password_hash`, `full_name`, `is_verified`, `role`, `avatar_color`)
VALUES (
  'admin',
  'admin@securestart.local',
  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: Admin@1234 (change this!)
  'System Admin',
  1,
  'admin',
  '#7c3aed'
);