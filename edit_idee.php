<?php
$host = 'localhost';
$dbname = 'futurix4';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("Erreur connexion : " . $e->getMessage());
}
if(!isset($_GET['id'])){
    die("ID manquant.");
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT * FROM idee WHERE id = ?");
$stmt->execute([$id]);
$idee = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$idee){
    die("Idée non trouvée.");
}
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
body {
    font-family: Arial;
    background:#071017;
    color:#e8fff4;
    margin:0;
    padding:0;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}
.container {
    width: 400px;
    padding: 20px;
    border-radius: 10px;
    background: #0e1b26;
    box-shadow: 0 0 12px rgba(0,255,160,0.4);
}
h1 {
    text-align:center;
    margin-bottom: 20px;
}
input, textarea, select {
    width:100%;
    margin-bottom:10px;
    padding:8px;
    border-radius:4px;
    border:1px solid #ccc;
    background:#10242f;
    color:#e8fff4;
}
input::placeholder, textarea::placeholder {
    color:#95abab;
}
button {
    padding:8px 14px;
    width:100%;
    border:none;
    border-radius:4px;
    cursor:pointer;
    background:#00ffa0;
    color:#000;
    font-weight:bold;
}
button:hover { opacity:0.8; }

a {
    color:#00ffa0;
    text-decoration:none;
    display:block;
    margin-top:15px;
    text-align:center;
}
</style>
</head>
<body>

<div class="container">
<h1>Modifier l'idée #<?= $idee['id'] ?></h1>

<form method="POST">
<label>Titre</label>
<input type="text" name="titre" value="<?= htmlspecialchars($idee['titre']) ?>" required>

<label>Description</label>
<textarea name="description" required><?= htmlspecialchars($idee['description']) ?></textarea>

<label>Catégorie</label>
<select name="categorie">
    <option value="Technologie" <?= $idee['categorie']=='Technologie'?'selected':'' ?>>Technologie</option>
    <option value="Environnement" <?= $idee['categorie']=='Environnement'?'selected':'' ?>>Environnement</option>
    <option value="Éducation" <?= $idee['categorie']=='Éducation'?'selected':'' ?>>Éducation</option>
    <option value="Santé" <?= $idee['categorie']=='Santé'?'selected':'' ?>>Santé</option>
    <option value="Humaine" <?= $idee['categorie']=='Humaine'?'selected':'' ?>>Humaine</option>
</select>

<label>Impact</label>
<select name="impact">
    <option value="Moyen" <?= $idee['impact']=='Moyen'?'selected':'' ?>>Moyen</option>
    <option value="Faible" <?= $idee['impact']=='Faible'?'selected':'' ?>>Faible</option>
    <option value="Élevé" <?= $idee['impact']=='Élevé'?'selected':'' ?>>Élevé</option>
</select>

<label>Importance</label>
<input type="textarea" name="importance" value="<?= htmlspecialchars($idee['importance']) ?>">

<label>Priorité</label>
<input type="range" id="priority" name="niveau_priorite" min="0" max="100" value="<?= $idee['niveau_priorite'] ?>" step="25" style="width:100%; accent-color:#00ffa0;">

<label>Statut</label>
<select name="statut">
    <option value="En attente" <?= $idee['statut']=='En attente'?'selected':'' ?>>En attente</option>
    <option value="Approuvé" <?= $idee['statut']=='Approuvé'?'selected':'' ?>>Approuvé</option>
    <option value="Rejeté" <?= $idee['statut']=='Rejeté'?'selected':'' ?>>Rejeté</option>
</select>

<button type="submit">Enregistrer les modifications</button>
</form>

<a href="backoffice.php">Retour au backoffice</a>
</div>

</body>
</html>
