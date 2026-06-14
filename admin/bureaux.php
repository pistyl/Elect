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
                $stmt = $pdo->prepare("INSERT INTO bureaux_vote (nom, localisation, code_postal, ville) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_POST['nom'], $_POST['localisation'], $_POST['code_postal'], $_POST['ville']]);
                $_SESSION['message'] = "Bureau ajouté avec succès";
                break;
                
            case 'edit':
                $stmt = $pdo->prepare("UPDATE bureaux_vote SET nom = ?, localisation = ?, code_postal = ?, ville = ? WHERE id = ?");
                $stmt->execute([$_POST['nom'], $_POST['localisation'], $_POST['code_postal'], $_POST['ville'], $_POST['id']]);
                $_SESSION['message'] = "Bureau modifié avec succès";
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM bureaux_vote WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $_SESSION['message'] = "Bureau supprimé";
                break;
        }
        header('Location: bureaux.php');
        exit();
    }
}

// Récupérer les bureaux
$stmt = $pdo->prepare("SELECT * FROM bureaux_vote WHERE actif = 1 ORDER BY id");
$stmt->execute();
$bureaux = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des bureaux</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body class="bg-gray-100">
    <nav class="bg-primary text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <span class="text-2xl">🏢</span>
                    <span class="font-bold text-xl">Gestion des bureaux</span>
                </div>
                <div class="flex space-x-4">
                    <a href="candidats.php" class="px-3 py-2 rounded hover:bg-white/20">Candidats</a>
                    <a href="bureaux.php" class="px-3 py-2 rounded bg-white/20">Bureaux</a>
                    <a href="../dashboard.php" class="px-3 py-2 rounded hover:bg-white/20">Dashboard</a>
                    <a href="../logout.php" class="px-3 py-2 rounded bg-red-500 hover:bg-red-600">Déconnexion</a>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container mx-auto px-6 py-8">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Formulaire ajout bureau -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">➕ Ajouter un bureau</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Nom du bureau</label>
                            <input type="text" name="nom" required class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Localisation</label>
                            <input type="text" name="localisation" class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Code postal</label>
                            <input type="text" name="code_postal" class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Ville</label>
                            <input type="text" name="ville" class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <button type="submit" class="w-full btn-primary py-2 rounded">Ajouter</button>
                    </div>
                </form>
            </div>
            
            <!-- Liste des bureaux -->
            <div class="lg:col-span-2 bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">📋 Liste des bureaux de vote</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach($bureaux as $bureau): ?>
                    <div class="border rounded-lg p-4 card-hover">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="font-bold text-lg"><?php echo htmlspecialchars($bureau['nom']); ?></h3>
                                <p class="text-sm text-gray-600">📍 <?php echo htmlspecialchars($bureau['localisation']); ?></p>
                                <p class="text-sm text-gray-500">📮 <?php echo htmlspecialchars($bureau['code_postal'] . ' ' . $bureau['ville']); ?></p>
                            </div>
                            <div class="flex space-x-2">
                                <button onclick="editBureau(<?php echo htmlspecialchars(json_encode($bureau)); ?>)" class="text-blue-600 hover:text-blue-800">✏️</button>
                                <form method="POST" onsubmit="return confirm('Supprimer ce bureau ?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $bureau['id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800">🗑️</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal modification -->
    <div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center">
        <div class="bg-white rounded-lg p-6 w-96">
            <h3 class="text-lg font-bold mb-4">Modifier le bureau</h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="space-y-3">
                    <input type="text" name="nom" id="edit_nom" placeholder="Nom" class="w-full px-3 py-2 border rounded">
                    <input type="text" name="localisation" id="edit_localisation" placeholder="Localisation" class="w-full px-3 py-2 border rounded">
                    <input type="text" name="code_postal" id="edit_code_postal" placeholder="Code postal" class="w-full px-3 py-2 border rounded">
                    <input type="text" name="ville" id="edit_ville" placeholder="Ville" class="w-full px-3 py-2 border rounded">
                    <div class="flex justify-end space-x-2 mt-4">
                        <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 rounded">Annuler</button>
                        <button type="submit" class="px-4 py-2 btn-primary rounded">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function editBureau(bureau) {
            document.getElementById('edit_id').value = bureau.id;
            document.getElementById('edit_nom').value = bureau.nom;
            document.getElementById('edit_localisation').value = bureau.localisation || '';
            document.getElementById('edit_code_postal').value = bureau.code_postal || '';
            document.getElementById('edit_ville').value = bureau.ville || '';
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
    </script>
</body>
</html>