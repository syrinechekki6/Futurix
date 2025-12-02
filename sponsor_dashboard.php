<?php
require_once "C:/xampp/htdocs/projetweb/cnx.php"; 
$conn = config::getConnexion();  

// Créer la table sponsor si elle n'existe pas
try {
    $createTableSQL = "CREATE TABLE IF NOT EXISTS sponsor (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        telephone VARCHAR(20),
        societe VARCHAR(100),
        contribution DECIMAL(10,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $conn->exec($createTableSQL);
    
    // Insérer des données d'exemple si la table est vide
    $checkEmptySQL = "SELECT COUNT(*) as count FROM sponsor";
    $stmt = $conn->query($checkEmptySQL);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        $sampleDataSQL = "INSERT INTO sponsor (nom, email, telephone, societe, contribution) VALUES 
            ('TechCorp', 'contact@techcorp.com', '0123456789', 'TechCorp Inc.', 5000.00),
            ('InnovateX', 'info@innovatex.com', '0987654321', 'InnovateX Ltd.', 7500.00),
            ('FutureSoft', 'support@futuresoft.com', '0147852369', 'FutureSoft Corp.', 3000.00),
            ('DataTech', 'hello@datatech.com', '0236987415', 'DataTech Solutions', 10000.00),
            ('GreenTech', 'contact@greentech.com', '0369852147', 'GreenTech Industries', 6000.00)";
        
        $conn->exec($sampleDataSQL);
    }
    
} catch (PDOException $e) {
    $message = "Erreur lors de la création de la table: " . $e->getMessage();
    $alertClass = 'error';
}

$action = $_GET['action'] ?? null;
$totalSponsors = isset($sponsors) ? count($sponsors) : 0;
$avgContribution = 0;
$isValidEdit = false;
$topSponsor = null;
$sponsors = [];


// Récupération des sponsors depuis la base de données
try {
    $stmt = $conn->prepare("SELECT * FROM sponsor ORDER BY contribution DESC");
    $stmt->execute();
    $sponsors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalSponsors = count($sponsors);
    
    // Calcul des statistiques
    $totalContribution = 0;
    $topSponsor = null;
    
    if (!empty($sponsors)) {
        foreach ($sponsors as $s) {
            if (isset($s['contribution'])) {
                $totalContribution += (float)$s['contribution'];
            }
        }
        
        $avgContribution = $totalSponsors > 0 ? $totalContribution / $totalSponsors : 0;
        $topSponsor = $sponsors[0] ?? null;
    }
} catch (PDOException $e) {
    $message = "Erreur lors de la récupération des sponsors: " . $e->getMessage();
    $alertClass = 'error';
}

// Gestion des actions CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        // Création d'un nouveau sponsor
        $nom = $_POST['nom'] ?? '';
        $email = $_POST['email'] ?? '';
        $telephone = $_POST['telephone'] ?? '';
        $societe = $_POST['societe'] ?? '';
        $contribution = $_POST['contribution'] ?? 0;
        
        try {
            $stmt = $conn->prepare("INSERT INTO sponsor (nom, email, telephone, societe, contribution) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $email, $telephone, $societe, $contribution]);
            
            header("Location: sponsor_dashboard.php?msg=Sponsor créé avec succès&alertClass=alert-success");
            exit();
        } catch (PDOException $e) {
            $message = "Erreur lors de la création: " . $e->getMessage();
            $alertClass = 'error';
        }
    } elseif ($action === 'edit' && isset($_GET['id'])) {
        // Modification d'un sponsor
        $id = $_GET['id'];
        $nom = $_POST['nom'] ?? '';
        $email = $_POST['email'] ?? '';
        $telephone = $_POST['telephone'] ?? '';
        $societe = $_POST['societe'] ?? '';
        $contribution = $_POST['contribution'] ?? 0;
        
        try {
            $stmt = $conn->prepare("UPDATE sponsor SET nom = ?, email = ?, telephone = ?, societe = ?, contribution = ? WHERE id = ?");
            $stmt->execute([$nom, $email, $telephone, $societe, $contribution, $id]);
            
            header("Location: sponsor_dashboard.php?msg=Sponsor modifié avec succès&alertClass=alert-success");
            exit();
        } catch (PDOException $e) {
            $message = "Erreur lors de la modification: " . $e->getMessage();
            $alertClass = 'error';
        }
    }
}

