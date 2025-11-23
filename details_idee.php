<?php
session_start();

$host = 'localhost';
$dbname = 'futurix3';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur connexion : " . $e->getMessage());
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID de l'idée manquant.");
}

$id = (int)$_GET['id'];

$stmt = $pdo->prepare("
    SELECT i.*, c.nom_cat 
    FROM idee i
    LEFT JOIN categorie c ON i.id = c.id1
    WHERE i.id = ?
");
$stmt->execute([$id]);
$idee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$idee) {
    die("Idée non trouvée.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Détails de l'idée</title>
<style>
body {
    margin:0;
    font-family: Arial, sans-serif;
    background-image: url('bg.jpeg');
    background-size: cover;
    background-position: center;
    color:#fff;
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
    padding:20px;
}

.container {
    width:90%;
    max-width:700px;
    background: rgba(0,0,0,0.8);
    border-radius:20px;
    padding:30px;
    box-shadow:0 15px 40px rgba(0,0,0,0.6);
    border: 2px solid #00ff7f;
    text-align:center;
}

h1 { 
    color:#00ff7f; 
    margin-bottom:20px; 
    text-shadow: 0 0 8px #00ff7f; 
}

table {
    width:100%;
    border-collapse: collapse;
    margin-top:20px;
}

th, td {
    padding:10px;
    border-bottom: 1px solid rgba(0,255,127,0.3);
    text-align:left;
}

th {
    background: rgba(0,255,127,0.2);
    font-weight:bold;
}

tr:hover { background: rgba(0,255,127,0.1); }

button {
    margin-top:20px;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    background:#00ff7f;
    color:#000;
    cursor:pointer;
    font-weight:bold;
}

button:hover { opacity:0.8; }

a { color:#00ff7f; text-decoration:underline; }
</style>
</head>
<body>

<div class="container">
    <h1>Détails de l'idée</h1>

    <table>
        <tr>
            <th>ID</th>
            <td><?= htmlspecialchars($idee['id']) ?></td>
        </tr>
        <tr>
            <th>Titre</th>
            <td><?= htmlspecialchars($idee['titre']) ?></td>
        </tr>
        <tr>
            <th>Catégorie</th>
            <td><?= ($idee['categorie'] === 'Autre') ? htmlspecialchars($idee['nom_cat']) : htmlspecialchars($idee['categorie']) ?></td>
        </tr>
        <tr>
            <th>Impact</th>
            <td><?= htmlspecialchars($idee['impact']) ?></td>
        </tr>
        <tr>
            <th>Priorité</th>
            <td><?= htmlspecialchars($idee['niveau_priorite']) ?></td>
        </tr>
        <tr>
            <th>Importance</th>
            <td><?= htmlspecialchars($idee['importance']) ?></td>
        </tr>
        <tr>
            <th>Description</th>
            <td><?= nl2br(htmlspecialchars($idee['description'] ?? 'Aucune description')) ?></td>
        </tr>
        <?php if(!empty($idee['fichier_joint'])): ?>
        <tr>
            <th>Fichier joint</th>
            <td><a href="uploads/<?= htmlspecialchars($idee['fichier_joint']) ?>" target="_blank">Voir fichier</a></td>
        </tr>
        <?php endif; ?>
    </table>

    <button onclick="window.history.back()">Retour</button>
</div>
</body>
</html>
