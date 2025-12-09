<?php
// Fichier de test pour diagnostiquer les problèmes

header('Content-Type: text/html; charset=utf-8');

echo "<h1>Test de configuration API Futurix Chatbot</h1>";

// Test 1: Vérifier config.php
echo "<h2>1. Test de config.php</h2>";
$configPath = __DIR__ . '/config.php';
if (file_exists($configPath)) {
    echo "✅ Fichier config.php trouvé<br>";
    require_once $configPath;
    
    if (defined('USE_EXTERNAL_API')) {
        echo "✅ USE_EXTERNAL_API = " . (USE_EXTERNAL_API ? 'true' : 'false') . "<br>";
    } else {
        echo "❌ USE_EXTERNAL_API non défini<br>";
    }
    
    if (defined('API_TYPE')) {
        echo "✅ API_TYPE = " . API_TYPE . "<br>";
    } else {
        echo "❌ API_TYPE non défini<br>";
    }
    
    if (defined('API_KEY') && !empty(API_KEY)) {
        echo "✅ API_KEY définie (longueur: " . strlen(API_KEY) . " caractères)<br>";
    } else {
        echo "❌ API_KEY non définie ou vide<br>";
    }
} else {
    echo "❌ Fichier config.php non trouvé à: $configPath<br>";
}

// Test 2: Vérifier cURL
echo "<h2>2. Test de cURL</h2>";
if (function_exists('curl_init')) {
    echo "✅ Extension cURL disponible<br>";
} else {
    echo "❌ Extension cURL non disponible - Activez php_curl dans php.ini<br>";
}

// Test 3: Test de connexion à OpenAI
echo "<h2>3. Test de connexion OpenAI</h2>";
if (defined('API_KEY') && !empty(API_KEY) && function_exists('curl_init')) {
    $url = 'https://api.openai.com/v1/models';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . API_KEY
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        echo "❌ Erreur cURL: $curlError<br>";
    } elseif ($httpCode === 200) {
        echo "✅ Connexion à OpenAI réussie (HTTP $httpCode)<br>";
    } else {
        echo "⚠️ Réponse OpenAI: HTTP $httpCode<br>";
        if ($response) {
            $errorData = json_decode($response, true);
            if (isset($errorData['error']['message'])) {
                echo "Message d'erreur: " . $errorData['error']['message'] . "<br>";
            }
        }
    }
} else {
    echo "⚠️ Impossible de tester - API_KEY ou cURL manquant<br>";
}

// Test 4: Test de chat.php
echo "<h2>4. Test de chat.php</h2>";
$chatPath = __DIR__ . '/chat.php';
if (file_exists($chatPath)) {
    echo "✅ Fichier chat.php trouvé<br>";
} else {
    echo "❌ Fichier chat.php non trouvé<br>";
}

// Test 5: Test de syntaxe PHP
echo "<h2>5. Test de syntaxe PHP</h2>";
// Test de syntaxe en incluant le fichier
$syntaxOk = true;
try {
    // Vérifier que le fichier peut être inclus sans erreur
    $oldErrorReporting = error_reporting(E_ALL);
    $oldDisplayErrors = ini_get('display_errors');
    ini_set('display_errors', 0);
    
    ob_start();
    include $chatPath;
    $output = ob_get_clean();
    
    error_reporting($oldErrorReporting);
    ini_set('display_errors', $oldDisplayErrors);
    
    echo "✅ Syntaxe PHP valide (fichier peut être inclus)<br>";
} catch (ParseError $e) {
    echo "❌ Erreur de syntaxe PHP:<br>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    $syntaxOk = false;
} catch (Exception $e) {
    // Les exceptions sont normales lors de l'inclusion (headers déjà envoyés, etc.)
    echo "✅ Syntaxe PHP valide (erreurs d'exécution normales lors du test)<br>";
}

// Test 6: Test direct de l'endpoint
echo "<h2>6. Test direct de l'endpoint chat.php</h2>";
$testMessage = "bonjour";
$testData = json_encode(['message' => $testMessage]);

$ch = curl_init('http://localhost' . str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname($_SERVER['SCRIPT_FILENAME'])) . '/chat.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $testData);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo "❌ Erreur cURL: $curlError<br>";
} elseif ($httpCode === 200) {
    echo "✅ Endpoint répond correctement (HTTP $httpCode)<br>";
    $data = json_decode($response, true);
    if ($data && isset($data['response'])) {
        echo "✅ Réponse JSON valide<br>";
        echo "<p><strong>Réponse reçue:</strong> " . htmlspecialchars(substr($data['response'], 0, 100)) . "...</p>";
    } else {
        echo "⚠️ Réponse JSON invalide ou manquante<br>";
        echo "<pre>" . htmlspecialchars(substr($response, 0, 500)) . "</pre>";
    }
} else {
    echo "⚠️ Code HTTP: $httpCode<br>";
    echo "<pre>" . htmlspecialchars(substr($response, 0, 500)) . "</pre>";
}

echo "<hr>";
echo "<p><strong>Instructions:</strong></p>";
echo "<ul>";
echo "<li>Si cURL n'est pas disponible, activez l'extension php_curl dans php.ini et redémarrez Apache</li>";
echo "<li>Si l'API_KEY est vide, vérifiez le fichier config.php</li>";
echo "<li>Si la connexion OpenAI échoue, vérifiez votre clé API et votre connexion internet</li>";
echo "</ul>";
?>

