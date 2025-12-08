<?php
include '../../controller/DonationD.php';
include '../../controller/EquipementE.php';
// Instancier le contrôleur
$donationD = new DonationD();

// Récupérer tous les équipements
$equipements = $donationD->listEquipements();

// Instancier le contrôleur
$EquipmentE = new EquipementE();  // ← important : correspond au nom de la classe

// Tri (par défaut croissant par quantité)
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';
$column = 'quantite'; // colonne à trier
$equipements = $EquipmentE->listEquipements($column, $order); // récupère tous les équipements triés


// Recherche
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $equipements = $EquipmentE->chercher($_POST['search']); // utiliser la méthode existante
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Futurix - Liste des équipements</title>
    <link rel="stylesheet" href="../assets/style.css?v=3">
</head>

<body class="frontoffice">
    <div class="container">
        <!-- Navigation -->
        <header class="header">
            <a href="#" class="logo">Futurix</a>
            <nav>
                <ul>
                    <li><a href="#">Accueil</a></li>
                    <li><a href="listdonation.php">Donations</a></li>
                    <li><a href="listequipement.php">Equipements</a></li>
                    <li><a href="#">À propos</a></li>
                    <li><a href="#">Projets</a></li>
                    <li><a href="#">Contact</a></li>
                </ul>
            </nav>
        </header>

        <!-- Hero Section -->
        <section class="hero">
            <div class="overlay-box">
                <h1>Liste des Équipements</h1>
                <p>Consultez tous les équipements disponibles pour nos projets.</p>
            </div>
        </section>

        



        <main class="front-main">
  <div class="front-wrapper" style="background:#d4f7dc; padding:40px; border-radius:25px;">

    <!-- Barre de recherche + tri -->
    <div class="controls" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:20px; margin-bottom:35px;">
      <form method="POST" class="search-bar" style="flex:1; display:flex; gap:12px; max-width:500px;">
        <input type="text" name="search" placeholder="Rechercher par matériel..." 
               value="<?= isset($_POST['search']) ? htmlspecialchars($_POST['search']) : '' ?>" 
               style="flex:1; padding:12px 15px; border-radius:12px; border:2px solid #a3e4c7; outline:none; background:#ffffff; color:#2c3e50; font-size:1rem; transition:0.3s;">
        <button type="submit" 
                style="padding:12px 22px; border:none; background:#27ae60; color:white; border-radius:12px; font-weight:bold; cursor:pointer; font-size:1rem; transition:0.3s;">
          Rechercher
        </button>
      </form>

      <div class="sort" style="font-size:0.95rem; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
        <strong style="color:#2c3e50;">Trier par quantité :</strong>
        <a href="?order=ASC" style="margin:0 5px; color:#27ae60; text-decoration:underline; font-weight:600;">Croissant</a>
        <a href="?order=DESC" style="margin:0 5px; color:#27ae60; text-decoration:underline; font-weight:600;">Décroissant</a>
      </div>
    </div>

    <!-- Cards grid -->
    <?php if (!empty($equipements)): ?>
      <div class="donations-grid" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:25px;">
        <?php foreach ($equipements as $e): ?>
          <div class="donation-card" style="background:#fff; border-radius:18px; padding:25px 20px; box-shadow:0 6px 20px rgba(0,0,0,0.08); transition:0.3s; display:flex; flex-direction:column; justify-content:flex-start;">
            
            <h3 style="margin:0 0 15px 0; font-size:1.4rem; color:#34495e; font-weight:600; display:flex; align-items:center;">
              <span style="margin-right:8px;">📦</span>
              <?= htmlspecialchars($e['materiel']) ?>
            </h3>

            <div class="info" style="margin:6px 0; font-size:0.95rem; display:flex; align-items:center; gap:10px;">
              <strong>Quantité :</strong> 
              <span style="display:inline-block; padding:4px 12px; background:#27ae60; color:white; border-radius:20px; font-weight:600; font-size:0.85rem;">
                <?= htmlspecialchars($e['quantite']) ?>
              </span>
            </div>

            <?php if (!empty($e['description'])): ?>
              <div class="info" style="margin:6px 0; color:#555; font-size:0.9rem; line-height:1.4; font-style:italic; max-height:80px; overflow-y:auto;">
                <strong>Description :</strong> <?= htmlspecialchars($e['description']) ?>
              </div>
            <?php endif; ?>

          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="no-results" style="text-align:center; padding:60px 20px; color:#777; font-size:1.2rem;">
        Aucun équipement trouvé.
      </div>
    <?php endif; ?>
  </div>
</main>

<style>
  .donation-card:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: 0 12px 28px rgba(0,0,0,0.15);
  }
  .search-bar input:focus {
    border-color: #27ae60;
    box-shadow: 0 0 6px rgba(39,174,96,0.3);
  }
  .search-bar button:hover {
    background: #1e8449;
  }
  .info::-webkit-scrollbar {
    width: 5px;
  }
  .info::-webkit-scrollbar-thumb {
    background-color: rgba(0,0,0,0.2);
    border-radius: 10px;
  }
</style>










    </div>
</body>
</html>
