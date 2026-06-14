<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!estConnecte()) {
    header('Location: login.php');
    exit();
}

$bureau_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($bureau_id == 0) {
    header('Location: resultats_bureaux.php');
    exit();
}

// Récupérer les informations du bureau AVEC l'élection
$sql = "SELECT 
            b.*,
            l.nom as lieu_nom,
            l.adresse as lieu_adresse,
            l.ville as lieu_ville,
            l.code_postal as lieu_code,
            s.nb_inscrits,
            s.nb_votants,
            s.nb_nuls,
            s.nb_blancs,
            s.est_valide,
            s.valide_le,
            s.saisi_par,
            s.periode_saisie,
            u.nom_complet as saisi_par_nom,
            e.nom as election_nom,
            e.date_election as election_date,
            e.type_election
        FROM bureaux_vote b
        LEFT JOIN lieux_vote l ON b.lieu_id = l.id
        LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id
        LEFT JOIN users u ON s.saisi_par = u.id
        LEFT JOIN elections e ON b.election_id = e.id
        WHERE b.id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$bureau_id]);
$bureau = $stmt->fetch();

if (!$bureau) {
    die("Bureau non trouvé.");
}

// Récupérer les résultats par candidat pour ce bureau
$sql_resultats = "SELECT 
                    c.id,
                    c.nom,
                    c.prenom,
                    c.parti,
                    COALESCE(r.nb_voix, 0) as nb_voix
                  FROM candidats c
                  LEFT JOIN resultats r ON c.id = r.candidat_id AND r.bureau_id = ?
                  WHERE c.actif = 1 OR c.actif IS NULL
                  ORDER BY c.ordre_affichage, c.id";

$stmt = $pdo->prepare($sql_resultats);
$stmt->execute([$bureau_id]);
$resultats = $stmt->fetchAll();

// Calculer les totaux
$total_voix = array_sum(array_column($resultats, 'nb_voix'));
$votants_valides = ($bureau['nb_votants'] ?? 0) - ($bureau['nb_nuls'] ?? 0) - ($bureau['nb_blancs'] ?? 0);
$taux_participation = ($bureau['nb_inscrits'] ?? 0) > 0 
    ? round((($bureau['nb_votants'] ?? 0) / ($bureau['nb_inscrits'] ?? 1)) * 100, 2) 
    : 0;

