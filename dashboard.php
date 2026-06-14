<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fonction pour récupérer TOUS les résultats sans condition de validation
function getTousLesResultats($pdo) {
    $sql = "SELECT 
                c.id,
                c.nom,
                c.prenom,
                c.parti,
                COALESCE(SUM(r.nb_voix), 0) as total_voix
            FROM candidats c
            LEFT JOIN resultats r ON c.id = r.candidat_id
            GROUP BY c.id
            ORDER BY total_voix DESC";
    
    $result = $pdo->query($sql);
    $data = $result->fetchAll(PDO::FETCH_ASSOC);
    
    $total_general = 0;
    foreach($data as $row) {
        $total_general += $row['total_voix'];
    }
    
    foreach($data as &$row) {
        $row['pourcentage'] = $total_general > 0 ? round(($row['total_voix'] / $total_general) * 100, 2) : 0;
    }
    
    return ['data' => $data, 'total' => $total_general];
}

// Fonction pour récupérer les stats de TOUS les bureaux
function getToutesLesStats($pdo) {
    $sql = "SELECT 
                COALESCE(SUM(nb_inscrits), 0) as total_inscrits,
                COALESCE(SUM(nb_votants), 0) as total_votants,
                COALESCE(SUM(nb_nuls), 0) as total_nuls,
                COALESCE(SUM(nb_blancs), 0) as total_blancs
            FROM statistiques_bureau";
    
    $result = $pdo->query($sql);
    $stats = $result->fetch(PDO::FETCH_ASSOC);
    
    $stats['taux_participation'] = $stats['total_inscrits'] > 0 
        ? round(($stats['total_votants'] / $stats['total_inscrits']) * 100, 2) 
        : 0;
    
    return $stats;
}

// Récupérer les données
$resultats = getTousLesResultats($pdo);
$stats_globales = getToutesLesStats($pdo);

// Récupérer les résultats par bureau
$sql = "SELECT 
            b.id as bureau_id,
            b.nom as bureau_nom,
            b.localisation,
            b.numero_bureau,
            l.nom as lieu_nom,
            s.nb_inscrits,
            s.nb_votants,
            s.nb_nuls,
            s.nb_blancs,
            s.est_valide,
            c.id as candidat_id,
            c.nom as candidat_nom,
            c.prenom as candidat_prenom,
            c.parti,
            COALESCE(r.nb_voix, 0) as nb_voix
        FROM bureaux_vote b
        LEFT JOIN lieux_vote l ON b.lieu_id = l.id
        LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
        CROSS JOIN candidats c
        LEFT JOIN resultats r ON b.id = r.bureau_id AND c.id = r.candidat_id
        ORDER BY b.id, c.id";

$result = $pdo->query($sql);
$rows = $result->fetchAll();

