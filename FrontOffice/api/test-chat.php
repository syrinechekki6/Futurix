<?php
// Test direct de l'endpoint chat.php

header('Content-Type: text/html; charset=utf-8');

echo "<h1>Test direct de chat.php</h1>";

// Simuler une requête POST
$_SERVER['REQUEST_METHOD'] = 'POST';

// Capturer la sortie
ob_start();

// Simuler l'input JSON
$testMessage = "bonjour";
$jsonInput = json_encode(['message' => $testMessage]);

// Simuler file_get_contents('php://input')
file_put_contents('php://temp', $jsonInput);
$originalInput = file_get_contents('php://input');

// Inclure chat.php
try {
    // On va tester manuellement la logique
    require_once 'config.php';
    require_once 'chat.php';
    
    $output = ob_get_clean();
    
    echo "<h2>Résultat:</h2>";
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
    
    // Tester avec cURL
    echo "<h2>Test avec cURL (simulation):</h2>";
    
    $ch = curl_init('http://localhost/Chat/api/chat.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonInput);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        echo "<p style='color:red'>❌ Erreur cURL: $curlError</p>";
    } else {
        echo "<p>✅ Code HTTP: $httpCode</p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
        
        $data = json_decode($response, true);
        if ($data) {
            echo "<h3>Données décodées:</h3>";
            echo "<pre>" . print_r($data, true) . "</pre>";
            
            if (isset($data['response'])) {
                echo "<p style='color:green'>✅ Réponse reçue: " . htmlspecialchars($data['response']) . "</p>";
            } else {
                echo "<p style='color:red'>❌ Pas de 'response' dans la réponse</p>";
            }
        } else {
            echo "<p style='color:red'>❌ Impossible de décoder le JSON</p>";
            echo "<p>Erreur JSON: " . json_last_error_msg() . "</p>";
        }
    }
    
} catch (Exception $e) {
    ob_end_clean();
    echo "<p style='color:red'>❌ Exception: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>

