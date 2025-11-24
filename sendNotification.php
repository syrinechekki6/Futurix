<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Envoyer une notification</title>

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

        .send-notification-container {
            width: 85%;
            max-width: 600px;
            background: rgba(0,0,0,0.6);
            padding: 25px;
            margin: auto;
            border-radius: 12px;
            box-shadow: 0 0 25px rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            color: white;
            margin-bottom: 80px;
        }

        label {
            font-weight: bold;
            margin-bottom: 5px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border-radius: 6px;
            border: none;
            outline: none;
            margin-bottom: 15px;
            background: rgba(255,255,255,0.1);
            color: #fff;
        }

        input:focus, select:focus, textarea:focus {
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

    <h1 class="page-title">📩 Envoyer une notification</h1>

    <div class="send-notification-container">

        <form action="" method="POST">
            <label for="id_user">Utilisateur (ID) :</label>
            <input type="number" name="id_user" id="id_user" placeholder="ID de l'utilisateur" required>

            <label for="type">Type :</label>
            <select name="type" id="type" required>
                <option value="message">Message</option>
                <option value="alerte">Alerte</option>
                <option value="contact">Contact</option>
            </select>

            <label for="message">Message :</label>
            <textarea name="message" id="message" rows="5" placeholder="Écrire le message..." required></textarea>

            <button type="submit" class="btn-send">Envoyer</button>
        </form>

        <?php
        // Traitement du formulaire
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once __DIR__ . '/../../Controller/NotificationController.php';
            $controller = new NotificationController();

            $id_user = intval($_POST['id_user']);
            $type = htmlspecialchars($_POST['type']);
            $message = htmlspecialchars($_POST['message']);

            $controller->sendNotification($id_user, $type, $message);

            echo '<div class="success-msg">Notification envoyée avec succès !</div>';
        }
        ?>

    </div>

</body>
</html>
