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
