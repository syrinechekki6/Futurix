<?php
require_once '../config/Database.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn || $conn->connect_error) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur de connexion: Impossible de se connecter à la base de données. Vérifiez que MySQL est démarré et que la base de données "website" existe.'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Test des tables
    $tables = ['porteur', 'donateur', 'entreprise', 'admin'];
    $existingTables = [];
    $missingTables = [];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            $existingTables[] = $table;
        } else {
            $missingTables[] = $table;
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Connexion à la base de données réussie',
        'database' => 'website',
        'tables_existantes' => $existingTables,
        'tables_manquantes' => $missingTables,
        'total_tables' => count($tables),
        'tables_trouvees' => count($existingTables)
    ], JSON_PRETTY_PRINT);
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
