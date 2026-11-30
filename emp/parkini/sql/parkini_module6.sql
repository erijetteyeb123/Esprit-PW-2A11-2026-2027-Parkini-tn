-- Parkini TN - Module 6 : Employés & Plannings
-- Jointure : Planning.id_employe = Employé.id_employe
CREATE DATABASE IF NOT EXISTS parkini_tn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkini_tn;

DROP TABLE IF EXISTS planning;
DROP TABLE IF EXISTS employe;

CREATE TABLE employe (
  id_employe   INT AUTO_INCREMENT PRIMARY KEY,
  nom          VARCHAR(60)  NOT NULL,
  prenom       VARCHAR(60)  NOT NULL,
  email        VARCHAR(120) NOT NULL UNIQUE,
  telephone    VARCHAR(20)  NOT NULL,
  fonction     VARCHAR(80)  NOT NULL,
  salaire      DECIMAL(10,2) NOT NULL DEFAULT 0,
  date_embauche DATE        NOT NULL,
  statut       ENUM('actif','conge','inactif') NOT NULL DEFAULT 'actif'
) ENGINE=InnoDB;

CREATE TABLE planning (
  id_planning  INT AUTO_INCREMENT PRIMARY KEY,
  id_employe   INT NOT NULL,
  nom_parking  VARCHAR(100) NOT NULL,
  date         DATE NOT NULL,
  heure_debut  TIME NOT NULL,
  heure_fin    TIME NOT NULL,
  statut       ENUM('prevu','realise','annule') NOT NULL DEFAULT 'prevu',
  CONSTRAINT fk_planning_employe FOREIGN KEY (id_employe)
    REFERENCES employe(id_employe) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO employe (nom, prenom, email, telephone, fonction, salaire, date_embauche, statut) VALUES
('Ben Salah','Amine','amine.bensalah@parkini.tn','21234567','Agent de surveillance',1200.00,'2023-03-15','actif'),
('Trabelsi','Sarra','sarra.trabelsi@parkini.tn','98765432','Responsable parking',2100.00,'2022-09-01','actif'),
('Gharbi','Karim','karim.gharbi@parkini.tn','55123987','Agent d''entretien',950.00,'2024-01-10','conge');

INSERT INTO planning (id_employe, nom_parking, date, heure_debut, heure_fin, statut) VALUES
(1,'Parking Centre Ville', CURDATE(), '08:00:00','16:00:00','prevu'),
(2,'Parking Lac 1', CURDATE(), '09:00:00','17:00:00','prevu'),
(1,'Parking Gare', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00','22:00:00','prevu'),
(3,'Parking Centre Ville', DATE_SUB(CURDATE(), INTERVAL 2 DAY), '07:00:00','15:00:00','realise');
