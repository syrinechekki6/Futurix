<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications</title>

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

        .notifications-container {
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
            background: rgba(255,255,255,0.13);
        }

        td {
            padding: 12px;
            font-size: 1rem;
        }

        .notif-read {
            color: #70ff8d;
            font-weight: bold;
        }

        .notif-unread {
            color: #ff7070;
            font-weight: bold;
        }

        .no-notif {
            text-align: center;
            padding: 25px;
            opacity: 0.85;
            font-size: 1.2rem;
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

    <h1 class="page-title">🔔 Vos notifications</h1>

    <div class="notifications-container">

        <?php if(!empty($notifications)): ?>

            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Date</th>
                        <th>Statut</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach($notifications as $notif): ?>
                        <tr>
                            <td><?= htmlspecialchars($notif['type']) ?></td>
                            <td><?= htmlspecialchars($notif['message']) ?></td>
                            <td><?= $notif['date'] ?></td>
                            <td>
                                <?=
                                    $notif['lu']
                                    ? '<span class="notif-read">Lu</span>'
                                    : '<span class="notif-unread">Non lu</span>'
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        <?php else: ?>

            <p class="no-notif">Aucune notification pour le moment.</p>

        <?php endif; ?>

    </div>

</body>
</html>
