<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!estConnecte() || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Traitement CRUD pour les lieux
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_lieu':
                $stmt = $pdo->prepare("INSERT INTO lieux_vote (nom, adresse, ville, code_postal) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_POST['nom'], $_POST['adresse'], $_POST['ville'], $_POST['code_postal']]);
                $_SESSION['message'] = "Lieu ajouté avec succès";
                break;
                
            case 'edit_lieu':
                $stmt = $pdo->prepare("UPDATE lieux_vote SET nom = ?, adresse = ?, ville = ?, code_postal = ? WHERE id = ?");
                $stmt->execute([$_POST['nom'], $_POST['adresse'], $_POST['ville'], $_POST['code_postal'], $_POST['id']]);
                $_SESSION['message'] = "Lieu modifié avec succès";
                break;
                
            case 'delete_lieu':
                $stmt = $pdo->prepare("DELETE FROM lieux_vote WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $_SESSION['message'] = "Lieu supprimé";
                break;
                
            case 'add_bureau':
                $stmt = $pdo->prepare("INSERT INTO bureaux_vote (nom, localisation, lieu_id, numero_bureau) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_POST['nom'], $_POST['localisation'], $_POST['lieu_id'], $_POST['numero_bureau']]);
                $_SESSION['message'] = "Bureau ajouté avec succès";
                break;
                
            case 'edit_bureau':
                $stmt = $pdo->prepare("UPDATE bureaux_vote SET nom = ?, localisation = ?, lieu_id = ?, numero_bureau = ? WHERE id = ?");
                $stmt->execute([$_POST['nom'], $_POST['localisation'], $_POST['lieu_id'], $_POST['numero_bureau'], $_POST['id']]);
                $_SESSION['message'] = "Bureau modifié avec succès";
                break;
                
            case 'delete_bureau':
                $stmt = $pdo->prepare("DELETE FROM bureaux_vote WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $_SESSION['message'] = "Bureau supprimé";
                break;
        }
        header('Location: lieux.php');
        exit();
    }
}

// Récupérer tous les lieux avec leurs bureaux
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
</head>
<body class="bg-gray-100">
    <nav class="bg-indigo-700 text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <span class="text-2xl">🏢</span>
                    <span class="font-bold text-xl">Gestion des lieux et bureaux</span>
                </div>
                <div class="flex space-x-4">
                    <a href="candidats.php" class="px-3 py-2 rounded hover:bg-white/20">Candidats</a>
                    <a href="bureaux.php" class="px-3 py-2 rounded hover:bg-white/20">Ancien</a>
                    <a href="lieux.php" class="px-3 py-2 rounded bg-white/20">Lieux/Bureaux</a>
                    <a href="../dashboard.php" class="px-3 py-2 rounded hover:bg-white/20">Dashboard</a>
                    <a href="gerer_lieux_bureaux.php" class="bg-green-500 hover:bg-green-600 px-3 py-1 rounded text-sm">🏢 Lieux & Bureaux</a>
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
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Gestion des lieux -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">📍 Lieux de vote</h2>
                
                <form method="POST" class="mb-6 p-4 bg-gray-50 rounded">
                    <input type="hidden" name="action" value="add_lieu">
                    <h3 class="font-semibold mb-3">➕ Ajouter un lieu</h3>
                    <div class="space-y-2">
                        <input type="text" name="nom" placeholder="Nom du lieu" required class="w-full px-3 py-2 border rounded">
                        <input type="text" name="adresse" placeholder="Adresse" class="w-full px-3 py-2 border rounded">
                        <div class="flex gap-2">
                            <input type="text" name="code_postal" placeholder="Code postal" class="w-1/3 px-3 py-2 border rounded">
                            <input type="text" name="ville" placeholder="Ville" class="w-2/3 px-3 py-2 border rounded">
                        </div>
                        <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded hover:bg-indigo-700">Ajouter le lieu</button>
                    </div>
                </form>
                
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach($lieux as $lieu): ?>
                        <div class="border rounded p-3">
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="font-bold"><?php echo htmlspecialchars($lieu['nom']); ?></div>
                                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($lieu['adresse']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($lieu['code_postal'] . ' ' . $lieu['ville']); ?></div>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="editLieu(<?php echo htmlspecialchars(json_encode($lieu)); ?>)" class="text-blue-600">✏️</button>
                                    <form method="POST" onsubmit="return confirm('Supprimer ce lieu ?')">
                                        <input type="hidden" name="action" value="delete_lieu">
                                        <input type="hidden" name="id" value="<?php echo $lieu['id']; ?>">
                                        <button type="submit" class="text-red-600">🗑️</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Gestion des bureaux -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4">🗳️ Bureaux de vote</h2>
                
                <form method="POST" class="mb-6 p-4 bg-gray-50 rounded">
                    <input type="hidden" name="action" value="add_bureau">
                    <h3 class="font-semibold mb-3">➕ Ajouter un bureau</h3>
                    <div class="space-y-2">
                        <select name="lieu_id" required class="w-full px-3 py-2 border rounded">
                            <option value="">Sélectionner un lieu</option>
                            <?php foreach($lieux as $lieu): ?>
                                <option value="<?php echo $lieu['id']; ?>"><?php echo htmlspecialchars($lieu['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="numero_bureau" placeholder="Numéro du bureau (ex: Bureau 1, Salle A...)" class="w-full px-3 py-2 border rounded">
                        <input type="text" name="nom" placeholder="Nom spécifique (optionnel)" class="w-full px-3 py-2 border rounded">
                        <input type="text" name="localisation" placeholder="Localisation précise" class="w-full px-3 py-2 border rounded">
                        <button type="submit" class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700">Ajouter le bureau</button>
                    </div>
                </form>
                
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach($bureaux as $bureau): ?>
                        <div class="border rounded p-3">
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="font-bold">
                                        <?php echo htmlspecialchars($bureau['lieu_nom']); ?> - 
                                        <?php echo htmlspecialchars($bureau['numero_bureau'] ?: $bureau['nom']); ?>
                                    </div>
                                    <div class="text-sm text-gray-600">📍 <?php echo htmlspecialchars($bureau['localisation']); ?></div>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="editBureau(<?php echo htmlspecialchars(json_encode($bureau)); ?>)" class="text-blue-600">✏️</button>
                                    <form method="POST" onsubmit="return confirm('Supprimer ce bureau ?')">
                                        <input type="hidden" name="action" value="delete_bureau">
                                        <input type="hidden" name="id" value="<?php echo $bureau['id']; ?>">
                                        <button type="submit" class="text-red-600">🗑️</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function editLieu(lieu) {
            // À implémenter : formulaire de modification
            alert('Fonctionnalité à implémenter');
        }
        
        function editBureau(bureau) {
            alert('Fonctionnalité à implémenter');
        }
    </script>
</body>
</html>