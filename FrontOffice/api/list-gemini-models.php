<?php
// Lister les modèles Gemini disponibles
header('Content-Type: text/html; charset=utf-8');

require_once 'config.php';

echo "<h1>📋 Liste des modèles Gemini disponibles</h1>";

if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
    die("<p style='color:red'>❌ GEMINI_API_KEY non définie</p>");
}

echo "<p>✅ Clé API trouvée: " . substr(GEMINI_API_KEY, 0, 10) . "...</p>";

// Essayer v1beta pour lister les modèles
$url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . GEMINI_API_KEY;

echo "<h2>Test avec v1beta</h2>";
echo "<p>URL: " . htmlspecialchars($url) . "</p>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "<p><strong>Code HTTP:</strong> $httpCode</p>";

if ($curlError) {
    echo "<p style='color:red'><strong>Erreur cURL:</strong> $curlError</p>";
} else {
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        if (isset($result['models'])) {
            echo "<h3>✅ Modèles disponibles:</h3>";
            echo "<ul>";
            foreach ($result['models'] as $model) {
                $name = $model['name'] ?? 'N/A';
                $displayName = $model['displayName'] ?? 'N/A';
                $supportedMethods = isset($model['supportedGenerationMethods']) ? implode(', ', $model['supportedGenerationMethods']) : 'N/A';
                
                // Extraire le nom court du modèle (ex: "gemini-pro" de "models/gemini-pro")
                $shortName = str_replace('models/', '', $name);
                
                echo "<li>";
                echo "<strong>$shortName</strong> ($displayName)<br>";
                echo "Méthodes supportées: $supportedMethods<br>";
                if (in_array('generateContent', $model['supportedGenerationMethods'] ?? [])) {
                    echo "<span style='color:green'>✅ Supporte generateContent</span>";
                }
                echo "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color:orange'><strong>⚠️ Structure JSON inattendue:</strong></p>";
            echo "<pre>" . print_r($result, true) . "</pre>";
        }
    } else {
        $errorData = json_decode($response, true);
        $errorMsg = $errorData['error']['message'] ?? "Erreur HTTP $httpCode";
        echo "<p style='color:red'><strong>❌ Erreur:</strong> $errorMsg</p>";
        if (isset($errorData['error'])) {
            echo "<pre>" . print_r($errorData['error'], true) . "</pre>";
        }
    }
}

echo "<hr>";
echo "<p><a href='test-gemini-direct.php'>← Retour au test</a></p>";
?>

