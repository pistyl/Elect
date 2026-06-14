<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!estConnecte() || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $stmt = $pdo->prepare("INSERT INTO candidats (nom, prenom, parti, ordre_affichage) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_POST['nom'], $_POST['prenom'], $_POST['parti'], $_POST['ordre'] ?? 0]);
                $_SESSION['message'] = "Candidat ajouté avec succès";
                break;
                
            case 'edit':
                $stmt = $pdo->prepare("UPDATE candidats SET nom = ?, prenom = ?, parti = ?, ordre_affichage = ? WHERE id = ?");
                $stmt->execute([$_POST['nom'], $_POST['prenom'], $_POST['parti'], $_POST['ordre'], $_POST['id']]);
                $_SESSION['message'] = "Candidat modifié avec succès";
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM candidats WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $_SESSION['message'] = "Candidat supprimé";
                break;
                
            case 'toggle':
                $stmt = $pdo->prepare("UPDATE candidats SET actif = NOT actif WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $_SESSION['message'] = "Statut modifié";
                break;
        }
        header('Location: candidats.php');
        exit();
    }
}

// Récupérer les candidats
$stmt = $pdo->prepare("SELECT * FROM candidats ORDER BY ordre_affichage, id");
$stmt->execute();
$candidats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des candidats</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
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
            animation: fadeInUp 0.5s ease-out;
        }
        
        .hover-scale {
            transition: transform 0.2s ease;
        }
        
        .hover-scale:hover {
            transform: scale(1.02);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46a0 100%);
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
                        <i class="fas fa-users text-2xl"></i>
                    </div>
                    <div>
                        <span class="font-bold text-xl tracking-tight">Administration</span>
                        <p class="text-xs text-indigo-200">Gestion des candidats</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3 flex-wrap gap-2">
                    <div class="bg-white/20 backdrop-blur-sm rounded-lg px-4 py-2 flex items-center space-x-2">
                        <i class="fas fa-user-circle"></i>
                        <span class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['nom_complet'] ?? $_SESSION['username']); ?></span>
                        <span class="text-xs bg-white/30 px-2 py-0.5 rounded-full"><?php echo $_SESSION['role']; ?></span>
                    </div>
                    <a href="candidats.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                        <i class="fas fa-users"></i>
                        <span>Candidats</span>
                    </a>
                    <a href="gestion_elections.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Élections</span>
                    </a>
                    <a href="gerer_lieux_bureaux.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                        <i class="fas fa-building"></i>
                        <span>Lieux & Bureaux</span>
                    </a>
                    <a href="../dashboard.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                        <i class="fas fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="../logout.php" class="bg-red-500/80 hover:bg-red-600 backdrop-blur-sm px-5 py-2 rounded-lg transition-all duration-200 flex items-center space-x-2">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Quitter</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-8">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg fade-in-up flex items-center space-x-3">
                <i class="fas fa-check-circle text-green-500 text-xl"></i>
                <span><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></span>
            </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Formulaire ajout candidat -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden fade-in-up">
                <div class="bg-gradient-to-r from-purple-500 to-indigo-600 px-6 py-4">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-user-plus text-white text-2xl"></i>
                        <div>
                            <h2 class="text-xl font-bold text-white">Ajouter un candidat</h2>
                            <p class="text-purple-100 text-sm">Nouveau candidat à l'élection</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6">
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-user text-gray-400 mr-1"></i> Nom *
                            </label>
                            <input type="text" name="nom" required 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Dupont">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-user text-gray-400 mr-1"></i> Prénom *
                            </label>
                            <input type="text" name="prenom" required 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Jean">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-flag-checkered text-gray-400 mr-1"></i> Parti politique
                            </label>
                            <input type="text" name="parti" 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Parti de l'Avenir">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-sort-numeric-down text-gray-400 mr-1"></i> Ordre d'affichage
                            </label>
                            <input type="number" name="ordre" value="0" 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <button type="submit" class="w-full btn-primary text-white py-2.5 rounded-xl hover:shadow-lg transition-all duration-200 flex items-center justify-center space-x-2">
                            <i class="fas fa-save"></i>
                            <span>Ajouter le candidat</span>
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Liste des candidats -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg overflow-hidden fade-in-up" style="animation-delay: 0.1s">
                <div class="bg-gradient-to-r from-indigo-500 to-purple-600 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-list-ul text-white text-2xl"></i>
                            <div>
                                <h2 class="text-xl font-bold text-white">Liste des candidats</h2>
                                <p class="text-indigo-100 text-sm"><?php echo count($candidats); ?> candidat(s) enregistré(s)</p>
                            </div>
                        </div>
                        <i class="fas fa-users text-3xl text-white/30"></i>
                    </div>
                </div>
                
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="bg-gray-50 rounded-xl">
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-sort-numeric-down mr-1"></i> Ordre
                                    </th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-user mr-1"></i> Nom
                                    </th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-user mr-1"></i> Prénom
                                    </th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-flag-checkered mr-1"></i> Parti
                                    </th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-circle mr-1"></i> Statut
                                    </th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <i class="fas fa-cog mr-1"></i> Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach($candidats as $index => $candidat): ?>
                                <tr class="hover:bg-gray-50 transition duration-150">
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full <?php echo $index < 3 ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-600'; ?> font-semibold text-sm">
                                            <?php echo $candidat['ordre_affichage']; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($candidat['nom']); ?></td>
                                    <td class="px-4 py-3 text-gray-700"><?php echo htmlspecialchars($candidat['prenom']); ?></td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-lg text-xs font-medium">
                                            <?php echo htmlspecialchars($candidat['parti']); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-1 rounded-lg text-xs font-semibold <?php echo $candidat['actif'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                            <i class="fas <?php echo $candidat['actif'] ? 'fa-check-circle' : 'fa-times-circle'; ?> mr-1"></i>
                                            <?php echo $candidat['actif'] ? 'Actif' : 'Inactif'; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center space-x-2">
                                            <button onclick="editCandidat(<?php echo htmlspecialchars(json_encode($candidat)); ?>)" 
                                                    class="text-blue-600 hover:text-blue-800 transition p-1.5 rounded-lg hover:bg-blue-50"
                                                    title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="inline" onsubmit="return confirm('Supprimer ce candidat ?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $candidat['id']; ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-800 transition p-1.5 rounded-lg hover:bg-red-50" title="Supprimer">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="id" value="<?php echo $candidat['id']; ?>">
                                                <button type="submit" class="text-yellow-600 hover:text-yellow-800 transition p-1.5 rounded-lg hover:bg-yellow-50" title="Activer/Désactiver">
                                                    <i class="fas fa-sync-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (empty($candidats)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-user-slash text-5xl mb-3 opacity-50"></i>
                            <p>Aucun candidat enregistré.</p>
                            <p class="text-sm">Utilisez le formulaire à gauche pour ajouter des candidats.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Instructions -->
        <div class="mt-8 bg-gradient-to-r from-blue-50 to-indigo-50 border-l-4 border-indigo-500 p-5 rounded-xl fade-in-up" style="animation-delay: 0.2s">
            <div class="flex items-start space-x-3">
                <i class="fas fa-info-circle text-indigo-500 text-xl mt-0.5"></i>
                <div>
                    <h3 class="font-bold text-indigo-800">📝 Informations :</h3>
                    <ul class="list-disc list-inside text-sm text-indigo-700 mt-2 space-y-1">
                        <li>L'<strong>ordre d'affichage</strong> détermine l'ordre d'apparition des candidats dans les formulaires</li>
                        <li>Un candidat peut être <strong>désactivé</strong> sans être supprimé (conservation des historiques)</li>
                        <li>La suppression d'un candidat est <strong>irréversible</strong> et supprime tous ses résultats associés</li>
                        <li>Les candidats <strong>inactifs</strong> n'apparaissent plus dans les formulaires de saisie</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal modification -->
    <div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-6 w-96 shadow-2xl">
            <div class="flex items-center space-x-2 mb-4 pb-3 border-b">
                <i class="fas fa-user-edit text-blue-500 text-xl"></i>
                <h3 class="text-lg font-bold">Modifier le candidat</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom *</label>
                        <input type="text" name="nom" id="edit_nom" required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prénom *</label>
                        <input type="text" name="prenom" id="edit_prenom" required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Parti</label>
                        <input type="text" name="parti" id="edit_parti" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ordre d'affichage</label>
                        <input type="number" name="ordre" id="edit_ordre" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition">Annuler</button>
                        <button type="submit" class="px-4 py-2 btn-primary text-white rounded-xl hover:shadow-lg transition">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function editCandidat(candidat) {
            document.getElementById('edit_id').value = candidat.id;
            document.getElementById('edit_nom').value = candidat.nom;
            document.getElementById('edit_prenom').value = candidat.prenom;
            document.getElementById('edit_parti').value = candidat.parti || '';
            document.getElementById('edit_ordre').value = candidat.ordre_affichage;
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Fermer le modal en cliquant en dehors
        window.onclick = function(event) {
            if (event.target === document.getElementById('editModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>