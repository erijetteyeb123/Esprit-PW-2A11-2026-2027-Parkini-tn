-- Réactions (👍 ❤️ 😂 😮 😢 😡) sur les publications : une seule réaction par utilisateur et par publication
CREATE TABLE IF NOT EXISTS reaction (
  id_reaction INT AUTO_INCREMENT PRIMARY KEY,
  id_publication INT NOT NULL,
  id_user INT NOT NULL,
  type ENUM('like','love','haha','wow','sad','angry') NOT NULL,
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reaction (id_publication, id_user),
  CONSTRAINT fk_reaction_publication FOREIGN KEY (id_publication) REFERENCES publication(id_publication) ON DELETE CASCADE,
  CONSTRAINT fk_reaction_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
