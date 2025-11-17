<?php
// === CONFIG BASE ===
$host = 'localhost';
$dbname = 'Futurix';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("Erreur connexion : " . $e->getMessage());
}

// === MISE À JOUR STATUT ===
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['statut'])){
    $stmt = $pdo->prepare("UPDATE idee SET statut = ? WHERE id = ?");
    $stmt->execute([$_POST['statut'], $_POST['id']]);
    header("Location: backoffice.php");
    exit;
}

// === RÉCUPÉRATION DES IDÉES ===
$stmt = $pdo->query("SELECT * FROM idee ORDER BY id DESC");
$idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Backoffice Futurix</title>
<style>
body { font-family: Arial; background:#071017; color:#e8fff4; margin:0; padding:20px;}
table { width:100%; border-collapse: collapse; margin-top:20px;}
th, td { border:1px solid rgba(255,255,255,0.1); padding:8px; text-align:left;}
th { background: rgba(0,255,160,0.1);}
button { padding:4px 8px; border:none; border-radius:4px; cursor:pointer; margin-right:4px;}
button:hover { opacity:0.8; }
a { color:#00ffa0; text-decoration:none;}
</style>
</head>
<body>

<h1>Backoffice Futurix</h1>

<table>
<thead>
<tr>
<th>ID</th><th>Titre</th><th>Description</th><th>Catégorie</th><th>Impact</th>
<th>Priorité</th><th>Fichier</th><th>Importance</th><th>Statut</th><th>Action</th>
</tr>
</thead>
<tbody>
<?php if($idees): ?>
    <?php foreach($idees as $idee): ?>
        <tr>
            <td><?= $idee['id'] ?></td>
            <td><?= htmlspecialchars($idee['titre']) ?></td>
            <td><?= htmlspecialchars($idee['description']) ?></td>
            <td><?= htmlspecialchars($idee['categorie'] ?? '-') ?></td>
            <td><?= htmlspecialchars($idee['impact'] ?? '-') ?></td>
            <td><?= htmlspecialchars($idee['niveau_priorite'] ?? '-') ?></td>
            <td><?= htmlspecialchars($idee['fichier_joint'] ?? '-') ?></td>
            <td><?= htmlspecialchars($idee['importance'] ?? '-') ?></td>
            <td><?= htmlspecialchars($idee['statut'] ?? '-') ?></td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?= $idee['id'] ?>">
                    <input type="hidden" name="statut" value="Approuvé">
                    <button type="submit">Approuver</button>
                </form>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?= $idee['id'] ?>">
                    <input type="hidden" name="statut" value="En attente">
                    <button type="submit">En attente</button>
                </form>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="id" value="<?= $idee['id'] ?>">
                    <input type="hidden" name="statut" value="Rejeté">
                    <button type="submit">Rejeter</button>
                </form>
                <a href="edit_idee.php?id=<?= $idee['id'] ?>">Modifier</a>
            </td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
<tr><td colspan="10" style="text-align:center;">Aucune idée trouvée</td></tr>
<?php endif; ?>
</tbody>
</table>

</body>
</html>
