<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!estConnecte() || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Traitement des actions
$message = '';
$error = '';

// Ajouter une élection
if (isset($_POST['action']) && $_POST['action'] === 'add_election') {
    $nom = trim($_POST['nom']);
    $type_election = trim($_POST['type_election']);
    $date_election = $_POST['date_election'];
    $date_debut_saisie = $_POST['date_debut_saisie'] ?: null;
    $date_fin_saisie = $_POST['date_fin_saisie'] ?: null;
    
    $stmt = $pdo->prepare("INSERT INTO elections (nom, type_election, date_election, date_debut_saisie, date_fin_saisie) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nom, $type_election, $date_election, $date_debut_saisie, $date_fin_saisie]);
    $message = "Élection ajoutée avec succès";
}

// Modifier une élection
if (isset($_POST['action']) && $_POST['action'] === 'edit_election') {
    $id = intval($_POST['id']);
    $nom = trim($_POST['nom']);
    $type_election = trim($_POST['type_election']);
    $date_election = $_POST['date_election'];
    $date_debut_saisie = $_POST['date_debut_saisie'] ?: null;
    $date_fin_saisie = $_POST['date_fin_saisie'] ?: null;
    $est_active = isset($_POST['est_active']) ? 1 : 0;
    
    $stmt = $pdo->prepare("UPDATE elections SET nom = ?, type_election = ?, date_election = ?, date_debut_saisie = ?, date_fin_saisie = ?, est_active = ? WHERE id = ?");
    $stmt->execute([$nom, $type_election, $date_election, $date_debut_saisie, $date_fin_saisie, $est_active, $id]);
    $message = "Élection modifiée avec succès";
}

// Supprimer une élection
if (isset($_GET['delete_election'])) {
    $id = intval($_GET['delete_election']);
    $stmt = $pdo->prepare("DELETE FROM elections WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Élection supprimée avec succès";
}

// Activer une élection (désactiver les autres)
if (isset($_GET['activate'])) {
    $id = intval($_GET['activate']);
    $pdo->exec("UPDATE elections SET est_active = 0");
    $stmt = $pdo->prepare("UPDATE elections SET est_active = 1 WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Élection activée";
}

// Récupérer les élections
$elections = $pdo->query("SELECT * FROM elections ORDER BY date_election DESC")->fetchAll();
$election_active = $pdo->query("SELECT * FROM elections WHERE est_active = 1")->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des élections</title>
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
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100">
    <!-- Navigation -->
    <nav class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-xl sticky top-0 z-50">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center flex-wrap gap-4">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                        <i class="fas fa-calendar-alt text-2xl"></i>
                    </div>
                    <div>
                        <span class="font-bold text-xl tracking-tight">Administration</span>
                        <p class="text-xs text-indigo-200">Gestion des élections</p>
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
        <?php if ($message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg fade-in-up flex items-center space-x-3">
                <i class="fas fa-check-circle text-green-500 text-xl"></i>
                <span><?php echo htmlspecialchars($message); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg fade-in-up flex items-center space-x-3">
                <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Élection active -->
        <?php if ($election_active): ?>
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg fade-in-up flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                    <div>
                        <div class="font-bold">📅 Élection active :</div>
                        <div><?php echo htmlspecialchars($election_active['nom']); ?> - <?php echo date('d/m/Y', strtotime($election_active['date_election'])); ?></div>
                    </div>
                </div>
                <span class="px-3 py-1 bg-green-500 text-white rounded-full text-xs font-semibold">ACTIVE</span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Formulaire ajout élection -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden fade-in-up">
                <div class="bg-gradient-to-r from-purple-500 to-pink-600 px-6 py-4">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-plus-circle text-white text-2xl"></i>
                        <div>
                            <h2 class="text-xl font-bold text-white">Ajouter une élection</h2>
                            <p class="text-purple-100 text-sm">Créez une nouvelle session électorale</p>
                        </div>
                    </div>
                </div>
                
                <div class="p-6">
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_election">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-tag text-gray-400 mr-1"></i> Nom de l'élection *
                            </label>
                            <input type="text" name="nom" required 
                                   placeholder="Ex: Élection municipale 2026"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-chart-pie text-gray-400 mr-1"></i> Type d'élection *
                            </label>
                            <select name="type_election" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                                <option value="présidentielle">🗳️ Présidentielle</option>
                                <option value="législative">📜 Législative</option>
                                <option value="municipale">🏛️ Municipale</option>
                                <option value="départementale">🗺️ Départementale</option>
                                <option value="régionale">🌍 Régionale</option>
                                <option value="européenne">🇪🇺 Européenne</option>
                                <option value="référendum">📋 Référendum</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-calendar-day text-gray-400 mr-1"></i> Date de l'élection *
                            </label>
                            <input type="date" name="date_election" required 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-hourglass-start text-gray-400 mr-1"></i> Début saisie
                                </label>
                                <input type="datetime-local" name="date_debut_saisie" 
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-hourglass-end text-gray-400 mr-1"></i> Fin saisie
                                </label>
                                <input type="datetime-local" name="date_fin_saisie" 
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-purple-500 to-pink-600 text-white py-2.5 rounded-xl hover:shadow-lg transition-all duration-200 flex items-center justify-center space-x-2">
                            <i class="fas fa-save"></i>
                            <span>Créer l'élection</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Liste des élections -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden fade-in-up" style="animation-delay: 0.1s">
                <div class="bg-gradient-to-r from-indigo-500 to-purple-600 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-list-ul text-white text-2xl"></i>
                            <div>
                                <h2 class="text-xl font-bold text-white">Élections existantes</h2>
                                <p class="text-indigo-100 text-sm"><?php echo count($elections); ?> élection(s) enregistrée(s)</p>
                            </div>
                        </div>
                        <i class="fas fa-calendar-check text-3xl text-white/30"></i>
                    </div>
                </div>
                
                <div class="p-6">
                    <div class="space-y-4 max-h-96 overflow-y-auto pr-2">
                        <?php if (empty($elections)): ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-calendar-times text-5xl mb-3 opacity-50"></i>
                                <p>Aucune élection. Créez-en une !</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($elections as $election): ?>
                                <div class="border rounded-xl p-4 stat-card <?php echo $election['est_active'] ? 'bg-green-50 border-green-400' : 'bg-white border-gray-200'; ?>">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1">
                                            <div class="flex items-center flex-wrap gap-2 mb-1">
                                                <span class="font-bold text-lg text-gray-800">
                                                    <?php echo htmlspecialchars($election['nom']); ?>
                                                </span>
                                                <?php if ($election['est_active']): ?>
                                                    <span class="px-2 py-0.5 bg-green-500 text-white rounded-full text-xs font-semibold">
                                                        <i class="fas fa-check-circle mr-1"></i> ACTIVE
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex items-center space-x-4 text-sm text-gray-600 flex-wrap gap-2 mt-1">
                                                <span>
                                                    <i class="fas fa-calendar-alt text-purple-500 mr-1"></i>
                                                    <?php echo date('d/m/Y', strtotime($election['date_election'])); ?>
                                                </span>
                                                <span>
                                                    <i class="fas fa-chart-pie text-purple-500 mr-1"></i>
                                                    <?php echo ucfirst($election['type_election']); ?>
                                                </span>
                                            </div>
                                            <?php if ($election['date_debut_saisie']): ?>
                                                <div class="text-xs text-gray-500 mt-2">
                                                    <i class="fas fa-clock text-gray-400 mr-1"></i>
                                                    📝 Saisie du <?php echo date('d/m/Y H:i', strtotime($election['date_debut_saisie'])); ?> 
                                                    au <?php echo date('d/m/Y H:i', strtotime($election['date_fin_saisie'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex space-x-2 ml-4">
                                            <?php if (!$election['est_active']): ?>
                                                <a href="?activate=<?php echo $election['id']; ?>" 
                                                   class="bg-green-500 hover:bg-green-600 text-white px-3 py-1.5 rounded-lg text-sm transition flex items-center space-x-1"
                                                   onclick="return confirm('Activer cette élection ?')">
                                                    <i class="fas fa-power-off text-xs"></i>
                                                    <span>Activer</span>
                                                </a>
                                            <?php endif; ?>
                                            <button onclick="editElection(<?php echo htmlspecialchars(json_encode($election)); ?>)" 
                                                    class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1.5 rounded-lg text-sm transition flex items-center space-x-1">
                                                <i class="fas fa-edit text-xs"></i>
                                                <span>Modifier</span>
                                            </button>
                                            <a href="?delete_election=<?php echo $election['id']; ?>" 
                                               onclick="return confirm('Supprimer cette élection ?')"
                                               class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded-lg text-sm transition flex items-center space-x-1">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                                <span>Supprimer</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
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
                        <li>Une seule élection peut être <strong>active</strong> à la fois (celle en cours)</li>
                        <li>Les dates de saisie définissent la période pendant laquelle les agents peuvent saisir les résultats</li>
                        <li>Les résultats sont associés à l'élection active par défaut</li>
                        <li>La suppression d'une élection est <strong>irréversible</strong> et supprime tous les résultats associés</li>
                        <li>Les élections passées peuvent être consultées dans le dashboard avec les filtres</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal modification élection -->
    <div id="editElectionModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-6 w-96 shadow-2xl">
            <div class="flex items-center space-x-2 mb-4 pb-3 border-b">
                <i class="fas fa-edit text-purple-500 text-xl"></i>
                <h3 class="text-lg font-bold">Modifier l'élection</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_election">
                <input type="hidden" name="id" id="edit_id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom de l'élection *</label>
                        <input type="text" name="nom" id="edit_nom" required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type d'élection *</label>
                        <select name="type_election" id="edit_type" class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                            <option value="présidentielle">🗳️ Présidentielle</option>
                            <option value="législative">📜 Législative</option>
                            <option value="municipale">🏛️ Municipale</option>
                            <option value="départementale">🗺️ Départementale</option>
                            <option value="régionale">🌍 Régionale</option>
                            <option value="européenne">🇪🇺 Européenne</option>
                            <option value="référendum">📋 Référendum</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date de l'élection *</label>
                        <input type="date" name="date_election" id="edit_date" required 
                               class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Début saisie</label>
                            <input type="datetime-local" name="date_debut_saisie" id="edit_debut" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Fin saisie</label>
                            <input type="datetime-local" name="date_fin_saisie" id="edit_fin" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                        </div>
                    </div>
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="est_active" id="edit_active" class="w-4 h-4 text-indigo-600 rounded">
                        <span class="text-sm text-gray-700">Élection active (remplace l'élection actuelle)</span>
                    </label>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition">Annuler</button>
                        <button type="submit" class="px-4 py-2 bg-gradient-to-r from-purple-500 to-pink-600 text-white rounded-xl hover:shadow-lg transition">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editElection(election) {
            document.getElementById('edit_id').value = election.id;
            document.getElementById('edit_nom').value = election.nom;
            document.getElementById('edit_type').value = election.type_election;
            document.getElementById('edit_date').value = election.date_election;
            document.getElementById('edit_debut').value = election.date_debut_saisie || '';
            document.getElementById('edit_fin').value = election.date_fin_saisie || '';
            document.getElementById('edit_active').checked = election.est_active == 1;
            document.getElementById('editElectionModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('editElectionModal').style.display = 'none';
        }
        
        // Fermer le modal en cliquant en dehors
        window.onclick = function(event) {
            if (event.target === document.getElementById('editElectionModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>