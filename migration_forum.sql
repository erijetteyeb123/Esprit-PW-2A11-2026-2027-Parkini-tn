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