// Gestion de la suppression
if ($action === 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM sponsor WHERE sponsor_id = ?");
        $stmt->execute([$id]);
        
        header("Location: sponsor_dashboard.php?msg=Sponsor supprimé avec succès&alertClass=alert-success");
        exit();
    } catch (PDOException $e) {
        $message = "Erreur lors de la suppression: " . $e->getMessage();
        $alertClass = 'error';
    }
}

// Préparation des données pour l'édition
if ($action === 'edit' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        $stmt = $conn->prepare("SELECT * FROM sponsor WHERE id = ?");
        $stmt->execute([$id]);
        $editSponsor = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($editSponsor) {
            $isValidEdit = true;
        } else {
            header("Location: sponsor_dashboard.php?msg=Sponsor non trouvé&alertClass=alert-error");
            exit();
        }
    } catch (PDOException $e) {
        $message = "Erreur lors de la récupération du sponsor: " . $e->getMessage();
        $alertClass = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Sponsors - Gestion des Partenaires</title>
    
    <!-- CDN Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CDN Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- CDN Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Libraries Stylesheet -->
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />
    
    <style>
        /********** Template CSS **********/
        :root {
            --primary: #EB1616;
            --secondary: #191C24;
            --light: #6C7293;
            --dark: #000000;
        }

        .back-to-top {
            position: fixed;
            display: none;
            right: 45px;
            bottom: 45px;
            z-index: 99;
        }

        /*** Spinner ***/
        #spinner {
            opacity: 0;
            visibility: hidden;
            transition: opacity .5s ease-out, visibility 0s linear .5s;
            z-index: 99999;
        }

        #spinner.show {
            transition: opacity .5s ease-out, visibility 0s linear 0s;
            visibility: visible;
            opacity: 1;
        }

        /*** Button ***/
        .btn {
            transition: .5s;
        }

        .btn-square {
            width: 38px;
            height: 38px;
        }

        .btn-sm-square {
            width: 32px;
            height: 32px;
        }

        .btn-lg-square {
            width: 48px;
            height: 48px;
        }

        .btn-square,
        .btn-sm-square,
        .btn-lg-square {
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: normal;
            border-radius: 50px;
        }

        /*** Layout ***/
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 250px;
            height: 100vh;
            overflow-y: auto;
            background: var(--secondary);
            transition: 0.5s;
            z-index: 999;
        }

        .content {
            margin-left: 250px;
            min-height: 100vh;
            background: var(--dark);
            transition: 0.5s;
        }

        @media (min-width: 992px) {
            .sidebar {
                margin-left: 0;
            }

            .sidebar.open {
                margin-left: -250px;
            }

            .content {
                width: calc(100% - 250px);
            }

            .content.open {
                width: 100%;
                margin-left: 0;
            }
        }

        @media (max-width: 991.98px) {
            .sidebar {
                margin-left: -250px;
            }

            .sidebar.open {
                margin-left: 0;
            }

            .content {
                width: 100%;
                margin-left: 0;
            }
        }

        /*** Navbar ***/
        .sidebar .navbar .navbar-nav .nav-link {
            padding: 7px 20px;
            color: var(--light);
            font-weight: 500;
            border-left: 3px solid var(--secondary);
            border-radius: 0 30px 30px 0;
            outline: none;
        }

        .sidebar .navbar .navbar-nav .nav-link:hover,
        .sidebar .navbar .navbar-nav .nav-link.active {
            color: var(--primary);
            background: var(--dark);
            border-color: var(--primary);
        }

        .sidebar .navbar .navbar-nav .nav-link i {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--dark);
            border-radius: 40px;
        }

        .sidebar .navbar .navbar-nav .nav-link:hover i,
        .sidebar .navbar .navbar-nav .nav-link.active i {
            background: var(--secondary);
        }

        .sidebar .navbar .dropdown-toggle::after {
            position: absolute;
            top: 15px;
            right: 15px;
            border: none;
            content: "\f107";
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            transition: .5s;
        }

        .sidebar .navbar .dropdown-toggle[aria-expanded=true]::after {
            transform: rotate(-180deg);
        }

        .sidebar .navbar .dropdown-item {
            padding-left: 25px;
            border-radius: 0 30px 30px 0;
            color: var(--light);
        }

        .sidebar .navbar .dropdown-item:hover,
        .sidebar .navbar .dropdown-item.active {
            background: var(--dark);
        }

        .content .navbar .navbar-nav .nav-link {
            margin-left: 25px;
            padding: 12px 0;
            color: var(--light);
            outline: none;
        }

        .content .navbar .navbar-nav .nav-link:hover,
        .content .navbar .navbar-nav .nav-link.active {
            color: var(--primary);
        }

        .content .navbar .sidebar-toggler,
        .content .navbar .navbar-nav .nav-link i {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--dark);
            border-radius: 40px;
        }

        .content .navbar .dropdown-item {
            color: var(--light);
        }

        .content .navbar .dropdown-item:hover,
        .content .navbar .dropdown-item.active {
            background: var(--dark);
        }

        .content .navbar .dropdown-toggle::after {
            margin-left: 6px;
            vertical-align: middle;
            border: none;
            content: "\f107";
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            transition: .5s;
        }

        .content .navbar .dropdown-toggle[aria-expanded=true]::after {
            transform: rotate(-180deg);
        }

        @media (max-width: 575.98px) {
            .content .navbar .navbar-nav .nav-link {
                margin-left: 15px;
            }
        }

        /* Styles personnalisés pour la page sponsors */
        .bg-secondary {
            background-color: var(--secondary) !important;
        }

        .bg-dark {
            background-color: var(--dark) !important;
        }

        .text-primary {
            color: var(--primary) !important;
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: #c41212;
            border-color: #c41212;
        }

        /* Styles pour le tableau des sponsors - AMÉLIORÉ */
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #2a2e3a;
        }

        .table {
            color: var(--light);
            margin-bottom: 0;
            background-color: var(--secondary);
        }

        .table th {
            background-color: #1a1d26;
            border-color: #2a2e3a;
            color: #fff;
            font-weight: 600;
            padding: 15px 12px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--primary);
        }

        .table td {
            border-color: #2a2e3a;
            vertical-align: middle;
            padding: 12px;
            border-top: 1px solid #2a2e3a;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(235, 22, 22, 0.08);
            transform: translateY(-2px);
            transition: all 0.2s ease;
        }

        /* Styles pour les cellules de contribution */
        .contribution-cell {
            font-weight: 700;
            color: #4cd964 !important;
            font-size: 1.1rem;
        }

        /* Styles pour les boutons d'action */
        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .action-btn-edit {
            background: rgba(52, 152, 219, 0.2);
            border: 1px solid rgba(52, 152, 219, 0.3);
            color: #3498db;
        }

        .action-btn-edit:hover {
            background: rgba(52, 152, 219, 0.3);
            border-color: #3498db;
        }

        .action-btn-delete {
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid rgba(231, 76, 60, 0.3);
            color: #e74c3c;
        }

        .action-btn-delete:hover {
            background: rgba(231, 76, 60, 0.3);
            border-color: #e74c3c;
        }

        /* Styles pour les lignes du tableau */
        .table-row-even {
            background-color: rgba(255, 255, 255, 0.02);
        }

        .table-row-odd {
            background-color: rgba(255, 255, 255, 0.01);
        }

        /* Styles pour les cellules de texte */
        .text-cell {
            font-weight: 500;
            color: #e0e0e0;
        }

        .email-cell {
            color: #4da6ff;
        }

        .company-cell {
            color: #ffcc00;
        }

        /* Styles pour les formulaires */
        .form-control {
            background-color: var(--secondary);
            border: 1px solid #2a2e3a;
            color: var(--light);
        }

        .form-control:focus {
            background-color: var(--secondary);
            border-color: var(--primary);
            color: var(--light);
            box-shadow: 0 0 0 0.2rem rgba(235, 22, 22, 0.25);
        }

        .form-label {
            color: var(--light);
        }

        /* Styles pour les cartes de statistiques */
        .stat-card {
            background: var(--secondary);
            border-radius: 5px;
            padding: 20px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: rgba(235, 22, 22, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 5px;
        }

        .stat-title {
            color: var(--light);
            font-size: 0.9rem;
            margin-bottom: 0;
        }

        /* Styles pour les alertes */
        .alert {
            border: none;
            border-radius: 5px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        /* Badges pour les sponsors */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-top {
            background-color: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        /* Styles pour la section hero */
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7));
            background-size: cover;
            background-position: center;
            padding: 100px 0;
            color: #fff;
            text-align: center;
        }

        .hero-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            margin-bottom: 30px;
            color: var(--light);
        }

        /* Top Sponsor Card */
        .top-sponsor-card {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
            
            .action-btn {
                width: 32px;
                height: 32px;
            }
        }

        /* Styles pour les graphiques */
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Animation pour le tableau */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .table tbody tr {
            animation: fadeIn 0.3s ease-out;
            animation-fill-mode: both;
        }

        .table tbody tr:nth-child(1) { animation-delay: 0.1s; }
        .table tbody tr:nth-child(2) { animation-delay: 0.2s; }
        .table tbody tr:nth-child(3) { animation-delay: 0.3s; }
        .table tbody tr:nth-child(4) { animation-delay: 0.4s; }
        .table tbody tr:nth-child(5) { animation-delay: 0.5s; }
        .table tbody tr:nth-child(6) { animation-delay: 0.6s; }
        .table tbody tr:nth-child(7) { animation-delay: 0.7s; }
        .table tbody tr:nth-child(8) { animation-delay: 0.8s; }
        .table tbody tr:nth-child(9) { animation-delay: 0.9s; }
        .table tbody tr:nth-child(10) { animation-delay: 1.0s; }

        /* Style pour le header du tableau */
        .table-header {
            background: linear-gradient(90deg, #1a1d26, #2a2e3a);
            border-bottom: 2px solid var(--primary);
        }

        /* Style pour les icônes dans le tableau */
        .table-icon {
            margin-right: 8px;
            font-size: 0.9rem;
            opacity: 0.8;
        }
    </style>
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Spinner Start - MODIFIÉ POUR ÊTRE CACHÉ PAR DÉFAUT -->
        <div id="spinner" class="bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
        <!-- Spinner End -->

        <!-- Sidebar Start -->
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="index.html" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-user-edit me-2"></i>Futurix</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <img class="rounded-circle" src="img/user.jpg" alt="" style="width: 40px; height: 40px;">
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0">Jhon Doe</h6>
                        <span>Admin</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="index.html" class="nav-item nav-link"><i class="fa fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="event_dashboard.php" class="nav-item nav-link"><i class="fa fa-calendar me-2"></i>Événements</a>
                    <a href="sponsor_dashboard.php" class="nav-item nav-link active"><i class="fa fa-handshake me-2"></i>Sponsors</a>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown"><i class="fa fa-laptop me-2"></i>Éléments</a>
                        <div class="dropdown-menu bg-transparent border-0">
                            <a href="button.html" class="dropdown-item">Boutons</a>
                            <a href="typography.html" class="dropdown-item">Typographie</a>
                            <a href="element.html" class="dropdown-item">Autres éléments</a>
                        </div>
                    </div>
                </div>
            </nav>
        </div>
        <!-- Sidebar End -->

        <!-- Content Start -->
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="index.html" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-user-edit"></i></h2>
                </a>
                <a href="#" class="sidebar-toggler flex-shrink-0">
                    <i class="fa fa-bars"></i>
                </a>
                <form class="d-none d-md-flex ms-4">
                    <input class="form-control bg-dark border-0" type="search" placeholder="Rechercher...">
                </form>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fa fa-envelope me-lg-2"></i>
                            <span class="d-none d-lg-inline-flex">Message</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <div class="d-flex align-items-center">
                                    <img class="rounded-circle" src="img/user.jpg" alt="" style="width: 40px; height: 40px;">
                                    <div class="ms-2">
                                        <h6 class="fw-normal mb-0">Jhon vous a envoyé un message</h6>
                                        <small>Il y a 15 minutes</small>
                                    </div>
                                </div>
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item text-center">Voir tous les messages</a>
                        </div>
                    </div>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fa fa-bell me-lg-2"></i>
                            <span class="d-none d-lg-inline-flex">Notification</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <h6 class="fw-normal mb-0">Profil mis à jour</h6>
                                <small>Il y a 15 minutes</small>
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item text-center">Voir toutes les notifications</a>
                        </div>
                    </div>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <img class="rounded-circle me-lg-2" src="img/user.jpg" alt="" style="width: 40px; height: 40px;">
                            <span class="d-none d-lg-inline-flex">John Doe</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">Mon Profil</a>
                            <a href="#" class="dropdown-item">Paramètres</a>
                            <a href="#" class="dropdown-item">Déconnexion</a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->

            <!-- Chart Start - Section des graphiques intégrée -->
            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4 text-white">Single Line Chart</h6>
                            <canvas id="line-chart"></canvas>
                        </div>
                    </div>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4 text-white">Multiple Line Chart</h6>
                            <canvas id="salse-revenue"></canvas>
                        </div>
                    </div>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4 text-white">Single Bar Chart</h6>
                            <canvas id="bar-chart"></canvas>
                        </div>
                    </div>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4 text-white">Multiple Bar Chart</h6>
                            <canvas id="worldwide-sales"></canvas>
                        </div>
                    </div>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4 text-white">Pie Chart</h6>
                            <canvas id="pie-chart"></canvas>
                        </div>
                    </div>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4 text-white">Doughnut Chart</h6>
                            <canvas id="doughnut-chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Chart End -->

            <!-- Hero Section -->
            <div class="hero-section">
                <div class="container">
                    <h1 class="hero-title">Gestion des Sponsors</h1>
                    <p class="hero-subtitle">Gérez tous vos partenaires sponsors en un seul endroit</p>
                    <a href="#dashboard" class="btn btn-primary btn-lg">Commencer</a>
                </div>
            </div>

            <!-- Dashboard Section -->
            <div class="container-fluid pt-4 px-4" id="dashboard">
                <div class="row g-4">
                    <div class="col-12">
                        <div class="bg-secondary rounded p-4">
                            <h2 class="text-white mb-4">Dashboard Sponsors</h2>

                            <?php if (isset($_GET['msg'])): ?>
                            <div class="alert <?= $_GET['alertClass'] ?? 'alert-success' ?>">
                                <?= htmlspecialchars($_GET['msg']) ?>
                            </div>
                            <?php endif; ?>

                            <?php if (isset($message) && !empty($message)): ?>
                            <div class="alert <?= ($alertClass ?? '') === 'error' ? 'alert-error' : 'alert-success' ?>">
                                <?= htmlspecialchars($message) ?>
                            </div>
                            <?php endif; ?>

                            <?php if ($action !== 'create' && $action !== 'edit'): ?>
                            <!-- Statistiques -->
                            <div class="row g-4 mb-4">
                                <div class="col-sm-6 col-xl-4">
                                    <div class="stat-card">
                                        <div class="stat-icon">
                                            <i class="fa fa-handshake text-primary"></i>
                                        </div>
                                        <div class="stat-value"><?= $totalSponsors ?></div>
                                        <div class="stat-title">Total Sponsors</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xl-4">
                                    <div class="stat-card">
                                        <div class="stat-icon">
                                            <i class="fa fa-money-bill-wave text-primary"></i>
                                        </div>
                                        <div class="stat-value"><?= number_format($totalContribution, 0, ',', ' ') ?> €</div>
                                        <div class="stat-title">Contribution Totale</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xl-4">
                                    <div class="stat-card">
                                        <div class="stat-icon">
                                            <i class="fa fa-chart-line text-primary"></i>
                                        </div>
                                        <div class="stat-value"><?= number_format($avgContribution, 0, ',', ' ') ?> €</div>
                                        <div class="stat-title">Contribution Moyenne</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bouton Ajouter -->
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h4 class="text-white">Liste des Sponsors</h4>
                                <a href="sponsor_dashboard.php?action=create" class="btn btn-primary">
                                    <i class="fa fa-plus me-2"></i>Ajouter un sponsor
                                </a>
                            </div>
                            <?php endif; ?>

                            <!-- Reste du code inchangé -->
                            <?php if ($action === 'create'): ?>
                            <!-- Formulaire d'ajout -->
                            <div class="bg-secondary rounded p-4">
                                <h4 class="text-white mb-4">Ajouter un sponsor</h4>
                                <form method="post" action="sponsor_dashboard.php?action=create">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="nom" class="form-label">Nom *</label>
                                            <input type="text" class="form-control" id="nom" name="nom" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="telephone" class="form-label">Téléphone</label>
                                            <input type="text" class="form-control" id="telephone" name="telephone">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="societe" class="form-label">Société</label>
                                            <input type="text" class="form-control" id="societe" name="societe">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="contribution" class="form-label">Contribution (€)</label>
                                            <input type="number" step="0.01" class="form-control" id="contribution" name="contribution">
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary">Créer</button>
                                            <a href="sponsor_dashboard.php" class="btn btn-outline-light">Annuler</a>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <?php elseif ($isValidEdit): ?>
                            <!-- Formulaire de modification -->
                            <div class="bg-secondary rounded p-4">
                                <h4 class="text-white mb-4">Modifier le sponsor</h4>
                                <form method="post" action="sponsor_dashboard.php?action=edit&id=<?= htmlspecialchars($editSponsor['id']) ?>">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="nom" class="form-label">Nom *</label>
                                            <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($editSponsor['nom']) ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($editSponsor['email']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="telephone" class="form-label">Téléphone</label>
                                            <input type="text" class="form-control" id="telephone" name="telephone" value="<?= htmlspecialchars($editSponsor['telephone']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="societe" class="form-label">Société</label>
                                            <input type="text" class="form-control" id="societe" name="societe" value="<?= htmlspecialchars($editSponsor['societe']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="contribution" class="form-label">Contribution (€)</label>
                                            <input type="number" step="0.01" class="form-control" id="contribution" name="contribution" value="<?= htmlspecialchars($editSponsor['contribution']) ?>">
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary">Mettre à jour</button>
                                            <a href="sponsor_dashboard.php" class="btn btn-outline-light">Annuler</a>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <?php else: ?>
                            <!-- Top Sponsor -->
                            <?php if ($topSponsor): ?>
                            <div class="bg-secondary rounded p-4 mb-4 top-sponsor-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="text-white">Top Sponsor</h5>
                                        <h4 class="text-warning"><?= htmlspecialchars($topSponsor['nom']) ?></h4>
                                        <p class="text-light mb-1"><i class="fa fa-building me-2"></i><?= htmlspecialchars($topSponsor['societe']) ?></p>
                                        <p class="text-light mb-1"><i class="fa fa-envelope me-2"></i><?= htmlspecialchars($topSponsor['email']) ?></p>
                                        <p class="text-light"><i class="fa fa-phone me-2"></i><?= htmlspecialchars($topSponsor['telephone']) ?></p>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge badge-top"><?= number_format($topSponsor['contribution'], 0, ',', ' ') ?> €</span>
                                        <p class="text-muted mt-2 mb-0">Plus haute contribution</p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Liste des Sponsors -->
                            <div class="bg-secondary rounded p-4">
                                <h5 class="text-white mb-4">Liste des Sponsors (<?= $totalSponsors ?>)</h5>
                                
                                <?php if(count($sponsors) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-header">
                                            <tr>
                                                <th><i class="fas fa-user table-icon"></i>Nom</th>
                                                <th><i class="fas fa-envelope table-icon"></i>Email</th>
                                                <th><i class="fas fa-phone table-icon"></i>Téléphone</th>
                                                <th><i class="fas fa-building table-icon"></i>Société</th>
                                                <th><i class="fas fa-money-bill-wave table-icon"></i>Contribution</th>
                                                <th><i class="fas fa-cogs table-icon"></i>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($sponsors as $index => $s): ?>
                                            <tr class="<?= $index % 2 == 0 ? 'table-row-even' : 'table-row-odd' ?>">
                                                <td class="text-cell"><?= htmlspecialchars($s['nom']) ?></td>
                                                <td class="email-cell"><?= htmlspecialchars($s['email']) ?></td>
                                                <td class="text-cell"><?= htmlspecialchars($s['telephone']) ?></td>
                                                <td class="company-cell"><?= htmlspecialchars($s['societe']) ?></td>
                                                <td class="contribution-cell"><?= number_format($s['contribution'], 0, ',', ' ') ?> €</td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a class="action-btn action-btn-edit" href="sponsor_dashboard.php?action=edit&id=<?= htmlspecialchars($s['id']) ?>" title="Modifier">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                        <a class="action-btn action-btn-delete" href="sponsor_dashboard.php?action=delete&id=<?= htmlspecialchars($s['id']) ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce sponsor ? Cette action est irréversible.')" title="Supprimer">
                                                            <i class="fa fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fa fa-handshake fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Aucun sponsor pour le moment.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#">Futurix</a>, Tous droits réservés.
                        </div>
                        <div class="col-12 col-sm-6 text-center text-sm-end">
                            Conçu par <a href="https://htmlcodex.com">HTML Codex</a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Footer End -->
        </div>
        <!-- Content End -->

        <!-- Back to Top -->
        <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/chart/chart.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/tempusdominus/js/moment.min.js"></script>
    <script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>

    <!-- Template Javascript -->
    <script src="cntrlsaisie.js"></script>

    <script>
        // Script pour gérer les fonctionnalités
        $(document).ready(function() {
            // Cacher le spinner immédiatement (il était bloquant)
            $('#spinner').hide();
            
            // Gérer le toggle de la sidebar
            $('.sidebar-toggler').click(function() {
                $('.sidebar, .content').toggleClass("open");
                return false;
            });
            
            // Back to top button
            $(window).scroll(function() {
                if ($(this).scrollTop() > 300) {
                    $('.back-to-top').fadeIn('slow');
                } else {
                    $('.back-to-top').fadeOut('slow');
                }
            });
            
            $('.back-to-top').click(function() {
                $('html, body').animate({scrollTop: 0}, 1500, 'easeInOutExpo');
                return false;
            });

            // Initialisation des graphiques
            initCharts();
            
            // Ajouter des effets au survol des lignes du tableau
            $('.table tbody tr').hover(
                function() {
                    $(this).addClass('hover-effect');
                },
                function() {
                    $(this).removeClass('hover-effect');
                }
            );
            
            // Confirmation améliorée pour la suppression
            $('.action-btn-delete').click(function(e) {
                if (!confirm('Êtes-vous sûr de vouloir supprimer ce sponsor ? Cette action est irréversible.')) {
                    e.preventDefault();
                    return false;
                }
                return true;
            });
        });

        // Fonction pour initialiser les graphiques
        function initCharts() {
            // Données des sponsors (depuis PHP)
            const sponsors = <?= json_encode($sponsors) ?>;
            
            if (sponsors.length === 0) {
                // Afficher un message si pas de sponsors
                document.querySelectorAll('canvas').forEach(canvas => {
                    const ctx = canvas.getContext('2d');
                    ctx.font = '16px Arial';
                    ctx.fillStyle = '#6C7293';
                    ctx.textAlign = 'center';
                    ctx.fillText('Aucune donnée disponible', canvas.width / 2, canvas.height / 2);
                });
                return;
            }
            
            // Préparer les données pour les graphiques
            const sponsorNames = sponsors.map(s => s.nom);
            const contributions = sponsors.map(s => parseFloat(s.contribution));
            const colors = generateColors(sponsors.length);
            
            // 1. Graphique en barres simple
            const barCtx = document.getElementById('bar-chart');
            if (barCtx) {
                new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: sponsorNames,
                        datasets: [{
                            label: 'Contribution (€)',
                            data: contributions,
                            backgroundColor: colors,
                            borderColor: colors.map(c => c.replace('0.7', '1')),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    color: '#6C7293',
                                    callback: function(value) {
                                        return value.toLocaleString('fr-FR') + ' €';
                                    }
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            },
                            x: {
                                ticks: {
                                    color: '#6C7293',
                                    maxRotation: 45,
                                    minRotation: 45
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            }
                        }
                    }
                });
            }

            // 2. Graphique en secteurs (pie chart)
            const pieCtx = document.getElementById('pie-chart');
            if (pieCtx) {
                new Chart(pieCtx, {
                    type: 'pie',
                    data: {
                        labels: sponsorNames,
                        datasets: [{
                            data: contributions,
                            backgroundColor: colors,
                            borderColor: colors.map(c => c.replace('0.7', '1')),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    color: '#6C7293'
                                }
                            }
                        }
                    }
                });
            }

            // 3. Graphique en ligne simple
            const lineCtx = document.getElementById('line-chart');
            if (lineCtx) {
                // Simuler une évolution temporelle (pour l'exemple)
                const cumulativeContributions = [];
                let cumulative = 0;
                contributions.forEach(c => {
                    cumulative += c;
                    cumulativeContributions.push(cumulative);
                });

                new Chart(lineCtx, {
                    type: 'line',
                    data: {
                        labels: sponsorNames,
                        datasets: [{
                            label: 'Contributions cumulées (€)',
                            data: cumulativeContributions,
                            borderColor: '#EB1616',
                            backgroundColor: 'rgba(235, 22, 22, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    color: '#6C7293',
                                    callback: function(value) {
                                        return value.toLocaleString('fr-FR') + ' €';
                                    }
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            },
                            x: {
                                ticks: {
                                    color: '#6C7293',
                                    maxRotation: 45,
                                    minRotation: 45
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            }
                        }
                    }
                });
            }

            // 4. Graphique en anneau (doughnut)
            const doughnutCtx = document.getElementById('doughnut-chart');
            if (doughnutCtx) {
                // Trier les sponsors par contribution (décroissant)
                const sortedSponsors = [...sponsors].sort((a, b) => b.contribution - a.contribution);
                const topSponsors = sortedSponsors.slice(0, Math.min(5, sortedSponsors.length));
                const topNames = topSponsors.map(s => s.nom);
                const topContributions = topSponsors.map(s => parseFloat(s.contribution));
                const topColors = generateColors(topSponsors.length);

                new Chart(doughnutCtx, {
                    type: 'doughnut',
                    data: {
                        labels: topNames,
                        datasets: [{
                            data: topContributions,
                            backgroundColor: topColors,
                            borderColor: topColors.map(c => c.replace('0.7', '1')),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    color: '#6C7293'
                                }
                            }
                        }
                    }
                });
            }

            // 5. Graphique en ligne multiple
            const multiLineCtx = document.getElementById('salse-revenue');
            if (multiLineCtx) {
                // Simuler des données pour ventes et revenus
                const salesData = contributions.map(c => c * 0.8 + Math.random() * 1000);
                const revenueData = contributions.map(c => c * 1.2 + Math.random() * 1000);

                new Chart(multiLineCtx, {
                    type: 'line',
                    data: {
                        labels: sponsorNames,
                        datasets: [
                            {
                                label: 'Ventes',
                                data: salesData,
                                borderColor: '#EB1616',
                                backgroundColor: 'rgba(235, 22, 22, 0.1)',
                                borderWidth: 2,
                                tension: 0.4
                            },
                            {
                                label: 'Revenus',
                                data: revenueData,
                                borderColor: '#36A2EB',
                                backgroundColor: 'rgba(54, 162, 235, 0.1)',
                                borderWidth: 2,
                                tension: 0.4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    color: '#6C7293',
                                    callback: function(value) {
                                        return value.toLocaleString('fr-FR') + ' €';
                                    }
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            },
                            x: {
                                ticks: {
                                    color: '#6C7293',
                                    maxRotation: 45,
                                    minRotation: 45
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            }
                        }
                    }
                });
            }

            // 6. Graphique en barres multiple
            const multiBarCtx = document.getElementById('worldwide-sales');
            if (multiBarCtx) {
                // Simuler des données pour ventes mondiales
                const currentYear = contributions;
                const previousYear = contributions.map(c => c * 0.7 + Math.random() * 500);

                new Chart(multiBarCtx, {
                    type: 'bar',
                    data: {
                        labels: sponsorNames,
                        datasets: [
                            {
                                label: 'Année actuelle',
                                data: currentYear,
                                backgroundColor: 'rgba(235, 22, 22, 0.7)',
                                borderColor: '#EB1616',
                                borderWidth: 1
                            },
                            {
                                label: 'Année précédente',
                                data: previousYear,
                                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                                borderColor: '#36A2EB',
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    color: '#6C7293',
                                    callback: function(value) {
                                        return value.toLocaleString('fr-FR') + ' €';
                                    }
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            },
                            x: {
                                ticks: {
                                    color: '#6C7293',
                                    maxRotation: 45,
                                    minRotation: 45
                                },
                                grid: {
                                    color: '#2a2e3a'
                                }
                            }
                        }
                    }
                });
            }
        }

        // Fonction pour générer des couleurs
        function generateColors(count) {
            const colors = [];
            const baseColors = [
                'rgba(235, 22, 22, 0.7)',   // Rouge primaire
                'rgba(41, 128, 185, 0.7)',  // Bleu
                'rgba(39, 174, 96, 0.7)',   // Vert
                'rgba(243, 156, 18, 0.7)',  // Orange
                'rgba(155, 89, 182, 0.7)',  // Violet
                'rgba(52, 152, 219, 0.7)',  // Bleu clair
                'rgba(230, 126, 34, 0.7)',  // Orange foncé
                'rgba(231, 76, 60, 0.7)',   // Rouge
                'rgba(46, 204, 113, 0.7)',  // Vert clair
                'rgba(241, 196, 15, 0.7)'   // Jaune
            ];
            
            for (let i = 0; i < count; i++) {
                colors.push(baseColors[i % baseColors.length]);
            }
            
            return colors;
        }
        
    </script>
</body>
</html>