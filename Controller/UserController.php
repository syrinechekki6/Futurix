<?php
require_once __DIR__ . '/../config/Database.php';

class UserController {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        
        // Log connection status
        if (!$this->db) {
            error_log("UserController: Failed to get database connection");
        } elseif ($this->db->connect_error) {
            error_log("UserController: Database connection error: " . $this->db->connect_error);
        } else {
            error_log("UserController: Database connection successful");
        }
    }

    /**
     * Detect the column name for user type
     * @return string Column name ('type_user' or 'type')
     */
    private function detectTypeColumn() {
        try {
            // Try to get table structure
            $result = $this->db->query("DESCRIBE users");
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    if (in_array(strtolower($row['Field']), ['type_user', 'type'])) {
                        return $row['Field'];
                    }
                }
            }
            // Default to type_user
            return 'type_user';
        } catch (Exception $e) {
            error_log("Error detecting type column: " . $e->getMessage());
            return 'type_user';
        }
    }

    /**
     * Get all users grouped by type
     * @return array Array with 'porteurs', 'donateurs', 'entreprises'
     */
    public function getAllUsers() {
        $porteurs = [];
        $donateurs = [];
        $entreprises = [];

        try {
            // Check if connection is valid
            if (!$this->db) {
                error_log("UserController: No database connection");
                return [
                    'porteurs' => [],
                    'donateurs' => [],
                    'entreprises' => []
                ];
            }
            
            if ($this->db->connect_error) {
                error_log("UserController: Database connection error: " . $this->db->connect_error);
                return [
                    'porteurs' => [],
                    'donateurs' => [],
                    'entreprises' => []
                ];
            }

            // Get porteurs - JOIN with user_details table
            $query = "SELECT u.user_id, u.username, u.email, u.created_at,
                             ud.nom, ud.prenom, ud.date_naissance
                      FROM users u
                      LEFT JOIN user_details ud ON u.user_id = ud.user_id
                      WHERE u.type_user = 'porteur'
                      ORDER BY u.created_at DESC";
            
            error_log("UserController: Executing query for porteurs: " . $query);
            $result = $this->db->query($query);
            
            if ($result === false) {
                error_log("UserController: Query failed: " . $this->db->error);
            } else {
                error_log("UserController: Query succeeded, num_rows: " . $result->num_rows);
                while ($row = $result->fetch_assoc()) {
                    $porteurs[] = $row;
                }
                if ($result) {
                    $result->free();
                }
            }

            // Get donateurs - JOIN with user_details table
            $query = "SELECT u.user_id, u.username, u.email, u.created_at,
                             ud.nom, ud.prenom, ud.date_naissance
                      FROM users u
                      LEFT JOIN user_details ud ON u.user_id = ud.user_id
                      WHERE u.type_user = 'donateur'
                      ORDER BY u.created_at DESC";
            $result = $this->db->query($query);
            if ($result === false) {
                error_log("UserController: Query failed for donateurs: " . $this->db->error);
            } else {
                while ($row = $result->fetch_assoc()) {
                    $donateurs[] = $row;
                }
                if ($result) {
                    $result->free();
                }
            }

            // Get entreprises - JOIN with user_details table
            $query = "SELECT u.user_id, u.username, u.created_at,
                             ud.nom_entreprise, ud.lieu, ud.domaine
                      FROM users u
                      LEFT JOIN user_details ud ON u.user_id = ud.user_id
                      WHERE u.type_user = 'entreprise'
                      ORDER BY u.created_at DESC";
            $result = $this->db->query($query);
            if ($result === false) {
                error_log("UserController: Query failed for entreprises: " . $this->db->error);
            } else {
                while ($row = $result->fetch_assoc()) {
                    $entreprises[] = $row;
                }
                if ($result) {
                    $result->free();
                }
            }
            
            error_log("UserController: Final counts - Porteurs: " . count($porteurs) . ", Donateurs: " . count($donateurs) . ", Entreprises: " . count($entreprises));

        } catch (Exception $e) {
            error_log("Error getting users: " . $e->getMessage());
        }

        return [
            'porteurs' => $porteurs,
            'donateurs' => $donateurs,
            'entreprises' => $entreprises
        ];
    }

    /**
     * Update a user
     * Returns JSON response
     */
    public function update() {
        header('Content-Type: application/json; charset=utf-8');
        
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Méthode non autorisée');
            }

            $user_id = $_POST['user_id'] ?? null;
            $user_type = $_POST['user_type'] ?? '';
            $username = trim($_POST['username'] ?? '');

            if (empty($user_id) || empty($user_type) || empty($username)) {
                throw new Exception('Données manquantes');
            }

            // Récupérer les données de l'utilisateur AVANT la modification pour l'email
            $oldUserQuery = "SELECT u.user_id, u.username, u.email, u.type_user, 
                           ud.nom, ud.prenom, ud.date_naissance, ud.nom_entreprise, ud.lieu, ud.domaine
                           FROM users u
                           LEFT JOIN user_details ud ON u.user_id = ud.user_id
                           WHERE u.user_id = ?";
            $oldStmt = $this->db->prepare($oldUserQuery);
            $oldStmt->bind_param('i', $user_id);
            $oldStmt->execute();
            $oldResult = $oldStmt->get_result();
            $oldUserData = $oldResult->fetch_assoc();
            $oldStmt->close();

            // Préparer les mises à jour pour la table users
            $userUpdates = [];
            $userParams = [];
            $userTypes = '';
            
            // Toujours mettre à jour le username dans users
            $userUpdates[] = "username = ?";
            $userParams[] = $username;
            $userTypes .= 's';
            
            // Update password if provided
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $userUpdates[] = "psw = ?";
                $userParams[] = $password;
                $userTypes .= 's';
            }
            
            // Préparer les mises à jour pour la table user_details
            $detailsUpdates = [];
            $detailsParams = [];
            $detailsTypes = '';

            // Update fields based on user type
            if ($user_type === 'porteur' || $user_type === 'donateur') {
                // Les champs nom, prenom, date_naissance sont dans user_details
                if (isset($_POST['nom'])) {
                    $detailsUpdates[] = "nom = ?";
                    $detailsParams[] = trim($_POST['nom']);
                    $detailsTypes .= 's';
                }
                if (isset($_POST['prenom'])) {
                    $detailsUpdates[] = "prenom = ?";
                    $detailsParams[] = trim($_POST['prenom']);
                    $detailsTypes .= 's';
                }
                if (isset($_POST['date_naissance'])) {
                    $detailsUpdates[] = "date_naissance = ?";
                    $detailsParams[] = $_POST['date_naissance'];
                    $detailsTypes .= 's';
                }
                if ($user_type === 'donateur' && isset($_POST['email'])) {
                    $userUpdates[] = "email = ?";
                    $userParams[] = trim($_POST['email']);
                    $userTypes .= 's';
                }
            } elseif ($user_type === 'entreprise') {
                // Les champs nom_entreprise, lieu, domaine sont dans user_details
                if (isset($_POST['nom_entreprise'])) {
                    $detailsUpdates[] = "nom_entreprise = ?";
                    $detailsParams[] = trim($_POST['nom_entreprise']);
                    $detailsTypes .= 's';
                }
                if (isset($_POST['lieu'])) {
                    $detailsUpdates[] = "lieu = ?";
                    $detailsParams[] = trim($_POST['lieu']);
                    $detailsTypes .= 's';
                }
                if (isset($_POST['domaine'])) {
                    $detailsUpdates[] = "domaine = ?";
                    $detailsParams[] = trim($_POST['domaine']);
                    $detailsTypes .= 's';
                }
            }

            // Vérifier s'il y a des mises à jour à faire
            if (empty($userUpdates) && empty($detailsUpdates)) {
                throw new Exception('Aucune donnée à mettre à jour');
            }

            // Mettre à jour la table users
            $userQuery = "UPDATE users SET " . implode(', ', $userUpdates) . " WHERE user_id = ?";
            $userParams[] = $user_id;
            $userTypes .= 'i';
            
            $userStmt = $this->db->prepare($userQuery);
            if (!$userStmt) {
                throw new Exception('Erreur de préparation de la requête users: ' . $this->db->error);
            }
            $userStmt->bind_param($userTypes, ...$userParams);
            
            if (!$userStmt->execute()) {
                $userStmt->close();
                throw new Exception('Erreur lors de la mise à jour de users: ' . $userStmt->error);
            }
            $userStmt->close();

            // Mettre à jour la table user_details si nécessaire
            if (!empty($detailsUpdates)) {
                // Vérifier si un enregistrement existe dans user_details
                $checkStmt = $this->db->prepare("SELECT user_id FROM user_details WHERE user_id = ?");
                $checkStmt->bind_param('i', $user_id);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkStmt->close();
                
                if ($checkResult->num_rows > 0) {
                    // UPDATE existing record
                    $detailsQuery = "UPDATE user_details SET " . implode(', ', $detailsUpdates) . " WHERE user_id = ?";
                    $detailsParams[] = $user_id;
                    $detailsTypes .= 'i';
                    
                    $detailsStmt = $this->db->prepare($detailsQuery);
                    if (!$detailsStmt) {
                        throw new Exception('Erreur de préparation de la requête user_details: ' . $this->db->error);
                    }
                    $detailsStmt->bind_param($detailsTypes, ...$detailsParams);
                    
                    if (!$detailsStmt->execute()) {
                        $detailsStmt->close();
                        throw new Exception('Erreur lors de la mise à jour de user_details: ' . $detailsStmt->error);
                    }
                    $detailsStmt->close();
                } else {
                    // INSERT new record - récupérer toutes les valeurs depuis oldUserData ou POST
                    $nom = isset($_POST['nom']) ? trim($_POST['nom']) : ($oldUserData['nom'] ?? null);
                    $prenom = isset($_POST['prenom']) ? trim($_POST['prenom']) : ($oldUserData['prenom'] ?? null);
                    $date_naissance = isset($_POST['date_naissance']) ? $_POST['date_naissance'] : ($oldUserData['date_naissance'] ?? null);
                    $nom_entreprise = isset($_POST['nom_entreprise']) ? trim($_POST['nom_entreprise']) : ($oldUserData['nom_entreprise'] ?? null);
                    $lieu = isset($_POST['lieu']) ? trim($_POST['lieu']) : ($oldUserData['lieu'] ?? null);
                    $domaine = isset($_POST['domaine']) ? trim($_POST['domaine']) : ($oldUserData['domaine'] ?? null);
                    
                    $insertQuery = "INSERT INTO user_details (user_id, nom, prenom, date_naissance, nom_entreprise, lieu, domaine) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $insertStmt = $this->db->prepare($insertQuery);
                    if (!$insertStmt) {
                        throw new Exception('Erreur de préparation de la requête INSERT user_details: ' . $this->db->error);
                    }
                    $insertStmt->bind_param('issssss', $user_id, $nom, $prenom, $date_naissance, $nom_entreprise, $lieu, $domaine);
                    
                    if (!$insertStmt->execute()) {
                        $insertStmt->close();
                        throw new Exception('Erreur lors de l\'insertion dans user_details: ' . $insertStmt->error);
                    }
                    $insertStmt->close();
                }
            }
            
            // Si tout s'est bien passé, récupérer les données mises à jour et envoyer l'email
            if (true) {
                // Récupérer les données de l'utilisateur APRÈS la modification pour l'email
                $newUserQuery = "SELECT u.user_id, u.username, u.email, u.type_user, 
                               ud.nom, ud.prenom, ud.date_naissance, ud.nom_entreprise, ud.lieu, ud.domaine
                               FROM users u
                               LEFT JOIN user_details ud ON u.user_id = ud.user_id
                               WHERE u.user_id = ?";
                $newStmt = $this->db->prepare($newUserQuery);
                $newStmt->bind_param('i', $user_id);
                $newStmt->execute();
                $newResult = $newStmt->get_result();
                $newUserData = $newResult->fetch_assoc();
                $newStmt->close();
                
                // Ajouter l'info si le mot de passe a été modifié
                $newUserData['password_changed'] = !empty($_POST['password']);
                
                // Log pour déboguer
                error_log("=== NOTIFICATION EMAIL MODIFICATION ===");
                error_log("Old User Data: " . print_r($oldUserData, true));
                error_log("New User Data: " . print_r($newUserData, true));
                
                // Envoyer une notification par email à l'administrateur
                require_once __DIR__ . '/../config/EmailNotification.php';
                try {
                    $emailSent = notifyUserUpdate($oldUserData, $newUserData);
                    if ($emailSent) {
                        error_log("✓ Email de notification envoyé avec succès pour la modification de l'utilisateur ID: $user_id");
                    } else {
                        error_log("✗ Échec de l'envoi de l'email de notification pour la modification de l'utilisateur ID: $user_id");
                    }
                } catch (Exception $e) {
                    // Ne pas faire échouer la mise à jour si l'email échoue
                    error_log("Erreur envoi email notification modification: " . $e->getMessage());
                    error_log("Stack trace: " . $e->getTraceAsString());
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Utilisateur mis à jour avec succès'
                ]);
            } else {
                throw new Exception('Erreur lors de la mise à jour: ' . $stmt->error);
            }

            $stmt->close();

        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Delete a user
     * Returns JSON response
     */
    public function delete() {
        header('Content-Type: application/json; charset=utf-8');
        
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Méthode non autorisée');
            }

            $user_id = $_POST['user_id'] ?? null;
            $user_type = $_POST['user_type'] ?? '';

            if (empty($user_id)) {
                throw new Exception('ID utilisateur manquant');
            }

            // Récupérer les données de l'utilisateur AVANT la suppression pour l'email
            $userQuery = "SELECT u.user_id, u.username, u.email, u.type_user, 
                         ud.nom, ud.prenom, ud.date_naissance, ud.nom_entreprise, ud.lieu, ud.domaine
                         FROM users u
                         LEFT JOIN user_details ud ON u.user_id = ud.user_id
                         WHERE u.user_id = ?";
            $userStmt = $this->db->prepare($userQuery);
            $userStmt->bind_param('i', $user_id);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $userData = $userResult->fetch_assoc();
            $userStmt->close();

            // Delete user
            $query = "DELETE FROM users WHERE user_id = ?";
            $stmt = $this->db->prepare($query);
            
            if (!$stmt) {
                throw new Exception('Erreur de préparation de la requête: ' . $this->db->error);
            }

            $stmt->bind_param('i', $user_id);
            
            if ($stmt->execute()) {
                // Envoyer une notification par email à l'administrateur
                require_once __DIR__ . '/../config/EmailNotification.php';
                try {
                    notifyUserDeletion($userData);
                } catch (Exception $e) {
                    // Ne pas faire échouer la suppression si l'email échoue
                    error_log("Erreur envoi email notification suppression: " . $e->getMessage());
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Utilisateur supprimé avec succès'
                ]);
            } else {
                throw new Exception('Erreur lors de la suppression: ' . $stmt->error);
            }

            $stmt->close();

        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
?>
