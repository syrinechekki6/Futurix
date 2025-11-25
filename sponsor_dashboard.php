<?php
require_once "C:/xampp/htdocs/projetweb/model/sponsor.php";
require_once "C:/xampp/htdocs/projetweb/controller/sponsorcontroller.php";
require_once "C:/xampp/htdocs/projetweb/cnx.php"; 

$conn = config::getConnexion();   

$action = $_GET['action'] ?? null;
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$message = null;
$alertClass = "success";

// --- CRUD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nom'         => trim($_POST['nom'] ?? ''),
        'email'       => trim($_POST['email'] ?? ''),
        'telephone'   => trim($_POST['telephone'] ?? ''),
        'societe'     => trim($_POST['societe'] ?? ''),
        'contribution'=> (float)($_POST['contribution'] ?? 0),
    ];

    if ($action === 'create') {
        $res = SponsorController::addSponsor($conn,$data);
        $message = $res['msg']; 
        $alertClass = $res['ok'] ? "success" : "error";
        if($res['ok']) { 
            header("Location: sponsor_dashboard.php?msg=".urlencode($message)); 
            exit; 
        }
    }

    if ($action === 'edit' && $id) {
        $res = SponsorController::editSponsor($conn,$id,$data);
        $message = $res['msg']; 
        $alertClass = $res['ok'] ? "success" : "error";
        if($res['ok']) { 
            header("Location: sponsor_dashboard.php?msg=".urlencode($message)); 
            exit; 
        }
    }
}

if ($action === 'delete' && $id) {
    $res = SponsorController::removeSponsor($conn,$id);
    $message = $res['msg']; 
    $alertClass = $res['ok'] ? "success" : "error";
    header("Location: sponsor_dashboard.php?msg=".urlencode($message)); 
    exit;
}

$sponsors = SponsorController::listSponsor($conn);
$editSponsor = ($action === 'edit' && $id) ? SponsorController::showSponsor($conn,$id) : null;

// Vérifier si on a un sponsor valide pour l'édition
$isValidEdit = ($action === 'edit' && $id && $editSponsor && !empty($editSponsor['id']));

// Statistiques
$totalSponsors = count($sponsors);
$totalContribution = array_sum(array_column($sponsors, 'contribution'));
$avgContribution = $totalSponsors > 0 ? $totalContribution / $totalSponsors : 0;

