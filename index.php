<?php
/**
 * Routeur principal - Point d'entrée MVC
 * Toutes les requêtes passent par ce fichier
 */

session_start();

// Configuration
require_once __DIR__ . '/config.php';

// Autoload des classes
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/Model/' . $class . '.php',
        __DIR__ . '/Controller/' . $class . '.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Si aucun paramètre, rediriger vers la page d'accueil
if (!isset($_GET['controller']) && !isset($_GET['action'])) {
    header('Location: View/FrontOffice/index.html');
    exit;
}

// Récupérer l'action depuis l'URL
$action = $_GET['action'] ?? 'frontoffice';
$controller = $_GET['controller'] ?? 'Idee';

// Construire le nom du contrôleur
$controllerClass = ucfirst($controller) . 'Controller';

// Vérifier que le contrôleur existe
if (!class_exists($controllerClass)) {
    // Si pas de contrôleur, rediriger vers la page d'accueil
    header('Location: View/FrontOffice/index.html');
    exit;
}

// Instancier le contrôleur et appeler l'action
try {
    $controllerInstance = new $controllerClass();
    
    // Vérifier que la méthode existe
    if (!method_exists($controllerInstance, $action)) {
        // Si pas d'action, rediriger vers la page d'accueil
        header('Location: View/FrontOffice/index.html');
        exit;
    }
    
    // Appeler l'action
    $controllerInstance->$action();
} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}
?>
