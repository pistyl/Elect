<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!estConnecte()) {
    header('Location: ../login.php');
    exit();
}

// Inclure la librairie PHPExcel (à télécharger)
// Téléchargement: https://github.com/PHPOffice/PhpSpreadsheet
// Installation simplifiée: téléchargez et décompressez dans un dossier 'vendor'

// Version simplifiée sans librairie externe
function exportCSV($data, $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array_keys($data[0]));
    
    foreach($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
}

function exportExcelHTML($data, $title) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="resultats_' . date('Y-m-d') . '.xls"');
    
    echo '<html>';
    echo '<head><meta charset="UTF-8"><title>' . $title . '</title></head>';
    echo '<body>';
    echo '<h1>' . $title . '</h1>';
    echo '<table border="1">';
    
    // En-têtes
    echo '<tr>';
    foreach(array_keys($data[0]) as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    
    // Données
    foreach($data as $row) {
        echo '<tr>';
        foreach($row as $cell) {
            echo '<td>' . htmlspecialchars($cell) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body></html>';
}

// Déterminer le type d'export
$type = $_GET['type'] ?? 'resultats';
$format = $_GET['format'] ?? 'csv';

switch($type) {
    case 'resultats':
        $data = getResultatsGlobaux($pdo);
        $exportData = [];
        foreach($data as $row) {
            $exportData[] = [
                'Candidat' => $row['prenom'] . ' ' . $row['nom'],
                'Parti' => $row['parti'],
                'Voix' => $row['total_voix'],
                'Pourcentage' => $row['pourcentage'] . '%'
            ];
        }
        $title = 'Résultats_globaux_' . date('Y-m-d');
        break;
        
    case 'bureaux':
        $stmt = $pdo->prepare("SELECT b.nom, b.localisation, s.nb_inscrits, s.nb_votants, s.nb_nuls, s.nb_blancs, s.valide_le 
                               FROM bureaux_vote b 
                               LEFT JOIN statistiques_bureau s ON b.id = s.bureau_id 
                               WHERE s.est_valide = 1");
        $stmt->execute();
        $data = $stmt->fetchAll();
        $exportData = [];
        foreach($data as $row) {
            $exportData[] = [
                'Bureau' => $row['nom'],
                'Localisation' => $row['localisation'],
                'Inscrits' => $row['nb_inscrits'],
                'Votants' => $row['nb_votants'],
                'Nuls' => $row['nb_nuls'],
                'Blancs' => $row['nb_blancs'],
                'Validé le' => $row['valide_le']
            ];
        }
        $title = 'Resultats_par_bureau_' . date('Y-m-d');
        break;
        
    default:
        die('Type d\'export non reconnu');
}

if ($format === 'csv') {
    exportCSV($exportData, $title);
} else {
    exportExcelHTML($exportData, $title);
}
?>