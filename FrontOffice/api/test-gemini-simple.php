<?php
// Test simple de Gemini avec différentes versions d'API

header('Content-Type: text/html; charset=utf-8');

require_once 'config.php';

echo "<h1>🧪 Test Simple Gemini API</h1>";

if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
    echo "<p style='color:red'>❌ Clé API non définie</p>";
    exit;
}

$apiKey = GEMINI_API_KEY;
$message = "Bonjour, dis-moi simplement 'ça fonctionne' en français.";

// Test 1: API v1
echo "<h2>Test 1: API v1 avec gemini-pro</h2>";
$url1 = 'https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateContent?key=' . $apiKey;
$data1 = [
    'contents' => [
        [
            'parts' => [
                ['text' => $message]
            ]
        ]
    ]
];

$ch1 = curl_init($url1);
curl_setopt($ch1, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch1, CURLOPT_POST, true);
curl_setopt($ch1, CURLOPT_POSTFIELDS, json_encode($data1));
curl_setopt($ch1, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch1, CURLOPT_TIMEOUT, 30);

$response1 = curl_exec($ch1);
$httpCode1 = curl_getinfo($ch1, CURLINFO_HTTP_CODE);
curl_close($ch1);

echo "<p>Code HTTP: $httpCode1</p>";
if ($httpCode1 === 200) {
    $result1 = json_decode($response1, true);
    if (isset($result1['candidates'][0]['content']['parts'][0]['text'])) {
        echo "<p style='color:green'>✅ <strong>SUCCÈS avec v1 !</strong></p>";
        echo "<p>" . htmlspecialchars($result1['candidates'][0]['content']['parts'][0]['text']) . "</p>";
        exit;
    }
} else {
    echo "<p style='color:red'>❌ Erreur: " . htmlspecialchars(substr($response1, 0, 200)) . "</p>";
}

// Test 2: API v1beta
echo "<h2>Test 2: API v1beta avec gemini-pro</h2>";
$url2 = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=' . $apiKey;

$ch2 = curl_init($url2);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_POST, true);
curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($data1));
curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch2, CURLOPT_TIMEOUT, 30);

$response2 = curl_exec($ch2);
$httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);

echo "<p>Code HTTP: $httpCode2</p>";
if ($httpCode2 === 200) {
    $result2 = json_decode($response2, true);
    if (isset($result2['candidates'][0]['content']['parts'][0]['text'])) {
        echo "<p style='color:green'>✅ <strong>SUCCÈS avec v1beta !</strong></p>";
        echo "<p>" . htmlspecialchars($result2['candidates'][0]['content']['parts'][0]['text']) . "</p>";
        exit;
    }
} else {
    echo "<p style='color:red'>❌ Erreur: " . htmlspecialchars(substr($response2, 0, 200)) . "</p>";
}

// Test 3: Lister les modèles disponibles
echo "<h2>Test 3: Lister les modèles disponibles</h2>";
$url3 = 'https://generativelanguage.googleapis.com/v1/models?key=' . $apiKey;

$ch3 = curl_init($url3);
curl_setopt($ch3, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch3, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response3 = curl_exec($ch3);
$httpCode3 = curl_getinfo($ch3, CURLINFO_HTTP_CODE);
curl_close($ch3);

if ($httpCode3 === 200) {
    $models = json_decode($response3, true);
    echo "<p style='color:green'>✅ Modèles disponibles:</p>";
    echo "<ul>";
    if (isset($models['models'])) {
        foreach ($models['models'] as $model) {
            if (isset($model['name']) && strpos($model['name'], 'gemini') !== false) {
                echo "<li>" . htmlspecialchars($model['name']) . "</li>";
            }
        }
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>❌ Impossible de lister les modèles</p>";
}

echo "<hr>";
echo "<p><a href='../index.html'>← Retour au chatbot</a></p>";
?>

