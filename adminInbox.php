
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages reçus (Admin)</title>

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

        .admin-inbox-container {
            width: 90%;
            max-width: 1000px;
            background: rgba(0,0,0,0.6);
            padding: 25px;
            margin: auto;
            border-radius: 12px;
            box-shadow: 0 0 25px rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            color: white;
            margin-bottom: 80px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: white;
        }

        thead tr {
            background: rgba(15,95,55,0.9);
        }

        thead th {
            padding: 12px;
            text-align: left;
            font-size: 1.1rem;
        }

        tbody tr {
            background: rgba(255,255,255,0.08);
        }

        tbody tr:nth-child(even) {
            background: rgba(255,255,255,0.12);
        }

        td {
            padding: 12px;
            font-size: 1rem;
        }

        .action-link {
            color: #70ff8d;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .action-link:hover {
            color: #1a3d2f;
        }

        .no-msg {
            text-align: center;
            padding: 25px;
            font-size: 1.2rem;
            opacity: 0.85;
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

    <h1 class="page-title">📩 Boîte de réception (Admin)</h1>

    <div class="admin-inbox-container">

        <?php if(!empty($messages)): ?>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Utilisateur</th>
                        <th>Sujet</th>
                        <th>Message</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach($messages as $msg): ?>
                        <tr>
                            <td><?= $msg['id_message'] ?></td>
                            <td><?= htmlspecialchars($msg['sender_name']) ?></td>
                            <td><?= htmlspecialchars($msg['sujet']) ?></td>
                            <td><?= htmlspecialchars($msg['contenu']) ?></td>
                            <td><?= $msg['date_envoye'] ?></td>
                            <td>
                                <a class="action-link" 
                                   href="/event_manager/public/admin.php?page=adminMessageDetails&id=<?= $msg['id_message'] ?>">
                                   Lire / Répondre
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        <?php else: ?>

            <p class="no-msg">Aucun message pour le moment.</p>

        <?php endif; ?>

    </div>

</body>
</html>