// Top sponsor
$topSponsor = null;
if (!empty($sponsors)) {
    $topSponsor = $sponsors[0];
    foreach ($sponsors as $sponsor) {
        if ($sponsor['contribution'] > $topSponsor['contribution']) {
            $topSponsor = $sponsor;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Sponsors - Gestion des Partenaires</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-image: url('bg.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: #fff;
            min-height: 100vh;
            position: relative;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 50px;
            background: linear-gradient(90deg, rgba(13, 31, 24, 0.8), rgba(15, 95, 55, 0.8));
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header .logo {
            font-size: 1.8rem;
            font-weight: bold;
        }

        .header nav ul {
            display: flex;
            list-style: none;
        }

        .header nav ul li {
            margin-left: 30px;
        }

        .header nav ul li a {
            color: #fff;
            text-decoration: none;
            font-weight: 500;
        }

        .header nav ul li a:hover {
            color: rgba(15, 95, 55, 0.8);
        }

        /* Hero Section */
        .hero {
            position: relative;
            min-height: 70vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .overlay-box {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: rgba(0, 0, 0, 0.6);
            padding: 50px 70px;
            border-radius: 15px;
            text-align: center;
            max-width: 700px;
        }

        .overlay-box h1 {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #fff;
        }

        .overlay-box p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            color: #fff;
            line-height: 1.6;
        }

        .cta-button {
            padding: 15px 40px;
            background-color: rgba(15, 95, 55, 0.8);
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            border: none;
            cursor: pointer;
        }

        .cta-button:hover {
            background-color: #1a3d2f;
            color: #fff;
        }

        /* Dashboard Section */
        .dashboard-section {
            padding: 80px 50px;
            background-color: rgba(0, 0, 0, 0.7);
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .section-title {
            font-size: 2.5rem;
            margin-bottom: 50px;
            text-align: center;
            color: #fff;
        }

        /* Cards */
        .card {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(15, 95, 55, 0.5);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            padding: 30px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(15, 95, 55, 0.5);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(15, 95, 55, 0.8);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #fff;
        }

        .stat-title {
            font-size: 16px;
            color: #e0e0e0;
            font-weight: 500;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #fff;
        }

        .stat-description {
            font-size: 14px;
            color: #b0b0b0;
            line-height: 1.5;
        }

        /* Buttons */
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            margin-right: 10px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .add {
            background-color: rgba(15, 95, 55, 0.8);
            color: white;
        }

        .add:hover {
            background-color: #1a3d2f;
        }

        .edit {
            background-color: rgba(15, 95, 55, 0.8);
            color: white;
            padding: 8px 16px;
            font-size: 12px;
        }

        .edit:hover {
            background-color: #1a3d2f;
        }

        .delete {
            background-color: rgba(220, 53, 69, 0.8);
            color: white;
            padding: 8px 16px;
            font-size: 12px;
        }

        .delete:hover {
            background-color: #c82333;
        }

        .cancel {
            background-color: rgba(108, 117, 125, 0.8);
            color: white;
        }

        .cancel:hover {
            background-color: #5a6268;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: #e0e0e0;
            font-weight: 500;
        }

        input, textarea, select {
            width: 100%;
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 5px;
            color: #ffffff;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: rgba(15, 95, 55, 0.8);
            background: rgba(255, 255, 255, 0.15);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        /* Alerts */
        .alert {
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            font-weight: 500;
        }

        .success {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid rgba(40, 167, 69, 0.5);
            color: #28a745;
        }

        .error {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.5);
            color: #dc3545;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        th {
            background: rgba(255, 255, 255, 0.1);
            font-weight: 600;
            color: #fff;
        }

        tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        /* Section Titles */
        .section-title-inline {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .section-title-inline .icon {
            width: 40px;
            height: 40px;
            background: rgba(15, 95, 55, 0.8);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #fff;
        }

        .section-title-inline h2 {
            font-size: 24px;
            color: #fff;
        }

        /* Top Sponsor Card */
        .top-sponsor-card {
            background: rgba(15, 95, 55, 0.2);
            border: 1px solid rgba(15, 95, 55, 0.5);
        }

        .contribution-badge {
            padding: 6px 15px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            background: rgba(15, 95, 55, 0.8);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #b0b0b0;
        }

        .empty-state .icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Footer */
        footer {
            padding: 40px 50px;
            background: rgba(0, 0, 0, 0.8);
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }

        .copyright {
            font-size: 14px;
            color: #b0b0b0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                padding: 15px 20px;
            }

            .header nav ul {
                flex-direction: column;
                gap: 10px;
                margin-top: 10px;
            }

            .header nav ul li {
                margin-left: 0;
            }

            .hero {
                min-height: 50vh;
            }

            .overlay-box {
                width: 90%;
                padding: 30px 20px;
            }

            .overlay-box h1 {
                font-size: 2rem;
            }

            .dashboard-section {
                padding: 40px 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 20px;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 12px;
            }
            
            table {
                font-size: 14px;
            }
            
            th, td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>

  <!-- Header -->
  <header class="header">
    <div class="logo">Futurix</div>
    <nav>
      <ul>
        <li><a href="#">Accueil</a></li>
        <li><a href="#">À propos</a></li>
        <li><a href="event_dashboard.php">Événements</a></li>
        <li><a href="#sponsors" class="active">Sponsors</a></li>
      </ul>
    </nav>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <div class="overlay-box">
      <h1>Gestion des Sponsors</h1>
     
      <a href="#sponsors" class="cta-button">Commencer</a>
    </div>
  </section>

    <!-- Dashboard Section -->
    <section class="dashboard-section" id="sponsors">
        <div class="dashboard-container">
            <h2 class="section-title">Dashboard Sponsors</h2>

            <?php if (isset($_GET['msg'])): ?>
            <div class="alert <?= $_GET['alertClass'] ?? 'success' ?>">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
            <?php endif; ?>

            <?php if ($action !== 'create' && $action !== 'edit'): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">🏢</div>
                        <div class="stat-title">Total Sponsors</div>
                    </div>
                    <div class="stat-value"><?= $totalSponsors ?></div>
                    <div class="stat-description">Nombre total de sponsors partenaires</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">💰</div>
                        <div class="stat-title">Contribution Totale</div>
                    </div>
                    <div class="stat-value"><?= number_format($totalContribution, 2, ',', ' ') ?> €</div>
                    <div class="stat-description">Montant total des contributions</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">📈</div>
                        <div class="stat-title">Contribution Moyenne</div>
                    </div>
                    <div class="stat-value"><?= number_format($avgContribution, 2, ',', ' ') ?> €</div>
                    <div class="stat-description">Contribution moyenne par sponsor</div>
                </div>
            </div>
            
            <div class="card">
                <a class="btn add" href="sponsor_dashboard.php?action=create">➕ Ajouter un sponsor</a>
            </div>
            <?php endif; ?>

            <?php if ($action === 'create'): ?>
            <div class="card">
                <div class="section-title-inline">
                    <div class="icon">➕</div>
                    <h2>Ajouter un sponsor</h2>
                </div>
                <form method="post" action="sponsor_dashboard.php?action=create">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="text" id="telephone" name="telephone">
                    </div>
                    
                    <div class="form-group">
                        <label for="societe">Société</label>
                        <input type="text" id="societe" name="societe">
                    </div>
                    
                    <div class="form-group">
                        <label for="contribution">Contribution (€)</label>
                        <input type="number" step="0.01" id="contribution" name="contribution">
                    </div>

                    <button type="submit" class="btn add">Créer le sponsor</button>
                    <a class="btn cancel" href="sponsor_dashboard.php">Annuler</a>
                </form>
            </div>

            <?php elseif ($isValidEdit): ?>
            <div class="card">
                <div class="section-title-inline">
                    <div class="icon">✏️</div>
                    <h2>Modifier le sponsor</h2>
                </div>
                <form method="post" action="sponsor_dashboard.php?action=edit&id=<?= $editSponsor['id'] ?>">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($editSponsor['nom']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($editSponsor['email']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($editSponsor['telephone']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="societe">Société</label>
                        <input type="text" id="societe" name="societe" value="<?= htmlspecialchars($editSponsor['societe']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="contribution">Contribution (€)</label>
                        <input type="number" step="0.01" id="contribution" name="contribution" value="<?= htmlspecialchars($editSponsor['contribution']) ?>">
                    </div>

                    <button type="submit" class="btn add">Mettre à jour</button>
                    <a class="btn cancel" href="sponsor_dashboard.php">Annuler</a>
                </form>
            </div>

            <?php else: ?>
            <!-- Top Sponsor -->
            <?php if ($topSponsor): ?>
            <div class="card top-sponsor-card">
                <div class="section-title-inline">
                    <div class="icon">⭐</div>
                    <h2>Top Sponsor</h2>
                </div>
                <div style="display: grid; grid-template-columns: 1fr auto; gap: 20px; align-items: center;">
                    <div>
                        <h4 style="margin-bottom: 10px; color: #fff;"><?= htmlspecialchars($topSponsor['nom']) ?></h4>
                        <p style="margin-bottom: 5px; color: #e0e0e0;">🏢 <?= htmlspecialchars($topSponsor['societe']) ?></p>
                        <p style="color: #e0e0e0;">📧 <?= htmlspecialchars($topSponsor['email']) ?></p>
                    </div>
                    <div style="text-align: right;">
                        <div class="contribution-badge"><?= number_format($topSponsor['contribution'], 2, ',', ' ') ?> €</div>
                        <p style="margin-top: 5px; font-size: 12px; color: #b0b0b0;">Plus haute contribution</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Liste des Sponsors -->
            <div class="card">
                <div class="section-title-inline">
                    <div class="icon">📋</div>
                    <h2>Liste des Sponsors (<?= $totalSponsors ?>)</h2>
                </div>
                
                <?php if(count($sponsors) > 0): ?>
                <table>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Société</th>
                        <th>Contribution</th>
                        <th>Actions</th>
                    </tr>
                    <?php foreach($sponsors as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['nom']) ?></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['telephone']) ?></td>
                        <td><?= htmlspecialchars($s['societe']) ?></td>
                        <td style="font-weight: 600; color: #fff;"><?= number_format($s['contribution'], 2, ',', ' ') ?> €</td>
                        <td class="action-buttons">
                            <a class="btn edit" href="sponsor_dashboard.php?action=edit&id=<?= (int)$s['id'] ?>">✏️</a>
                            <a class="btn delete" href="sponsor_dashboard.php?action=delete&id=<?= (int)$s['id'] ?>" onclick="return confirm('Supprimer ce sponsor ?')">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <div class="icon">🏢</div>
                    <p>Aucun sponsor pour le moment.</p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <p class="copyright">© 2024 Futurix - Dashboard Sponsors. Tous droits réservés.</p>
        </div>
    </footer>

    <script>
        // Défilement fluide
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Mise en surbrillance du lien actif
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('.header nav a');
            links.forEach(link => {
                if (link.href === window.location.href || 
                    (link.getAttribute('href') === '#sponsors' && window.location.href.includes('sponsor_dashboard.php'))) {
                    link.classList.add('active');
                }
            });
        });
    </script>
    
</body>
</html>