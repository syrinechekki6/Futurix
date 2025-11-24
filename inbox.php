<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boîte de réception</title>

    <!-- CSS de ta template -->
    <link rel="stylesheet" href="/event_manager/public/assets/css/style.css">

    <style>
        .page-title {
            text-align: center;
            margin-top: 140px;
            margin-bottom: 25px;
            font-size: 2.3rem;
            font-weight: bold;
            text-shadow: 0 0 10px black;
        }

        .inbox-container {
            width: 85%;
            margin: auto;
            background: rgba(0,0,0,0.60);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 0 25px rgba(0,0,0,0.6);
            backdrop-filter: blur(3px);
            margin-bottom: 80px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: #fff;
        }

        table thead {
            background: rgba(15,95,55,0.8);
        }

        table thead th {
            padding: 15px;
            text-align: left;
            font-size: 1.1rem;
        }

        table tbody tr {
            background: rgba(255,255,255,0.08);
            transition: 0.3s;
        }

        table tbody tr:hover {
            background: rgba(255,255,255,0.15);
        }

        table tbody tr:nth-child(even) {
            background: rgba(255,255,255,0.12);
        }

        table td {
            padding: 12px;
        }

        .btn-view {
            padding: 8px 15px;
            background: rgba(15,95,55,0.9);
            border-radius: 6px;
            text-decoration: none;
            color: white;
            font-size: 0.9rem;
            transition: 0.3s;
        }

        .btn-view:hover {
            background: #1a3d2f;
        }

        .unread {
            font-weight: bold;
            color: #70ff8d;
        }

        .no-msg {
            text-align: center;
            padding: 30px;
            font-size: 1.2rem;
            opacity: 0.8;
        }
    </style>
</head>

<body>

    <!-- Header Futurix -->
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

    <h1 class="page-title">📨 Boîte de réception</h1>

    <div class="inbox-container">

        <?php if (empty($messages)) : ?>
            <div class="no-msg">Aucun message pour le moment.</div>
        <?php else : ?>

        <table>
            <thead>
                <tr>
                    <th>Expéditeur</th>
                    <th>Sujet</th>
                    <th>Date</th>
                    
                </tr>
            </thead>

            <tbody>
                <?php foreach ($messages as $msg): ?>
                <tr>
                    <td class="<?= $msg['lu'] == 0 ? 'unread' : '' ?>">
                        <?= htmlspecialchars($msg['nom_expediteur']); ?>
                    </td>

                    <td><?= htmlspecialchars($msg['sujet']); ?></td>
                    <td><?= $msg['date_envoye']; ?></td>

                    <td>
                        <a class="btn-view" href="/event_manager/public/index.php?page=messageDetails&id=<?= $msg['id_message'] ?>">
                            Ouvrir
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php endif; ?>
    </div>

</body>
</html>
