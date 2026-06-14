<?php
// Fichier d'installation - À SUPPRIMER APRÈS EXÉCUTION
echo "<!DOCTYPE html>
<html>
<head>
    <title>Installation - Système Élections</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; margin: 10px 0; border-radius: 5px; }
        h1 { color: #333; }
        button { background: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #45a049; }
    </style>
</head>
<body>
    <h1>🔧 Installation du système de centralisation des élections</h1>";

try {
    $host = 'localhost';
    $username = 'root';
    $password = '';
    
    // Connexion sans base de données
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Créer la base de données
    echo "<div class='info'>📀 Création de la base de données...</div>";
    $pdo->exec("DROP DATABASE IF EXISTS election_centralisation");
    $pdo->exec("CREATE DATABASE election_centralisation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE election_centralisation");
    echo "<div class='success'>✓ Base de données créée</div>";
    
    // Créer les tables
    echo "<div class='info'>📋 Création des tables...</div>";
    
    $sql = "
    CREATE TABLE bureaux_vote (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nom VARCHAR(100) NOT NULL,
        localisation VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    CREATE TABLE candidats (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nom VARCHAR(100) NOT NULL,
        prenom VARCHAR(100),
        parti VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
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
    ";
    
    $pdo->exec($sql);
    echo "<div class='success'>✓ Tables créées</div>";
    
    // Insérer les données de test
    echo "<div class='info'>📝 Insertion des données de test...</div>";
    
    $pdo->exec("INSERT INTO bureaux_vote (nom, localisation) VALUES
        ('Bureau Central Mairie', 'Salle du Conseil'),
        ('Bureau École Primaire', 'Salle de classe A'),
        ('Bureau Maison des Associations', 'Grande salle')");
    
    $pdo->exec("INSERT INTO candidats (nom, prenom, parti) VALUES
        ('Dupont', 'Jean', 'Parti de l''Avenir'),
        ('Martin', 'Sophie', 'Union Démocratique'),
        ('Bernard', 'Lucas', 'Mouvement Citoyen')");
    
    // Mot de passe: admin123
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    // Mot de passe: password
    $agentHash = password_hash('password', PASSWORD_DEFAULT);
    
    $pdo->exec("INSERT INTO users (username, password, nom_complet, role) VALUES
        ('admin', '$adminHash', 'Administrateur', 'admin')");
    
    $pdo->exec("INSERT INTO users (username, password, nom_complet, bureau_id, role) VALUES
        ('agent1', '$agentHash', 'Agent Bureau 1', 1, 'agent')");
    
    echo "<div class='success'>✓ Données de test insérées</div>";
    
    echo "<div class='success'>
            <strong>✅ Installation terminée avec succès !</strong><br><br>
            <strong>Comptes de connexion :</strong><br>
            • Agent : agent1 / password<br>
            • Admin : admin / admin123<br><br>
            <a href='login.php'><button>🔐 Accéder à l'application</button></a>
          </div>";
          
} catch (PDOException $e) {
    echo "<div class='error'>
            <strong>❌ Erreur d'installation :</strong><br>
            " . htmlspecialchars($e->getMessage()) . "<br><br>
            Vérifiez que WAMP est bien démarré et que MySQL est actif.
          </div>";
}
?>

<div class="info" style="margin-top: 20px;">
    <strong>⚠️ IMPORTANT :</strong> Supprimez le fichier <strong>install.php</strong> après installation pour des raisons de sécurité.
</div>

</body>
</html>