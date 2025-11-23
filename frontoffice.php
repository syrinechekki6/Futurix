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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = $_POST['delete_id'];

    $stmtCat = $pdo->prepare("DELETE FROM categorie WHERE id1 = ?");
    $stmtCat->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM idee WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success'=>true]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    $titre = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $impact = $_POST['impact'] ?? '';
    $importance = $_POST['importance'] ?? '';
    $priorite = intval($_POST['priority'] ?? 0);

    $category = $_POST['category'] ?? '';
    $otherCategory = trim($_POST['other_category'] ?? '');
    
    if($category === 'Autre' && $otherCategory !== ''){
        $categoryName = $otherCategory;
        $categoryForIdea = 'Autre';
    } else {
        $categoryName = $category;
        $categoryForIdea = $category;
    }

    $fichier_joint = $_FILES['file']['name'] ?? null;
    if ($fichier_joint && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        if(!is_dir('uploads')) mkdir('uploads',0777,true);
        move_uploaded_file($_FILES['file']['tmp_name'], 'uploads/'.$fichier_joint);
    }

    $stmt = $pdo->prepare("
        INSERT INTO idee (titre, description, categorie, impact, importance, niveau_priorite, fichier_joint)
        VALUES (:titre, :description, :categorie, :impact, :importance, :niveau_priorite, :fichier_joint)
    ");
    $stmt->execute([
        ':titre' => $titre,
        ':description' => $description,
        ':categorie' => $categoryForIdea,
        ':impact' => $impact,
        ':importance' => $importance,
        ':niveau_priorite' => $priorite,
        ':fichier_joint' => $fichier_joint
    ]);
    $lastId = $pdo->lastInsertId();
    $stmtCat = $pdo->prepare("
        INSERT INTO categorie (id1, nom_cat, titre1)
        VALUES (:id1, :nom_cat, :titre1)
    ");
    $stmtCat->execute([
        ':id1' => $lastId,
        ':nom_cat' => $categoryName,
        ':titre1' => $titre
    ]);

    if(!isset($_SESSION['my_ideas'])) $_SESSION['my_ideas'] = [];
    $_SESSION['my_ideas'][] = $lastId;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>futurix3 Idées</title>
<style>
body {
  margin:0;
  min-height:100vh;
  font-family: Arial, sans-serif;
  background-image: url('bg.jpeg');
  background-size: cover;
  background-position: center;
  color: #fff;
  display:flex;
  justify-content:center;
  align-items:center;
}

.container {
  width:90%;
  max-width:900px;
  background: rgba(0,0,0,0.7);
  border-radius:20px;
  padding:30px;
  display:flex;
  flex-direction:column;
  align-items:center;
  box-shadow: 0 15px 40px rgba(0,0,0,0.6);
  border: 2px solid #00ff7f;
  box-sizing: border-box;
}

h1, h2 { 
  color: #00ff7f; 
  text-align:center; 
  text-shadow: 0 0 8px #00ff7f;
}

.actions {
  text-align:center; 
  margin-bottom:20px; 
  display:flex;
  justify-content:center;
  gap:10px;
}

button {
  padding:10px 20px;
  border:none;
  border-radius:8px;
  background:#00ff7f;
  color:#1a3d2f;
  font-weight:bold;
  cursor:pointer;
  transition:0.3s;
}
button:hover { opacity:0.8; }

table {
  width:100%;
  margin:20px 0;
  border-collapse: collapse;
  background: rgba(0,0,0,0.5);
  border-radius: 10px;
  overflow: hidden;
}
th, td {
  padding:10px;
  border-bottom: 1px solid rgba(0,255,127,0.3);
  text-align:left;
}
th { background: rgba(0,255,127,0.2); font-weight:bold; }
tr:hover { background: rgba(0,255,127,0.1); }

.action-btn { padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; margin:2px; }
.modif { background:#ffa500; color:#fff; }
.suppr { background:#ff4d4d; color:white; }

a { color:#00ff7f; text-decoration:underline; }

@media (max-width:768px){
  table, th, td{ font-size:14px; }
  button{ font-size:14px; padding:8px 16px; }
}
</style>
</head>
<body>

<div class="container">
  <h1>Gestion des idées futurix3</h1>

  <div class="actions">
    <button onclick="viewMine()">Mes idées</button>
    <button onclick="viewAll()">Toutes les idées</button>
    <button onclick="goToForm()">Retour au formulaire</button>
  </div>

  <div id="ideasTable">
<?php
$view = $_GET['view'] ?? '';

if ($view === 'mine' && !empty($_SESSION['my_ideas'])) {
    $placeholders = implode(',', array_fill(0, count($_SESSION['my_ideas']), '?'));
    $stmt = $pdo->prepare("
        SELECT idee.*, categorie.nom_cat, categorie.titre1
        FROM idee 
        LEFT JOIN categorie ON idee.id = categorie.id1
        WHERE idee.id IN ($placeholders)
        ORDER BY idee.id DESC
    ");
    $stmt->execute($_SESSION['my_ideas']);
    $idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h2>Mes idées</h2>";
} else if ($view === 'all') {
    $stmt = $pdo->query("
        SELECT idee.*, categorie.nom_cat, categorie.titre1
        FROM idee 
        LEFT JOIN categorie ON idee.id = categorie.id1
        ORDER BY idee.id DESC
    ");
    $idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h2>Toutes les idées</h2>";
} else {
    $idees = [];
}
if (!empty($idees)) {
    echo "<table>
            <tr>
                <th>ID</th>
                <th>Titre</th>
                <th>Catégorie</th>
                <th>Impact</th>
                <th>Priorité</th>
                <th>Fichier</th>
                <th>Actions</th>
            </tr>";
    foreach ($idees as $idee) {
        echo "<tr id='idee-{$idee['id']}' style='vertical-align:middle'>
                <td>{$idee['id']}</td>
                <td>{$idee['titre']}</td>
                <td>" . (($idee['categorie'] === 'Autre') ? $idee['nom_cat'] : $idee['categorie']) . "</td>
                <td>{$idee['impact']}</td>
                <td>{$idee['niveau_priorite']}</td>";

        echo $idee['fichier_joint']
            ? "<td><a href='uploads/{$idee['fichier_joint']}'>Voir fichier</a></td>"
            : "<td>-</td>";

        echo "<td>";
        if($view === 'all') {
            echo "<a href='details_idee.php?id={$idee['id']}'>Voir détails</a> | ";
        }
        echo "<button class='action-btn modif' onclick='editIdea({$idee['id']})'>Modifier</button>
              <button class='action-btn suppr' onclick='deleteIdea({$idee['id']})'>Supprimer</button>
              </td></tr>";
              
    }
    echo "</table>";
}
?>
  </div>
</div>
<script>
function goToForm() { window.location.href = 'frontoffice_form.html'; }
function viewMine() { window.location.href = '?view=mine'; }
function viewAll() { window.location.href = '?view=all'; }
function editIdea(id) { window.location.href = 'edit_idee.php?id=' + id; }
function deleteIdea(id) {
  if(confirm("Voulez-vous vraiment supprimer cette idée ?")) {
    fetch('', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'delete_id=' + id
    })
    .then(response => response.json())
    .then(data => { if(data.success) {
        const row = document.getElementById('idee-' + id); if(row) row.remove();
    }}); 
  }
}
</script>
</body>
</html>
