<?php
require_once 'config/database.php';

// Mettre à jour toutes les statistiques comme validées
$pdo->exec("UPDATE statistiques_bureau SET est_valide = 1 WHERE est_valide = 0 OR est_valide IS NULL");

// Vérifier le résultat
$stmt = $pdo->query("SELECT COUNT(*) as count, SUM(nb_inscrits) as total FROM statistiques_bureau WHERE est_valide = 1");
$result = $stmt->fetch();

echo "✅ Mise à jour terminée !<br>";
echo "Nombre de bureaux avec statistiques: " . $result['count'] . "<br>";
echo "Total inscrits: " . ($result['total'] ?? 0) . "<br>";
echo "<br><a href='dashboard.php'>➡️ Voir le tableau de bord</a>";
?>