<?php
// Script de test pour vérifier la connexion SMTP Outlook.com
// Utilisez ce script pour tester si l'authentification fonctionne

// Charger la configuration
$configFile = __DIR__ . '/email_config.php';
if (file_exists($configFile)) {
    include $configFile;
} else {
    die("Fichier email_config.php non trouvé!");
}

$smtp_host = isset($smtp_host) ? $smtp_host : 'smtp-mail.outlook.com';
$smtp_port = isset($smtp_port) ? $smtp_port : 587;
$smtp_user = isset($smtp_user) ? $smtp_user : 'futurix_website@outlook.com';
$smtp_pass = isset($smtp_pass) ? $smtp_pass : '';

echo "=== Test de connexion SMTP Gmail ===<br><br>";
echo "Host: $smtp_host:$smtp_port<br>";
echo "User: $smtp_user<br>";
echo "Password configuré: " . (empty($smtp_pass) ? 'NON' : 'OUI (longueur: ' . strlen($smtp_pass) . ')') . "<br><br>";

if (empty($smtp_pass)) {
    die("Erreur: Le mot de passe n'est pas configuré!");
}

// Connexion
$context = stream_context_create([
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true
    ]
]);

echo "1. Connexion au serveur...<br>";
$smtp = @stream_socket_client(
    "tcp://$smtp_host:$smtp_port",
    $errno,
    $errstr,
    30,
    STREAM_CLIENT_CONNECT,
    $context
);

if (!$smtp) {
    die("ERREUR: Impossible de se connecter - $errstr ($errno)<br>");
}
echo "✓ Connexion réussie<br><br>";

// Lire réponse initiale
$response = fgets($smtp, 515);
echo "2. Réponse serveur: " . htmlspecialchars($response) . "<br>";
if (substr($response, 0, 3) != '220') {
    fclose($smtp);
    die("ERREUR: Réponse invalide<br>");
}

// EHLO
echo "3. Envoi EHLO...<br>";
fputs($smtp, "EHLO " . gethostname() . "\r\n");
$response = '';
while ($line = fgets($smtp, 515)) {
    $response .= $line;
    if (substr($line, 3, 1) == ' ') break;
}
echo "✓ Réponse EHLO reçue<br><br>";

// STARTTLS
echo "4. Démarrage TLS...<br>";
fputs($smtp, "STARTTLS\r\n");
$response = fgets($smtp, 515);
echo "Réponse: " . htmlspecialchars($response) . "<br>";
if (substr($response, 0, 3) != '220') {
    fclose($smtp);
    die("ERREUR STARTTLS<br>");
}

$crypto_method = defined('STREAM_CRYPTO_METHOD_TLS_CLIENT') ? STREAM_CRYPTO_METHOD_TLS_CLIENT : STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
if (!@stream_socket_enable_crypto($smtp, true, $crypto_method)) {
    fclose($smtp);
    die("ERREUR: Échec du cryptage TLS<br>");
}
echo "✓ TLS activé<br><br>";

// EHLO après TLS
echo "5. EHLO après TLS...<br>";
fputs($smtp, "EHLO " . gethostname() . "\r\n");
$response = '';
while ($line = fgets($smtp, 515)) {
    $response .= $line;
    if (substr($line, 3, 1) == ' ') break;
}
echo "✓ EHLO après TLS OK<br><br>";

// AUTH LOGIN
echo "6. Authentification (AUTH LOGIN)...<br>";
fputs($smtp, "AUTH LOGIN\r\n");
$response = fgets($smtp, 515);
echo "Réponse AUTH: " . htmlspecialchars($response) . "<br>";

if (substr($response, 0, 3) != '334') {
    fclose($smtp);
    die("ERREUR: Le serveur n'accepte pas AUTH LOGIN<br>");
}

// Envoyer user
echo "7. Envoi utilisateur...<br>";
fputs($smtp, base64_encode($smtp_user) . "\r\n");
$response = fgets($smtp, 515);
echo "Réponse: " . htmlspecialchars($response) . "<br>";

if (substr($response, 0, 3) != '334') {
    fclose($smtp);
    die("ERREUR: Problème avec l'utilisateur<br>");
}

// Envoyer password
echo "8. Envoi mot de passe...<br>";
fputs($smtp, base64_encode($smtp_pass) . "\r\n");
$response = fgets($smtp, 515);
echo "Réponse: " . htmlspecialchars($response) . "<br>";

if (substr($response, 0, 3) == '235') {
    echo "<br><strong style='color:green;'>✓✓✓ AUTHENTIFICATION RÉUSSIE! ✓✓✓</strong><br>";
    echo "Le mot de passe d'application fonctionne correctement!<br>";
} else {
    echo "<br><strong style='color:red;'>✗✗✗ AUTHENTIFICATION ÉCHOUÉE ✗✗✗</strong><br>";
    echo "Message: " . htmlspecialchars($response) . "<br>";
    echo "<br>Vérifications à faire:<br>";
    echo "1. Le mot de passe d'application est-il correct?<br>";
    echo "2. La vérification en deux étapes est-elle activée?<br>";
    echo "3. Le compte Outlook.com permet-il l'authentification SMTP?<br>";
}

fputs($smtp, "QUIT\r\n");
fclose($smtp);

echo "<br><br>=== Fin du test ===";
?>

