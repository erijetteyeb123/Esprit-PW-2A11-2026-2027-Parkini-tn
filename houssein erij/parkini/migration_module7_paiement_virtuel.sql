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
