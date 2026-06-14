-- Création de la base de données
CREATE DATABASE IF NOT EXISTS election_centralisation;
USE election_centralisation;

-- Table des bureaux de vote
CREATE TABLE bureaux_vote (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    localisation VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des candidats
CREATE TABLE candidats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100),
    parti VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des résultats détaillés
CREATE TABLE resultats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bureau_id INT NOT NULL,
    candidat_id INT NOT NULL,
    nb_voix INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bureau_id) REFERENCES bureaux_vote(id) ON DELETE CASCADE,
    FOREIGN KEY (candidat_id) REFERENCES candidats(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bureau_candidat (bureau_id, candidat_id)
);

-- Table des statistiques par bureau
CREATE TABLE statistiques_bureau (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bureau_id INT NOT NULL UNIQUE,
    nb_inscrits INT NOT NULL DEFAULT 0,
    nb_votants INT NOT NULL DEFAULT 0,
    nb_nuls INT NOT NULL DEFAULT 0,
    nb_blancs INT NOT NULL DEFAULT 0,
    est_valide BOOLEAN DEFAULT FALSE,
    valide_le TIMESTAMP NULL,
    saisi_par INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (bureau_id) REFERENCES bureaux_vote(id) ON DELETE CASCADE
);

-- Table des utilisateurs (agents)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nom_complet VARCHAR(100),
    bureau_id INT NULL,
    role ENUM('agent', 'superviseur', 'admin') DEFAULT 'agent',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bureau_id) REFERENCES bureaux_vote(id) ON DELETE SET NULL
);

-- Table des logs
CREATE TABLE logs_saisie (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    bureau_id INT NOT NULL,
    action VARCHAR(50),
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (bureau_id) REFERENCES bureaux_vote(id)
);

-- Insertion des données de test
INSERT INTO bureaux_vote (nom, localisation) VALUES
('Bureau Central Mairie', 'Salle du Conseil'),
('Bureau École Primaire', 'Salle de classe A'),
('Bureau Maison des Associations', 'Grande salle');

INSERT INTO candidats (nom, prenom, parti) VALUES
('Dupont', 'Jean', 'Parti de l''Avenir'),
('Martin', 'Sophie', 'Union Démocratique'),
('Bernard', 'Lucas', 'Mouvement Citoyen');

-- Insertion d'un utilisateur test (mot de passe: admin123)
INSERT INTO users (username, password, nom_complet, role) VALUES
('admin', '$2y$10$YourHashHere', 'Administrateur', 'admin');

INSERT INTO users (username, password, nom_complet, bureau_id, role) VALUES
('agent1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Agent Bureau 1', 1, 'agent');
-- Note: Le hash ci-dessus est pour 'password'