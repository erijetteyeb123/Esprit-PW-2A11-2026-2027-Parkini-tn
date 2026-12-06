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
