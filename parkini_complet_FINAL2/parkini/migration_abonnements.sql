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
