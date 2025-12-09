<?php
// Test de la clé API Gemini

header('Content-Type: text/html; charset=utf-8');

require_once 'config.php';

echo "<h1>🧪 Test Google Gemini API</h1>";

// Vérifier la configuration
echo "<h2>1. Vérification de la configuration</h2>";
echo "<p>USE_EXTERNAL_API: " . (defined('USE_EXTERNAL_API') ? (USE_EXTERNAL_API ? 'true' : 'false') : 'NON DÉFINI') . "</p>";
echo "<p>API_TYPE: " . (defined('API_TYPE') ? API_TYPE : 'NON DÉFINI') . "</p>";
echo "<p>GEMINI_API_KEY: " . (defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY) ? 'DÉFINIE (' . strlen(GEMINI_API_KEY) . ' caractères)' : 'NON DÉFINIE') . "</p>";

if (!defined('USE_EXTERNAL_API') || !USE_EXTERNAL_API || !defined('API_TYPE') || API_TYPE !== 'gemini' || !defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
    echo "<p style='color:red'>❌ Configuration incorrecte pour Gemini</p>";
    exit;
}

echo "<p style='color:green'>✅ Configuration OK</p>";

// Tester l'appel Gemini
echo "<h2>2. Test de l'appel Gemini</h2>";

$testMessage = "Bonjour, explique-moi ce qu'est Futurix en quelques phrases.";
echo "<p><strong>Message de test:</strong> '$testMessage'</p>";

// Utiliser gemini-2.0-flash (disponible avec votre clé)
$model = 'gemini-2.0-flash';
$url = 'https://generativelanguage.googleapis.com/v1/models/' . $model . ':generateContent?key=' . GEMINI_API_KEY;

$systemPrompt = "Tu es un assistant virtuel expert sur la plateforme Futurix. Futurix est une plateforme digitale collaborative qui connecte les entreprises, les porteurs d'idées et les donneurs. Réponds toujours en français et de manière précise et utile.";

$fullMessage = $systemPrompt . "\n\nQuestion de l'utilisateur: " . $testMessage;

$data = [
    'contents' => [
        [
            'parts' => [
                ['text' => $fullMessage]
            ]
        ]
    ],
    'generationConfig' => [
        'temperature' => 0.7,
        'maxOutputTokens' => 1000
    ]
];

echo "<p><strong>Envoi de la requête...</strong></p>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$startTime = microtime(true);
$response = curl_exec($ch);
$endTime = microtime(true);
$duration = round(($endTime - $startTime) * 1000, 2);

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "<p><strong>Durée:</strong> {$duration}ms</p>";

if ($curlError) {
    echo "<p style='color:red'>❌ <strong>Erreur cURL:</strong> $curlError</p>";
} else {
    echo "<p><strong>Code HTTP:</strong> $httpCode</p>";
    
    if ($httpCode === 200) {
        echo "<p style='color:green'>✅ <strong>Requête réussie!</strong></p>";
        
        $result = json_decode($response, true);
        if ($result && isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $aiResponse = $result['candidates'][0]['content']['parts'][0]['text'];
            
            echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:10px 0;'>";
            echo "<strong>✅ Réponse Gemini:</strong><br>";
            echo "<p style='font-size:16px;'>" . nl2br(htmlspecialchars($aiResponse)) . "</p>";
            echo "</div>";
            
            echo "<h3>✅ Test réussi ! Votre clé API fonctionne parfaitement.</h3>";
            echo "<p>Vous pouvez maintenant utiliser le chatbot avec des réponses intelligentes comme ChatGPT !</p>";
            
        } else {
            echo "<p style='color:red'>❌ <strong>Format de réponse inattendu</strong></p>";
            echo "<pre>" . htmlspecialchars(print_r($result, true)) . "</pre>";
        }
    } else {
        echo "<p style='color:orange'>⚠️ <strong>Erreur HTTP $httpCode avec $model</strong></p>";
        
        $errorData = json_decode($response, true);
        if ($errorData && isset($errorData['error'])) {
            echo "<p><strong>Message d'erreur:</strong> " . htmlspecialchars($errorData['error']['message'] ?? 'N/A') . "</p>";
        }
        
        // Essayer avec gemini-2.5-flash si 2.0-flash ne fonctionne pas
        if ($httpCode === 404) {
            echo "<p><strong>Essai avec gemini-2.5-flash...</strong></p>";
            $model2 = 'gemini-2.5-flash';
            $url2 = 'https://generativelanguage.googleapis.com/v1/models/' . $model2 . ':generateContent?key=' . GEMINI_API_KEY;
            
            $ch2 = curl_init($url2);
            curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch2, CURLOPT_POST, true);
            curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
            
            $response2 = curl_exec($ch2);
            $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);
            
            if ($httpCode2 === 200) {
                $result2 = json_decode($response2, true);
                if (isset($result2['candidates'][0]['content']['parts'][0]['text'])) {
                    $aiResponse = $result2['candidates'][0]['content']['parts'][0]['text'];
                    echo "<p style='color:green'>✅ <strong>Succès avec $model2 !</strong></p>";
                    echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:10px 0;'>";
                    echo "<strong>✅ Réponse Gemini:</strong><br>";
                    echo "<p style='font-size:16px;'>" . nl2br(htmlspecialchars($aiResponse)) . "</p>";
                    echo "</div>";
                    echo "<p><strong>Note:</strong> Le code utilisera automatiquement $model2 maintenant.</p>";
                }
            } else {
                echo "<p style='color:red'>❌ <strong>Erreur aussi avec $model2 (HTTP $httpCode2)</strong></p>";
                echo "<details>";
                echo "<summary><strong>Voir la réponse complète</strong></summary>";
                echo "<pre style='background:#f8f9fa;padding:10px;border:1px solid #ddd;'>" . htmlspecialchars($response) . "</pre>";
                echo "</details>";
            }
        } else {
            echo "<details>";
            echo "<summary><strong>Voir la réponse complète</strong></summary>";
            echo "<pre style='background:#f8f9fa;padding:10px;border:1px solid #ddd;'>" . htmlspecialchars($response) . "</pre>";
            echo "</details>";
        }
    }
}

echo "<hr>";
echo "<p><a href='../index.html'>← Retour au chatbot</a></p>";
?>

