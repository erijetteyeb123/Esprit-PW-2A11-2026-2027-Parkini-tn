-- Parkini TN : installation complète (a importer UNE fois dans phpMyAdmin)

-- ===== database.sql =====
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

-- ===== migration_module3.sql =====
-- Module 3 : Parkings & Réservations (à importer dans la base parkini_tn)
USE parkini_tn;

CREATE TABLE IF NOT EXISTS parkings (
  id_parking INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  adresse VARCHAR(255) NOT NULL,
  nombre_places INT NOT NULL,
  places_disponibles INT NOT NULL,
  tarif_horaire DECIMAL(8,3) NOT NULL,
  statut ENUM('ouvert','ferme','complet') NOT NULL DEFAULT 'ouvert',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
  id_reservation INT AUTO_INCREMENT PRIMARY KEY,
  id_parking INT NOT NULL,
  nom_client VARCHAR(100) NOT NULL,
  numero_place INT NOT NULL,
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  montant_total DECIMAL(10,3) NOT NULL DEFAULT 0,
  mode_paiement ENUM('especes','carte') NOT NULL DEFAULT 'carte',
  statut_paiement ENUM('en_attente','paye','rembourse') NOT NULL DEFAULT 'en_attente',
  avis_note TINYINT NULL,
  avis_commentaire VARCHAR(500) NULL,
  statut ENUM('active','terminee','annulee') NOT NULL DEFAULT 'active',
  ticket_token CHAR(32) NULL UNIQUE,
  ref_paiement VARCHAR(20) NULL,
  paid_at DATETIME NULL,
  paiement_expire_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_resa_parking FOREIGN KEY (id_parking) REFERENCES parkings(id_parking) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Les 3 parkings ont chacun un plan graphique (assets/img/parking/) : le NOM doit contenir la ville (Tunis / Ben Arous / Ariana)
-- et nombre_places doit correspondre au plan (Tunis = 36 places, Ben Arous = 32, Ariana = 39).
INSERT INTO parkings (nom, adresse, nombre_places, places_disponibles, tarif_horaire, statut) VALUES
('Parking Tunis', 'Avenue Mohamed V, Tunis', 36, 36, 1.500, 'ouvert'),
('Parking Ben Arous', 'Centre Urbain, Ben Arous', 32, 32, 2.000, 'ouvert'),
('Parking Ariana', 'Avenue Habib Bourguiba, Ariana', 39, 39, 2.500, 'ouvert');

-- ===== migration_module4.sql =====
-- ============================================================================
-- Module 4 - À exécuter UNE SEULE FOIS dans phpMyAdmin (onglet SQL) sur une base parkini_tn EXISTANTE.
-- (Pour une nouvelle installation, database.sql + migration_module3.sql suffisent : ils sont déjà à jour.)
-- ============================================================================
USE parkini_tn;

-- 1) users : nouveaux champs + suppression des clés UNIQUE sur username et email
--    (l'unicité reste contrôlée côté PHP ; on garde de simples index pour la rapidité des recherches)
ALTER TABLE users
  DROP INDEX username,
  DROP INDEX email,
  ADD COLUMN nom    VARCHAR(50) NULL AFTER email,
  ADD COLUMN prenom VARCHAR(50) NULL AFTER nom,
  ADD COLUMN tel    VARCHAR(20) NULL AFTER prenom,
  ADD INDEX idx_users_username (username),
  ADD INDEX idx_users_email (email);

-- 2) reservations : suppression du paiement par virement + reçu / QR code
UPDATE reservations SET mode_paiement = 'carte' WHERE mode_paiement = 'virement';
ALTER TABLE reservations
  MODIFY mode_paiement ENUM('especes','carte') NOT NULL DEFAULT 'carte',
  ADD COLUMN ticket_token CHAR(32) NULL UNIQUE AFTER statut,
  ADD COLUMN ref_paiement VARCHAR(20) NULL AFTER ticket_token,
  ADD COLUMN paid_at DATETIME NULL AFTER ref_paiement;

