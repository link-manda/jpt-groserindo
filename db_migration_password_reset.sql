-- Migration: Add email to users and password reset tokens
ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL AFTER username;
ALTER TABLE users ADD UNIQUE KEY uq_users_email (email);
UPDATE users SET email = CONCAT(username, '@jpt-groserindo.local') WHERE email IS NULL;

CREATE TABLE password_resets (
  token_hash CHAR(64) NOT NULL,
  id_user INT NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (token_hash),
  KEY idx_password_resets_user_created (id_user, created_at),
  CONSTRAINT fk_password_resets_user FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
