<?php
/**
 * Fichier de test pour vérifier l'intégration
 * Accéder via : http://localhost/Integration/test_integration.php
 */

echo "<h1>Test d'Intégration - Futurix</h1>";
echo "<hr>";

// Test 1: Vérifier les fichiers principaux
echo "<h2>1. Vérification des fichiers</h2>";
$files = [
    'index.php' => 'Point d\'entrée principal',
    'MVC_Projet_WEB/config.php' => 'Config MVC_Projet_WEB',
    'MVC_Projet_WEB/View/FrontOffice/frontoffice_form.html' => 'Formulaire porteur d\'idée',
    'site_web2/config/Database.php' => 'Config site_web2',
    'site_web2/view/login.html' => 'Page de connexion',
    'site_web2/view/control.js' => 'Script de contrôle',
];

foreach ($files as $file => $description) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $status = $exists ? '✅' : '❌';
    echo "$status <strong>$file</strong> - $description<br>";
}

echo "<hr>";

// Test 2: Vérifier les connexions aux bases de données
echo "<h2>2. Test des connexions aux bases de données</h2>";

// Test base de données MVC_Projet_WEB
echo "<h3>Base de données MVC_Projet_WEB (futurix4)</h3>";
try {
    require_once __DIR__ . '/MVC_Projet_WEB/config.php';
    $pdo = config::getConnexion();
    if ($pdo) {
        echo "✅ Connexion à la base <strong>futurix4</strong> réussie<br>";
    } else {
        echo "❌ Échec de la connexion à la base <strong>futurix4</strong><br>";
    }
} catch (Exception $e) {
    echo "❌ Erreur de connexion à <strong>futurix4</strong>: " . $e->getMessage() . "<br>";
}

// Test base de données site_web2 (maintenant aussi dans futurix4)
echo "<h3>Base de données site_web2 (futurix4 - intégrée)</h3>";
try {
    require_once __DIR__ . '/site_web2/config/Database.php';
    $database = new Database();
    $conn = $database->getConnection();
    if ($conn) {
        echo "✅ Connexion à la base <strong>futurix4</strong> réussie (via site_web2)<br>";
        
        // Vérifier que les tables users et user_details existent
        $tables = ['users', 'user_details', 'idee', 'categorie'];
        $existingTables = [];
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if ($result && $result->num_rows > 0) {
                $existingTables[] = $table;
            }
        }
        echo "✅ Tables trouvées dans futurix4: " . implode(', ', $existingTables) . "<br>";
    } else {
        echo "❌ Échec de la connexion à la base <strong>futurix4</strong><br>";
    }
} catch (Exception $e) {
    echo "❌ Erreur de connexion à <strong>futurix4</strong>: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 3: Vérifier les chemins de redirection
echo "<h2>3. Vérification des chemins de redirection</h2>";
$redirectPaths = [
    'site_web2/view/control.js' => 'Chemin vers frontoffice_form.html',
];

echo "<h3>Dans control.js (ligne ~318)</h3>";
$controlJs = file_get_contents(__DIR__ . '/site_web2/view/control.js');
if (strpos($controlJs, '../MVC_Projet_WEB/View/FrontOffice/frontoffice_form.html') !== false) {
    echo "✅ Chemin de redirection correct pour les porteurs d'idée<br>";
} else {
    echo "❌ Chemin de redirection incorrect ou manquant<br>";
}

echo "<hr>";

// Test 4: Vérifier la structure des dossiers
echo "<h2>4. Structure des dossiers</h2>";
$directories = [
    'MVC_Projet_WEB',
    'MVC_Projet_WEB/Controller',
    'MVC_Projet_WEB/Model',
    'MVC_Projet_WEB/View',
    'MVC_Projet_WEB/View/FrontOffice',
    'MVC_Projet_WEB/View/BackOffice',
    'site_web2',
    'site_web2/api',
    'site_web2/config',
    'site_web2/Controller',
    'site_web2/models',
    'site_web2/view',
];

foreach ($directories as $dir) {
    $exists = is_dir(__DIR__ . '/' . $dir);
    $status = $exists ? '✅' : '❌';
    echo "$status <strong>$dir/</strong><br>";
}

echo "<hr>";

// Test 5: Informations système
echo "<h2>5. Informations système</h2>";
echo "PHP Version: <strong>" . phpversion() . "</strong><br>";
echo "Session démarrée: <strong>" . (session_status() === PHP_SESSION_ACTIVE ? 'Oui' : 'Non') . "</strong><br>";
echo "Répertoire courant: <strong>" . __DIR__ . "</strong><br>";

echo "<hr>";
echo "<h2>✅ Tests terminés</h2>";
echo "<p><a href='index.php'>Accéder au projet intégré</a></p>";
echo "<p><a href='site_web2/view/login.html'>Page de connexion</a></p>";
?>

