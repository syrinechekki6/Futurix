<?php
/**
 * Contrôleur pour le BackOffice
 * Inclut directement les fichiers existants pour garder toutes les fonctionnalités
 */
class BackOfficeController {
    
    public function dashboard() {
        // Rediriger vers admin.php au lieu de backoffice.php
        header('Location: /Integration2/View/BackOffice/admin.php');
        exit;
    }
    
    public function login() {
        // Inclure directement le fichier existant
        require_once __DIR__ . '/../View/BackOffice/login1.php';
    }
    
    public function logout() {
        session_start();
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        // Rediriger vers login1.php dans le BackOffice avec chemin absolu
        header('Location: /Integration2/View/BackOffice/login1.php');
        exit;
    }
}
?>

