CREATE DATABASE IF NOT EXISTS parkini_tn CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE parkini_tn;

DROP TABLE IF EXISTS location_engin;
DROP TABLE IF EXISTS engin;

CREATE TABLE engin (
    id_engin INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('velo','trottinette') NOT NULL,
    nom VARCHAR(100) NOT NULL,
    nom_parking VARCHAR(100) NOT NULL,
    niveau_batterie INT NOT NULL DEFAULT 100,
    tarif_minute DECIMAL(6,3) NOT NULL,
    statut ENUM('disponible','loue','maintenance') NOT NULL DEFAULT 'disponible'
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
    statut ENUM('en_cours','terminee') NOT NULL DEFAULT 'en_cours',
    CONSTRAINT fk_location_engin FOREIGN KEY (id_engin) REFERENCES engin(id_engin)
) ENGINE=InnoDB;

INSERT INTO engin (type, nom, nom_parking, niveau_batterie, tarif_minute, statut) VALUES
('velo',        'Velo 01',        'Parking Centre Lafayette',          100, 0.100, 'disponible'),
('velo',        'Velo 02',        'Parking Centre Lafayette',          100, 0.100, 'disponible'),
('trottinette', 'Trottinette 01', 'Parking Centre Lafayette',           85, 0.250, 'disponible'),
('trottinette', 'Trottinette 02', 'Parking Avenue Habib Bourguiba',     60, 0.250, 'loue'),
('trottinette', 'Trottinette 03', 'Parking Avenue Habib Bourguiba',     10, 0.250, 'maintenance'),
('velo',        'Velo 03',        'Parking Avenue Habib Bourguiba',    100, 0.100, 'maintenance');

-- Exemple de location en retard (3 h > durée maximale de 2 h) pour la démonstration
INSERT INTO location_engin (id_engin, nom_client, date_debut, statut) VALUES
(4, 'Sami Ben Ali', DATE_SUB(NOW(), INTERVAL 3 HOUR), 'en_cours');
