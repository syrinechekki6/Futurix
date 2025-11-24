<?php
require_once __DIR__ . '/../Model/Message.php';
require_once __DIR__ . '/../config/config.php';

class MessageController {
    private $db;
    private $messageModel;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->messageModel = new Message($this->db);
    }

    // Afficher les messages reçus pour l'utilisateur connecté
    public function inbox($userId) {
        $messages = $this->messageModel->getReceivedMessages($userId);
        include __DIR__ . '/../View/FrontOffice/inbox.php';
    }

    // Afficher les détails d'un message
    public function messageDetails($messageId, $userId) {
        $message = $this->messageModel->getMessageById($messageId, $userId);
        if($message) {
            // Marquer comme lu
            if(!$message['lu']) {
                $this->messageModel->markAsRead($messageId);
            }
            include __DIR__ . '/../View/FrontOffice/messageDetails.php';
        } else {
            echo "Message introuvable ou accès interdit.";
        }
    }

    // Envoyer un message
    public function sendMessage($id_sender, $id_receiver, $sujet, $contenu) {
        $result = $this->messageModel->sendMessage($id_sender, $id_receiver, $sujet, $contenu);
        if($result) {
            header("Location: inbox.php"); // redirection vers inbox
            exit;
        } else {
            echo "Erreur lors de l'envoi du message.";
        }
    }
}
