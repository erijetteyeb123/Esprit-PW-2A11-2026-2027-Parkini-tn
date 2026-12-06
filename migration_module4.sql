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
