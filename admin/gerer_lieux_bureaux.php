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

// Ajouter un lieu
if (isset($_POST['action']) && $_POST['action'] === 'add_lieu') {
    $nom = trim($_POST['nom']);
    $adresse = trim($_POST['adresse']);
    $ville = trim($_POST['ville']);
    $code_postal = trim($_POST['code_postal']);
    
    if (empty($nom)) {
        $error = "Le nom du lieu est requis";
    } else {
        $stmt = $pdo->prepare("INSERT INTO lieux_vote (nom, adresse, ville, code_postal) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nom, $adresse, $ville, $code_postal]);
        $message = "Lieu ajouté avec succès";
    }
}

// Modifier un lieu
if (isset($_POST['action']) && $_POST['action'] === 'edit_lieu') {
    $id = intval($_POST['id']);
    $nom = trim($_POST['nom']);
    $adresse = trim($_POST['adresse']);
    $ville = trim($_POST['ville']);
    $code_postal = trim($_POST['code_postal']);
    
    $stmt = $pdo->prepare("UPDATE lieux_vote SET nom = ?, adresse = ?, ville = ?, code_postal = ? WHERE id = ?");
    $stmt->execute([$nom, $adresse, $ville, $code_postal, $id]);
    $message = "Lieu modifié avec succès";
}

// Supprimer un lieu
if (isset($_GET['delete_lieu'])) {
    $id = intval($_GET['delete_lieu']);
    $stmt = $pdo->prepare("DELETE FROM lieux_vote WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Lieu supprimé avec succès";
}

// Ajouter un bureau
if (isset($_POST['action']) && $_POST['action'] === 'add_bureau') {
    $lieu_id = intval($_POST['lieu_id']);
    $numero_bureau = trim($_POST['numero_bureau']);
    $nom = trim($_POST['nom']);
    $localisation = trim($_POST['localisation']);
    
    if (empty($lieu_id) || empty($numero_bureau)) {
        $error = "Le lieu et le numéro de bureau sont requis";
    } else {
        $stmt = $pdo->prepare("INSERT INTO bureaux_vote (lieu_id, numero_bureau, nom, localisation) VALUES (?, ?, ?, ?)");
        $stmt->execute([$lieu_id, $numero_bureau, $nom, $localisation]);
        $message = "Bureau ajouté avec succès";
    }
}

// Modifier un bureau
if (isset($_POST['action']) && $_POST['action'] === 'edit_bureau') {
    $id = intval($_POST['id']);
    $lieu_id = intval($_POST['lieu_id']);
    $numero_bureau = trim($_POST['numero_bureau']);
    $nom = trim($_POST['nom']);
    $localisation = trim($_POST['localisation']);
    
    $stmt = $pdo->prepare("UPDATE bureaux_vote SET lieu_id = ?, numero_bureau = ?, nom = ?, localisation = ? WHERE id = ?");
    $stmt->execute([$lieu_id, $numero_bureau, $nom, $localisation, $id]);
    $message = "Bureau modifié avec succès";
}

// Supprimer un bureau
if (isset($_GET['delete_bureau'])) {
    $id = intval($_GET['delete_bureau']);
    $stmt = $pdo->prepare("DELETE FROM bureaux_vote WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Bureau supprimé avec succès";
}

// Récupérer toutes les données
$lieux = $pdo->query("SELECT * FROM lieux_vote ORDER BY nom")->fetchAll();
$bureaux = $pdo->query("SELECT b.*, l.nom as lieu_nom FROM bureaux_vote b LEFT JOIN lieux_vote l ON b.lieu_id = l.id ORDER BY l.nom, b.numero_bureau")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des lieux et bureaux</title>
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
                        <i class="fas fa-building text-2xl"></i>
                    </div>
                    <div>
                        <span class="font-bold text-xl tracking-tight">Administration</span>
                        <p class="text-xs text-indigo-200">Gestion des lieux et bureaux</p>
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
        <!-- Messages -->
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- SECTION LIEUX -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden fade-in-up">
                <div class="bg-gradient-to-r from-blue-500 to-indigo-600 px-6 py-4">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-map-marker-alt text-white text-2xl"></i>
                        <div>
                            <h2 class="text-xl font-bold text-white">Gestion des lieux de vote</h2>
                            <p class="text-blue-100 text-sm">Ajoutez, modifiez ou supprimez des lieux</p>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire ajout lieu -->
                <div class="p-6 border-b border-gray-100">
                    <h3 class="font-bold text-lg mb-4 flex items-center space-x-2">
                        <i class="fas fa-plus-circle text-green-500"></i>
                        <span>Ajouter un nouveau lieu</span>
                    </h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_lieu">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nom du lieu *</label>
                            <input type="text" name="nom" placeholder="Ex: Mairie de Yenne" required 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Adresse</label>
                            <input type="text" name="adresse" placeholder="Adresse complète" 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Code postal</label>
                                <input type="text" name="code_postal" placeholder="Ex: 73170" 
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Ville</label>
                                <input type="text" name="ville" placeholder="Ex: Yenne" 
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-2.5 rounded-xl hover:shadow-lg transition-all duration-200 flex items-center justify-center space-x-2">
                            <i class="fas fa-save"></i>
                            <span>Ajouter le lieu</span>
                        </button>
                    </form>
                </div>
                
                <!-- Liste des lieux -->
                <div class="p-6">
                    <h3 class="font-bold text-lg mb-4 flex items-center space-x-2">
                        <i class="fas fa-list text-indigo-500"></i>
                        <span>Liste des lieux existants</span>
                        <span class="text-sm text-gray-500">(<?php echo count($lieux); ?>)</span>
                    </h3>
                    <div class="space-y-3 max-h-96 overflow-y-auto pr-2">
                        <?php if (empty($lieux)): ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-building text-4xl mb-2 opacity-50"></i>
                                <p>Aucun lieu. Commencez par en ajouter un !</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($lieux as $lieu): ?>
                                <div class="border border-gray-200 rounded-xl p-4 stat-card hover:shadow-md">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1">
                                            <div class="font-bold text-lg text-gray-800 flex items-center space-x-2">
                                                <i class="fas fa-building text-indigo-500"></i>
                                                <span><?php echo htmlspecialchars($lieu['nom']); ?></span>
                                            </div>
                                            <div class="text-sm text-gray-600 mt-1 flex items-center space-x-2">
                                                <i class="fas fa-location-dot text-gray-400 text-xs"></i>
                                                <span><?php echo htmlspecialchars($lieu['adresse']); ?></span>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-1 flex items-center space-x-2">
                                                <i class="fas fa-envelope text-gray-400 text-xs"></i>
                                                <span><?php echo htmlspecialchars($lieu['code_postal'] . ' ' . $lieu['ville']); ?></span>
                                            </div>
                                        </div>
                                        <div class="flex space-x-2 ml-4">
                                            <button onclick="editLieu(<?php echo htmlspecialchars(json_encode($lieu)); ?>)" 
                                                    class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1.5 rounded-lg text-sm transition flex items-center space-x-1">
                                                <i class="fas fa-edit text-xs"></i>
                                                <span>Modifier</span>
                                            </button>
                                            <a href="?delete_lieu=<?php echo $lieu['id']; ?>" 
                                               onclick="return confirm('Supprimer ce lieu ? Tous ses bureaux seront également supprimés.')"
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

            <!-- SECTION BUREAUX -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden fade-in-up" style="animation-delay: 0.1s">
                <div class="bg-gradient-to-r from-green-500 to-teal-600 px-6 py-4">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-door-open text-white text-2xl"></i>
                        <div>
                            <h2 class="text-xl font-bold text-white">Gestion des bureaux de vote</h2>
                            <p class="text-green-100 text-sm">Ajoutez des bureaux à chaque lieu</p>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire ajout bureau -->
                <div class="p-6 border-b border-gray-100">
                    <h3 class="font-bold text-lg mb-4 flex items-center space-x-2">
                        <i class="fas fa-plus-circle text-green-500"></i>
                        <span>Ajouter un nouveau bureau</span>
                    </h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_bureau">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Lieu de rattachement *</label>
                            <select name="lieu_id" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                                <option value="">-- Choisir un lieu --</option>
                                <?php foreach($lieux as $lieu): ?>
                                    <option value="<?php echo $lieu['id']; ?>"><?php echo htmlspecialchars($lieu['nom']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Numéro du bureau *</label>
                            <input type="text" name="numero_bureau" placeholder="Ex: Bureau 1, Salle A, Table 1..." required 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nom spécifique (optionnel)</label>
                            <input type="text" name="nom" placeholder="Nom particulier du bureau" 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Localisation précise</label>
                            <input type="text" name="localisation" placeholder="Ex: Salle 101, Rez-de-chaussée, Aile gauche..." 
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-teal-600 text-white py-2.5 rounded-xl hover:shadow-lg transition-all duration-200 flex items-center justify-center space-x-2">
                            <i class="fas fa-save"></i>
                            <span>Ajouter le bureau</span>
                        </button>
                    </form>
                </div>
                
                <!-- Liste des bureaux -->
                <div class="p-6">
                    <h3 class="font-bold text-lg mb-4 flex items-center space-x-2">
                        <i class="fas fa-list text-teal-500"></i>
                        <span>Liste des bureaux existants</span>
                        <span class="text-sm text-gray-500">(<?php echo count($bureaux); ?>)</span>
                    </h3>
                    <div class="space-y-3 max-h-96 overflow-y-auto pr-2">
                        <?php if (empty($bureaux)): ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-door-closed text-4xl mb-2 opacity-50"></i>
                                <p>Aucun bureau. Ajoutez d'abord des lieux, puis des bureaux.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($bureaux as $bureau): ?>
                                <div class="border border-gray-200 rounded-xl p-4 stat-card hover:shadow-md">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1">
                                            <div class="font-bold text-lg text-gray-800 flex items-center space-x-2">
                                                <i class="fas fa-door-open text-teal-500"></i>
                                                <span><?php echo htmlspecialchars($bureau['lieu_nom']); ?> - <?php echo htmlspecialchars($bureau['numero_bureau']); ?></span>
                                            </div>
                                            <?php if ($bureau['nom']): ?>
                                                <div class="text-sm text-gray-600 mt-1 flex items-center space-x-2">
                                                    <i class="fas fa-tag text-gray-400 text-xs"></i>
                                                    <span><?php echo htmlspecialchars($bureau['nom']); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="text-xs text-gray-500 mt-1 flex items-center space-x-2">
                                                <i class="fas fa-location-dot text-gray-400 text-xs"></i>
                                                <span><?php echo htmlspecialchars($bureau['localisation']); ?></span>
                                            </div>
                                        </div>
                                        <div class="flex space-x-2 ml-4">
                                            <button onclick="editBureau(<?php echo htmlspecialchars(json_encode($bureau)); ?>)" 
                                                    class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1.5 rounded-lg text-sm transition flex items-center space-x-1">
                                                <i class="fas fa-edit text-xs"></i>
                                                <span>Modifier</span>
                                            </button>
                                            <a href="?delete_bureau=<?php echo $bureau['id']; ?>" 
                                               onclick="return confirm('Supprimer ce bureau ?')"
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
        <div class="mt-8 bg-gradient-to-r from-yellow-50 to-orange-50 border-l-4 border-yellow-500 p-5 rounded-xl fade-in-up" style="animation-delay: 0.2s">
            <div class="flex items-start space-x-3">
                <i class="fas fa-lightbulb text-yellow-500 text-xl mt-0.5"></i>
                <div>
                    <h3 class="font-bold text-yellow-800">📝 Instructions :</h3>
                    <ul class="list-disc list-inside text-sm text-yellow-700 mt-2 space-y-1">
                        <li>Commencez par créer des <strong>lieux de vote</strong> (ex: Mairie, École, Salle polyvalente...)</li>
                        <li>Ensuite, ajoutez des <strong>bureaux de vote</strong> dans chaque lieu (ex: Bureau 1, Bureau 2...)</li>
                        <li>Les agents pourront ensuite sélectionner ces lieux et bureaux lors de la saisie</li>
                        <li>Un même lieu peut avoir plusieurs bureaux (ex: École Victor Hugo peut avoir Bureau 1, Bureau 2, Bureau 3)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal modification lieu -->
    <div id="editLieuModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-6 w-96 shadow-2xl">
            <div class="flex items-center space-x-2 mb-4 pb-3 border-b">
                <i class="fas fa-edit text-blue-500 text-xl"></i>
                <h3 class="text-lg font-bold">Modifier le lieu</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_lieu">
                <input type="hidden" name="id" id="edit_lieu_id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom *</label>
                        <input type="text" name="nom" id="edit_lieu_nom" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adresse</label>
                        <input type="text" name="adresse" id="edit_lieu_adresse" class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Code postal</label>
                            <input type="text" name="code_postal" id="edit_lieu_code" class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Ville</label>
                            <input type="text" name="ville" id="edit_lieu_ville" class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                        </div>
                    </div>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeLieuModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition">Annuler</button>
                        <button type="submit" class="px-4 py-2 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:shadow-lg transition">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal modification bureau -->
    <div id="editBureauModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-6 w-96 shadow-2xl">
            <div class="flex items-center space-x-2 mb-4 pb-3 border-b">
                <i class="fas fa-edit text-green-500 text-xl"></i>
                <h3 class="text-lg font-bold">Modifier le bureau</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_bureau">
                <input type="hidden" name="id" id="edit_bureau_id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Lieu *</label>
                        <select name="lieu_id" id="edit_bureau_lieu_id" required class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                            <option value="">-- Choisir un lieu --</option>
                            <?php foreach($lieux as $lieu): ?>
                                <option value="<?php echo $lieu['id']; ?>"><?php echo htmlspecialchars($lieu['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Numéro du bureau *</label>
                        <input type="text" name="numero_bureau" id="edit_bureau_numero" required class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom spécifique</label>
                        <input type="text" name="nom" id="edit_bureau_nom" class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Localisation</label>
                        <input type="text" name="localisation" id="edit_bureau_localisation" class="w-full px-4 py-2 border border-gray-300 rounded-xl">
                    </div>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeBureauModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition">Annuler</button>
                        <button type="submit" class="px-4 py-2 bg-gradient-to-r from-green-500 to-teal-600 text-white rounded-xl hover:shadow-lg transition">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editLieu(lieu) {
            document.getElementById('edit_lieu_id').value = lieu.id;
            document.getElementById('edit_lieu_nom').value = lieu.nom;
            document.getElementById('edit_lieu_adresse').value = lieu.adresse || '';
            document.getElementById('edit_lieu_code').value = lieu.code_postal || '';
            document.getElementById('edit_lieu_ville').value = lieu.ville || '';
            document.getElementById('editLieuModal').style.display = 'flex';
        }
        
        function closeLieuModal() {
            document.getElementById('editLieuModal').style.display = 'none';
        }
        
        function editBureau(bureau) {
            document.getElementById('edit_bureau_id').value = bureau.id;
            document.getElementById('edit_bureau_lieu_id').value = bureau.lieu_id;
            document.getElementById('edit_bureau_numero').value = bureau.numero_bureau;
            document.getElementById('edit_bureau_nom').value = bureau.nom || '';
            document.getElementById('edit_bureau_localisation').value = bureau.localisation || '';
            document.getElementById('editBureauModal').style.display = 'flex';
        }
        
        function closeBureauModal() {
            document.getElementById('editBureauModal').style.display = 'none';
        }
        
        // Fermer les modals en cliquant en dehors
        window.onclick = function(event) {
            if (event.target === document.getElementById('editLieuModal')) {
                closeLieuModal();
            }
            if (event.target === document.getElementById('editBureauModal')) {
                closeBureauModal();
            }
        }
    </script>
</body>
</html>