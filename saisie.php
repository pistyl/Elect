<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!estConnecte() || !estAgent()) {
    header('Location: login.php');
    exit();
}

// Initialisation des variables
$error = '';
$success = '';
$bureau_id = 0;
$lieu_id = 0;
$candidats = [];
$resultats_existants = [];
$stats_existantes = null;
$bureau_info = null;
$bureaux_lieu = [];

// Récupérer les paramètres d'URL
$url_bureau_id = isset($_GET['bureau_id']) ? intval($_GET['bureau_id']) : 0;
$url_lieu_id = isset($_GET['lieu_id']) ? intval($_GET['lieu_id']) : 0;

// Récupérer tous les lieux accessibles
function getLieuxAccessibles($pdo, $user_id, $role) {
    if ($role === 'admin') {
        $sql = "SELECT DISTINCT l.*, 
                       COUNT(DISTINCT b.id) as total_bureaux,
                       COUNT(DISTINCT CASE WHEN s.est_valide = 1 THEN b.id END) as bureaux_valides
                FROM lieux_vote l
                LEFT JOIN bureaux_vote b ON l.id = b.lieu_id
                LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
                GROUP BY l.id
                ORDER BY l.nom";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    } else {
        $sql = "SELECT DISTINCT l.*, 
                       COUNT(DISTINCT b.id) as total_bureaux,
                       COUNT(DISTINCT CASE WHEN s.est_valide = 1 THEN b.id END) as bureaux_valides
                FROM lieux_vote l
                LEFT JOIN bureaux_vote b ON l.id = b.lieu_id
                LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
                WHERE b.id IN (SELECT bureau_id FROM user_bureaux WHERE user_id = ?)
                GROUP BY l.id
                ORDER BY l.nom";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
    }
    return $stmt->fetchAll();
}

// Récupérer les bureaux d'un lieu
function getBureauxParLieu($pdo, $lieu_id, $user_id, $role) {
    if ($role === 'admin') {
        $sql = "SELECT b.*, s.est_valide, s.valide_le,
                       CASE WHEN s.est_valide = 1 THEN 'validé' ELSE 'non_validé' END as statut
                FROM bureaux_vote b
                LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
                WHERE b.lieu_id = ?
                ORDER BY b.numero_bureau, b.nom";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lieu_id]);
    } else {
        $sql = "SELECT b.*, s.est_valide, s.valide_le,
                       CASE WHEN s.est_valide = 1 THEN 'validé' ELSE 'non_validé' END as statut
                FROM bureaux_vote b
                LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
                WHERE b.lieu_id = ? 
                AND b.id IN (SELECT bureau_id FROM user_bureaux WHERE user_id = ?)
                ORDER BY b.numero_bureau, b.nom";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lieu_id, $user_id]);
    }
    return $stmt->fetchAll();
}

