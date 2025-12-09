<?php
// Test direct de Gemini API
header('Content-Type: text/html; charset=utf-8');

require_once 'config.php';

echo "<h1>🧪 Test Direct Gemini API</h1>";

if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
    die("<p style='color:red'>❌ GEMINI_API_KEY non définie</p>");
}

echo "<p>✅ Clé API trouvée: " . substr(GEMINI_API_KEY, 0, 10) . "...</p>";

$testMessage = "Bonjour, dis-moi juste 'Salut' en réponse.";
echo "<p><strong>Message de test:</strong> '$testMessage'</p>";

// Essayer avec gemini-2.5-flash (modèle disponible et rapide)
$model = 'gemini-2.5-flash';
$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . GEMINI_API_KEY;

$data = [
    'contents' => [
        [
            'parts' => [
                ['text' => "Tu es un assistant. Réponds brièvement en français.\n\nQuestion: " . $testMessage]
            ]
        ]
    ],
    'generationConfig' => [
        'temperature' => 0.7,
        'maxOutputTokens' => 100
    ]
];

echo "<h2>Test avec $model</h2>";
echo "<p>URL: " . htmlspecialchars($url) . "</p>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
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
    echo "<p><strong>Réponse brute:</strong></p>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $geminiResponse = $result['candidates'][0]['content']['parts'][0]['text'];
            echo "<p style='color:green'><strong>✅ Réponse Gemini:</strong> " . htmlspecialchars($geminiResponse) . "</p>";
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
echo "<p><a href='../chatbot.php'>← Retour au chatbot</a></p>";
?>

