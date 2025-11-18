<?php
class User {
    private $conn;
    private $table;
    
    public $id;
    public $username;
    public $password;
    public $nom;
    public $prenom;
    public $date_naissance;
    public $email;
    public $nom_entreprise;
    public $lieu;
    public $domaine;

    public function __construct($db, $userType) {
        $this->conn = $db;
        
        // Set table based on user type
        switch($userType) {
            case 'porteur':
                $this->table = 'porteur';
                break;
            case 'donateur':
                $this->table = 'donateur';
                break;
            case 'entreprise':
                $this->table = 'entreprise';
                break;
            case 'admin':
                $this->table = 'admin';
                break;
            default:
                throw new Exception('Type d\'utilisateur invalide');
        }
    }

    public function usernameExists() {
        $query = "SELECT id FROM " . $this->table . " WHERE username = ? LIMIT 1";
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

    // Create new user
    public function create() {
        $hashedPassword = password_hash($this->password, PASSWORD_DEFAULT);
        switch($this->table) {
            case 'admin':
                $query = "INSERT INTO " . $this->table . " (username, psw) VALUES (?, ?)";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("ss", $this->username, $hashedPassword);
                break;
                
            case 'porteur':
                $query = "INSERT INTO " . $this->table . " (username, nom, prenom, date_naissance, psw) 
                          VALUES (?, ?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("sssss", $this->username, $this->nom, $this->prenom, 
                                  $this->date_naissance, $hashedPassword);
                break;
                
            case 'donateur':
                $query = "INSERT INTO " . $this->table . " (username, nom, prenom, date_naissance, email, psw) 
                          VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("ssssss", $this->username, $this->nom, $this->prenom, 
                                  $this->date_naissance, $this->email, $hashedPassword);
                break;
                
            case 'entreprise':
                $query = "INSERT INTO " . $this->table . " (username, nom_entreprise, lieu, domaine, psw) 
                          VALUES (?, ?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                $stmt->bind_param("sssss", $this->username, $this->nom_entreprise, 
                                  $this->lieu, $this->domaine, $hashedPassword);
                break;
        }
        
        if ($stmt->execute()) {
            $stmt->close();
            return true;
        }
        
        $stmt->close();
        return false;
    }

    // Login user
    public function login() {
        $query = "SELECT * FROM " . $this->table . " WHERE username = ? LIMIT 1";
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

        // Determine which column stores the hashed password
        $passwordHash = $row['psw'] ?? ($row['password'] ?? null);
        if ($passwordHash === null) {
            throw new Exception("Colonne mot de passe introuvable pour le type {$this->table}");
        }

        // Verify password
        if (password_verify($this->password, $passwordHash)) {
            // Set user properties
            $this->id = $row['id'] ?? ($row[$this->table . '_id'] ?? ($row['id_' . $this->table] ?? null));
            $this->username = $row['username'] ?? $this->username;
            
            if (isset($row['nom'])) $this->nom = $row['nom'];
            if (isset($row['prenom'])) $this->prenom = $row['prenom'];
            if (isset($row['date_naissance'])) $this->date_naissance = $row['date_naissance'];
            if (isset($row['email'])) $this->email = $row['email'];
            if (isset($row['nom_entreprise'])) $this->nom_entreprise = $row['nom_entreprise'];
            if (isset($row['lieu'])) $this->lieu = $row['lieu'];
            if (isset($row['domaine'])) $this->domaine = $row['domaine'];
            
            return true;
        }
        
        return false;
    }

    public function getAll() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY id";
        $result = $this->conn->query($query);
        
        if (!$result) {
            throw new Exception('Erreur lors de la récupération des utilisateurs');
        }
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            unset($row['psw']); // Don't send password
            $users[] = $row;
        }
        
        return $users;
    }

    // Update user
    public function update() {
        $updates = ["username = ?"];
        $types = "s";
        $params = [$this->username];
        
        switch($this->table) {
            case 'porteur':
            case 'donateur':
                $updates[] = "nom = ?";
                $updates[] = "prenom = ?";
                $updates[] = "date_naissance = ?";
                $types .= "sss";
                $params[] = $this->nom;
                $params[] = $this->prenom;
                $params[] = $this->date_naissance;
                
                if ($this->table === 'donateur') {
                    $updates[] = "email = ?";
                    $types .= "s";
                    $params[] = $this->email;
                }
                break;
                
            case 'entreprise':
                $updates[] = "nom_entreprise = ?";
                $updates[] = "lieu = ?";
                $updates[] = "domaine = ?";
                $types .= "sss";
                $params[] = $this->nom_entreprise;
                $params[] = $this->lieu;
                $params[] = $this->domaine;
                break;
        }
        
        // Add password if provided
        if (!empty($this->password)) {
            $updates[] = "psw = ?";
            $types .= "s";
            $params[] = password_hash($this->password, PASSWORD_DEFAULT);
        }
        
        // Add ID for WHERE clause
        $types .= "i";
        $params[] = $this->id;
        
        $query = "UPDATE " . $this->table . " SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Erreur de préparation de la requête');
        }
        
        $stmt->bind_param($types, ...$params);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }

    // Delete user
    public function delete() {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Erreur de préparation de la requête');
        }
        
        $stmt->bind_param("i", $this->id);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }
}
?>
