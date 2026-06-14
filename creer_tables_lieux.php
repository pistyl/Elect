<?php
require_once 'config/database.php';

echo "<h1>Création des tables manquantes</h1>";

try {
    // Créer la table lieux_vote si elle n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS lieux_vote (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nom VARCHAR(100) NOT NULL,
        adresse VARCHAR(255),
        ville VARCHAR(100),
        code_postal VARCHAR(10),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Table lieux_vote créée ou déjà existante.<br>";
    
    // Ajouter la colonne lieu_id à bureaux_vote si elle n'existe pas
    try {
        $pdo->exec("ALTER TABLE bureaux_vote ADD COLUMN lieu_id INT NULL");
        $pdo->exec("ALTER TABLE bureaux_vote ADD FOREIGN KEY (lieu_id) REFERENCES lieux_vote(id) ON DELETE SET NULL");
        echo "✅ Colonne lieu_id ajoutée à bureaux_vote.<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "ℹ️ La colonne lieu_id existe déjà.<br>";
        } else {
            throw $e;
        }
    }
    
    // Ajouter la colonne numero_bureau si elle n'existe pas
    try {
        $pdo->exec("ALTER TABLE bureaux_vote ADD COLUMN numero_bureau VARCHAR(10) NULL");
        echo "✅ Colonne numero_bureau ajoutée à bureaux_vote.<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "ℹ️ La colonne numero_bureau existe déjà.<br>";
        } else {
            throw $e;
        }
    }
    
    // Créer la table user_bureaux si elle n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_bureaux (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        bureau_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (bureau_id) REFERENCES bureaux_vote(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_bureau (user_id, bureau_id)
    )");
    echo "✅ Table user_bureaux créée ou déjà existante.<br>";
    
    echo "<br><strong style='color: green'>✅ Tables prêtes !</strong><br>";
    echo "<a href='ajouter_lieux.php'>➡️ Maintenant, ajoutez des lieux et bureaux</a>";
    
} catch (PDOException $e) {
    echo "<strong style='color: red'>Erreur :</strong> " . $e->getMessage();
}
?>