-- 3) Anciennes réservations : on leur génère aussi un jeton de ticket
UPDATE reservations SET ticket_token = MD5(CONCAT(id_reservation, RAND(), NOW(), UUID())) WHERE ticket_token IS NULL;
UPDATE reservations SET ref_paiement = CONCAT('PK', LPAD(id_reservation, 6, '0')), paid_at = created_at
  WHERE ref_paiement IS NULL AND statut_paiement IN ('paye','rembourse');

-- ===== migration_module6_micromobilite.sql =====
-- Module 6 - Micro-mobilité. À importer après database.sql et migration_module3.sql.
-- Aucun DROP : relançable sans perdre de données (démo insérée seulement si la table engin est vide).
SET NAMES utf8mb4;
USE parkini_tn;

CREATE TABLE IF NOT EXISTS engin (
    id_engin INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(40) NOT NULL,
    consommation_minute DECIMAL(5,2) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    nom_parking VARCHAR(100) NOT NULL,
    latitude DECIMAL(9,6) NULL,
    longitude DECIMAL(9,6) NULL,
    niveau_batterie INT NOT NULL DEFAULT 100,
    tarif_minute DECIMAL(6,3) NOT NULL,
    statut ENUM('disponible','loue','maintenance') NOT NULL DEFAULT 'disponible',
    motif_maintenance VARCHAR(255) NULL,
    date_debut_maintenance DATETIME NULL,
    derniere_recharge DATETIME NULL,
    date_position DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS location_engin (
    id_location INT AUTO_INCREMENT PRIMARY KEY,
    id_engin INT NOT NULL,
    user_id INT NULL,
    nom_client VARCHAR(100) NOT NULL,
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NULL,
    montant DECIMAL(8,3) NULL,
    surcharge DECIMAL(8,3) NOT NULL DEFAULT 0,
    batterie_consommee INT NULL,
    parking_depart VARCHAR(100) NOT NULL,
    parking_arrivee VARCHAR(100) NULL,
    statut ENUM('en_cours','terminee') NOT NULL DEFAULT 'en_cours',
    CONSTRAINT fk_location_engin FOREIGN KEY (id_engin) REFERENCES engin(id_engin),
    INDEX idx_location_user (user_id),
    CONSTRAINT fk_location_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET @vide := (SELECT COUNT(*) = 0 FROM engin);
INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position)
SELECT 'Vélo',        0.50, 'Vélo 01',        'Parking Tunis',       36.815000, 10.182000, 100, 0.100, 'disponible',  NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @vide;
INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position)
SELECT 'Vélo',        0.50, 'Vélo 02',        'Parking Tunis',       36.815000, 10.182000, 100, 0.100, 'disponible',  NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @vide;
INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position)
SELECT 'Trottinette', 1.00, 'Trottinette 01', 'Parking Tunis',       36.815000, 10.182000,  85, 0.250, 'disponible',  NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @vide;
INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position)
SELECT 'Trottinette', 1.00, 'Trottinette 02', 'Parking Ariana', 36.862500, 10.193500,  60, 0.250, 'loue',        NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @vide;
INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position)
SELECT 'Trottinette', 1.00, 'Trottinette 03', 'Parking Ariana', 36.862500, 10.193500,  10, 0.250, 'maintenance', NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @vide;
INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position)
SELECT 'Vélo',        0.50, 'Vélo 03',        'Parking Ariana', 36.862500, 10.193500, 100, 0.100, 'maintenance', 'Freins à régler', DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @vide;
INSERT INTO location_engin (id_engin, nom_client, date_debut, parking_depart, statut)
SELECT 4, 'Sami Ben Ali', DATE_SUB(NOW(), INTERVAL 3 HOUR), 'Parking Ariana', 'en_cours' FROM DUAL WHERE @vide;
INSERT INTO location_engin (id_engin, nom_client, date_debut, date_fin, montant, surcharge, batterie_consommee, parking_depart, parking_arrivee, statut)
SELECT 1, 'Leila Trabelsi', DATE_SUB(NOW(), INTERVAL 2900 MINUTE), DATE_SUB(NOW(), INTERVAL 2875 MINUTE), 2.500, 0, 13, 'Parking Tunis', 'Parking Tunis', 'terminee' FROM DUAL WHERE @vide;
INSERT INTO location_engin (id_engin, nom_client, date_debut, date_fin, montant, surcharge, batterie_consommee, parking_depart, parking_arrivee, statut)
SELECT 3, 'Mohamed Gharbi', DATE_SUB(NOW(), INTERVAL 1500 MINUTE), DATE_SUB(NOW(), INTERVAL 1485 MINUTE), 3.750, 0, 15, 'Parking Ariana', 'Parking Tunis', 'terminee' FROM DUAL WHERE @vide;
INSERT INTO location_engin (id_engin, nom_client, date_debut, date_fin, montant, surcharge, batterie_consommee, parking_depart, parking_arrivee, statut)
SELECT 6, 'Amira Jlassi', DATE_SUB(NOW(), INTERVAL 3000 MINUTE), DATE_SUB(NOW(), INTERVAL 2960 MINUTE), 4.000, 0, 20, 'Parking Tunis', 'Parking Ariana', 'terminee' FROM DUAL WHERE @vide;

