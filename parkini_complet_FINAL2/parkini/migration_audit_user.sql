-- À exécuter si la table `audit` existe déjà (ancienne version du module).
-- Peut être relancé sans erreur : ne fait rien si id_user existe déjà.
USE parkini_tn;

SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit' AND COLUMN_NAME = 'id_user');
SET @q := IF(@has_col = 0,
             'ALTER TABLE audit ADD COLUMN id_user INT NULL AFTER id_entretien',
             'SELECT ''id_user existe deja'' AS info');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

SET @has_fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit' AND CONSTRAINT_NAME = 'fk_audit_user');
SET @q := IF(@has_fk = 0,
             'ALTER TABLE audit ADD CONSTRAINT fk_audit_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE SET NULL',
             'SELECT ''fk_audit_user existe deja'' AS info');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
