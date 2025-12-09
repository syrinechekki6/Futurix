<?php
session_start();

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
    die("ID manquant");
}

$id = intval($_GET['id']);
// Récupérer l'idée avec la catégorie personnalisée si elle existe
$stmt = $pdo->prepare("
    SELECT i.*, c.nom_cat 
    FROM idee i 
    LEFT JOIN categorie c ON i.id = c.id1 
    WHERE i.id = ?
");
$stmt->execute([$id]);
$idee = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$idee){
    die("Idée non trouvée.");
}

// Déterminer la valeur de la catégorie personnalisée
$customCategoryValue = '';
if($idee['categorie'] === 'Autre' && !empty($idee['nom_cat'])){
    $customCategoryValue = $idee['nom_cat'];
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // Vérifier que c'est bien une modification (avec ID)
    $postId = isset($_POST['id']) ? intval($_POST['id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
    
    if($postId === 0 || $postId !== $id){
        die("Erreur: ID invalide pour la modification");
    }
    
    $titre = $_POST['titre'] ?? '';
    $description = $_POST['description'] ?? '';
    $categorie = $_POST['category'] ?? '';
    $customCategory = trim($_POST['customCategory'] ?? '');
    $impact = $_POST['impact'] ?? '';
    $importance = $_POST['importance'] ?? '';
    $priorite = intval($_POST['priority'] ?? 0);

    // Déterminer la catégorie à utiliser
    if($categorie === 'Autre' && !empty($customCategory)){
        $categoryForIdea = 'Autre';
        $categoryName = $customCategory;
    } else {
        $categoryForIdea = $categorie;
        $categoryName = $categorie;
    }

    // Mise à jour de la table idee
    $stmt = $pdo->prepare("
        UPDATE idee 
        SET titre = ?, description = ?, categorie = ?, impact = ?, importance = ?, niveau_priorite = ?
        WHERE id = ?
    ");
    $stmt->execute([$titre, $description, $categoryForIdea, $impact, $importance, $priorite, $id]);

    // Mise à jour de la table categorie SEULEMENT si c'est "Autre"
    if($categorie === 'Autre' && !empty($customCategory)){
        // Vérifier si l'entrée existe déjà
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM categorie WHERE id1 = ?");
        $stmtCheck->execute([$id]);
        $exists = $stmtCheck->fetchColumn() > 0;
        
        if($exists){
            // Mise à jour
            $stmtCat = $pdo->prepare("
                UPDATE categorie 
                SET nom_cat = ?, titre1 = ?
                WHERE id1 = ?
            ");
            $stmtCat->execute([$categoryName, $titre, $id]);
        } else {
            // Insertion si n'existe pas
            $stmtCat = $pdo->prepare("
                INSERT INTO categorie (id1, nom_cat, titre1)
                VALUES (?, ?, ?)
            ");
            $stmtCat->execute([$id, $categoryName, $titre]);
        }
    } else {
        // Si on change d'une catégorie "Autre" vers une catégorie normale, supprimer de la table categorie
        $stmtDelete = $pdo->prepare("DELETE FROM categorie WHERE id1 = ?");
        $stmtDelete->execute([$id]);
    }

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
  font-family: Arial, sans-serif;
  background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('bg.jpeg');
  background-size: cover;
  background-position: center;
  color: #fff;
}

/* AJOUT: Header */
.header {
  display:flex;
  justify-content: space-between;
  align-items:center;
  padding: 20px 50px;
  background: linear-gradient(90deg, rgba(13,31,24,0.8), rgba(15,95,55,0.8));
  color:#fff;
  z-index: 100;
  box-sizing: border-box;
  width: 100%;
}
.header .logo { font-size: 1.8rem; font-weight:bold; }
.header nav ul { display:flex; list-style:none; margin:0; padding:0; }
.header nav ul li { margin-left:30px; }
.header nav ul li a { color:#fff; text-decoration:none; }
.header nav ul li a:hover { color: rgba(15,95,55,0.8); }

:root {
    --green: #00ff7f;
    --green-light: #2fffa5;
    --green-dark: #00cc66;
    --green-darker: #138f5d;
    --green-glow: rgba(0, 255, 127, 0.4);
    --green-shadow: rgba(0, 255, 127, 0.2);
}

/* Loader */
#loader {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, #0a0f0d 0%, #1a2520 100%);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 9999;
  flex-direction: column;
  transition: opacity 0.5s;
}

.loader-ring {
  position: relative;
  width: 120px;
  height: 120px;
}

.loader-ring::before,
.loader-ring::after {
  content: '';
  position: absolute;
  border-radius: 50%;
}

.loader-ring::before {
  top: 0; left: 0; right: 0; bottom: 0;
  border: 3px solid transparent;
  border-top-color: var(--green);
  animation: spin 1.2s linear infinite;
}

.loader-ring::after {
  top: 15px; left: 15px; right: 15px; bottom: 15px;
  border: 3px solid transparent;
  border-top-color: var(--green-darker);
  animation: spin 1.8s linear infinite reverse;
}

.loader-logo {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  font-size: 1.8rem;
  font-weight: 800;
  color: var(--green);
  text-shadow: 0 0 30px rgba(0,255,127,0.6);
}

@keyframes spin { to { transform: rotate(360deg); } }

.loader-text {
  margin-top: 30px;
  font-size: 1rem;
  color: var(--green);
  font-weight: 500;
  letter-spacing: 3px;
  text-transform: uppercase;
  animation: pulse 1.5s ease-in-out infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 0.5; }
  50% { opacity: 1; }
}

.orbit {
  position: relative;
  width: 120px;
  height: 120px;
}
.center-circle {
  position: absolute;
  top:50%;
  left:50%;
  width:20px;
  height:20px;
  margin:-10px 0 0 -10px;
  background:#00ff7f;
  border-radius:50%;
  box-shadow:0 0 10px #00ff7f;
  z-index:2;
}
.orbit-circle {
  position: absolute;
  width:16px;
  height:16px;
  background:#00ff7f;
  border-radius:50%;
  box-shadow:0 0 8px #00ff7f;
  top:50%;
  left:50%;
  margin:-8px 0 0 -8px;
  transform-origin: 40px 0;
}
.orbit-circle:nth-child(2){ animation: orbit 1.2s linear infinite; }
.orbit-circle:nth-child(3){ animation: orbit 1.2s linear infinite 0.4s; }
.orbit-circle:nth-child(4){ animation: orbit 1.2s linear infinite 0.8s; }
@keyframes orbit {
  0% { transform: rotate(0deg) translateX(40px) rotate(0deg); }
  100% { transform: rotate(360deg) translateX(40px) rotate(-360deg); }
}
/* Form container */
.container {
  width:90%;
  max-width:600px;
  border-radius:20px;
  background: rgba(0,0,0,0.7);
  border:1px solid rgba(0,255,127,0.3);
  box-shadow:0 20px 50px rgba(0,0,0,0.5);
  padding:30px;
  display:flex;
  flex-direction:column;
  align-items:center;
  margin: 40px auto;
}

form {
  width:100%;
  display:flex;
  flex-direction:column;
  gap:12px;
  background: rgba(0,0,0,0.3);
  padding:16px;
  border-radius:10px;
  box-shadow:0 0 15px rgba(0,255,127,0.2);
}
input, textarea, select {
  width:100%;
  padding:8px;
  border-radius:6px;
  border:none;
  background:rgba(0,255,127,0.1);
  color:#ffffff;
}
#customCategoryDiv { display:none; margin-top:8px; }
button {
  padding:14px 24px;
  border:none;
  border-radius:10px;
  background:#00ff7f;
  color:#04121a;
  font-weight:bold;
  font-size:16px;
  cursor:pointer;
}
</style>
<link rel="stylesheet" href="music-player.css">
</head>
<body>

<!-- Charger le script de musique IMMÉDIATEMENT pour qu'il fonctionne pendant le loading -->
<script src="music-player.js"></script>

<!-- Loader -->
<div id="loader">
  <div class="loader-ring">
    <span class="loader-logo">F</span>
  </div>
  <div class="loader-text">Chargement</div>
</div>

<!-- AJOUT: Header -->
<div class="header">
  <div class="logo">Futurix</div>
  <nav>
    <ul>
      <li><a href="index.html">Accueil</a></li>
      <li><a href="about.html">À propos</a></li>
      <li><a href="projects.html">Projets</a></li>
      <li><a href="contact.html">Contact</a></li>
      <li><a href="login.php">Connecter</a></li>
    </ul>
  </nav>
</div>

<div class="container">
  <h1 style="color:#00ff7f; text-align:center;">Modifier l'idée #<?= $idee['id'] ?></h1>

  <form id="ideeForm" method="POST" action="edit_idee.php?id=<?= $id ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <label for="title">Titre :</label>
    <input type="text" id="title" name="titre" value="<?= htmlspecialchars($idee['titre'] ?? '') ?>" required>

    <label for="description">Description :</label>
    <textarea id="description" name="description" rows="5" required><?= htmlspecialchars($idee['description'] ?? '') ?></textarea>

    <label for="category">Catégorie :</label>
    <select id="category" name="category" required>
      <option value="">--Sélectionnez--</option>
      <?php
      $categories = ['Technologie','Environnement','Éducation','Santé','Humaine','Autre'];
      $currentCategorie = $idee['categorie'] ?? '';
      foreach($categories as $cat){
          $selected = '';
          if($cat === 'Autre'){
            $selected = !in_array($currentCategorie, ['Technologie','Environnement','Éducation','Santé','Humaine']) ? 'selected' : '';
          } else {
            $selected = $currentCategorie === $cat ? 'selected' : '';
          }
          echo "<option value='$cat' $selected>$cat</option>";
      }
      ?>
    </select>

    <div id="customCategoryDiv">
      <label for="customCategory">Écrire votre catégorie :</label>
      <input type="text" id="customCategory" name="customCategory" value="<?= htmlspecialchars($customCategoryValue) ?>">
    </div>

    <label for="impact">Niveau d'impact :</label>
    <select id="impact" name="impact" required>
      <option value="">--Sélectionnez--</option>
      <?php
      $impacts = ['Faible','Moyen','Élevé'];
      $currentImpact = $idee['impact'] ?? '';
      foreach($impacts as $imp){
        $sel = $currentImpact === $imp ? 'selected' : '';
        echo "<option value='$imp' $sel>$imp</option>";
      }
      ?>
    </select>

    <label for="importance">Pourquoi cette idée est importante :</label>
    <textarea id="importance" name="importance" rows="4" required><?= htmlspecialchars($idee['importance'] ?? '') ?></textarea>

    <label for="priority">Niveau de priorité :</label>
    <input type="range" id="priority" name="priority" min="0" max="100" value="<?= $idee['niveau_priorite'] ?? 50 ?>" step="25">

    <div style="text-align:center; margin-top:12px;">
      <button type="submit">Enregistrer les modifications</button>
    </div>
  </form>
</div>

<script>
// Loader hide
window.addEventListener('load', function(){
    const loader = document.getElementById('loader');
    setTimeout(()=>{ loader.style.opacity='0'; setTimeout(()=>loader.style.display='none',300); }, 1000);
});

// Custom category logic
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