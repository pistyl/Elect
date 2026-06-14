<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!estConnecte()) {
    header('Location: login.php');
    exit();
}

// Récupérer tous les lieux avec leurs bureaux
$sql_lieux = "SELECT 
                l.id, 
                l.nom, 
                l.adresse, 
                l.ville,
                l.code_postal,
                COUNT(DISTINCT b.id) as total_bureaux,
                COUNT(DISTINCT CASE WHEN s.est_valide = 1 THEN b.id END) as bureaux_valides,
                SUM(s.nb_inscrits) as total_inscrits,
                SUM(s.nb_votants) as total_votants
            FROM lieux_vote l
            LEFT JOIN bureaux_vote b ON l.id = b.lieu_id
            LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
            GROUP BY l.id
            ORDER BY l.nom";

$lieux = $pdo->query($sql_lieux)->fetchAll();

// Récupérer tous les bureaux pour l'affichage alternatif
$sql_bureaux = "SELECT 
                    b.id, 
                    b.nom, 
                    b.numero_bureau, 
                    b.localisation,
                    b.election_id,
                    l.nom as lieu_nom,
                    l.id as lieu_id,
                    s.nb_inscrits,
                    s.nb_votants,
                    s.nb_nuls,
                    s.nb_blancs,
                    s.est_valide,
                    s.valide_le,
                    s.periode_saisie,
                    e.nom as election_nom,
                    e.date_election
                FROM bureaux_vote b
                LEFT JOIN lieux_vote l ON b.lieu_id = l.id
                LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
                LEFT JOIN elections e ON b.election_id = e.id
                WHERE (b.actif = 1 OR b.actif IS NULL)
                ORDER BY l.nom, b.numero_bureau";

$bureaux = $pdo->query($sql_bureaux)->fetchAll();

// Récupérer les élections pour le filtre
$elections = $pdo->query("SELECT * FROM elections ORDER BY date_election DESC")->fetchAll();
$election_active = $pdo->query("SELECT * FROM elections WHERE est_active = 1")->fetch();

// Gestion du filtre
$filter_election = isset($_GET['election_id']) ? intval($_GET['election_id']) : 0;
$filter_statut = isset($_GET['statut']) ? $_GET['statut'] : '';

