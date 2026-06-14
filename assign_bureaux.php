<?php
require_once 'config/database.php';

// Donner accès à tous les bureaux à l'agent1 (id=1)
$pdo->exec("DELETE FROM user_bureaux WHERE user_id = 1");

$stmt = $pdo->prepare("INSERT INTO user_bureaux (user_id, bureau_id) VALUES (1, ?)");
$bureaux = $pdo->query("SELECT id FROM bureaux_vote")->fetchAll();

foreach($bureaux as $bureau) {
    $stmt->execute([$bureau['id']]);
}

echo "✅ L'agent1 a maintenant accès à tous les bureaux.<br>";
echo "<a href='saisie.php'>➡️ Aller à la saisie</a>";
?>