$bureaux_resultats = [];
foreach($rows as $row) {
    if (!isset($bureaux_resultats[$row['bureau_id']])) {
        $bureaux_resultats[$row['bureau_id']] = [
            'id' => $row['bureau_id'],
            'nom' => $row['bureau_nom'],
            'numero' => $row['numero_bureau'],
            'lieu_nom' => $row['lieu_nom'],
            'localisation' => $row['localisation'],
            'inscrits' => $row['nb_inscrits'],
            'votants' => $row['nb_votants'],
            'nuls' => $row['nb_nuls'],
            'blancs' => $row['nb_blancs'],
            'est_valide' => $row['est_valide'],
            'candidats' => []
        ];
    }
    
    $bureaux_resultats[$row['bureau_id']]['candidats'][] = [
        'id' => $row['candidat_id'],
        'nom' => $row['candidat_nom'],
        'prenom' => $row['candidat_prenom'],
        'parti' => $row['parti'],
        'voix' => $row['nb_voix']
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Centralisation Élections</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .stat-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.15);
        }
        
        .bureau-card {
            transition: all 0.3s ease;
        }
        
        .bureau-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        .progress-bar {
            transition: width 1s ease-in-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        
        .hover-scale {
            transition: transform 0.2s ease;
        }
        
        .hover-scale:hover {
            transform: scale(1.02);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100">
    <!-- Navigation -->
    <nav class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-xl sticky top-0 z-50">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center flex-wrap gap-4">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                        <i class="fas fa-vote-yea text-2xl"></i>
                    </div>
                    <div>
                        <span class="font-bold text-xl tracking-tight">Centralisation Élections</span>
                        <p class="text-xs text-indigo-200">Système officiel de centralisation</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3 flex-wrap gap-2">
                    <div class="bg-white/20 backdrop-blur-sm rounded-lg px-4 py-2 flex items-center space-x-2">
                        <i class="fas fa-user-circle"></i>
                        <span class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['nom_complet'] ?? $_SESSION['username']); ?></span>
                        <span class="text-xs bg-white/30 px-2 py-0.5 rounded-full"><?php echo $_SESSION['role']; ?></span>
                    </div>
                    <?php if ($_SESSION['role'] === 'agent'): ?>
                        <a href="saisie.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                            <i class="fas fa-pen-alt"></i>
                            <span>Saisir</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="admin/gerer_lieux_bureaux.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                            <i class="fas fa-building"></i>
                            <span>Gérer</span>
                        </a>
                    <?php endif; ?>
                    <a href="resultats_bureaux.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                        <i class="fas fa-chart-bar"></i>
                        <span>Bureaux</span>
                    </a>
                    <a href="logout.php" class="bg-red-500/80 hover:bg-red-600 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Quitter</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-8">
        <!-- Filtres -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 fade-in-up">
            <div class="flex items-center space-x-2 mb-4">
                <i class="fas fa-filter text-indigo-600"></i>
                <h3 class="font-semibold text-gray-700">Filtrer les résultats</h3>
            </div>
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt mr-1 text-indigo-500"></i> Élection
                    </label>
                    <select name="election_id" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        <option value="">Toutes les élections</option>
                        <?php
                        $elections = $pdo->query("SELECT * FROM elections ORDER BY date_election DESC")->fetchAll();
                        foreach($elections as $e):
                            $selected = (isset($_GET['election_id']) && $_GET['election_id'] == $e['id']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $e['id']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($e['nom']); ?> (<?php echo date('d/m/Y', strtotime($e['date_election'])); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-clock mr-1 text-indigo-500"></i> Période
                    </label>
                    <select name="periode" class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        <option value="">Tous les tours</option>
                        <option value="1er tour" <?php echo (isset($_GET['periode']) && $_GET['periode'] == '1er tour') ? 'selected' : ''; ?>>1er tour</option>
                        <option value="2e tour" <?php echo (isset($_GET['periode']) && $_GET['periode'] == '2e tour') ? 'selected' : ''; ?>>2e tour</option>
                        <option value="unique" <?php echo (isset($_GET['periode']) && $_GET['periode'] == 'unique') ? 'selected' : ''; ?>>Tour unique</option>
                    </select>
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-xl transition-all duration-200 flex items-center space-x-2">
                    <i class="fas fa-search"></i>
                    <span>Filtrer</span>
                </button>
                <?php if (isset($_GET['election_id']) || isset($_GET['periode'])): ?>
                    <a href="dashboard.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 rounded-xl transition flex items-center space-x-1">
                        <i class="fas fa-times"></i>
                        <span>Réinitialiser</span>
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Cartes statistiques -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card bg-white rounded-2xl shadow-lg p-6 border-l-4 border-indigo-500 fade-in-up" style="animation-delay: 0.1s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Total inscrits</p>
                        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($stats_globales['total_inscrits']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-users text-2xl text-indigo-600"></i>
                    </div>
                </div>
                <div class="mt-3 text-xs text-gray-400">
                    <i class="fas fa-check-circle text-green-500"></i> Mise à jour en temps réel
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-2xl shadow-lg p-6 border-l-4 border-green-500 fade-in-up" style="animation-delay: 0.2s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Total votants</p>
                        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($stats_globales['total_votants']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-check-circle text-2xl text-green-600"></i>
                    </div>
                </div>
                <div class="mt-3 text-xs text-gray-400">
                    <i class="fas fa-percent"></i> Taux: <?php echo $stats_globales['taux_participation']; ?>%
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-2xl shadow-lg p-6 border-l-4 border-blue-500 fade-in-up" style="animation-delay: 0.3s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Participation</p>
                        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo $stats_globales['taux_participation']; ?>%</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-chart-line text-2xl text-blue-600"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-blue-600 h-2 rounded-full progress-bar" style="width: <?php echo min($stats_globales['taux_participation'], 100); ?>%"></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-2xl shadow-lg p-6 border-l-4 border-purple-500 fade-in-up" style="animation-delay: 0.4s">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Suffrages exprimés</p>
                        <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($resultats['total']); ?></p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-vote-yea text-2xl text-purple-600"></i>
                    </div>
                </div>
                <div class="mt-3 text-xs text-gray-400">
                    <i class="fas fa-chart-pie"></i> Valides / Exprimés
                </div>
            </div>
        </div>

        <!-- Graphique et classement -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <div class="bg-white rounded-2xl shadow-lg p-6 fade-in-up" style="animation-delay: 0.5s">
                <div class="flex items-center space-x-2 mb-4 pb-3 border-b">
                    <i class="fas fa-chart-bar text-2xl text-indigo-600"></i>
                    <h2 class="text-xl font-bold text-gray-800">Résultats par candidat</h2>
                </div>
                <?php if ($resultats['total'] == 0): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-chart-simple text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Aucun résultat n'a encore été saisi.</p>
                        <a href="saisie.php" class="inline-block mt-4 text-indigo-600 hover:text-indigo-700 font-medium">
                            <i class="fas fa-plus-circle"></i> Commencer la saisie
                        </a>
                    </div>
                <?php else: ?>
                    <div class="chart-container">
                        <canvas id="electionChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="bg-white rounded-2xl shadow-lg p-6 fade-in-up" style="animation-delay: 0.6s">
                <div class="flex items-center space-x-2 mb-4 pb-3 border-b">
                    <i class="fas fa-trophy text-2xl text-yellow-500"></i>
                    <h2 class="text-xl font-bold text-gray-800">Classement des candidats</h2>
                </div>
                <?php if ($resultats['total'] == 0): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-hourglass-half text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">En attente des résultats...</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4 max-h-96 overflow-y-auto pr-2">
                        <?php foreach($resultats['data'] as $index => $candidat): ?>
                            <div class="border-b pb-3 hover:bg-gray-50 transition rounded-lg p-2">
                                <div class="flex justify-between items-center mb-2">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-white font-bold text-sm
                                            <?php echo $index == 0 ? 'bg-yellow-500' : ($index == 1 ? 'bg-gray-400' : ($index == 2 ? 'bg-orange-500' : 'bg-indigo-500')); ?>">
                                            <?php echo $index + 1; ?>
                                        </div>
                                        <div>
                                            <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($candidat['prenom'] . ' ' . $candidat['nom']); ?></span>
                                            <span class="text-sm text-gray-500 ml-2">(<?php echo htmlspecialchars($candidat['parti']); ?>)</span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-2xl font-bold text-indigo-600"><?php echo number_format($candidat['total_voix']); ?></span>
                                        <span class="text-sm text-gray-500"> voix</span>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <div class="flex-1 bg-gray-200 rounded-full h-2">
                                        <div class="bg-indigo-600 h-2 rounded-full progress-bar" style="width: <?php echo $candidat['pourcentage']; ?>%"></div>
                                    </div>
                                    <span class="text-sm font-medium text-gray-600"><?php echo $candidat['pourcentage']; ?>%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Résultats par lieu -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 fade-in-up" style="animation-delay: 0.7s">
            <div class="flex items-center space-x-2 mb-4 pb-3 border-b">
                <i class="fas fa-map-marker-alt text-2xl text-indigo-600"></i>
                <h2 class="text-xl font-bold text-gray-800">Résultats par lieu de vote</h2>
            </div>
            
            <?php
            $sql_lieux = "SELECT 
                            l.id, l.nom, l.ville,
                            COUNT(DISTINCT b.id) as total_bureaux,
                            SUM(s.nb_inscrits) as total_inscrits,
                            SUM(s.nb_votants) as total_votants,
                            SUM(s.nb_nuls) as total_nuls,
                            SUM(s.nb_blancs) as total_blancs
                        FROM lieux_vote l
                        LEFT JOIN bureaux_vote b ON l.id = b.lieu_id
                        LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
                        GROUP BY l.id
                        ORDER BY l.nom";
            
            $lieux_resultats = $pdo->query($sql_lieux)->fetchAll();
            ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach($lieux_resultats as $lieu): ?>
                    <div class="border rounded-xl p-5 hover-scale transition-all duration-200 hover:shadow-lg">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <h3 class="font-bold text-lg text-gray-800">
                                    <i class="fas fa-building mr-2 text-indigo-500"></i>
                                    <?php echo htmlspecialchars($lieu['nom']); ?>
                                </h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    <i class="fas fa-city mr-1"></i>
                                    <?php echo htmlspecialchars($lieu['ville']); ?>
                                </p>
                            </div>
                            <span class="px-2 py-1 bg-indigo-100 text-indigo-700 text-xs rounded-lg font-semibold">
                                <?php echo $lieu['total_bureaux']; ?> bureau(x)
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-3 gap-3 mt-4 pt-3 border-t">
                            <div class="text-center">
                                <div class="text-xl font-bold text-indigo-600"><?php echo number_format($lieu['total_inscrits'] ?? 0); ?></div>
                                <div class="text-xs text-gray-500">Inscrits</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-green-600"><?php echo number_format($lieu['total_votants'] ?? 0); ?></div>
                                <div class="text-xs text-gray-500">Votants</div>
                            </div>
                            <div class="text-center">
                                <div class="text-xl font-bold text-blue-600">
                                    <?php 
                                    $taux = ($lieu['total_inscrits'] ?? 0) > 0 
                                        ? round((($lieu['total_votants'] ?? 0) / ($lieu['total_inscrits'] ?? 1)) * 100, 1) 
                                        : 0;
                                    echo $taux; ?>%
                                </div>
                                <div class="text-xs text-gray-500">Participation</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Résultats détaillés par bureau -->
        <div class="bg-white rounded-2xl shadow-lg p-6 fade-in-up" style="animation-delay: 0.8s">
            <div class="flex items-center justify-between mb-4 pb-3 border-b flex-wrap gap-4">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-door-open text-2xl text-indigo-600"></i>
                    <h2 class="text-xl font-bold text-gray-800">Résultats par bureau de vote</h2>
                </div>
                <a href="resultats_bureaux.php" class="text-indigo-600 hover:text-indigo-700 font-medium flex items-center space-x-1">
                    <span>Voir tous les bureaux</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <?php if (empty($bureaux_resultats)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-door-closed text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Aucun bureau configuré.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <?php 
                    $bureaux_affiches = array_slice($bureaux_resultats, 0, 4);
                    foreach($bureaux_affiches as $bureau): 
                    ?>
                        <div class="border rounded-xl overflow-hidden hover-scale transition-all duration-200">
                            <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-5 py-3 border-b">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h3 class="font-bold text-gray-800">
                                            <?php if ($bureau['lieu_nom']): ?>
                                                <span class="text-sm text-indigo-600"><?php echo htmlspecialchars($bureau['lieu_nom']); ?></span><br>
                                            <?php endif; ?>
                                            <span class="text-lg"><?php echo htmlspecialchars($bureau['numero'] ?: $bureau['nom']); ?></span>
                                        </h3>
                                        <p class="text-xs text-gray-500 mt-1">
                                            <i class="fas fa-location-dot mr-1"></i>
                                            <?php echo htmlspecialchars($bureau['localisation']); ?>
                                        </p>
                                    </div>
                                    <?php if ($bureau['est_valide'] == 1): ?>
                                        <span class="px-2 py-1 bg-green-100 text-green-700 rounded-lg text-xs font-semibold">
                                            <i class="fas fa-check-circle mr-1"></i> Validé
                                        </span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-lg text-xs font-semibold">
                                            <i class="fas fa-hourglass-half mr-1"></i> En attente
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="p-5">
                                <div class="grid grid-cols-4 gap-3 mb-5 pb-3 border-b">
                                    <div class="text-center">
                                        <div class="text-lg font-bold text-gray-700"><?php echo number_format($bureau['inscrits'] ?? 0); ?></div>
                                        <div class="text-xs text-gray-500">Inscrits</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-lg font-bold text-gray-700"><?php echo number_format($bureau['votants'] ?? 0); ?></div>
                                        <div class="text-xs text-gray-500">Votants</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-lg font-bold text-gray-700"><?php echo number_format($bureau['nuls'] ?? 0); ?></div>
                                        <div class="text-xs text-gray-500">Nuls</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-lg font-bold text-gray-700"><?php echo number_format($bureau['blancs'] ?? 0); ?></div>
                                        <div class="text-xs text-gray-500">Blancs</div>
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-3 gap-3">
                                    <?php foreach($bureau['candidats'] as $candidat): ?>
                                        <div class="bg-gray-50 rounded-lg p-2 text-center">
                                            <div class="font-semibold text-sm"><?php echo htmlspecialchars($candidat['prenom'] . ' ' . $candidat['nom']); ?></div>
                                            <div class="text-lg font-bold text-indigo-600 mt-1"><?php echo number_format($candidat['voix']); ?></div>
                                            <div class="text-xs text-gray-500">voix</div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <a href="detail_bureau.php?id=<?php echo $bureau['id']; ?>" 
                                   class="block text-center mt-4 text-indigo-600 hover:text-indigo-700 text-sm font-medium">
                                    Voir les détails <i class="fas fa-chevron-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
    <?php if ($resultats['total'] > 0): ?>
        const ctx = document.getElementById('electionChart').getContext('2d');
        const chartData = <?php echo json_encode($resultats['data']); ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartData.map(c => `${c.prenom} ${c.nom}`),
                datasets: [{
                    label: 'Nombre de voix',
                    data: chartData.map(c => c.total_voix),
                    backgroundColor: 'rgba(99, 102, 241, 0.7)',
                    borderColor: 'rgba(99, 102, 241, 1)',
                    borderWidth: 2,
                    borderRadius: 8,
                    barPercentage: 0.65,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: { family: 'Inter', size: 12 },
                            usePointStyle: true,
                            boxWidth: 8
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                let value = context.raw;
                                let total = chartData.reduce((sum, c) => sum + c.total_voix, 0);
                                let percentage = total > 0 ? ((value / total) * 100).toFixed(2) : 0;
                                return `${context.dataset.label}: ${value.toLocaleString()} voix (${percentage}%)`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        title: {
                            display: true,
                            text: 'Nombre de voix',
                            font: { family: 'Inter', weight: '500', size: 12 }
                        },
                        ticks: { callback: function(value) { return value.toLocaleString(); } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    <?php endif; ?>
    </script>
</body>
</html>