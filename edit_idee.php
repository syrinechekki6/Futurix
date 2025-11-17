<?php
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

// Vérifier l'id
if(!isset($_GET['id'])){
    die("ID manquant.");
}

$id = intval($_GET['id']);

// Récupérer l'idée
$stmt = $pdo->prepare("SELECT * FROM idee WHERE id = ?");
$stmt->execute([$id]);
$idee = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$idee){
    die("Idée non trouvée.");
}

// Traitement formulaire
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $titre = $_POST['titre'] ?? '';
    $description = $_POST['description'] ?? '';
    $categorie = $_POST['categorie'] ?? '';
    $impact = $_POST['impact'] ?? '';
    $importance = $_POST['importance'] ?? '';
    $priorite = intval($_POST['niveau_priorite'] ?? 0);
    $statut = $_POST['statut'] ?? $idee['statut'];

    $stmt = $pdo->prepare("UPDATE idee SET titre=?, description=?, categorie=?, impact=?, importance=?, niveau_priorite=?, statut=? WHERE id=?");
    $stmt->execute([$titre,$description,$categorie,$impact,$importance,$priorite,$statut,$id]);

    header("Location: backoffice.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Modifier idée</title>
<style>
body { font-family: Arial; background:#071017; color:#e8fff4; padding:20px;}
input, textarea, select { width:100%; margin-bottom:10px; padding:6px; border-radius:4px; border:1px solid #ccc;}
button { padding:6px 12px; border:none; border-radius:4px; cursor:pointer; background:#00ffa0; color:#000;}
button:hover { opacity:0.8; }
</style>
</head>
<body>

<h1>Modifier l'idée #<?= $idee['id'] ?></h1>

<form method="POST">
<label>Titre</label>
<input type="text" name="titre" value="<?= htmlspecialchars($idee['titre']) ?>" required>

<label>Description</label>
<textarea name="description" required><?= htmlspecialchars($idee['description']) ?></textarea>

<label>Catégorie</label>
<input type="text" name="categorie" value="<?= htmlspecialchars($idee['categorie']) ?>">

<label>Impact</label>
<input type="text" name="impact" value="<?= htmlspecialchars($idee['impact']) ?>">

<label>Importance</label>
<input type="text" name="importance" value="<?= htmlspecialchars($idee['importance']) ?>">

<label>Priorité</label>
<input type="number" name="niveau_priorite" value="<?= $idee['niveau_priorite'] ?>">

<label>Statut</label>
<select name="statut">
    <option value="En attente" <?= $idee['statut']=='En attente'?'selected':'' ?>>En attente</option>
    <option value="Approuvé" <?= $idee['statut']=='Approuvé'?'selected':'' ?>>Approuvé</option>
    <option value="Rejeté" <?= $idee['statut']=='Rejeté'?'selected':'' ?>>Rejeté</option>
</select>

<button type="submit">Enregistrer les modifications</button>
</form>

<p><a href="backoffice.php" style="color:#00ffa0;">Retour au backoffice</a></p>

</body>
</html>
