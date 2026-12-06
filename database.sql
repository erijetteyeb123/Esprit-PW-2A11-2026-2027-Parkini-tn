CREATE DATABASE IF NOT EXISTS parkini_tn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkini_tn;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL,
  nom VARCHAR(50) NULL,
  prenom VARCHAR(50) NULL,
  tel VARCHAR(20) NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_username (username),
  INDEX idx_users_email (email)
) ENGINE=InnoDB;

-- Compte admin de test (mot de passe : Admin@1234)
INSERT INTO users (username, email, nom, prenom, tel, password, role) VALUES
('admin', 'admin@parkini.tn', 'Admin', 'Parkini', '20000000', '$2y$10$tFYVYIKGyZ5nld9KINSc.OOHsLHDm.MW32SZ9ormx7xk/OA0qY5uC', 'admin');

-- Réinitialisation du mot de passe (lien envoyé par email, valable 1h, usage unique)
CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
