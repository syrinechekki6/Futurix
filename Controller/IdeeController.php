<?php
/**
 * Contrôleur pour la gestion des idées
 * Inclut directement les fichiers existants pour garder toutes les fonctionnalités
 */
class IdeeController {
    
    public function frontoffice() {
        // Inclure directement le fichier existant qui contient toute la logique
        require_once __DIR__ . '/../View/FrontOffice/frontoffice.php';
    }
    
    public function form() {
        // Inclure directement le fichier existant
        require_once __DIR__ . '/../View/FrontOffice/frontoffice_form.php';
    }
}
?>

