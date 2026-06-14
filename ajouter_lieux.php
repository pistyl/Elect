<?php
require_once 'config/database.php';

echo "<h1>Ajout des lieux de vote</h1>";

try {
    // Vérifier si des lieux existent déjà
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM lieux_vote");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        // Ajouter des lieux
        $sql = "INSERT INTO lieux_vote (nom, adresse, ville, code_postal) VALUES
            ('Mairie de Yenne', 'Place de l''Hôtel de Ville', 'Yenne', '73170'),
            ('École Élémentaire Victor Hugo', 'Rue Victor Hugo', 'Yenne', '73170'),
            ('Salle Polyvalente', 'Avenue des Sports', 'Yenne', '73170'),
            ('Maison des Associations', 'Rue de la Libération', 'Yenne', '73170'),
            ('École maternelle Les Tilleuls', 'Rue des Écoles', 'Yenne', '73170')";
        
        $pdo->exec($sql);
        echo "✅ 5 lieux de vote ajoutés avec succès !<br>";
    } else {
        echo "ℹ️ Des lieux existent déjà ($count lieux).<br>";
    }
    
    // Ajouter des bureaux si nécessaire
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bureaux_vote");
    $count_bureaux = $stmt->fetch()['count'];
    
    if ($count_bureaux == 0) {
        // Récupérer les IDs des lieux
        $lieux = $pdo->query("SELECT id, nom FROM lieux_vote")->fetchAll();
        
        // Ajouter des bureaux pour chaque lieu
        $sql_bureaux = "";
        foreach ($lieux as $lieu) {
            if ($lieu['nom'] == 'Mairie de Yenne') {
                $sql_bureaux .= "INSERT INTO bureaux_vote (nom, localisation, lieu_id, numero_bureau) VALUES 
                    ('Bureau 1', 'Salle du Conseil', {$lieu['id']}, 'Bureau 1'),
                    ('Bureau 2', 'Salle des Mariages', {$lieu['id']}, 'Bureau 2');";
            } elseif ($lieu['nom'] == 'École Élémentaire Victor Hugo') {
                $sql_bureaux .= "INSERT INTO bureaux_vote (nom, localisation, lieu_id, numero_bureau) VALUES 
                    ('Bureau 1', 'Classe CP', {$lieu['id']}, 'Bureau 1'),
                    ('Bureau 2', 'Classe CE1', {$lieu['id']}, 'Bureau 2'),
                    ('Bureau 3', 'Salle de motricité', {$lieu['id']}, 'Bureau 3');";
            } elseif ($lieu['nom'] == 'Salle Polyvalente') {
                $sql_bureaux .= "INSERT INTO bureaux_vote (nom, localisation, lieu_id, numero_bureau) VALUES 
                    ('Bureau 1', 'Grande salle', {$lieu['id']}, 'Bureau 1'),
                    ('Bureau 2', 'Petite salle', {$lieu['id']}, 'Bureau 2');";
            } elseif ($lieu['nom'] == 'Maison des Associations') {
                $sql_bureaux .= "INSERT INTO bureaux_vote (nom, localisation, lieu_id, numero_bureau) VALUES 
                    ('Bureau 1', 'Salle A', {$lieu['id']}, 'Bureau 1'),
                    ('Bureau 2', 'Salle B', {$lieu['id']}, 'Bureau 2');";
            } elseif ($lieu['nom'] == 'École maternelle Les Tilleuls') {
                $sql_bureaux .= "INSERT INTO bureaux_vote (nom, localisation, lieu_id, numero_bureau) VALUES 
                    ('Bureau 1', 'Salle de classe', {$lieu['id']}, 'Bureau 1');";
            }
        }
        
        if ($sql_bureaux) {
            $pdo->exec($sql_bureaux);
            echo "✅ Bureaux de vote ajoutés avec succès !<br>";
        }
    } else {
        echo "ℹ️ Des bureaux existent déjà ($count_bureaux bureaux).<br>";
    }
    
    // Donner accès à tous les bureaux à l'agent1
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'agent1'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        // Supprimer les anciennes assignations
        $pdo->exec("DELETE FROM user_bureaux WHERE user_id = {$user['id']}");
        
        // Ajouter tous les bureaux
        $bureaux = $pdo->query("SELECT id FROM bureaux_vote")->fetchAll();
        $stmt = $pdo->prepare("INSERT INTO user_bureaux (user_id, bureau_id) VALUES (?, ?)");
        foreach ($bureaux as $bureau) {
            $stmt->execute([$user['id'], $bureau['id']]);
        }
        echo "✅ Accès aux bureaux configuré pour l'agent1.<br>";
    }
    
    echo "<br><strong style='color: green'>🎉 Installation terminée !</strong><br>";
    echo "<a href='saisie.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4F46E5; color: white; text-decoration: none; border-radius: 5px;'>➡️ Aller à la saisie des résultats</a>";
    
} catch (PDOException $e) {
    echo "<strong style='color: red'>Erreur :</strong> " . $e->getMessage();
}
?>