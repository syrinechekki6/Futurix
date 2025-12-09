<?php
// Test direct de l'appel OpenAI

header('Content-Type: text/html; charset=utf-8');

require_once 'config.php';

echo "<h1>🧪 Test Direct OpenAI</h1>";

// Vérifier la configuration
echo "<h2>1. Vérification de la configuration</h2>";
echo "<p>USE_EXTERNAL_API: " . (defined('USE_EXTERNAL_API') ? (USE_EXTERNAL_API ? 'true' : 'false') : 'NON DÉFINI') . "</p>";
echo "<p>API_TYPE: " . (defined('API_TYPE') ? API_TYPE : 'NON DÉFINI') . "</p>";
echo "<p>API_KEY: " . (defined('API_KEY') && !empty(API_KEY) ? 'DÉFINIE (' . strlen(API_KEY) . ' caractères)' : 'NON DÉFINIE') . "</p>";

if (!defined('USE_EXTERNAL_API') || !USE_EXTERNAL_API || !defined('API_TYPE') || API_TYPE !== 'openai' || !defined('API_KEY') || empty(API_KEY)) {
    echo "<p style='color:red'>❌ Configuration incorrecte pour OpenAI</p>";
    exit;
}

echo "<p style='color:green'>✅ Configuration OK</p>";

// Tester l'appel OpenAI
echo "<h2>2. Test de l'appel OpenAI</h2>";

$testMessage = "Bonjour, comment vas-tu ?";
echo "<p><strong>Message de test:</strong> '$testMessage'</p>";

$url = 'https://api.openai.com/v1/chat/completions';

$systemPrompt = "Tu es un assistant virtuel expert sur la plateforme Futurix. Futurix est une plateforme digitale collaborative qui connecte les entreprises, les porteurs d'idées et les donneurs. Réponds toujours en français et de manière précise et utile. Utilise les informations suivantes sur Futurix :

- Futurix permet aux porteurs d'idées de proposer leurs projets
- Les administrateurs valident les idées
- Les entreprises proposent leurs solutions (prix, délais, techniques)
- Le système sélectionne automatiquement la meilleure proposition
- Les donneurs peuvent financer les projets validés
- L'équipe est composée de : Syrine Chekki, Ahmed Marnaoui, Yacine Belgacem, Mohamed Yassine Amri, Ghada Souissi et Sinda Dhaou
- Sections du site : Accueil, À propos, Projets, Événements, Articles, Contact, Connexion/Inscription";

$data = [
    'model' => 'gpt-3.5-turbo',
    'messages' => [
        [
            'role' => 'system',
            'content' => $systemPrompt
        ],
        [
            'role' => 'user',
            'content' => $testMessage
        ]
    ],
    'temperature' => 0.7,
    'max_tokens' => 500
];

echo "<p><strong>Envoi de la requête...</strong></p>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . API_KEY
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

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
        if ($result && isset($result['choices'][0]['message']['content'])) {
            $aiResponse = $result['choices'][0]['message']['content'];
            
            echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:10px 0;'>";
            echo "<strong>✅ Réponse OpenAI:</strong><br>";
            echo "<p style='font-size:16px;'>" . nl2br(htmlspecialchars($aiResponse)) . "</p>";
            echo "</div>";
            
            echo "<h3>Informations supplémentaires</h3>";
            echo "<p><strong>Modèle utilisé:</strong> " . ($result['model'] ?? 'N/A') . "</p>";
            echo "<p><strong>Tokens utilisés:</strong> " . ($result['usage']['total_tokens'] ?? 'N/A') . "</p>";
            
        } else {
            echo "<p style='color:red'>❌ <strong>Format de réponse inattendu</strong></p>";
            echo "<pre>" . htmlspecialchars(print_r($result, true)) . "</pre>";
        }
    } else {
        echo "<p style='color:red'>❌ <strong>Erreur HTTP $httpCode</strong></p>";
        
        $errorData = json_decode($response, true);
        if ($errorData && isset($errorData['error'])) {
            echo "<p><strong>Message d'erreur:</strong> " . htmlspecialchars($errorData['error']['message'] ?? 'N/A') . "</p>";
            echo "<p><strong>Type d'erreur:</strong> " . htmlspecialchars($errorData['error']['type'] ?? 'N/A') . "</p>";
        }
        
        echo "<details>";
        echo "<summary><strong>Voir la réponse complète</strong></summary>";
        echo "<pre style='background:#f8f9fa;padding:10px;border:1px solid #ddd;'>" . htmlspecialchars($response) . "</pre>";
        echo "</details>";
    }
}

echo "<hr>";
echo "<h2>3. Test avec la fonction callOpenAI du chat.php</h2>";

// Inclure la fonction callOpenAI
require_once 'chat.php';

// Note: chat.php définit déjà callOpenAI, mais on doit l'appeler directement
// Créons une version de test
$testResponse = callOpenAI($testMessage, API_KEY);

if ($testResponse !== false && !empty($testResponse)) {
    echo "<p style='color:green'>✅ <strong>Fonction callOpenAI fonctionne!</strong></p>";
    echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:10px 0;'>";
    echo "<strong>Réponse:</strong><br>";
    echo "<p>" . nl2br(htmlspecialchars($testResponse)) . "</p>";
    echo "</div>";
} else {
    echo "<p style='color:red'>❌ <strong>Fonction callOpenAI a échoué</strong></p>";
    echo "<p>Vérifiez les logs d'erreur PHP pour plus de détails.</p>";
}
?>