-- ===== migration_module7_paiement_virtuel.sql =====
-- ============================================================================
-- Module 7 - Paiement en ligne VIRTUEL (remplace l'ancien paiement Konnect)
-- À exécuter UNE SEULE FOIS dans phpMyAdmin (onglet SQL) sur la base parkini_tn, après database.sql + migration_module3.sql
-- (+ migration_module4.sql sur une base ancienne). Sans danger si on le relance : rien n'est écrasé ni supprimé.
--
--  1) reservations.paiement_expire_at : ajoutée seulement si elle n'existe pas encore (elle venait de l'ancien migration_module6_paiement.sql)
--  2) table virtual_payments : une ligne par tentative de paiement virtuel (SUCCESS ou FAILED)
--
-- Sécurité : la table n'a AUCUNE colonne pour le numéro complet de carte ni pour le CVV. Seuls le type de carte et les 4 derniers chiffres sont conservés.
-- Aucune donnée existante n'est modifiée ou supprimée (la colonne reservations.provider_ref de l'ancien système, si elle existe, est simplement ignorée).
-- ============================================================================
USE parkini_tn;

-- 1) Colonne du délai de réservation provisoire (ajoutée uniquement si absente)
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reservations' AND COLUMN_NAME = 'paiement_expire_at');
SET @ddl := IF(@col = 0,
               'ALTER TABLE reservations ADD COLUMN paiement_expire_at DATETIME NULL AFTER paid_at',
               'SELECT ''reservations.paiement_expire_at existe deja : rien a faire'' AS info');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2) Transactions de paiement virtuel
