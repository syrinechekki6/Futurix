<?php
require_once "C:/xampp/htdocs/projetweb/controller/sponsorcontroller.php";
require_once "C:/xampp/htdocs/projetweb/cnx.php";
$conn = config::getConnexion();

$sponsorC = new SponsorController();
$sponsor = $sponsorC-> listSponsor($conn);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des sponsors</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #0a0e27;
            color: #ffffff;
            overflow-x: hidden;
            padding: 20px;
            min-height: 100vh;
        }

        h1 {
            font-size: 36px;
            margin-bottom: 40px;
            text-align: center;
            background: linear-gradient(135deg, #ffffff 0%, #00ffcc 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(0, 255, 204, 0.3);
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #00ffcc, transparent);
            animation: scan 3s linear infinite;
        }

        @keyframes scan {
            0% {
                transform: translateX(-100%);
                opacity: 0;
            }
            50% {
                opacity: 1;
            }
            100% {
                transform: translateX(200%);
                opacity: 0;
            }
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        th {
            background: rgba(255, 255, 255, 0.05);
            font-weight: 600;
            color: #00ffcc;
        }

        tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #707070;
        }

        .empty-state .icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .event-period {
            color: #00ffcc;
            font-weight: 600;
            font-size: 13px;
        }

        .event-location {
            color: #a0a0a0;
            font-size: 13px;
        }

        .event-description {
            color: #a0a0a0;
            font-size: 13px;
            max-width: 200px;
        }

        .event-sponsor {
            color: #ff6b6b;
            font-weight: 600;
            font-size: 13px;
            background: rgba(255, 107, 107, 0.1);
            padding: 5px 10px;
            border-radius: 8px;
            display: inline-block;
        }

        .no-sponsor {
            color: #707070;
            font-style: italic;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .card {
                padding: 20px;
            }
            
            h1 {
                font-size: 28px;
            }
            
            table {
                font-size: 14px;
            }
            
            th, td {
                padding: 10px;
            }
            
            .btn {
                padding: 8px 16px;
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

<h1>Liste des sponsors</h1>

<div class="sponsor-container">

    <?php if (empty($sponsor)) { ?>
        <div class="no-sponsor">Aucun sponsor n’est inséré.</div>
    <?php } else { ?>

    <table>
        <tr>
            <th>nom</th>
            <th>email</th>
            <th>telephone</th>
            <th>societe</th>
            <th>contribution</th>
             <th>actions</th>
           
        </tr>

        <?php foreach ($sponsor as $sp) { ?>
        <tr>
            <td><?= htmlspecialchars($sp['nom']); ?></td>
            <td><?= htmlspecialchars($sp['email']); ?></td>
           <td><?= htmlspecialchars($sp['telephone']); ?></td>
<td><?= htmlspecialchars($sp['societe']); ?></td>
<td><?= htmlspecialchars($sp['contribution']); ?></td>

            <td><a href="inscription.php?id=<?= $sp['id']; ?>" class="btn">S'inscrire</a></td>
        </tr>
        <?php } ?>

    </table>

    <?php } ?>

</div>

</body>
</html>
