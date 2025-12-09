<?php
class User {
    private $conn;
    
    public $user_id;
    public $username;
    public $password;
    public $email;
    public $type_user;
    public $nom;
    public $prenom;
    public $date_naissance;
    public $nom_entreprise;
    public $lieu;
    public $domaine;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function usernameExists() {
        $query = "SELECT user_id FROM users WHERE username = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Erreur de préparation de la requête');
        }
        
        $stmt->bind_param("s", $this->username);
        $stmt->execute();
        $stmt->store_result();
        
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        
        return $exists;
    }

    public function emailExists() {
        $query = "SELECT user_id FROM users WHERE email = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Erreur de préparation de la requête');
        }
        
        $stmt->bind_param("s", $this->email);
        $stmt->execute();
        $stmt->store_result();
        
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        
        return $exists;
    }

    // Create new user
    public function create() {
        try {
            $this->conn->begin_transaction();
            
            $hashedPassword = password_hash($this->password, PASSWORD_DEFAULT);
            
            // Insert into users table
            $query = "INSERT INTO users (username, psw, email, type_user) VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            
            if (!$stmt) {
                throw new Exception('Erreur de préparation de la requête users');
            }
            
            $stmt->bind_param("ssss", $this->username, $hashedPassword, $this->email, $this->type_user);
            
            if (!$stmt->execute()) {
                throw new Exception('Erreur lors de l\'insertion dans users: ' . $stmt->error);
            }
            
            $user_id = $stmt->insert_id;
            $stmt->close();
            
            // Only insert into user_details if there's additional information
            // (Admin users don't need entries in user_details)
            if ($this->nom !== null || $this->prenom !== null || $this->date_naissance !== null || 
                $this->nom_entreprise !== null || $this->lieu !== null || $this->domaine !== null) {
                
                $query = "INSERT INTO user_details (user_id, nom, prenom, date_naissance, nom_entreprise, lieu, domaine) 
                          VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                
                if (!$stmt) {
                    throw new Exception('Erreur de préparation de la requête user_details');
                }
                
                $stmt->bind_param("issssss", 
                    $user_id,
                    $this->nom,
                    $this->prenom,
                    $this->date_naissance,
                    $this->nom_entreprise,
                    $this->lieu,
                    $this->domaine
                );
                
                if (!$stmt->execute()) {
                    throw new Exception('Erreur lors de l\'insertion dans user_details: ' . $stmt->error);
                }
                
                $stmt->close();
            }
            
            $this->conn->commit();
            
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // Login user
    public function login() {
        $query = "SELECT u.*, ud.nom, ud.prenom, ud.date_naissance, ud.nom_entreprise, ud.lieu, ud.domaine 
                  FROM users u 
                  LEFT JOIN user_details ud ON u.user_id = ud.user_id 
                  WHERE u.username = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Erreur de préparation de la requête');
        }
        
        $stmt->bind_param("s", $this->username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            return false;
        }
        
        $row = $result->fetch_assoc();
        $stmt->close();

        // Verify password
        if (password_verify($this->password, $row['psw'])) {
            // Set user properties
            $this->user_id = $row['user_id'];
            $this->username = $row['username'];
            $this->email = $row['email'];
            $this->type_user = $row['type_user'];
            $this->nom = $row['nom'];
            $this->prenom = $row['prenom'];
            $this->date_naissance = $row['date_naissance'];
            $this->nom_entreprise = $row['nom_entreprise'];
            $this->lieu = $row['lieu'];
            $this->domaine = $row['domaine'];
            
            return true;
        }
        
        return false;
    }

    public function getAll() {
        $query = "SELECT u.user_id as id, u.user_id, u.username, u.email, u.type_user, u.created_at,
                  ud.nom, ud.prenom, ud.date_naissance, ud.nom_entreprise, ud.lieu, ud.domaine 
                  FROM users u 
                  LEFT JOIN user_details ud ON u.user_id = ud.user_id 
                  WHERE u.type_user = ? 
                  ORDER BY u.user_id";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Erreur de préparation de la requête');
        }
        
        $stmt->bind_param("s", $this->type_user);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            unset($row['psw']); // Don't send password
            $users[] = $row;
        }
        
        $stmt->close();
        return $users;
    }

    // Update user
    public function update() {
        try {
            $this->conn->begin_transaction();
            
            // Build users table update query
            $updates = ["username = ?"];
            $types = "s";
            $params = [$this->username];
            
            if (!empty($this->email)) {
                $updates[] = "email = ?";
                $types .= "s";
                $params[] = $this->email;
            }
            
            // Add password if provided
            if (!empty($this->password)) {
                $updates[] = "psw = ?";
                $types .= "s";
                $params[] = password_hash($this->password, PASSWORD_DEFAULT);
            }
            
            // Add user_id for WHERE clause
            $types .= "i";
            $params[] = $this->user_id;
            
            // Update users table
            $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE user_id = ?";
            $stmt = $this->conn->prepare($query);
            
            if (!$stmt) {
                throw new Exception('Erreur de préparation de la requête users');
            }
            
            $stmt->bind_param($types, ...$params);
            
            if (!$stmt->execute()) {
                throw new Exception('Erreur lors de la mise à jour de users');
            }
            $stmt->close();
            
            // Update user_details table
            $query = "UPDATE user_details SET nom = ?, prenom = ?, date_naissance = ?, 
                      nom_entreprise = ?, lieu = ?, domaine = ? WHERE user_id = ?";
            $stmt = $this->conn->prepare($query);
            
            if (!$stmt) {
                throw new Exception('Erreur de préparation de la requête user_details');
            }
            
            $stmt->bind_param("ssssssi", 
                $this->nom,
                $this->prenom,
                $this->date_naissance,
                $this->nom_entreprise,
                $this->lieu,
                $this->domaine,
                $this->user_id
            );
            
            if (!$stmt->execute()) {
                throw new Exception('Erreur lors de la mise à jour de user_details');
            }
            
            $stmt->close();
            $this->conn->commit();
            
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // Delete user
    public function delete() {
        // Due to CASCADE, deleting from users will also delete from user_details
        $query = "DELETE FROM users WHERE user_id = ?";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Erreur de préparation de la requête');
        }
        
        $stmt->bind_param("i", $this->user_id);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }
}
?>