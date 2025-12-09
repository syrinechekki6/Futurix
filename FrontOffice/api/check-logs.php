<?php
// Afficher les logs d'erreur récents pour déboguer

header('Content-Type: text/html; charset=utf-8');

echo "<h1>📋 Logs d'erreur PHP</h1>";

// Chemin du fichier de log d'Apache
$logPath = 'C:/xampp/apache/logs/error.log';

if (file_exists($logPath)) {
    echo "<h2>Dernières lignes du fichier error.log</h2>";
    
    // Lire les 50 dernières lignes
    $lines = file($logPath);
    $lastLines = array_slice($lines, -50);
    
    echo "<pre style='background:#f8f9fa;padding:15px;border:1px solid #ddd;max-height:600px;overflow:auto;'>";
    foreach ($lastLines as $line) {
        // Mettre en évidence les lignes contenant "DEBUG" ou "CHAT"
        if (stripos($line, 'debug') !== false || stripos($line, 'chat') !== false) {
            echo "<strong style='color:blue;'>" . htmlspecialchars($line) . "</strong>";
        } else {
            echo htmlspecialchars($line);
        }
    }
    echo "</pre>";
} else {
    echo "<p>Fichier de log non trouvé à: $logPath</p>";
    echo "<p>Essayez de trouver le fichier error.log dans votre installation XAMPP.</p>";
}

// Afficher aussi les erreurs PHP actuelles
echo "<h2>Configuration PHP</h2>";
echo "<p><strong>error_log:</strong> " . ini_get('error_log') . "</p>";
echo "<p><strong>log_errors:</strong> " . (ini_get('log_errors') ? 'Activé' : 'Désactivé') . "</p>";
echo "<p><strong>display_errors:</strong> " . (ini_get('display_errors') ? 'Activé' : 'Désactivé') . "</p>";

// Test d'écriture dans les logs
echo "<h2>Test d'écriture dans les logs</h2>";
error_log("TEST: Ceci est un message de test depuis check-logs.php");
echo "<p>✅ Message de test écrit dans les logs</p>";
echo "<p>Vérifiez le fichier error.log pour voir ce message.</p>";
?>

