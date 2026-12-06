CREATE DATABASE IF NOT EXISTS parkini_tn CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE parkini_tn;

-- Supprime aussi les tables des versions précédentes (v9 et avant) si elles existent
DROP TABLE IF EXISTS trace_engin;
DROP TABLE IF EXISTS intervention_engin;
DROP TABLE IF EXISTS location_engin;
DROP TABLE IF EXISTS engin;
DROP TABLE IF EXISTS type_engin;

-- Engins : le type est un simple texte libre (Vélo, Trottinette...), la consommation de batterie
-- (% perdus par minute) est saisie pour chaque engin. Maintenance, recharge et position vivent ici aussi.
CREATE TABLE engin (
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

CREATE TABLE location_engin (
    id_location INT AUTO_INCREMENT PRIMARY KEY,
    id_engin INT NOT NULL,
    nom_client VARCHAR(100) NOT NULL,
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NULL,
    montant DECIMAL(8,3) NULL,
    surcharge DECIMAL(8,3) NOT NULL DEFAULT 0,
    batterie_consommee INT NULL,
    parking_depart VARCHAR(100) NOT NULL,
    parking_arrivee VARCHAR(100) NULL,
    statut ENUM('en_cours','terminee') NOT NULL DEFAULT 'en_cours',
    CONSTRAINT fk_location_engin FOREIGN KEY (id_engin) REFERENCES engin(id_engin)
) ENGINE=InnoDB;

INSERT INTO engin (type, consommation_minute, nom, nom_parking, latitude, longitude, niveau_batterie, tarif_minute, statut, motif_maintenance, date_debut_maintenance, derniere_recharge, date_position) VALUES
('Vélo',        0.50, 'Vélo 01',        'Parking Centre Lafayette',       36.820500, 10.179000, 100, 0.100, 'disponible',  NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('Vélo',        0.50, 'Vélo 02',        'Parking Centre Lafayette',       36.820500, 10.179000, 100, 0.100, 'disponible',  NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('Trottinette', 1.00, 'Trottinette 01', 'Parking Centre Lafayette',       36.820500, 10.179000,  85, 0.250, 'disponible',  NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('Trottinette', 1.00, 'Trottinette 02', 'Parking Avenue Habib Bourguiba', 36.799500, 10.180000,  60, 0.250, 'loue',        NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('Trottinette', 1.00, 'Trottinette 03', 'Parking Avenue Habib Bourguiba', 36.799500, 10.180000,  10, 0.250, 'maintenance', NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('Vélo',        0.50, 'Vélo 03',        'Parking Avenue Habib Bourguiba', 36.799500, 10.180000, 100, 0.100, 'maintenance', 'Freins à régler', DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY));

-- Exemple de location en retard (3 h > durée maximale de 2 h) pour la démonstration
INSERT INTO location_engin (id_engin, nom_client, date_debut, parking_depart, statut) VALUES
(4, 'Sami Ben Ali', DATE_SUB(NOW(), INTERVAL 3 HOUR), 'Parking Avenue Habib Bourguiba', 'en_cours');

-- Quelques locations terminées (historique des déplacements et revenus)
INSERT INTO location_engin (id_engin, nom_client, date_debut, date_fin, montant, surcharge, batterie_consommee, parking_depart, parking_arrivee, statut) VALUES
(1, 'Leila Trabelsi', DATE_SUB(NOW(), INTERVAL 2900 MINUTE), DATE_SUB(NOW(), INTERVAL 2875 MINUTE), 2.500, 0, 13, 'Parking Centre Lafayette', 'Parking Centre Lafayette', 'terminee'),
(3, 'Mohamed Gharbi', DATE_SUB(NOW(), INTERVAL 1500 MINUTE), DATE_SUB(NOW(), INTERVAL 1485 MINUTE), 3.750, 0, 15, 'Parking Avenue Habib Bourguiba', 'Parking Centre Lafayette', 'terminee'),
(6, 'Amira Jlassi', DATE_SUB(NOW(), INTERVAL 3000 MINUTE), DATE_SUB(NOW(), INTERVAL 2960 MINUTE), 4.000, 0, 20, 'Parking Centre Lafayette', 'Parking Avenue Habib Bourguiba', 'terminee');
