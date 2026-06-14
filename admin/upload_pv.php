<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!estConnecte()) {
    header('Location: ../login.php');
    exit();
}

// Récupérer le bureau_id depuis l'URL ou la session
$bureau_id = isset($_GET['bureau_id']) ? intval($_GET['bureau_id']) : ($_SESSION['bureau_temporaire'] ?? 0);

if ($bureau_id == 0) {
    die("Aucun bureau sélectionné. <a href='../saisie.php'>Retour à la saisie</a>");
}

// ... reste du code inchangé ...
?>