<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../Model/User.php';

class AuthController {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function signup() {
        // Start session only if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Set headers first to prevent any output before JSON
        header('Content-Type: application/json; charset=utf-8');
        
        // Check if this is a POST request
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode([
                'success' => false, 
                'message' => 'Cette API nécessite une requête POST. Utilisez le formulaire d\'inscription.'
            ]);
            exit;
        }
        
        // Suppress any warnings/notices that might break JSON
        error_reporting(E_ALL);
        ini_set('display_errors', 0);
        
        try {
            // Get POST data
            $userType = $_POST['user_type'] ?? '';
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Debug logging (optional - remove in production)
            error_log("Signup attempt - User Type: $userType, Username: $username");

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

            // Validate and normalize user type
            $validTypes = ['admin', 'donateur', 'entreprise', 'porteur'];
            $userType = strtolower(trim($userType));
            
            if (!in_array($userType, $validTypes)) {
                throw new Exception('Type d\'utilisateur invalide: ' . $userType);
            }

            // Email is now required for all user types
            $email = trim($_POST['email'] ?? '');
            if (empty($email)) {
                throw new Exception('L\'email est obligatoire');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Format d\'email invalide');
            }

            // Create user model
            $user = new User($this->db);
            $user->username = trim($username);
            $user->password = $password;
            $user->type_user = $userType;
            $user->email = $email;
            
            // Initialize all fields to null
            $user->nom = null;
            $user->prenom = null;
            $user->date_naissance = null;
            $user->nom_entreprise = null;
            $user->lieu = null;
            $user->domaine = null;

            // Set additional fields based on user type
            if ($userType == 'porteur' || $userType == 'donateur') {
                $user->nom = trim($_POST['nom'] ?? '');
                $user->prenom = trim($_POST['prenom'] ?? '');
                $user->date_naissance = $_POST['date_naissance'] ?? null;

                if (empty($user->nom) || empty($user->prenom) || empty($user->date_naissance)) {
                    throw new Exception('Nom, prénom et date de naissance sont obligatoires');
                }
            } elseif ($userType == 'entreprise') {
                $user->nom_entreprise = trim($_POST['nom_entreprise'] ?? '');
                $user->lieu = trim($_POST['lieu'] ?? '');
                $user->domaine = trim($_POST['domaine'] ?? '');

                if (empty($user->nom_entreprise) || empty($user->lieu) || empty($user->domaine)) {
                    throw new Exception('Tous les champs sont obligatoires pour une entreprise');
                }
            }
            // For admin type, all detail fields remain null (already initialized above)

            // Check if username exists
            if ($user->usernameExists()) {
                throw new Exception('Ce nom d\'utilisateur existe déjà');
            }

            // Check if email exists (for all user types now)
            if ($user->emailExists()) {
                throw new Exception('Cet email existe déjà');
            }

            // Create user
            if ($user->create()) {
                // Récupérer l'ID de l'utilisateur créé depuis la base de données
                $query = "SELECT u.user_id, u.username, u.email, u.type_user, u.created_at,
                         ud.nom, ud.prenom, ud.date_naissance, ud.nom_entreprise, ud.lieu, ud.domaine
                         FROM users u
                         LEFT JOIN user_details ud ON u.user_id = ud.user_id
                         WHERE u.username = ? AND u.email = ?
                         ORDER BY u.user_id DESC LIMIT 1";
                $stmt = $this->db->prepare($query);
                $stmt->bind_param("ss", $user->username, $user->email);
                $stmt->execute();
                $result = $stmt->get_result();
                $createdUser = $result->fetch_assoc();
                $stmt->close();
                
                // Préparer les données pour l'email
                $userData = [
                    'user_id' => $createdUser['user_id'] ?? null,
                    'username' => $createdUser['username'] ?? $user->username,
                    'email' => $createdUser['email'] ?? $user->email,
                    'type_user' => $createdUser['type_user'] ?? $user->type_user,
                    'nom' => $createdUser['nom'] ?? $user->nom,
                    'prenom' => $createdUser['prenom'] ?? $user->prenom,
                    'date_naissance' => $createdUser['date_naissance'] ?? $user->date_naissance,
                    'nom_entreprise' => $createdUser['nom_entreprise'] ?? $user->nom_entreprise,
                    'lieu' => $createdUser['lieu'] ?? $user->lieu,
                    'domaine' => $createdUser['domaine'] ?? $user->domaine
                ];
                
                // Envoyer une notification par email à l'administrateur
                require_once __DIR__ . '/../config/EmailNotification.php';
                try {
                    notifyUserRegistration($userData);
                } catch (Exception $e) {
                    // Ne pas faire échouer l'inscription si l'email échoue
                    error_log("Erreur envoi email notification inscription: " . $e->getMessage());
                }
                
                echo json_encode(['success' => true, 'message' => 'Inscription réussie']);
            } else {
                throw new Exception('Erreur lors de l\'inscription');
            }
        } catch (Exception $e) {
            http_response_code(200); // Ensure we return 200 even on error for JSON
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        } catch (Error $e) {
            // Catch PHP 7+ errors
            http_response_code(200);
            echo json_encode(['success' => false, 'message' => 'Erreur PHP: ' . $e->getMessage()]);
            exit;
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
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            // Validate required fields
            if (empty($username) || empty($password)) {
                throw new Exception('Le nom d\'utilisateur et le mot de passe sont requis');
            }

            // Create user model
            $user = new User($this->db);
            $user->username = $username;
            $user->password = $password;

            // Attempt login
            if ($user->login()) {
                $_SESSION['user_id'] = $user->user_id;
                $_SESSION['username'] = $user->username;
                $_SESSION['user_type'] = $user->type_user;
                $_SESSION['email'] = $user->email;

                // Add additional info to session
                if ($user->type_user == 'porteur' || $user->type_user == 'donateur') {
                    $_SESSION['nom'] = $user->nom ?? '';
                    $_SESSION['prenom'] = $user->prenom ?? '';
                    $_SESSION['date_naissance'] = $user->date_naissance ?? '';
                } 
                
                if ($user->type_user == 'entreprise') {
                    $_SESSION['nom_entreprise'] = $user->nom_entreprise ?? '';
                    $_SESSION['lieu'] = $user->lieu ?? '';
                    $_SESSION['domaine'] = $user->domaine ?? '';
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Connexion réussie',
                    'user_type' => $user->type_user,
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
        header('Location: /Integration2/View/FrontOffice/login.php');
        exit;
    }
    
    public function showLogin() {
        require_once __DIR__ . '/../View/FrontOffice/site_web2/view/login.php';
    }
    
    public function showSignup() {
        require_once __DIR__ . '/../View/FrontOffice/site_web2/view/signup.php';
    }
}
?>
