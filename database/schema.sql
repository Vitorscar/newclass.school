CREATE DATABASE IF NOT EXISTS newclass CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE newclass;

CREATE TABLE institutions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  status ENUM('active','suspended','onboarding') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

-- Uma identidade NEWCLASS por pessoa (mesma senha em várias escolas)
CREATE TABLE identities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ident_idx CHAR(64) NOT NULL UNIQUE,      -- HMAC-SHA256 do identificador; nunca o valor puro
  password_hash VARCHAR(255) NOT NULL,     -- argon2id
  display_name VARCHAR(120) NOT NULL,
  status ENUM('active','blocked') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

-- Vínculo identidade x instituição x perfil = permissões
CREATE TABLE memberships (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identity_id INT UNSIGNED NOT NULL,
  institution_id INT UNSIGNED NOT NULL,
  role ENUM('student','teacher','family','inst','admin') NOT NULL,
  status ENUM('active','revoked') NOT NULL DEFAULT 'active',
  UNIQUE KEY uq_member (identity_id, institution_id),
  FOREIGN KEY (identity_id) REFERENCES identities(id),
  FOREIGN KEY (institution_id) REFERENCES institutions(id)
) ENGINE=InnoDB;

CREATE TABLE activities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  institution_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT,
  points TINYINT UNSIGNED NOT NULL DEFAULT 10,
  due_at DATE NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY k_inst (institution_id, due_at),
  FOREIGN KEY (institution_id) REFERENCES institutions(id)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARBINARY(16) NOT NULL,
  ident_idx CHAR(64) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY k_ip (ip, created_at), KEY k_id (ident_idx, created_at)
) ENGINE=InnoDB;

CREATE TABLE entry_tokens (               -- QR da NEWCLASS ID: curto, assinado, uso único
  jti CHAR(32) PRIMARY KEY,
  identity_id INT UNSIGNED NOT NULL,
  institution_id INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  institution_id INT UNSIGNED NULL,
  identity_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  ip VARBINARY(16) NOT NULL,
  meta JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY k_inst (institution_id, created_at)
) ENGINE=InnoDB;

-- Usuário da aplicação (somente DML, sem DDL):
-- CREATE USER 'newclass_app'@'localhost' IDENTIFIED BY '...';
-- GRANT SELECT,INSERT,UPDATE,DELETE ON newclass.* TO 'newclass_app'@'localhost';
