<?php
session_start();

$host = 'localhost';
$dbname = 'futurix3';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("Erreur connexion : " . $e->getMessage());
}
if(!isset($_GET['id'])){
    die("ID manquant");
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
    $categorie = $_POST['category'] ?? '';
    $customCategory = $_POST['customCategory'] ?? '';
    $impact = $_POST['impact'] ?? '';
    $importance = $_POST['importance'] ?? '';
    $priorite = intval($_POST['priority'] ?? 0);
    $stmt = $pdo->prepare("
        UPDATE idee 
        SET titre = ?, description = ?, categorie = ?, impact = ?, importance = ?, niveau_priorite = ?
        WHERE id = ?
    ");
    $stmt->execute([$titre, $description, $categorie, $impact, $importance, $priorite, $id]);
    $categoryForTable = ($categorie === 'Autre' && !empty($customCategory)) ? $customCategory : $categorie;
    $stmtCat = $pdo->prepare("
        UPDATE categorie 
        SET nom_cat = ?, titre1 = ?
        WHERE id1 = ?
    ");
    $stmtCat->execute([$categoryForTable, $titre, $id]);
    if(!isset($_SESSION['my_ideas'])) $_SESSION['my_ideas'] = [];
    if(!in_array($id, $_SESSION['my_ideas'])) $_SESSION['my_ideas'][] = $id;
    header("Location: frontoffice.php?view=mine");
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Modifier idée</title>
<style>
body {
  margin:0;
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  font-family: Arial, sans-serif;
  background-image: url('bg.jpeg'); 
  background-size: cover;
  background-position: center;
  color: #fff;
}
.container {
  width:90%;
  max-width:600px;
  border-radius:20px;
  background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0));
  border:1px solid rgba(255,255,255,0.03);
  box-shadow:0 20px 50px rgba(0,0,0,0.5);
  padding:30px;
  display:flex;
  flex-direction:column;
  align-items:center;
}
form {
  width:100%;
  display:flex;
  flex-direction:column;
  gap:12px;
  background: rgba(0,0,0,0.3);
  padding:16px;
  border-radius:10px;
  box-shadow:0 0 15px rgba(0,255,160,0.2);
}
input, textarea, select {
  width:100%;
  padding:8px;
  border-radius:6px;
  border:none;
  background:rgba(0,255,160,0.1);
  color:#ffffff;
}
#customCategoryDiv { display:none; margin-top:8px; }
button {
  padding:14px 24px;
  border:none;
  border-radius:10px;
  background:#00ffa0;
  color:#04121a;
  font-weight:bold;
  font-size:16px;
  cursor:pointer;
}
</style>
</head>
<body>
<div class="container">
  <h1 style="color:#ffffff; text-align:center;">Modifier l'idée #<?= $idee['id'] ?></h1>

  <form id="ideeForm" method="POST">
    <label for="title" style="color:#ffffff;">Titre :</label>
    <input type="text" id="title" name="titre" value="<?= htmlspecialchars($idee['titre']) ?>" required>

    <label for="description" style="color:#ffffff;">Description :</label>
    <textarea id="description" name="description" rows="5" required><?= htmlspecialchars($idee['description']) ?></textarea>

    <label for="category" style="color:#ffffff;">Catégorie :</label>
    <select id="category" name="category" required>
      <option value="">--Sélectionnez--</option>
      <option value="Technologie" <?= $idee['categorie']=='Technologie'?'selected':'' ?>>Technologie</option>
      <option value="Environnement" <?= $idee['categorie']=='Environnement'?'selected':'' ?>>Environnement</option>
      <option value="Éducation" <?= $idee['categorie']=='Éducation'?'selected':'' ?>>Éducation</option>
      <option value="Santé" <?= $idee['categorie']=='Santé'?'selected':'' ?>>Santé</option>
      <option value="Humaine" <?= $idee['categorie']=='Humaine'?'selected':'' ?>>Humaine</option>
      <option value="Autre" <?= !in_array($idee['categorie'], ['Technologie','Environnement','Éducation','Santé','Humaine'])?'selected':'' ?>>Autre</option>
    </select>

    <div id="customCategoryDiv">
      <label for="customCategory" style="color:#ffffff;">Écrire votre catégorie :</label>
      <input type="text" id="customCategory" name="customCategory" value="<?= !in_array($idee['categorie'], ['Technologie','Environnement','Éducation','Santé','Humaine'])?htmlspecialchars($idee['categorie']):'' ?>">
    </div>
    <label for="impact" style="color:#ffffff;">Niveau d'impact :</label>
    <select id="impact" name="impact" required>
      <option value="">--Sélectionnez--</option>
      <option value="Faible" <?= $idee['impact']=='Faible'?'selected':'' ?>>Faible</option>
      <option value="Moyen" <?= $idee['impact']=='Moyen'?'selected':'' ?>>Moyen</option>
      <option value="Élevé" <?= $idee['impact']=='Élevé'?'selected':'' ?>>Élevé</option>
    </select>
    <label for="importance" style="color:#ffffff;">Pourquoi cette idée est importante :</label>
    <textarea id="importance" name="importance" rows="4" required><?= htmlspecialchars($idee['importance']) ?></textarea>
    <label for="priority" style="color:#ffffff;">Niveau de priorité :</label>
    <input type="range" id="priority" name="priority" min="0" max="100" value="<?= $idee['niveau_priorite'] ?>" step="25">

    <div style="text-align:center; margin-top:12px;">
      <button type="submit">Enregistrer les modifications</button>
    </div>
  </form>
</div>

<script>
const categorySelect = document.getElementById('category');
const customDiv = document.getElementById('customCategoryDiv');
const customInput = document.getElementById('customCategory');

if(categorySelect.value === 'Autre'){
  customDiv.style.display = 'block';
  customInput.required = true;
}

categorySelect.addEventListener('change', function(){
  if(this.value === 'Autre'){
    customDiv.style.display = 'block';
    customInput.required = true;
  } else {
    customDiv.style.display = 'none';
    customInput.required = false;
  }
});
</script>
</body>
</html>
