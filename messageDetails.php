<?php
session_start(); // si tu as besoin de la session

$message = null; // initialisation par défaut

// Vérifier si un ID est passé en GET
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
    <title>Détails du message</title>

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
            max-width: 800px;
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
            margin-bottom: 15px;
            font-size: 1.8rem;
        }

        .message-details-container p {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }

        .message-details-container hr {
            margin: 20px 0;
            border-color: rgba(255,255,255,0.4);
        }

        .btn-retour {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 18px;
            background: rgba(15,95,55,0.9);
            border-radius: 6px;
            color: white;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-retour:hover {
            background: #1a3d2f;
        }
    </style>
</head>

<body>

    <!-- HEADER Futurix -->
    <header class="header">
        <div class="logo">Futurix</div>
        <nav>
            <ul>
                <li><a href="/event_manager/public/index.php">Accueil</a></li>
                <li><a href="/event_manager/public/index.php?page=inbox">Messages</a></li>
                <li><a href="/event_manager/public/index.php?page=notifications">Notifications</a></li>
                
            </ul>
        </nav>
    </header>

    <h1 class="page-title">📩 Détails du message</h1>

    <div class="message-details-container">

    <?php if($message): ?>


            <h2>Sujet : <?= htmlspecialchars($message['sujet']) ?></h2>

            <p><strong>De :</strong> <?= htmlspecialchars($message['sender_name']) ?></p>

            <p><strong>Date :</strong> <?= $message['date_envoye'] ?></p>

            <hr>

            <p><?= nl2br(htmlspecialchars($message['contenu'])) ?></p>

        <?php else: ?>

            <p>⚠ Message introuvable ou accès non autorisé.</p>

        <?php endif; ?>

        <a href="/event_manager/public/index.php?page=inbox" class="btn-retour">⬅ Retour</a>

    </div>

</body>
</html>
