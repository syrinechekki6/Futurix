<?php
$pageTitle = "Détails du message";
$pageDesc = "Lire et répondre au message de l'utilisateur.";

// Inclure header
include __DIR__ . '/../FrontOffice/header.php';

// Récupérer le message si l’ID est passé en GET
$message = null;
if(isset($_GET['id_message'])) {
    require_once __DIR__ . '/../../Controller/MessageController.php';
    $controller = new MessageController();
    $message = $controller->getMessageById(intval($_GET['id_message']));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails du message (Admin)</title>

    <!-- CSS Futurix -->
    <link rel="stylesheet" href="/event_manager/public/assets/css/style.css">

    <style>
        .page-title {
            text-align: center;
            margin-top: 130px;
            margin-bottom: 25px;
            font-size: 2.3rem;
            font-weight: bold;
            text-shadow: 0 0 10px black;
        }

        .message-details-container {
            width: 85%;
            max-width: 900px;
            background: rgba(0,0,0,0.6);
            padding: 25px;
            margin: auto;
            border-radius: 12px;
            box-shadow: 0 0 25px rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            color: white;
            margin-bottom: 80px;
        }

        .message-details-container h2 {
            font-size: 1.8rem;
            margin-bottom: 15px;
        }

        .message-details-container p {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }

        .message-details-container hr {
            margin: 25px 0;
            border-color: rgba(255,255,255,0.4);
        }

        textarea {
            width: 100%;
            padding: 12px;
            border-radius: 6px;
            border: none;
            outline: none;
            margin-bottom: 15px;
        }

        textarea:focus {
            box-shadow: 0 0 10px rgba(15,95,55,0.9);
        }

        .btn-send {
            padding: 12px 18px;
            background-color: rgba(15, 95, 55, 0.9);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            color: white;
            font-size: 1rem;
            transition: 0.3s;
            width: 180px;
        }

        .btn-send:hover {
            background-color: #1a3d2f;
        }

        .success-msg {
            margin-top: 15px;
            color: #70ff8d;
            font-size: 1.1rem;
        }

        .error-msg {
            margin-top: 15px;
            color: #ff7070;
            font-size: 1.1rem;
        }
    </style>
</head>

<body>

    <!-- HEADER Futurix -->
    <header class="header">
        <div class="logo">Futurix</div>
        <nav>
            <ul>
                <li><a href="/event_manager/public/admin.php">Dashboard Admin</a></li>
                <li><a href="/event_manager/public/admin.php?page=adminInbox">Messages reçus</a></li>
                
                <li><a href="/event_manager/public/admin.php?page=adminNotifications">Notifications</a></li>
            </ul>
        </nav>
    </header>

    <h1 class="page-title">📩 Lire & Répondre au message</h1>

    <div class="message-details-container">

    <?php if(isset($message) && $message): ?>


            <h2>Sujet : <?= htmlspecialchars($message['sujet']) ?></h2>

            <p><strong>De :</strong> <?= htmlspecialchars($message['sender_name']) ?></p>
            <p><strong>Date :</strong> <?= $message['date_envoye'] ?></p>

            <hr>

            <p><?= nl2br(htmlspecialchars($message['contenu'])) ?></p>

            <hr>

            <h3 style="margin-bottom: 10px;">✉️ Répondre :</h3>

            <form action="" method="POST">
                <textarea name="reponse" rows="5" placeholder="Écrire votre réponse..." required></textarea>
                <button type="submit" class="btn-send">Envoyer la réponse</button>
            </form>

            <?php
            // TRAITEMENT RÉPONSE ADMIN
            if($_SERVER['REQUEST_METHOD'] === 'POST') {

                session_start();
                require_once __DIR__ . '/../../Controller/MessageController.php';

                $controller = new MessageController();
                $id_sender = $_SESSION['user_id'] ?? 1;   // ADMIN (ID = 1 si tu veux)
                $id_receiver = $message['id_sender'];    // utilisateur qui a envoyé

                $sujet = "Réponse : " . $message['sujet'];
                $contenu = htmlspecialchars($_POST['reponse']);

                $controller->sendMessage($id_sender, $id_receiver, $sujet, $contenu);

                echo '<div class="success-msg">Réponse envoyée avec succès !</div>';
            }
            ?>

        <?php else: ?>

            <p class="error-msg">Message introuvable.</p>

        <?php endif; ?>

    </div>

</body>
</html>
