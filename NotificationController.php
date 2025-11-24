<?php
require_once __DIR__ . '/../Model/Notification.php';
require_once __DIR__ . '/../config/config.php';

class NotificationController {
    private $db;
    private $notificationModel;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->notificationModel = new Notification($this->db);
    }

    // Afficher toutes les notifications pour un utilisateur
    public function listNotifications($userId) {
        $notifications = $this->notificationModel->getUserNotifications($userId);
        include __DIR__ . '/../View/FrontOffice/notifications.php';
    }

    // Marquer une notification comme lue
    public function markAsRead($notificationId) {
        $result = $this->notificationModel->markAsRead($notificationId);
        if($result) {
            header("Location: notifications.php");
            exit;
        } else {
            echo "Impossible de marquer la notification comme lue.";
        }
    }

    // Admin : envoyer une notification à un utilisateur
    public function sendNotification($id_user, $type, $message) {
        $result = $this->notificationModel->sendNotification($id_user, $type, $message);
        if($result) {
            header("Location: adminNotifications.php");
            exit;
        } else {
            echo "Erreur lors de l'envoi de la notification.";
        }
    }
}
