<?php
function estConnecte() {
    return isset($_SESSION['user_id']);
}

function estAgent() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'agent';
}

function estSuperviseur() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'superviseur' || $_SESSION['role'] === 'admin');
}

function logger($pdo, $user_id, $bureau_id, $action, $details) {
    $stmt = $pdo->prepare("INSERT INTO logs_saisie (user_id, bureau_id, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $bureau_id, $action, json_encode($details), $_SERVER['REMOTE_ADDR']]);
}

function verifierDoublonBureau($pdo, $bureau_id) {
    $stmt = $pdo->prepare("SELECT est_valide FROM statistiques_bureau WHERE bureau_id = ?");
    $stmt->execute([$bureau_id]);
    $result = $stmt->fetch();
    return $result && $result['est_valide'] == 1;
}

function getResultatsGlobaux($pdo) {
    $sql = "SELECT 
                c.id, 
                c.nom, 
                c.prenom, 
                c.parti,
                COALESCE(SUM(r.nb_voix), 0) as total_voix
            FROM candidats c
            LEFT JOIN resultats r ON c.id = r.candidat_id
            LEFT JOIN statistiques_bureau s ON r.bureau_id = s.bureau_id
            GROUP BY c.id, c.nom, c.prenom, c.parti
            ORDER BY total_voix DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $resultats = $stmt->fetchAll();
    
    // Calculer le total des voix valides
    $total_valides = 0;
    foreach($resultats as $r) {
        $total_valides += $r['total_voix'];
    }
    
    // Calculer les pourcentages
    foreach($resultats as &$r) {
        $r['pourcentage'] = $total_valides > 0 ? round(($r['total_voix'] / $total_valides) * 100, 2) : 0;
    }
    
    return $resultats;
}

function getStatistiquesGlobales($pdo) {
    $sql = "SELECT 
                COALESCE(SUM(nb_inscrits), 0) as total_inscrits,
                COALESCE(SUM(nb_votants), 0) as total_votants,
                COALESCE(SUM(nb_nuls), 0) as total_nuls,
                COALESCE(SUM(nb_blancs), 0) as total_blancs,
                COALESCE(SUM(nb_votants - nb_nuls - nb_blancs), 0) as total_valides
            FROM statistiques_bureau
            WHERE est_valide = 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetch();
}
?>