<?php
require_once '../config/Database.php';
require_once '../models/User.php';

class AuthController {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function signup() {
        header('Content-Type: application/json; charset=utf-8');
        
        try {
            // Get POST data
            $userType = $_POST['user_type'] ?? '';
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            // Validate required fields
            if (empty($userType) || empty($username) || empty($password)) {
                throw new Exception('Tous les champs obligatoires doivent être remplis');
            }

            // Validate password match
            if ($password !== $confirmPassword) {
                throw new Exception('Les mots de passe ne correspondent pas');
            }

            // Validate password strength
            if (strlen($password) < 8) {
                throw new Exception('Le mot de passe doit contenir au moins 8 caractères');
            }

            // Create user model
            $user = new User($this->db, $userType);
            $user->username = $username;
            $user->password = $password;

            // Set additional fields based on user type
            if ($userType == 'porteur' || $userType == 'donateur') {
                $user->nom = $_POST['nom'] ?? '';
                $user->prenom = $_POST['prenom'] ?? '';
                $user->date_naissance = $_POST['date_naissance'] ?? '';

                if (empty($user->nom) || empty($user->prenom) || empty($user->date_naissance)) {
                    throw new Exception('Nom, prénom et date de naissance sont obligatoires');
                }

                if ($userType == 'donateur') {
                    $user->email = $_POST['email'] ?? '';
                    if (empty($user->email)) {
                        throw new Exception('L\'email est obligatoire pour un donateur');
                    }
                    if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                        throw new Exception('Format d\'email invalide');
                    }
                }
            } elseif ($userType == 'entreprise') {
                $user->nom_entreprise = $_POST['nom_entreprise'] ?? '';
                $user->lieu = $_POST['lieu'] ?? '';
                $user->domaine = $_POST['domaine'] ?? '';

                if (empty($user->nom_entreprise) || empty($user->lieu) || empty($user->domaine)) {
                    throw new Exception('Tous les champs sont obligatoires pour une entreprise');
                }
            }

            // Check if username exists
            if ($user->usernameExists()) {
                throw new Exception('Ce nom d\'utilisateur existe déjà');
            }

            // Create user
            if ($user->create()) {
                echo json_encode(['success' => true, 'message' => 'Inscription réussie']);
            } else {
                throw new Exception('Erreur lors de l\'inscription');
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function login() {
        // Start session only if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        header('Content-Type: application/json; charset=utf-8');
        
        // Check if this is a POST request
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode([
                'success' => false, 
                'message' => 'Cette API nécessite une requête POST. Utilisez le formulaire de connexion.'
            ]);
            exit;
        }
        
        try {
            // Get POST data
            $userType = $_POST['user_type'] ?? '';
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            // Validate required fields
            if (empty($userType)) {
                throw new Exception('Le type d\'utilisateur est requis');
            }
            
            if (empty($username) || empty($password)) {
                throw new Exception('Le nom d\'utilisateur et le mot de passe sont requis');
            }
            
            // Validate user type
            $validTypes = ['porteur', 'donateur', 'entreprise', 'admin'];
            if (!in_array($userType, $validTypes)) {
                throw new Exception('Type d\'utilisateur invalide. Types valides: ' . implode(', ', $validTypes));
            }

            // Create user model
            $user = new User($this->db, $userType);
            $user->username = $username;
            $user->password = $password;

            // Attempt login
            if ($user->login()) {
                $_SESSION['user_id'] = $user->id;
                $_SESSION['username'] = $user->username;
                $_SESSION['user_type'] = $userType;

                // Add additional info to session
                if ($userType == 'porteur' || $userType == 'donateur') {
                    $_SESSION['nom'] = $user->nom ?? '';
                    $_SESSION['prenom'] = $user->prenom ?? '';
                } elseif ($userType == 'entreprise') {
                    $_SESSION['nom_entreprise'] = $user->nom_entreprise ?? '';
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Connexion réussie',
                    'user_type' => $userType,
                    'username' => $user->username
                ]);
            } else {
                throw new Exception('Nom d\'utilisateur ou mot de passe incorrect');
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function logout() {
        // Start session only if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();
        header('Location: ../view/login.html');
        exit;
    }
}
?>