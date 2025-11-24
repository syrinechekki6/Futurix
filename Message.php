<?php
class Message {
    private $conn;
    private $table = "messages";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Récupérer tous les messages reçus par un utilisateur
    public function getReceivedMessages($userId) {
        $query = "SELECT m.*, u.nom AS sender_name 
                  FROM {$this->table} m
                  JOIN users u ON m.id_sender = u.id_user
                  WHERE m.id_receiver = :userId
                  ORDER BY m.date_envoye DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer un message par ID pour un utilisateur (sécurité)
    public function getMessageById($id, $userId) {
        $query = "SELECT m.*, u.nom AS sender_name 
                  FROM {$this->table} m
                  JOIN users u ON m.id_sender = u.id_user
                  WHERE m.id_message = :id AND (m.id_receiver = :userId OR m.id_sender = :userId)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Marquer un message comme lu
    public function markAsRead($id) {
        $query = "UPDATE {$this->table} SET lu = 1 WHERE id_message = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // Envoyer un message
    public function sendMessage($id_sender, $id_receiver, $sujet, $contenu) {
        $query = "INSERT INTO {$this->table} (id_sender, id_receiver, sujet, contenu) 
                  VALUES (:id_sender, :id_receiver, :sujet, :contenu)";
        $stm