// Appliquer les filtres
$bureaux_filtres = $bureaux;
if ($filter_election > 0) {
    $bureaux_filtres = array_filter($bureaux_filtres, function($b) use ($filter_election) {
        return $b['election_id'] == $filter_election;
    });
}
if ($filter_statut === 'valide') {
    $bureaux_filtres = array_filter($bureaux_filtres, function($b) {
        return $b['est_valide'] == 1;
    });
} elseif ($filter_statut === 'non_valide') {
    $bureaux_filtres = array_filter($bureaux_filtres, function($b) {
        return $b['est_valide'] != 1;
    });
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats par bureau - Centralisation Élections</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .btn-bureau {
            transition: all 0.3s ease;
        }
        .btn-bureau:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .btn-valide {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        .btn-partiel {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        .btn-non-saisi {
            background: linear-gradient(135deg, #6b7280, #4b5563);
        }
    </style>
</head>
<body class="bg-gray-100">
    <nav class="bg-indigo-700 text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center flex-wrap gap-4">
                <div class="flex items-center space-x-4">
                    <span class="text-2xl">🗳️</span>
                    <span class="font-bold text-xl">Résultats par bureau</span>
                </div>
                <div class="flex space-x-4 flex-wrap gap-2">
                    <a href="dashboard.php" class="hover:bg-indigo-600 px-4 py-2 rounded transition">📊 Dashboard global</a>
                    <a href="saisie.php" class="bg-green-500 hover:bg-green-600 px-4 py-2 rounded transition">📝 Saisir résultats</a>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded transition">Déconnexion</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">📍 Résultats par bureau de vote</h1>
            <p class="text-gray-600">Cliquez sur un bureau pour voir ses résultats détaillés</p>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-lg shadow p-4 mb-8">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium mb-1">📅 Filtrer par élection</label>
                    <select name="election_id" class="px-4 py-2 border rounded-lg">
                        <option value="0">Toutes les élections</option>
                        <?php foreach($elections as $e): ?>
                            <option value="<?php echo $e['id']; ?>" <?php echo ($filter_election == $e['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($e['nom']); ?> (<?php echo date('d/m/Y', strtotime($e['date_election'])); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">📊 Filtrer par statut</label>
                    <select name="statut" class="px-4 py-2 border rounded-lg">
                        <option value="">Tous les bureaux</option>
                        <option value="valide" <?php echo ($filter_statut === 'valide') ? 'selected' : ''; ?>>Validés</option>
                        <option value="non_valide" <?php echo ($filter_statut === 'non_valide') ? 'selected' : ''; ?>>Non validés</option>
                    </select>
                </div>
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">
                    Filtrer
                </button>
                <?php if ($filter_election > 0 || $filter_statut !== ''): ?>
                    <a href="resultats_bureaux.php" class="text-gray-600 hover:text-gray-800 px-4 py-2">Réinitialiser</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Élection active -->
        <?php if ($election_active && $filter_election == 0): ?>
            <div class="bg-blue-50 border-l-4 border-blue-500 text-blue-700 p-4 mb-6 rounded">
                <div class="font-bold">📅 Élection en cours :</div>
                <div><?php echo htmlspecialchars($election_active['nom']); ?> - <?php echo date('d/m/Y', strtotime($election_active['date_election'])); ?></div>
            </div>
        <?php endif; ?>

        <!-- Affichage par lieu (section avec boutons) -->
        <?php foreach($lieux as $lieu): ?>
            <?php
            // Compter les bureaux de ce lieu après filtres
            $bureaux_lieu_filtres = array_filter($bureaux_filtres, function($b) use ($lieu) {
                return $b['lieu_id'] == $lieu['id'];
            });
            if (empty($bureaux_lieu_filtres)) continue;
            ?>
            <div class="mb-12">
                <div class="flex justify-between items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h2 class="text-2xl font-bold text-indigo-800">🏢 <?php echo htmlspecialchars($lieu['nom']); ?></h2>
                        <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($lieu['adresse'] . ' - ' . $lieu['code_postal'] . ' ' . $lieu['ville']); ?></p>
                    </div>
                    <div class="text-right">
                        <span class="inline-block px-3 py-1 bg-gray-200 rounded-full text-sm">
                            📊 <?php echo count($bureaux_lieu_filtres); ?> bureaux
                        </span>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <?php foreach($bureaux_lieu_filtres as $bureau): 
                        $statut = $bureau['est_valide'] == 1 ? 'valide' : ($bureau['nb_votants'] > 0 ? 'partiel' : 'non_saisi');
                        $bg_class = $statut == 'valide' ? 'btn-valide' : ($statut == 'partiel' ? 'btn-partiel' : 'btn-non-saisi');
                        $statut_text = $statut == 'valide' ? '✓ Validé' : ($statut == 'partiel' ? '⏳ En cours' : '📝 Non saisi');
                    ?>
                        <a href="detail_bureau.php?id=<?php echo $bureau['id']; ?>" 
                           class="btn-bureau <?php echo $bg_class; ?> text-white rounded-lg p-4 shadow-md block">
                            <div class="text-center">
                                <div class="text-2xl font-bold mb-1">
                                    <?php echo htmlspecialchars($bureau['numero_bureau'] ?: $bureau['nom']); ?>
                                </div>
                                <div class="text-sm opacity-90 mb-2">
                                    <?php echo htmlspecialchars($bureau['localisation']); ?>
                                </div>
                                <div class="text-xs border-t border-white/30 pt-2 mt-2">
                                    <?php if ($bureau['nb_votants'] > 0): ?>
                                        📊 <?php echo number_format($bureau['nb_votants']); ?>/<?php echo number_format($bureau['nb_inscrits']); ?> votants
                                    <?php else: ?>
                                        Aucune donnée
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs mt-1">
                                    <?php echo $statut_text; ?>
                                </div>
                                <?php if ($bureau['election_nom']): ?>
                                <div class="text-xs mt-1 border-t border-white/30 pt-1">
                                    📅 <?php echo htmlspecialchars($bureau['election_nom']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($bureaux_filtres)): ?>
            <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-700 p-6 rounded text-center">
                <p class="font-bold">Aucun bureau trouvé</p>
                <p class="text-sm mt-1">Aucun bureau ne correspond aux filtres sélectionnés.</p>
                <a href="resultats_bureaux.php" class="inline-block mt-3 text-yellow-800 underline">Réinitialiser les filtres</a>
            </div>
        <?php endif; ?>

        <!-- Vue alternative : Liste complète des bureaux -->
        <?php if (!empty($bureaux_filtres)): ?>
        <div class="bg-white rounded-lg shadow-lg overflow-hidden mt-8">
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
                <h2 class="text-xl font-bold text-white">📋 Liste complète des bureaux de vote</h2>
                <p class="text-indigo-100 text-sm">Cliquez sur un bureau pour voir les détails</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lieu</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bureau</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Localisation</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Élection</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statistiques</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach($bureaux_filtres as $bureau): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <div class="font-medium"><?php echo htmlspecialchars($bureau['lieu_nom']); ?></div>
                                 </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold"><?php echo htmlspecialchars($bureau['numero_bureau'] ?: $bureau['nom']); ?></div>
                                 </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php echo htmlspecialchars($bureau['localisation']); ?>
                                 </td>
                                <td class="px-6 py-4 text-sm">
                                    <?php if ($bureau['election_nom']): ?>
                                        <div><?php echo htmlspecialchars($bureau['election_nom']); ?></div>
                                        <div class="text-xs text-gray-500"><?php echo date('d/m/Y', strtotime($bureau['date_election'])); ?></div>
                                    <?php else: ?>
                                        <span class="text-gray-400">Non spécifiée</span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4 text-sm">
                                    <?php if ($bureau['nb_votants'] > 0): ?>
                                        <div>Inscrits: <?php echo number_format($bureau['nb_inscrits']); ?></div>
                                        <div>Votants: <?php echo number_format($bureau['nb_votants']); ?></div>
                                        <div class="text-xs text-gray-500">Nuls: <?php echo number_format($bureau['nb_nuls']); ?> | Blancs: <?php echo number_format($bureau['nb_blancs']); ?></div>
                                        <?php if ($bureau['periode_saisie']): ?>
                                            <div class="text-xs text-gray-500">Tour: <?php echo htmlspecialchars($bureau['periode_saisie']); ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-gray-400">Non renseigné</span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4">
                                    <?php if ($bureau['est_valide'] == 1): ?>
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">✓ Validé le <?php echo date('d/m/Y', strtotime($bureau['valide_le'])); ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs">⏳ En attente</span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4">
                                    <a href="detail_bureau.php?id=<?php echo $bureau['id']; ?>" 
                                       class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition text-sm inline-block">
                                        Voir détails →
                                    </a>
                                 </td>
                             </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>