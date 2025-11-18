<?php
require_once '../config/Database.php';
require_once '../models/User.php';

class UserController {
    private $db;

    public function __construct() {
        // Start session only if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if user is admin
        if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
            exit;
        }

        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function getAllUsers() {
        try {
            $porteurs = [];
            $donateurs = [];
            $entreprises = [];

            // Get all porteurs
            $porteurModel = new User($this->db, 'porteur');
            $porteurs = $porteurModel->getAll();

            // Get all donateurs
            $donateurModel = new User($this->db, 'donateur');
            $donateurs = $donateurModel->getAll();

            // Get all entreprises
            $entrepriseModel = new User($this->db, 'entreprise');
            $entreprises = $entrepriseModel->getAll();

            return [
                'porteurs' => $porteurs,
                'donateurs' => $donateurs,
                'entreprises' => $entreprises
            ];
        } catch (Exception $e) {
            error_log('Error in getAllUsers: ' . $e->getMessage());
            return [
                'porteurs' => [],
                'donateurs' => [],
                'entreprises' => []
            ];
        }
    }

    /**
     * Get all users as JSON (for API endpoints)
     */
    public function getAll() {
        header('Content-Type: application/json; charset=utf-8');
        
        try {
            $data = $this->getAllUsers();
            
            echo json_encode([
                'success' => true,
                'data' => $data
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function update() {
        header('Content-Type: application/json; charset=utf-8');
        
        try {
            $userType = $_POST['user_type'] ?? '';
            $userId = $_POST['user_id'] ?? '';

            if (empty($userType) || empty($userId)) {
                throw new Exception('Données invalides');
            }

            // Create user model
            $user = new User($this->db, $userType);
            $user->id = $userId;
            $user->username = $_POST['username'] ?? '';

            // Set fields based on user type
            if ($userType == 'porteur' || $userType == 'donateur') {
                $user->nom = $_POST['nom'] ?? '';
                $user->prenom = $_POST['prenom'] ?? '';
                $user->date_naissance = $_POST['date_naissance'] ?? '';

                if ($userType == 'donateur') {
                    $user->email = $_POST['email'] ?? '';
                }
            } elseif ($userType == 'entreprise') {
                $user->nom_entreprise = $_POST['nom_entreprise'] ?? '';
                $user->lieu = $_POST['lieu'] ?? '';
                $user->domaine = $_POST['domaine'] ?? '';
            }

            // Update password if provided
            if (!empty($_POST['password'])) {
                $user->password = $_POST['password'];
            }

            if ($user->update()) {
                echo json_encode(['success' => true, 'message' => 'Utilisateur modifié avec succès']);
            } else {
                throw new Exception('Erreur lors de la modification');
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function delete() {
        header('Content-Type: application/json; charset=utf-8');
        
        try {
            $userType = $_POST['user_type'] ?? '';
            $userId = $_POST['user_id'] ?? '';

            if (empty($userType) || empty($userId)) {
                throw new Exception('Données invalides');
            }

            // Create user model
            $user = new User($this->db, $userType);
            $user->id = $userId;

            if ($user->delete()) {
                echo json_encode(['success' => true, 'message' => 'Utilisateur supprimé avec succès']);
            } else {
                throw new Exception('Erreur lors de la suppression');
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
?>