// Récupérer les candidats
function getCandidats($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM candidats WHERE actif = 1 OR actif IS NULL ORDER BY ordre_affichage, id");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Récupérer les élections
$elections = $pdo->query("SELECT * FROM elections WHERE est_active = 1 ORDER BY date_election DESC")->fetchAll();
$lieux = getLieuxAccessibles($pdo, $_SESSION['user_id'], $_SESSION['role']);

// Si un bureau_id est passé dans l'URL, trouver son lieu automatiquement
if ($url_bureau_id > 0) {
    $stmt = $pdo->prepare("SELECT lieu_id FROM bureaux_vote WHERE id = ?");
    $stmt->execute([$url_bureau_id]);
    $lieu = $stmt->fetch();
    if ($lieu) {
        $lieu_id = $lieu['lieu_id'];
        $bureau_id = $url_bureau_id;
    }
} elseif ($url_lieu_id > 0) {
    $lieu_id = $url_lieu_id;
}

// Si un lieu est sélectionné, récupérer ses bureaux
if ($lieu_id > 0) {
    $bureaux_lieu = getBureauxParLieu($pdo, $lieu_id, $_SESSION['user_id'], $_SESSION['role']);
}

// Si un bureau est sélectionné, charger ses données
if ($bureau_id > 0) {
    $stmt = $pdo->prepare("SELECT b.*, l.nom as lieu_nom FROM bureaux_vote b 
                           LEFT JOIN lieux_vote l ON b.lieu_id = l.id 
                           WHERE b.id = ?");
    $stmt->execute([$bureau_id]);
    $bureau_info = $stmt->fetch();
    
    if ($bureau_info) {
        $candidats = getCandidats($pdo);
        
        // Récupérer les résultats existants
        $stmt = $pdo->prepare("SELECT * FROM resultats WHERE bureau_id = ?");
        $stmt->execute([$bureau_id]);
        foreach($stmt->fetchAll() as $r) {
            $resultats_existants[$r['candidat_id']] = $r['nb_voix'];
        }
        
        // Récupérer les statistiques existantes
        $stmt = $pdo->prepare("SELECT * FROM statistiques_bureau WHERE bureau_id = ?");
        $stmt->execute([$bureau_id]);
        $stats_existantes = $stmt->fetch();
    }
} else {
    $candidats = getCandidats($pdo);
}

// Traitement du formulaire POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bureau_id'])) {
    $bureau_id = intval($_POST['bureau_id']);
    $voix = isset($_POST['voix']) ? $_POST['voix'] : [];
    $nb_inscrits = isset($_POST['nb_inscrits']) ? intval($_POST['nb_inscrits']) : 0;
    $nb_votants = isset($_POST['nb_votants']) ? intval($_POST['nb_votants']) : 0;
    $nb_nuls = isset($_POST['nb_nuls']) ? intval($_POST['nb_nuls']) : 0;
    $nb_blancs = isset($_POST['nb_blancs']) ? intval($_POST['nb_blancs']) : 0;
    $periode_saisie = isset($_POST['periode_saisie']) ? $_POST['periode_saisie'] : '1er tour';
    $election_id = isset($_POST['election_id']) && !empty($_POST['election_id']) ? intval($_POST['election_id']) : null;
    
    $total_voix = array_sum($voix);
    $votants_valides = $nb_votants - $nb_nuls - $nb_blancs;
    
    // Vérifier si déjà validé
    $stmt = $pdo->prepare("SELECT est_valide FROM statistiques_bureau WHERE bureau_id = ?");
    $stmt->execute([$bureau_id]);
    $deja_valide = $stmt->fetch();
    
    if ($deja_valide && $deja_valide['est_valide'] == 1) {
        $error = "Ce bureau a déjà été validé. Modification impossible.";
    } elseif ($total_voix != $votants_valides) {
        $error = "Erreur : Le total des voix ($total_voix) ne correspond pas aux votants valides ($votants_valides)";
    } elseif ($nb_votants > $nb_inscrits) {
        $error = "Erreur : Les votants ($nb_votants) ne peuvent pas dépasser les inscrits ($nb_inscrits)";
    } elseif ($nb_inscrits <= 0) {
        $error = "Erreur : Le nombre d'inscrits doit être supérieur à 0";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Sauvegarder les statistiques
            $stmt = $pdo->prepare("INSERT INTO statistiques_bureau (bureau_id, nb_inscrits, nb_votants, nb_nuls, nb_blancs, saisi_par, date_saisie, periode_saisie) 
                                   VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
                                   ON DUPLICATE KEY UPDATE 
                                   nb_inscrits = VALUES(nb_inscrits),
                                   nb_votants = VALUES(nb_votants),
                                   nb_nuls = VALUES(nb_nuls),
                                   nb_blancs = VALUES(nb_blancs),
                                   saisi_par = VALUES(saisi_par),
                                   periode_saisie = VALUES(periode_saisie),
                                   date_saisie = NOW(),
                                   est_valide = 0");
            $stmt->execute([$bureau_id, $nb_inscrits, $nb_votants, $nb_nuls, $nb_blancs, $_SESSION['user_id'], $periode_saisie]);
            
            // Sauvegarder les résultats par candidat
            foreach ($voix as $candidat_id => $nb_voix) {
                if ($nb_voix >= 0) {
                    $stmt = $pdo->prepare("INSERT INTO resultats (bureau_id, candidat_id, nb_voix, date_saisie) 
                                           VALUES (?, ?, ?, NOW())
                                           ON DUPLICATE KEY UPDATE nb_voix = VALUES(nb_voix), date_saisie = NOW()");
                    $stmt->execute([$bureau_id, $candidat_id, $nb_voix]);
                }
            }
            
            // Si election_id est fourni, mettre à jour le bureau
            if ($election_id) {
                $stmt = $pdo->prepare("UPDATE bureaux_vote SET election_id = ? WHERE id = ?");
                $stmt->execute([$election_id, $bureau_id]);
            }
            
            // Logger l'action
            logger($pdo, $_SESSION['user_id'], $bureau_id, 'saisie', [
                'inscrits' => $nb_inscrits,
                'votants' => $nb_votants,
                'voix' => $voix
            ]);
            
            $pdo->commit();
            $success = "Résultats enregistrés avec succès pour le bureau !";
            
            // Recharger les données
            $stmt = $pdo->prepare("SELECT * FROM resultats WHERE bureau_id = ?");
            $stmt->execute([$bureau_id]);
            $resultats_existants = [];
            foreach($stmt->fetchAll() as $r) {
                $resultats_existants[$r['candidat_id']] = $r['nb_voix'];
            }
            
            $stmt = $pdo->prepare("SELECT * FROM statistiques_bureau WHERE bureau_id = ?");
            $stmt->execute([$bureau_id]);
            $stats_existantes = $stmt->fetch();
            
            // Recharger les infos du bureau
            $stmt = $pdo->prepare("SELECT b.*, l.nom as lieu_nom FROM bureaux_vote b 
                                   LEFT JOIN lieux_vote l ON b.lieu_id = l.id 
                                   WHERE b.id = ?");
            $stmt->execute([$bureau_id]);
            $bureau_info = $stmt->fetch();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}

// Récupérer à nouveau les infos du bureau si nécessaire
if ($bureau_id > 0 && !$bureau_info) {
    $stmt = $pdo->prepare("SELECT b.*, l.nom as lieu_nom FROM bureaux_vote b 
                           LEFT JOIN lieux_vote l ON b.lieu_id = l.id 
                           WHERE b.id = ?");
    $stmt->execute([$bureau_id]);
    $bureau_info = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saisie des résultats - Centralisation Élections</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-indigo-700 text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <span class="text-2xl">🗳️</span>
                    <span class="font-bold text-xl">Saisie des résultats</span>
                </div>
                <div class="flex space-x-4">
                    <a href="dashboard.php" class="bg-gray-600 hover:bg-gray-700 px-4 py-2 rounded transition">📊 Dashboard</a>
                    <a href="resultats_bureaux.php" class="bg-purple-500 hover:bg-purple-600 px-4 py-2 rounded transition">🏢 Voir les bureaux</a>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded transition">Déconnexion</a>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container mx-auto px-6 py-8">
        <div class="max-w-5xl mx-auto">
            <!-- Message si pas de bureau sélectionné -->
            <?php if ($bureau_id == 0): ?>
                <!-- Étape 1 : Sélection du lieu -->
                <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                    <div class="bg-gradient-to-r from-indigo-500 to-purple-600 px-6 py-4">
                        <h1 class="text-2xl font-bold text-white">📝 Saisie des résultats</h1>
                        <p class="text-indigo-100">Étape 1 : Sélectionnez le lieu de vote</p>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($lieux)): ?>
                            <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded">
                                ⚠️ Aucun lieu de vote disponible. 
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <a href="admin/gerer_lieux_bureaux.php" class="text-yellow-800 underline">Cliquez ici pour créer des lieux et bureaux</a>
                                <?php else: ?>
                                    Contactez l'administrateur pour configurer les lieux de vote.
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php foreach($lieux as $lieu): ?>
                                    <div class="border rounded-lg p-4 cursor-pointer transition hover:shadow-md hover:bg-indigo-50" 
                                         onclick="window.location.href='?lieu_id=<?php echo $lieu['id']; ?>'">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h3 class="font-bold text-lg">🏢 <?php echo htmlspecialchars($lieu['nom']); ?></h3>
                                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($lieu['adresse']); ?></p>
                                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($lieu['code_postal'] . ' ' . $lieu['ville']); ?></p>
                                            </div>
                                            <div class="text-right">
                                                <span class="inline-block px-2 py-1 text-xs rounded <?php echo ($lieu['bureaux_valides'] ?? 0) == ($lieu['total_bureaux'] ?? 0) ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                    <?php echo ($lieu['bureaux_valides'] ?? 0); ?>/<?php echo ($lieu['total_bureaux'] ?? 0); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($lieu_id > 0 && $bureau_id == 0 && !empty($bureaux_lieu)): ?>
                <!-- Étape 2 : Sélection du bureau -->
                <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                    <div class="bg-gradient-to-r from-blue-500 to-cyan-600 px-6 py-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <h2 class="text-xl font-bold text-white">📍 Étape 2 : Choisissez le bureau de vote</h2>
                                <p class="text-blue-100">Lieu : <?php 
                                    $lieu_courant = array_filter($lieux, function($l) use ($lieu_id) { return $l['id'] == $lieu_id; });
                                    $lieu_courant = reset($lieu_courant);
                                    echo htmlspecialchars($lieu_courant['nom'] ?? '');
                                ?></p>
                            </div>
                            <a href="saisie.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded transition text-sm">
                                ← Changer de lieu
                            </a>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach($bureaux_lieu as $bureau): ?>
                                <div class="border rounded-lg p-4 cursor-pointer transition hover:shadow-md hover:bg-indigo-50 <?php echo $bureau['est_valide'] == 1 ? 'opacity-50' : ''; ?>" 
                                     onclick="<?php echo $bureau['est_valide'] == 1 ? 'alert(\'Ce bureau a déjà été validé\')' : "window.location.href='?lieu_id=$lieu_id&bureau_id=" . $bureau['id'] . "'"; ?>">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <div class="font-bold text-lg">
                                                <?php echo htmlspecialchars($bureau['numero_bureau'] ?: $bureau['nom']); ?>
                                            </div>
                                            <p class="text-sm text-gray-600">📍 <?php echo htmlspecialchars($bureau['localisation']); ?></p>
                                        </div>
                                        <div>
                                            <?php if ($bureau['est_valide'] == 1): ?>
                                                <span class="inline-block px-2 py-1 text-xs rounded bg-green-100 text-green-800">
                                                    ✓ Validé
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-block px-2 py-1 text-xs rounded bg-yellow-100 text-yellow-800">
                                                    ⏳ À saisir
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php elseif ($lieu_id > 0 && empty($bureaux_lieu)): ?>
                <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded mb-6">
                    ⚠️ Aucun bureau de vote n'est configuré pour ce lieu.
                    <div class="mt-2">
                        <a href="saisie.php" class="text-yellow-800 underline">← Retour à la sélection des lieux</a>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="admin/gerer_lieux_bureaux.php" class="text-yellow-800 underline ml-4">➕ Ajouter des bureaux</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($bureau_id > 0 && $bureau_info): ?>
                <!-- Étape 3 : Formulaire de saisie -->
                <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                    <div class="bg-gradient-to-r from-green-500 to-teal-600 px-6 py-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <h2 class="text-xl font-bold text-white">📊 Étape 3 : Saisie des résultats</h2>
                                <p class="text-green-100">
                                    <?php echo htmlspecialchars($bureau_info['lieu_nom']); ?> - 
                                    <?php echo htmlspecialchars($bureau_info['numero_bureau'] ?: $bureau_info['nom']); ?>
                                </p>
                                <p class="text-green-200 text-sm">📍 <?php echo htmlspecialchars($bureau_info['localisation']); ?></p>
                            </div>
                            <div class="text-right">
                                <a href="saisie.php?lieu_id=<?php echo $lieu_id; ?>" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded transition text-sm inline-block mb-2">
                                    ← Changer de bureau
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <?php if ($error): ?>
                            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                                <?php echo htmlspecialchars($success); ?>
                                <div class="mt-2">
                                    <a href="resultats_bureaux.php" class="text-green-800 underline">Voir tous les bureaux →</a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="saisieForm">
                            <input type="hidden" name="bureau_id" value="<?php echo $bureau_id; ?>">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">📋 Nombre d'inscrits *</label>
                                    <input type="number" name="nb_inscrits" id="nb_inscrits" required 
                                           value="<?php echo isset($stats_existantes['nb_inscrits']) ? $stats_existantes['nb_inscrits'] : ''; ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">✅ Nombre de votants *</label>
                                    <input type="number" name="nb_votants" id="nb_votants" required 
                                           value="<?php echo isset($stats_existantes['nb_votants']) ? $stats_existantes['nb_votants'] : ''; ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">❌ Bulletins nuls</label>
                                    <input type="number" name="nb_nuls" id="nb_nuls" required 
                                           value="<?php echo isset($stats_existantes['nb_nuls']) ? $stats_existantes['nb_nuls'] : '0'; ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">⚪ Bulletins blancs</label>
                                    <input type="number" name="nb_blancs" id="nb_blancs" required 
                                           value="<?php echo isset($stats_existantes['nb_blancs']) ? $stats_existantes['nb_blancs'] : '0'; ?>"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">📝 Période / Tour</label>
                                    <select name="periode_saisie" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                                        <option value="1er tour" <?php echo (isset($stats_existantes['periode_saisie']) && $stats_existantes['periode_saisie'] == '1er tour') ? 'selected' : ''; ?>>1er tour</option>
                                        <option value="2e tour" <?php echo (isset($stats_existantes['periode_saisie']) && $stats_existantes['periode_saisie'] == '2e tour') ? 'selected' : ''; ?>>2e tour</option>
                                        <option value="unique" <?php echo (isset($stats_existantes['periode_saisie']) && $stats_existantes['periode_saisie'] == 'unique') ? 'selected' : ''; ?>>Tour unique</option>
                                    </select>
                                </div>
                                <?php if (!empty($elections)): ?>
                                <div>
                                    <label class="block text-gray-700 font-semibold mb-2">🗳️ Élection</label>
                                    <select name="election_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                                        <option value="">-- Sélectionner --</option>
                                        <?php foreach($elections as $e): ?>
                                            <option value="<?php echo $e['id']; ?>" <?php echo (isset($bureau_info['election_id']) && $bureau_info['election_id'] == $e['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($e['nom']); ?> (<?php echo date('d/m/Y', strtotime($e['date_election'])); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-8">
                                <h2 class="text-xl font-bold mb-4">🗳️ Résultats par candidat</h2>
                                <div class="space-y-4">
                                    <?php foreach($candidats as $candidat): ?>
                                        <div class="border rounded-lg p-4 hover:shadow-md transition">
                                            <label class="flex justify-between items-center flex-wrap gap-4">
                                                <div>
                                                    <span class="font-semibold text-lg"><?php echo htmlspecialchars($candidat['prenom'] . ' ' . $candidat['nom']); ?></span>
                                                    <span class="text-sm text-gray-600 ml-2">(<?php echo htmlspecialchars($candidat['parti']); ?>)</span>
                                                </div>
                                                <input type="number" 
                                                       name="voix[<?php echo $candidat['id']; ?>]" 
                                                       value="<?php echo isset($resultats_existants[$candidat['id']]) ? $resultats_existants[$candidat['id']] : '0'; ?>"
                                                       class="w-40 px-3 py-2 border border-gray-300 rounded-lg text-right text-lg font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                                <div class="grid grid-cols-2 gap-4 text-center">
                                    <div>
                                        <div class="text-sm text-gray-600">Total voix saisis</div>
                                        <div class="text-2xl font-bold" id="totalVoix">0</div>
                                    </div>
                                    <div>
                                        <div class="text-sm text-gray-600">Votants valides</div>
                                        <div class="text-2xl font-bold" id="votantsValides">0</div>
                                    </div>
                                </div>
                                <div id="validationMessage" class="text-center mt-2"></div>
                            </div>
                            
                            <button type="submit" id="submitBtn" 
                                    class="w-full bg-green-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-green-700 transition duration-200">
                                💾 Enregistrer les résultats
                            </button>
                        </form>
                        
                        <div class="mt-4 text-center">
                            <a href="admin/upload_pv.php?bureau_id=<?php echo $bureau_id; ?>" 
                               class="text-indigo-600 hover:text-indigo-800 text-sm">
                                📸 Uploader la photo du PV après validation
                            </a>
                        </div>
                    </div>
                </div>
            <?php elseif ($bureau_id > 0 && !$bureau_info): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded">
                    Bureau non trouvé ou accès non autorisé.
                    <div class="mt-2">
                        <a href="saisie.php" class="text-red-800 underline">← Retour à la sélection des bureaux</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function calculateTotals() {
            const voixInputs = document.querySelectorAll('input[name^="voix["]');
            let totalVoix = 0;
            voixInputs.forEach(input => {
                totalVoix += parseInt(input.value) || 0;
            });
            
            const nbVotants = parseInt(document.getElementById('nb_votants')?.value) || 0;
            const nbNuls = parseInt(document.getElementById('nb_nuls')?.value) || 0;
            const nbBlancs = parseInt(document.getElementById('nb_blancs')?.value) || 0;
            const votantsValides = nbVotants - nbNuls - nbBlancs;
            
            const totalVoixSpan = document.getElementById('totalVoix');
            const votantsValidesSpan = document.getElementById('votantsValides');
            
            if (totalVoixSpan) totalVoixSpan.textContent = totalVoix;
            if (votantsValidesSpan) votantsValidesSpan.textContent = votantsValides;
            
            const validationMsg = document.getElementById('validationMessage');
            const submitBtn = document.getElementById('submitBtn');
            
            if (totalVoix !== votantsValides) {
                if (validationMsg) validationMsg.innerHTML = '<span class="text-red-600 font-semibold">⚠️ Le total des voix ne correspond pas aux votants valides !</span>';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                }
            } else if (votantsValides > 0 && totalVoix === votantsValides) {
                if (validationMsg) validationMsg.innerHTML = '<span class="text-green-600 font-semibold">✓ Total des voix vérifié</span>';
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            } else {
                if (validationMsg) validationMsg.innerHTML = '';
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        }
        
        // Attacher les événements après le chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('#nb_inscrits, #nb_votants, #nb_nuls, #nb_blancs, input[name^="voix["]');
            inputs.forEach(input => {
                input.addEventListener('input', calculateTotals);
            });
            calculateTotals();
        });
    </script>
</body>
</html>