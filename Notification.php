<?php
class Notification {
    private $conn;
    private $table = "notifications";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Récupérer toutes les notifications d'un utilisateur, triées par date
    public function getUserNotifications($userId) {
        $query = "SELECT * FROM {$this->table} 
                  WHERE id_user = :userId 
                  ORDER BY date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Marquer une notification comme lue
    public function markAsRead($id) {
        $query = "UPDATE {$this->table} SET lu = 1 WHERE id_notification = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindP
