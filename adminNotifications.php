<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications Admin</title>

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

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.4);
        }

        th {
            font-weight: bold;
        }

        .status-lu {
            color: #70ff8d;
        }

        .status-nonlu {
            color: #ff7070;
        }

        /* Responsive */
        @media (max-width:768px) {
            .message-details-container {
                width: 95%;
                padding: 20px;
            }

            table, th, td {
                font-size: 0.9rem;
            }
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

    <h1 class="page-title">🔔 Notifications Admin</h1>

    <div class="message-details-container">

        <?php if(!empty($notifications)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Utilisateur</th>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Date</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($notifications as $notif): ?>
                        <tr>
                            <td><?= $notif['id_notification'] ?></td>
                            <td><?= htmlspecialchars($notif['id_user']) ?></td>
                            <td><?= htmlspecialchars($notif['type']) ?></td>
                            <td><?= htmlspecialchars($notif['message']) ?></td>
                            <td><?= $notif['date'] ?></td>
                            <td>
                                <?= $notif['lu'] 
                                    ? '<span class="status-lu">Lu</span>' 
                                    : '<span class="status-nonlu">Non lu</span>' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="status-nonlu">Aucune notification pour le moment.</p>
        <?php endif; ?>

    </div>

</body>
</html>
