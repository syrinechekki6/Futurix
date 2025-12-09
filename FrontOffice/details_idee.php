<?php
session_start();

$host = 'localhost';
$dbname = 'futurix4';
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
/* ==== Header ==== */
.header {
  display:flex;
  justify-content: space-between;
  align-items:center;
  padding: 20px 50px;
  background: linear-gradient(90deg, rgba(13,31,24,0.8), rgba(15,95,55,0.8));
  color:#fff;
  z-index: 100;
}
.header .logo { font-size: 1.8rem; font-weight:bold; }
.header nav ul { display:flex; list-style:none; }
.header nav ul li { margin-left:30px; }
.header nav ul li a { color:#fff; text-decoration:none; }
.header nav ul li a:hover { color: rgba(15,95,55,0.8); }

body {
    margin:0;
    font-family: Arial, sans-serif;
    background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('bg.jpeg');
    background-size: cover;
    background-position: center;
    color:#fff;
    min-height:100vh;
}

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
/* Container détails */
.container {
    width:90%;
    max-width:700px;
    background: rgba(0,0,0,0.8);
    border-radius:20px;
    padding:30px;
    box-shadow:0 15px 40px rgba(0,0,0,0.6);
    border: 2px solid #00ff7f;
    text-align:center;
    margin: 40px auto;
    transition: transform 0.3s ease;
}

.container:hover {
    transform: translateY(-5px);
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
    transition: all 0.3s ease;
}

table:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,255,127,0.2);
    border: 1px solid rgba(0,255,127,0.3);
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

tr:hover { 
    background: rgba(0,255,127,0.1); 
    transform: translateX(5px);
    transition: all 0.3s ease;
}

button {
    margin-top:20px;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    background:#00ff7f;
    color:#000;
    cursor:pointer;
    font-weight:bold;
    transition: all 0.3s ease;
}

button:hover { 
    opacity:0.8; 
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,255,127,0.4);
}

a { 
    color:#00ff7f; 
    text-decoration:underline;
    transition: all 0.3s ease;
}

a:hover {
    color:#00e673;
    transform: translateY(-1px);
}

@media (max-width:768px){
  .header { flex-direction:column; padding:15px 20px; }
  .header nav ul { flex-direction:column; gap:10px; margin-top:10px; }
}

</style>
<link rel="stylesheet" href="music-player.css">
</head>
<body>

<!-- Loader -->
<div id="loader">
  <div class="loader-ring">
    <span class="loader-logo">F</span>
  </div>
  <div class="loader-text">Chargement</div>
</div>

<!-- Header -->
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

<script>
// Loader hide
window.addEventListener('load', function(){
    const loader = document.getElementById('loader');
    setTimeout(()=>{ loader.style.opacity='0'; setTimeout(()=>loader.style.display='none',300); }, 1000);
});
</script>
</body>
</html>