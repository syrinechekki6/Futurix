<?php
// Test direct et simple de l'endpoint chat.php

header('Content-Type: text/html; charset=utf-8');

echo "<h1>🧪 Test Direct de chat.php</h1>";
echo "<p>Ce test envoie une vraie requête POST à chat.php et affiche le résultat.</p>";

$testMessage = "bonjour";
$url = 'http://localhost' . dirname($_SERVER['REQUEST_URI']) . '/chat.php';

echo "<h2>Test avec le message: '$testMessage'</h2>";
echo "<p>URL: <code>$url</code></p>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['message' => $testMessage]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "<h3>Résultats:</h3>";

if ($curlError) {
    echo "<p style='color:red'>❌ <strong>Erreur cURL:</strong> $curlError</p>";
} else {
    echo "<p>✅ <strong>Code HTTP:</strong> $httpCode</p>";
    
    if ($httpCode === 200) {
        echo "<p>✅ <strong>Requête réussie!</strong></p>";
        
        $data = json_decode($response, true);
        if ($data) {
            if (isset($data['response'])) {
                echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:10px 0;'>";
                echo "<strong>✅ Réponse reçue:</strong><br>";
                echo "<p style='font-size:16px;'>" . nl2br(htmlspecialchars($data['response'])) . "</p>";
                echo "</div>";
            } else {
                echo "<p style='color:orange'>⚠️ Pas de champ 'response' dans la réponse</p>";
                echo "<pre>" . htmlspecialchars(print_r($data, true)) . "</pre>";
            }
        } else {
            echo "<p style='color:red'>❌ <strong>Erreur de décodage JSON</strong></p>";
            echo "<p>Erreur JSON: " . json_last_error_msg() . "</p>";
            echo "<p><strong>Réponse brute:</strong></p>";
            echo "<pre style='background:#f8f9fa;padding:10px;border:1px solid #ddd;'>" . htmlspecialchars($response) . "</pre>";
        }
    } else {
        echo "<p style='color:red'>❌ <strong>Erreur HTTP $httpCode</strong></p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
    }
}

echo "<hr>";
echo "<h2>🔍 Informations de débogage</h2>";
echo "<p><strong>URL complète:</strong> <code>$url</code></p>";
echo "<p><strong>Message testé:</strong> '$testMessage'</p>";
echo "<p><strong>Longueur de la réponse:</strong> " . strlen($response) . " caractères</p>";

if ($response) {
    echo "<details>";
    echo "<summary><strong>Voir la réponse brute complète</strong></summary>";
    echo "<pre style='background:#f8f9fa;padding:10px;border:1px solid #ddd;max-height:400px;overflow:auto;'>" . htmlspecialchars($response) . "</pre>";
    echo "</details>";
}
?>