// Vérifier si l'utilisateur peut modifier (agent non admin et bureau non validé)
$peut_modifier = ($_SESSION['role'] === 'agent' && !$bureau['est_valide']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail du bureau - <?php echo htmlspecialchars($bureau['numero_bureau'] ?: $bureau['nom']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-indigo-700 text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <span class="text-2xl">🗳️</span>
                    <span class="font-bold text-xl">Détail du bureau</span>
                </div>
                <div class="flex space-x-4">
                    <a href="resultats_bureaux.php" class="hover:bg-indigo-600 px-4 py-2 rounded transition">← Retour à la liste</a>
                    <a href="dashboard.php" class="hover:bg-indigo-600 px-4 py-2 rounded transition">📊 Dashboard</a>
                    <?php if ($peut_modifier): ?>
                        <a href="saisie.php?bureau_id=<?php echo $bureau_id; ?>" class="bg-yellow-500 hover:bg-yellow-600 px-4 py-2 rounded transition">✏️ Modifier</a>
                    <?php endif; ?>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded transition">Déconnexion</a>
                </div>
            </div>
        </div>
    </nav>


    <div class="container mx-auto px-6 py-8">
        <div class="max-w-5xl mx-auto">

        <!-- Afficher la date de l'élection -->
<div class="text-sm text-gray-500 mb-2">
    📅 Élection : 
    <?php if ($bureau['election_nom']): ?>
        <?php echo htmlspecialchars($bureau['election_nom']); ?> - 
        <?php echo date('d/m/Y', strtotime($bureau['election_date'])); ?>
    <?php else: ?>
        Non spécifiée
    <?php endif; ?>
</div>
            <!-- En-tête du bureau -->
            <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-6">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm text-indigo-200 mb-1">
                                📍 <?php echo htmlspecialchars($bureau['lieu_nom']); ?>
                            </div>
                            <h1 class="text-3xl font-bold text-white">
                                <?php echo htmlspecialchars($bureau['numero_bureau'] ?: $bureau['nom']); ?>
                            </h1>
                            <p class="text-indigo-100 mt-1">
                                <?php echo htmlspecialchars($bureau['localisation']); ?>
                            </p>
                            <p class="text-indigo-200 text-sm mt-2">
                                <?php echo htmlspecialchars($bureau['lieu_adresse'] . ' - ' . $bureau['lieu_code'] . ' ' . $bureau['lieu_ville']); ?>
                            </p>
                        </div>
                        <div>
                            <?php if ($bureau['est_valide'] == 1): ?>
                                <div class="bg-green-500 text-white px-4 py-2 rounded-lg text-center">
                                    <div class="text-2xl">✓</div>
                                    <div class="text-sm font-semibold">Validé</div>
                                    <div class="text-xs">le <?php echo date('d/m/Y H:i', strtotime($bureau['valide_le'])); ?></div>
                                </div>
                            <?php else: ?>
                                <div class="bg-yellow-500 text-white px-4 py-2 rounded-lg text-center">
                                    <div class="text-2xl">⏳</div>
                                    <div class="text-sm font-semibold">En attente</div>
                                    <div class="text-xs">de validation</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Afficher la date de l'élection -->
<div class="text-sm text-gray-500 mb-2">
    📅 Élection : <?php 
        if ($bureau['election_id']) {
            $stmt = $pdo->prepare("SELECT nom, date_election FROM elections WHERE id = ?");
            $stmt->execute([$bureau['election_id']]);
            $election = $stmt->fetch();
            if ($election) {
                echo htmlspecialchars($election['nom']) . ' - ' . date('d/m/Y', strtotime($election['date_election']));
            }
        } else {
            echo 'Non spécifiée';
        }
    ?>
</div>
                
                <!-- Cartes statistiques -->
                <div class="p-6">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-blue-50 rounded-lg p-4 text-center">
                            <div class="text-2xl font-bold text-blue-600"><?php echo number_format($bureau['nb_inscrits'] ?? 0); ?></div>
                            <div class="text-sm text-gray-600">📋 Inscrits</div>
                        </div>
                        <div class="bg-green-50 rounded-lg p-4 text-center">
                            <div class="text-2xl font-bold text-green-600"><?php echo number_format($bureau['nb_votants'] ?? 0); ?></div>
                            <div class="text-sm text-gray-600">✅ Votants</div>
                        </div>
                        <div class="bg-purple-50 rounded-lg p-4 text-center">
                            <div class="text-2xl font-bold text-purple-600"><?php echo $taux_participation; ?>%</div>
                            <div class="text-sm text-gray-600">📊 Participation</div>
                        </div>
                        <div class="bg-orange-50 rounded-lg p-4 text-center">
                            <div class="text-2xl font-bold text-orange-600"><?php echo number_format($votants_valides); ?></div>
                            <div class="text-sm text-gray-600">🗳️ Suffrages valides</div>
                        </div>
                    </div>
                    
                    <!-- Détails des votes nuls/blancs -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="bg-red-50 rounded-lg p-3 text-center">
                            <span class="text-red-600 font-semibold">❌ Nuls : <?php echo number_format($bureau['nb_nuls'] ?? 0); ?></span>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3 text-center">
                            <span class="text-gray-600 font-semibold">⚪ Blancs : <?php echo number_format($bureau['nb_blancs'] ?? 0); ?></span>
                        </div>
                    </div>
                    
                    <!-- Graphique des résultats -->
                    <?php if ($total_voix > 0): ?>
                        <div class="mb-6">
                            <h2 class="text-xl font-bold mb-4">📊 Répartition des voix</h2>
                            <canvas id="resultsChart" height="200"></canvas>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Tableau des résultats -->
                    <h2 class="text-xl font-bold mb-4">🗳️ Résultats détaillés</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Candidat</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Parti</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Voix</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">% des suffrages</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach($resultats as $resultat): 
                                    $pourcentage = $votants_valides > 0 ? round(($resultat['nb_voix'] / $votants_valides) * 100, 2) : 0;
                                ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium">
                                            <?php echo htmlspecialchars($resultat['prenom'] . ' ' . $resultat['nom']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            <?php echo htmlspecialchars($resultat['parti']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-indigo-600">
                                            <?php echo number_format($resultat['nb_voix']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex items-center justify-end space-x-2">
                                                <span class="text-gray-600"><?php echo $pourcentage; ?>%</span>
                                                <div class="w-24 bg-gray-200 rounded-full h-2">
                                                    <div class="bg-indigo-600 h-2 rounded-full" style="width: <?php echo $pourcentage; ?>%"></div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="2" class="px-6 py-4 font-bold">Total</td>
                                    <td class="px-6 py-4 text-right font-bold"><?php echo number_format($total_voix); ?></td>
                                    <td class="px-6 py-4 text-right font-bold">100%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    
                    <!-- Informations supplémentaires -->
                    <?php if ($bureau['saisi_par_nom']): ?>
                        <div class="mt-6 p-4 bg-gray-50 rounded-lg text-sm text-gray-600">
                            <p>📝 Résultats saisis par : <?php echo htmlspecialchars($bureau['saisi_par_nom']); ?></p>
                            <?php if ($bureau['est_valide']): ?>
                                <p>✅ Validé le : <?php echo date('d/m/Y à H:i', strtotime($bureau['valide_le'])); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Boutons d'action -->
                    <div class="mt-6 flex justify-center space-x-4">
                        <a href="resultats_bureaux.php" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                            ← Retour à la liste
                        </a>
                        <?php if ($peut_modifier): ?>
                            <a href="saisie.php?bureau_id=<?php echo $bureau_id; ?>" class="bg-yellow-500 text-white px-6 py-2 rounded-lg hover:bg-yellow-600 transition">
                                ✏️ Modifier les résultats
                            </a>
                        <?php endif; ?>
                        <button onclick="window.print()" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition">
                            🖨️ Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    <?php if ($total_voix > 0): ?>
        const ctx = document.getElementById('resultsChart').getContext('2d');
        const chartData = <?php 
            $chart_labels = [];
            $chart_values = [];
            foreach($resultats as $r) {
                $chart_labels[] = $r['prenom'] . ' ' . $r['nom'];
                $chart_values[] = $r['nb_voix'];
            }
            echo json_encode(['labels' => $chart_labels, 'values' => $chart_values]);
        ?>;
        
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: chartData.labels,
                datasets: [{
                    data: chartData.values,
                    backgroundColor: [
                        'rgba(99, 102, 241, 0.8)',
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(139, 92, 246, 0.8)'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw;
                                const total = chartData.values.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(2) : 0;
                                return `${label}: ${value.toLocaleString()} voix (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    <?php endif; ?>
    </script>
    
    <style>
        @media print {
            nav, .no-print {
                display: none !important;
            }
            body {
                background: white;
            }
            .shadow-lg {
                box-shadow: none;
            }
        }
    </style>
</body>
</html>