--    Les colonnes nom_client / reference_reservation / parking_nom / numero_place sont une COPIE figée au moment du paiement :
--    l'historique reste lisible même si une réservation est supprimée plus tard (id_reservation passe alors à NULL).
CREATE TABLE IF NOT EXISTS virtual_payments (
  id_transaction        INT AUTO_INCREMENT PRIMARY KEY,
  transaction_ref       VARCHAR(20)  NOT NULL,                      -- ex. VP-261206-A1B2C3 (unique)
  id_reservation        INT          NULL,
  reference_reservation VARCHAR(20)  NOT NULL,                      -- ex. PKR-000042
  nom_client            VARCHAR(100) NOT NULL,
  parking_nom           VARCHAR(100) NOT NULL,
  numero_place          INT          NOT NULL,
  montant               DECIMAL(10,3) NOT NULL,
  devise                CHAR(3)      NOT NULL DEFAULT 'TND',
  card_brand            VARCHAR(20)  NULL,                          -- Visa, Mastercard, American Express... (jamais le numéro)
  card_last4            CHAR(4)      NULL,                          -- 4 derniers chiffres seulement
  statut                ENUM('SUCCESS','FAILED') NOT NULL,
  motif_echec           VARCHAR(150) NULL,                          -- ex. « Champs invalides : numéro de carte, CVV » (jamais de valeur saisie)
  created_at            DATETIME     NOT NULL,
  UNIQUE KEY uq_vp_transaction_ref (transaction_ref),
  INDEX idx_vp_reservation (id_reservation),
  INDEX idx_vp_created (created_at),
  CONSTRAINT fk_vp_reservation FOREIGN KEY (id_reservation) REFERENCES reservations(id_reservation) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- (Facultatif, à ne lancer que si vous voulez nettoyer une base qui a appartenu à l'ancien système Konnect : la colonne n'est plus utilisée.)
-- ALTER TABLE reservations DROP INDEX idx_resa_provider_ref, DROP COLUMN provider_ref;

-- ===== migration_recharge.sql =====
SET NAMES utf8mb4;
USE parkini_tn;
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
(1, 'Parking Tunis', 'B01', 'Type 2',       22.00, 0.450, '2025-03-01', 'disponible'),
(2, 'Parking Tunis', 'B02', 'CCS Combo 2',  50.00, 0.650, '2025-03-01', 'disponible'),
(3, 'Parking Tunis', 'B03', 'CHAdeMO',      50.00, 0.650, '2025-04-15', 'maintenance'),
(4, 'Parking Ariana',        'B01', 'Type 2',       11.00, 0.400, '2025-06-10', 'disponible'),
(5, 'Parking Ariana',        'B02', 'CCS Combo 2', 120.00, 0.800, '2025-06-10', 'disponible');

INSERT IGNORE INTO session_recharge (id_session, id_borne, nom_client, immatriculation, date_debut, date_fin, energie_kwh, montant_brut, remise_pct, montant_total, statut) VALUES
(1, 1, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-20 09:00:00', '2026-11-20 11:30:00', 30.00, 13.500, 0, 13.500, 'terminee'),
(2, 2, 'Sana Trabelsi',   '198 TU 7733', '2026-11-22 14:10:00', '2026-11-22 14:55:00', 32.50, 21.125, 0, 21.125, 'terminee'),
(3, 5, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-25 15:00:00', '2026-11-25 15:40:00', 60.00, 48.000, 0, 48.000, 'terminee'),
(4, 1, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-26 10:00:00', '2026-11-26 11:00:00', 15.00,  6.750, 0,  6.750, 'terminee'),
(5, 4, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-27 09:00:00', '2026-11-27 10:30:00', 12.00,  4.800, 0,  4.800, 'terminee'),
(6, 2, 'Ahmed Ben Salah', '215 TU 4521', '2026-11-28 14:00:00', '2026-11-28 14:30:00', 20.00, 13.000, 0, 13.000, 'terminee');
-- Ahmed (215 TU 4521) a 5 recharges terminées : sa prochaine recharge bénéficie de -10 % (R4).

ALTER TABLE session_recharge ADD COLUMN IF NOT EXISTS user_id INT NULL, ADD INDEX IF NOT EXISTS idx_sr_user (user_id);

-- ===== migration_password_resets.sql =====
-- À exécuter UNE FOIS dans phpMyAdmin (onglet SQL) si la base parkini_tn existe déjà
USE parkini_tn;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== migration_audit_entretien.sql =====
-- Module « Audit Entretien » : tables entretien + audit
-- Jointure : audit.id_entretien = entretien.id_entretien
USE parkini_tn;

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

-- ===== migration_abonnements.sql =====
-- À importer dans parkini_tn après database.sql.
USE parkini_tn;

CREATE TABLE IF NOT EXISTS formules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  prix DECIMAL(10,3) UNSIGNED NOT NULL,
  duree SMALLINT UNSIGNED NOT NULL,
  statut ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_formules_statut_duree (statut, duree),
  CONSTRAINT chk_formules_prix CHECK (prix >= 0),
  CONSTRAINT chk_formules_duree CHECK (duree > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS abonnements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  formule_id INT UNSIGNED NOT NULL,
  prix DECIMAL(10,3) UNSIGNED NOT NULL,
  date_debut DATE NULL,
  date_fin DATE NULL,
  statut ENUM('en_attente','actif','expire','refuse','annule') NOT NULL DEFAULT 'en_attente',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_abonnements_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_abonnements_formule FOREIGN KEY (formule_id) REFERENCES formules(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_abonnements_user_statut (user_id, statut),
  INDEX idx_abonnements_formule (formule_id),
  INDEX idx_abonnements_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS paiements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  abonnement_id BIGINT UNSIGNED NOT NULL,
  methode_paiement ENUM('carte','virement','sur_place') NOT NULL,
  montant DECIMAL(10,3) UNSIGNED NOT NULL,
  reference_transaction VARCHAR(190) NULL,
  justificatif VARCHAR(255) NULL,
  statut ENUM('en_attente','paye','refuse','annule') NOT NULL DEFAULT 'en_attente',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_paiements_abonnement FOREIGN KEY (abonnement_id) REFERENCES abonnements(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_paiements_statut (statut),
  INDEX idx_paiements_abonnement (abonnement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add the cancellation status when upgrading an existing installation.
ALTER TABLE paiements
  MODIFY COLUMN statut ENUM('en_attente','paye','refuse','annule') NOT NULL DEFAULT 'en_attente';

INSERT INTO formules (nom, description, prix, duree, statut)
SELECT 'Pass Journalier', 'Accès au parking pendant une journée.', 5.000, 1, 'active'
WHERE NOT EXISTS (SELECT 1 FROM formules WHERE nom = 'Pass Journalier');
INSERT INTO formules (nom, description, prix, duree, statut)
SELECT 'Pass Hebdomadaire', 'Accès au parking pendant une semaine.', 25.000, 7, 'active'
WHERE NOT EXISTS (SELECT 1 FROM formules WHERE nom = 'Pass Hebdomadaire');
INSERT INTO formules (nom, description, prix, duree, statut)
SELECT 'Pass Mensuel', 'Accès au parking pendant un mois.', 80.000, 30, 'active'
WHERE NOT EXISTS (SELECT 1 FROM formules WHERE nom = 'Pass Mensuel');
INSERT INTO formules (nom, description, prix, duree, statut)
SELECT 'Pass Annuel', 'Accès au parking pendant une année.', 800.000, 365, 'active'
WHERE NOT EXISTS (SELECT 1 FROM formules WHERE nom = 'Pass Annuel');

-- ===== migration_forum.sql =====
-- Module Forum & Communauté : Publication (1) ---- (N) Commentaire
-- Clé étrangère : commentaire.id_publication = publication.id_publication
CREATE TABLE IF NOT EXISTS publication (
  id_publication INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  titre VARCHAR(120) NOT NULL,
  contenu TEXT NOT NULL,
  categorie VARCHAR(30) NOT NULL DEFAULT 'general',
  statut ENUM('publie','masque') NOT NULL DEFAULT 'publie',
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_modification TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_publication_user (id_user),
  INDEX idx_publication_categorie (categorie),
  CONSTRAINT fk_publication_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commentaire (
  id_commentaire INT AUTO_INCREMENT PRIMARY KEY,
  id_publication INT NOT NULL,
  id_user INT NOT NULL,
  contenu VARCHAR(500) NOT NULL,
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_commentaire_publication (id_publication),
  INDEX idx_commentaire_user (id_user),
  CONSTRAINT fk_commentaire_publication FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE,
  CONSTRAINT fk_commentaire_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== migration_forum_reactions.sql =====
-- Réactions (👍 ❤️ 😂 😮 😢 😡) sur les publications : une seule réaction par utilisateur et par publication
CREATE TABLE IF NOT EXISTS reaction (
  id_reaction INT AUTO_INCREMENT PRIMARY KEY,
  id_publication INT NOT NULL,
  id_user INT NOT NULL,
  type ENUM('like','love','haha','wow','sad','angry') NOT NULL,
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reaction (id_publication, id_user),
  CONSTRAINT fk_reaction_publication FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE,
  CONSTRAINT fk_reaction_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
