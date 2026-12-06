<<<<<<< HEAD
-- Parkini TN - MODULE 7 : Station de recharge électrique
-- Même base que le projet parkini (parkini_tn). Peut être importé plusieurs fois sans erreur.
CREATE DATABASE IF NOT EXISTS parkini_tn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkini_tn;

-- Table users (déjà présente si tu as importé le projet parkini) : sert à la connexion admin
=======
CREATE DATABASE IF NOT EXISTS parkini_tn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkini_tn;

>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Compte admin de test (mot de passe : Admin@1234)
<<<<<<< HEAD
INSERT IGNORE INTO users (username, email, password, role) VALUES
('admin', 'admin@parkini.tn', '$2y$10$tFYVYIKGyZ5nld9KINSc.OOHsLHDm.MW32SZ9ormx7xk/OA0qY5uC', 'admin');

-- Borne_recharge
CREATE TABLE IF NOT EXISTS borne_recharge (
  id_borne          INT AUTO_INCREMENT PRIMARY KEY,
  nom_parking       VARCHAR(100)  NOT NULL,
  numero_borne      VARCHAR(20)   NOT NULL,
  type_prise        VARCHAR(30)   NOT NULL,
  puissance_kw      DECIMAL(6,2)  NOT NULL,
  tarif_kwh         DECIMAL(8,3)  NOT NULL,
  date_mise_service DATE          NOT NULL,
  statut            ENUM('disponible','occupee','maintenance','hors_service') NOT NULL DEFAULT 'disponible',
  UNIQUE KEY uq_borne (nom_parking, numero_borne)
) ENGINE=InnoDB;

-- Session_recharge  (Session_recharge.id_borne = Borne_recharge.id_borne : 1 -> 0..n)
CREATE TABLE IF NOT EXISTS session_recharge (
  id_session      INT AUTO_INCREMENT PRIMARY KEY,
  id_borne        INT           NOT NULL,
  nom_client      VARCHAR(30)   NOT NULL,
  immatriculation VARCHAR(20)   NOT NULL,
  date_debut      DATETIME      NOT NULL,
  date_fin        DATETIME      NULL,
  energie_kwh     DECIMAL(8,2)  NULL,
  montant_total   DECIMAL(10,3) NULL,
  statut          ENUM('en_cours','terminee') NOT NULL DEFAULT 'en_cours',
  CONSTRAINT fk_session_borne FOREIGN KEY (id_borne) REFERENCES borne_recharge(id_borne)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_immat (immatriculation)
) ENGINE=InnoDB;

-- Règles métier avancées : colonnes ajoutées sans toucher aux données existantes
ALTER TABLE session_recharge
  ADD COLUMN IF NOT EXISTS montant_brut DECIMAL(10,3) NULL AFTER energie_kwh,
  ADD COLUMN IF NOT EXISTS remise_pct   DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER montant_brut;
UPDATE session_recharge SET montant_brut = montant_total WHERE montant_brut IS NULL AND montant_total IS NOT NULL;

-- Données de test (INSERT IGNORE : pas de doublon si on réimporte)
INSERT IGNORE INTO borne_recharge (id_borne, nom_parking, numero_borne, type_prise, puissance_kw, tarif_kwh, date_mise_service, statut) VALUES
(1, 'Parking Centre Ville', 'B01', 'Type 2',       22.00, 0.450, '2025-03-01', 'disponible'),
(2, 'Parking Centre Ville', 'B02', 'CCS Combo 2',  50.00, 0.650, '2025-03-01', 'disponible'),
(3, 'Parking Centre Ville', 'B03', 'CHAdeMO',      50.00, 0.650, '2025-04-15', 'maintenance'),
(4, 'Parking Lac 2',        'B01', 'Type 2',       11.00, 0.400, '2025-06-10', 'disponible'),
(5, 'Parking Lac 2',        'B02', 'CCS Combo 2', 120.00, 0.800, '2025-06-10', 'disponible');

INSERT IGNORE INTO session_recharge (id_session, id_borne, nom_client, immatriculation, date_debut, date_fin, energie_kwh, montant_brut, remise_pct, montant_total, statut) VALUES
(1, 1, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-20 09:00:00', '2026-11-20 11:30:00', 30.00, 13.500, 0, 13.500, 'terminee'),
(2, 2, 'Sana Trabelsi',   '198 TU 7733', '2026-11-22 14:10:00', '2026-11-22 14:55:00', 32.50, 21.125, 0, 21.125, 'terminee'),
(3, 5, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-25 15:00:00', '2026-11-25 15:40:00', 60.00, 48.000, 0, 48.000, 'terminee'),
(4, 1, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-26 10:00:00', '2026-11-26 11:00:00', 15.00,  6.750, 0,  6.750, 'terminee'),
(5, 4, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-27 09:00:00', '2026-11-27 10:30:00', 12.00,  4.800, 0,  4.800, 'terminee'),
(6, 2, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-28 14:00:00', '2026-11-28 14:30:00', 20.00, 13.000, 0, 13.000, 'terminee');
-- Ahmed (215 TU 4521) a 5 recharges terminées : sa prochaine recharge bénéficie de -10 % (R4).
=======
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@parkini.tn', '$2y$10$tFYVYIKGyZ5nld9KINSc.OOHsLHDm.MW32SZ9ormx7xk/OA0qY5uC', 'admin');
>>>>>>> c881bb3754a67393672a83a1e6278c056e914dd5
