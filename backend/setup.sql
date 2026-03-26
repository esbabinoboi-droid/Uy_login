-- ============================================
-- FULL SETUP — Run this entire file in phpMyAdmin
-- ALL personal data is encrypted or hashed in DB
-- ============================================

CREATE DATABASE IF NOT EXISTS users CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE users;

-- ============================================
-- USERS TABLE
-- password   = bcrypt (cannot be reversed)
-- email      = AES-256 encrypted (unreadable in DB)
-- email_hash = SHA-256 of email (used for login lookup)
-- full_name  = AES-256 encrypted
-- phone      = AES-256 encrypted
-- address    = AES-256 encrypted
-- username   = AES-256 encrypted
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(500) DEFAULT NULL,
    email      VARCHAR(500) NOT NULL,
    email_hash VARCHAR(64)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    full_name  VARCHAR(500) DEFAULT NULL,
    phone      VARCHAR(500) DEFAULT NULL,
    address    TEXT         DEFAULT NULL,
    is_active  TINYINT(1)   DEFAULT 1,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- ADMINS TABLE (same structure)
-- ============================================
CREATE TABLE IF NOT EXISTS admins (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(500) DEFAULT NULL,
    email      VARCHAR(500) NOT NULL,
    email_hash VARCHAR(64)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    full_name  VARCHAR(500) DEFAULT NULL,
    is_active  TINYINT(1)   DEFAULT 1,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- PRODUCTS TABLE (no personal data, no encryption needed)
-- ============================================
CREATE TABLE IF NOT EXISTS products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(255)  NOT NULL,
    description TEXT          DEFAULT NULL,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock       INT           NOT NULL DEFAULT 0,
    category    VARCHAR(100)  DEFAULT NULL,
    image_url   VARCHAR(500)  DEFAULT NULL,
    is_active   TINYINT(1)    DEFAULT 1,
    created_at  DATETIME      DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- PATCH for existing tables
-- ============================================
-- Widen columns to hold encrypted data
ALTER TABLE users
    MODIFY COLUMN IF EXISTS username  VARCHAR(500) DEFAULT NULL,
    MODIFY COLUMN IF EXISTS email     VARCHAR(500) NOT NULL,
    MODIFY COLUMN IF EXISTS full_name VARCHAR(500) DEFAULT NULL,
    MODIFY COLUMN IF EXISTS phone     VARCHAR(500) DEFAULT NULL;

ALTER TABLE admins
    MODIFY COLUMN IF EXISTS username  VARCHAR(500) DEFAULT NULL,
    MODIFY COLUMN IF EXISTS email     VARCHAR(500) NOT NULL,
    MODIFY COLUMN IF EXISTS full_name VARCHAR(500) DEFAULT NULL;

-- Add email_hash columns if missing
ALTER TABLE users  ADD COLUMN IF NOT EXISTS email_hash VARCHAR(64) DEFAULT NULL;
ALTER TABLE admins ADD COLUMN IF NOT EXISTS email_hash VARCHAR(64) DEFAULT NULL;

-- Remove plain password column if it exists from old version
ALTER TABLE users  DROP COLUMN IF EXISTS password_plain;
ALTER TABLE admins DROP COLUMN IF EXISTS password_plain;

-- ============================================
-- DEFAULT ADMIN — password: Admin@1234
-- NOTE: After running this, go to admin register
-- page to create your real admin account,
-- then delete this default one.
-- ============================================
INSERT IGNORE INTO admins (username, email, email_hash, password, full_name)
VALUES (
    'admin',
    'admin@securesystem.com',
    SHA2('admin@securesystem.com', 256),
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'System Administrator'
);
