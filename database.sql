CREATE DATABASE IF NOT EXISTS parkini_tn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkini_tn;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Compte admin de test (mot de passe : Admin@1234)
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@parkini.tn', '$2y$10$tFYVYIKGyZ5nld9KINSc.OOHsLHDm.MW32SZ9ormx7xk/OA0qY5uC', 'admin');

-- Module Abonnements. Aucun tarif par défaut n'est inséré : les prix sont
-- définis par l'administrateur selon les consignes commerciales du projet.
CREATE TABLE IF NOT EXISTS formules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  prix DECIMAL(10,2) UNSIGNED NOT NULL,
  duree SMALLINT UNSIGNED NOT NULL,
  statut ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_formules_duree CHECK (duree IN (1, 30, 365)),
  INDEX idx_formules_statut (statut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS abonnements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  formule_id INT NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  statut ENUM('actif','expire','annule') NOT NULL DEFAULT 'actif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_abonnements_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_abonnements_formule FOREIGN KEY (formule_id) REFERENCES formules(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_abonnements_dates CHECK (date_fin >= date_debut),
  INDEX idx_abonnements_user (user_id),
  INDEX idx_abonnements_formule (formule_id),
  INDEX idx_abonnements_statut_dates (statut, date_fin)
) ENGINE=InnoDB;
