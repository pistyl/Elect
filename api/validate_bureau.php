<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!estConnecte() || !estSuperviseur()) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$bureau_id = $_POST['bureau_id'] ?? 0;

try {
    $stmt = $pdo->prepare("UPDATE statistiques_bureau 
                           SET est_valide = 1, valide_le = NOW() 
                           WHERE bureau_id = ? AND est_valide = 0");
    $stmt->execute([$bureau_id]);
    
    if ($stmt->rowCount() > 0) {
        logger($pdo, $_SESSION['user_id'], $bureau_id, 'validation', ['bureau_valide' => $bureau_id]);
        echo json_encode(['success' => true, 'message' => 'Bureau validé avec succès']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Bureau déjà validé ou inexistant']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>