<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Envoyer un message</title>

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

        .send-message-container {
            width: 80%;
            max-width: 650px;
            margin: auto;
            background: rgba(0,0,0,0.6);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 0 25px rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            color: white;
            margin-bottom: 80px;
        }

        .send-message-container label {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .send-message-container input,
        .send-message-container textarea {
            width: 100%;
            padding: 12px;
            border-radius: 6px;
            border: none;
            outline: none;
            margin-bottom: 15px;
        }

        .send-message-container input:focus,
        .send-message-container textarea:focus {
            box-shadow: 0 0 10px rgba(15,95,55,0.9);
        }

        .btn-send {
            padding: 12px;
            background-color: rgba(15, 95, 55, 0.9);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            color: white;
            font-size: 1rem;
            transition: 0.3s;
        }

        .btn-send:hover {
            background-color: #1a3d2f;
        }

        .success-msg {
            text-align: center;
            margin-top: 15px;
            color: #7dffa0;
            font-size: 1.1rem;
        }

        .error-msg {
            text-align: center;
            margin-top: 15px;
            color: #ff8080;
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
                <li><a href="/event_manager/public/index.php">Accueil</a></li>
                <li><a href="/event_manager/public/index.php?page=inbox">Messages</a></li>
                <li><a href="/event_manager/public/index.php?page=notifications">Notifications</a></li>
                
            </ul>
        </nav>
    </header>

    <h1 class="page-title">✉️ Envoyer un message</h1>

    <div class="send-message-container">

        <form action="" method="POST">
            <label for="id_receiver">Destinataire (ID) :</label>
            <input type="number" name="id_receiver" id="id_receiver" required placeholder="ID du destinataire">

            <label for="sujet">Sujet :</label>
            <input type="text" name="sujet" id="sujet" required placeholder="Sujet du message">

            <label for="contenu">Message :</label>
            <textarea name="contenu" id="contenu" rows="5" required placeholder="Écrire votre message..."></textarea>

            <button type="submit" class="btn-send">Envoyer</button>
        </form>

        <?php
        // formulaire envoyé
        if($_SERVER['REQUEST_METHOD'] === 'POST') {

            session_start();
            require_once __DIR__ . '/../../Controller/MessageController.php';

            $controller = new MessageController();

            $id_sender = $_SESSION['user_id'] ?? 0;

            if($id_sender == 0) {
                echo '<div class="error-msg">Vous devez être connecté.</div>';
            } else {
                $id_receiver = intval($_POST['id_receiver']);
                $sujet = htmlspecialchars($_POST['sujet']);
                $contenu = htmlspecialchars($_POST['contenu']);

                $controller->sendMessage($id_sender, $id_receiver, $sujet, $contenu);

                echo '<div class="success-msg">Message envoyé avec succès !</div>';
            }
        }
        ?>

    </div>

</body>
</html>
