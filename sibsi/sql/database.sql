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
INSERT IGNORE INTO users (username, email, password, role) VALUES
('admin', 'admin@parkini.tn', '$2y$10$tFYVYIKGyZ5nld9KINSc.OOHsLHDm.MW32SZ9ormx7xk/OA0qY5uC', 'admin');

-- Réinitialisation du mot de passe (lien envoyé par email, valable 1h, usage unique)
CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Module « Audit Entretien » : tables entretien + audit
-- Jointure : audit.id_entretien = entretien.id_entretien

CREATE TABLE IF NOT EXISTS entretien (
  id_entretien INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(120) NOT NULL,
  type_entretien ENUM('preventif','correctif','nettoyage','inspection') NOT NULL DEFAULT 'preventif',
  zone VARCHAR(100) NOT NULL,
  description TEXT NULL,
  date_entretien DATE NOT NULL,
  technicien VARCHAR(100) NOT NULL,
  cout DECIMAL(10,2) NOT NULL DEFAULT 0,
  statut ENUM('planifie','en_cours','termine','annule') NOT NULL DEFAULT 'planifie',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit (
  id_audit INT AUTO_INCREMENT PRIMARY KEY,
  id_entretien INT NOT NULL,
  id_user INT NULL,
  date_audit DATE NOT NULL,
  auditeur VARCHAR(100) NOT NULL,
  note TINYINT UNSIGNED NOT NULL,
  conformite ENUM('conforme','a_ameliorer','non_conforme') NOT NULL DEFAULT 'conforme',
  observations TEXT NULL,
  actions_correctives TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_entretien FOREIGN KEY (id_entretien) REFERENCES entretien(id_entretien) ON DELETE CASCADE,
  CONSTRAINT fk_audit_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Données de test
INSERT IGNORE INTO entretien (id_entretien, titre, type_entretien, zone, description, date_entretien, technicien, cout, statut) VALUES
(1, 'Barrier maintenance', 'preventif', 'Parking A - Entrance', 'Lubrication and calibration of the entrance barrier.', '2026-11-10', 'Mohamed Ben Ali', 120.00, 'termine'),
(2, 'Lighting replacement', 'correctif', 'Parking B - Level 1', 'Replacement of 12 faulty LED fixtures.', '2026-11-15', 'Sami Trabelsi', 480.50, 'termine'),
(3, 'Deep cleaning', 'nettoyage', 'Parking A - Level 2', 'Floor washing and oil stain removal.', '2026-11-28', 'Nadia Gharbi', 210.00, 'en_cours'),
(4, 'Fire safety inspection', 'inspection', 'Parking B - All levels', 'Extinguishers, alarms and emergency exits check.', '2026-12-05', 'Karim Jlassi', 0.00, 'planifie');

INSERT IGNORE INTO audit (id_audit, id_entretien, date_audit, auditeur, note, conformite, observations, actions_correctives) VALUES
(1, 1, '2026-11-12', 'Leila Mansour', 18, 'conforme', 'Barrier works smoothly, no abnormal noise.', NULL),
(2, 2, '2026-11-17', 'Leila Mansour', 12, 'a_ameliorer', 'Two fixtures flicker after replacement.', 'Replace the 2 fixtures and re-test the circuit.'),
(3, 2, '2026-11-24', 'Walid Hamdi', 15, 'conforme', 'Follow-up audit: lighting is now uniform.', NULL);
