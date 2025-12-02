<?php
include "C:/xampp/htdocs/projetweb/controller/eventcontroller.php";
include "C:/xampp/htdocs/projetweb/controller/sponsorcontroller.php";
require_once "C:/xampp/htdocs/projetweb/cnx.php";  
$conn = config::getConnexion();   

// Récupération des paramètres
$action = $_GET['action'] ?? null;
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$message = null;
$alertClass = "success";

// Définir $action avec une valeur par défaut si elle est null
$action = $action ?? 'list'; // 'list' comme valeur par défaut

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'titre' => trim($_POST['titre'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'date_debut' => $_POST['date_debut'] ?? '',
        'date_fin' => $_POST['date_fin'] ?? '',
        'lieu' => trim($_POST['lieu'] ?? ''),
        'sponsor_id' => isset($_POST['sponsor_id']) && $_POST['sponsor_id'] !== '' ? (int)$_POST['sponsor_id'] : null,
        'is_active' => isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1, // AJOUTÉ
    ];
    
    if ($action === 'create') {
        $res = EventController::addEvent($conn, $data);
        
        if ($res['ok']) {
            header("Location: event_dashboard.php?msg=" . urlencode($res['msg']) . "&alertClass=success");
            exit;
        } else {
            $message = $res['msg'];
            $alertClass = "error";
        }
    }

    if ($action === 'edit' && $id) {
        $res = EventController::editEvent($conn, $id, $data);
        
        if ($res['ok']) {
            header("Location: event_dashboard.php?msg=" . urlencode($res['msg']) . "&alertClass=success");
            exit;
        } else {
            $message = $res['msg'];
            $alertClass = "error";
        }
    }
}

// AJOUTÉ: Activation/Désactivation
if ($action === 'toggle_status' && $id) {
    $res = EventController::toggleEventStatus($conn, $id);
    $message = $res['msg'];
    $alertClass = $res['ok'] ? 'success' : 'error';
    header("Location: event_dashboard.php?msg=" . urlencode($message) . "&alertClass=" . $alertClass);
    exit;
}

// Suppression
if ($action === 'delete' && $id) {
    $res = EventController::removeEvent($conn, $id);
    $message = $res['msg'];
    $alertClass = $res['ok'] ? 'success' : 'error';
    header("Location: event_dashboard.php?msg=" . urlencode($message) . "&alertClass=" . $alertClass);
    exit;
}

// CODE AJOUTÉ : Récupération de tous les événements et calcul des statistiques
$events = EventController::listEvents($conn);

// AJOUTÉ: Compter les événements par statut
$statusCount = EventController::countEventsByStatus($conn);
$activeEventsCount = $statusCount['active_count'] ?? 0;
$inactiveEventsCount = $statusCount['inactive_count'] ?? 0;

// Séparation des événements en prochains et terminés
$today = date('Y-m-d');
$upcomingEvents = [];
$pastEvents = [];

foreach ($events as $event) {
    if ($event['date_fin'] >= $today) {
        $upcomingEvents[] = $event;
    } else {
        $pastEvents[] = $event;
    }
}

$editEvent = ($action === 'edit' && $id) ? EventController::showEvent($conn, $id) : null;

// Vérifier si l'édition est valide
$isValidEdit = ($action === 'edit' && $id && $editEvent && !empty($editEvent['id']));

// Statistiques
$totalEvents = count($events);
$totalUpcoming = count($upcomingEvents);
$totalPast = count($pastEvents);

// Événement le plus proche (seulement parmi les actifs)
$closestEvent = null;
if (!empty($upcomingEvents)) {
    foreach ($upcomingEvents as $event) {
        if ($event['is_active'] == 1) {
            if ($closestEvent === null || $event['date_debut'] < $closestEvent['date_debut']) {
                $closestEvent = $event;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Événements - Gestion des Événements</title>
    
    <!-- CDN Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CDN Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- CDN Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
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

        /*** Date Picker ***/
        .bootstrap-datetimepicker-widget.bottom {
            top: auto !important;
        }

        .bootstrap-datetimepicker-widget .table * {
            border-bottom-width: 0px;
        }

        .bootstrap-datetimepicker-widget .table th {
            font-weight: 500;
        }

        .bootstrap-datetimepicker-widget.dropdown-menu {
            padding: 10px;
            border-radius: 2px;
        }

        .bootstrap-datetimepicker-widget table td.active,
        .bootstrap-datetimepicker-widget table td.active:hover {
            background: var(--primary);
        }

        .bootstrap-datetimepicker-widget table td.today::before {
            border-bottom-color: var(--primary);
        }

        /*** Testimonial ***/
        .progress .progress-bar {
            width: 0px;
            transition: 2s;
        }

        /*** Testimonial ***/
        .testimonial-carousel .owl-dots {
            margin-top: 24px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .testimonial-carousel .owl-dot {
            position: relative;
            display: inline-block;
            margin: 0 5px;
            width: 15px;
            height: 15px;
            border: 5px solid var(--primary);
            border-radius: 15px;
            transition: .5s;
        }

        .testimonial-carousel .owl-dot.active {
            background: var(--dark);
            border-color: var(--primary);
        }

        /* Styles personnalisés pour la page événements */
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

        /* Styles pour le tableau des événements */
        .table-responsive {
            border-radius: 5px;
            overflow: hidden;
        }

        .table {
            color: var(--light);
            margin-bottom: 0;
        }

        .table th {
            background-color: var(--secondary);
            border-color: #2a2e3a;
            color: #fff;
            font-weight: 600;
        }

        .table td {
            border-color: #2a2e3a;
            vertical-align: middle;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(235, 22, 22, 0.1);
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
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
        }

        .alert-error {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        /* Badges pour le statut des événements */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-upcoming {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
        }

        .badge-past {
            background-color: rgba(108, 117, 125, 0.2);
            color: #6c757d;
        }

        /* AJOUTÉ: Badge pour statut inactif */
        .badge-inactive {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        /* AJOUTÉ: Badge pour statut actif */
        .badge-active {
            background-color: rgba(40, 167, 69, 0.2);
            color: #28a745;
        }

        /* AJOUTÉ: Styles pour les filtres */
        .filter-badge {
            cursor: pointer;
            transition: all 0.3s;
        }

        .filter-badge:hover {
            transform: scale(1.05);
        }

        .filter-badge.active {
            background-color: var(--primary) !important;
            color: white !important;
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

        /* AJOUTÉ: Styles pour les boutons d'action */
        .btn-action-group {
            display: flex;
            gap: 5px;
        }

        .btn-action-group .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .btn-action-group {
                flex-direction: column;
                gap: 3px;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Spinner Start -->
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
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
                    <a href="event_dashboard.php" class="nav-item nav-link active"><i class="fa fa-calendar me-2"></i>Événements</a>
                    <a href="sponsor_dashboard.php" class="nav-item nav-link"><i class="fa fa-handshake me-2"></i>Sponsors</a>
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

            <!-- Hero Section -->
            <div class="hero-section">
                <div class="container">
                    <h1 class="hero-title">Gestion des Événements</h1>
                    <p class="hero-subtitle">Gérez tous vos événements en un seul endroit</p>
                    <a href="#dashboard" class="btn btn-primary btn-lg">Commencer</a>
                </div>
            </div>

            <!-- Dashboard Section -->
            <div class="container-fluid pt-4 px-4" id="dashboard">
                <div class="row g-4">
                    <div class="col-12">
                        <div class="bg-secondary rounded p-4">
                            <h2 class="text-white mb-4">Dashboard Événements</h2>

                            <?php if (isset($_GET['msg'])): ?>
                            <div class="alert <?= $_GET['alertClass'] ?? 'alert-success' ?>">
                                <?= htmlspecialchars($_GET['msg']) ?>
                            </div>
                            <?php endif; ?>

                            <?php if (isset($message) && !empty($message)): ?>
                            <div class="alert <?= $alertClass === 'error' ? 'alert-error' : 'alert-success' ?>">
                                <?= htmlspecialchars($message) ?>
                            </div>
                            <?php endif; ?>

                            <?php if ($action !== 'create' && $action !== 'edit'): ?>
                            <!-- AJOUTÉ: Statistiques avec statuts -->
                            <div class="row g-4 mb-4">
                                <div class="col-sm-6 col-xl-3">
                                    <div class="stat-card">
                                        <div class="stat-icon">
                                            <i class="fa fa-calendar text-primary"></i>
                                        </div>
                                        <div class="stat-value"><?= $totalEvents ?></div>
                                        <div class="stat-title">Total Événements</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xl-3">
                                    <div class="stat-card">
                                        <div class="stat-icon">
                                            <i class="fa fa-check-circle text-success"></i>
                                        </div>
                                        <div class="stat-value"><?= $activeEventsCount ?></div>
                                        <div class="stat-title">Événements Actifs</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xl-3">
                                    <div class="stat-card">
                                        <div class="stat-icon">
                                            <i class="fa fa-times-circle text-danger"></i>
                                        </div>
                                        <div class="stat-value"><?= $inactiveEventsCount ?></div>
                                        <div class="stat-title">Événements Inactifs</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-xl-3">
                                    <div class="stat-card">
                                        <div class="stat-icon">
                                            <i class="fa fa-rocket text-primary"></i>
                                        </div>
                                        <div class="stat-value"><?= $totalUpcoming ?></div>
                                        <div class="stat-title">Événements à Venir</div>
                                    </div>
                                </div>
                            </div>

                            <!-- AJOUTÉ: Filtres rapides -->
                            <div class="d-flex gap-2 mb-4">
                                <span class="badge filter-badge badge-upcoming <?= (!isset($_GET['filter']) || $_GET['filter'] === 'all') ? 'active' : '' ?>" 
                                      onclick="window.location.href='event_dashboard.php'">
                                    Tous (<?= $totalEvents ?>)
                                </span>
                                <span class="badge filter-badge badge-active <?= (isset($_GET['filter']) && $_GET['filter'] === 'active') ? 'active' : '' ?>" 
                                      onclick="window.location.href='event_dashboard.php?filter=active'">
                                    Actifs (<?= $activeEventsCount ?>)
                                </span>
                                <span class="badge filter-badge badge-inactive <?= (isset($_GET['filter']) && $_GET['filter'] === 'inactive') ? 'active' : '' ?>" 
                                      onclick="window.location.href='event_dashboard.php?filter=inactive'">
                                    Inactifs (<?= $inactiveEventsCount ?>)
                                </span>
                            </div>

                            <!-- Bouton Ajouter -->
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h4 class="text-white">Liste des Événements</h4>
                                <a href="event_dashboard.php?action=create" class="btn btn-primary">
                                    <i class="fa fa-plus me-2"></i>Ajouter un événement
                                </a>
                            </div>
                            <?php endif; ?>

                            <?php if ($action === 'create'): ?>
                            <!-- Formulaire d'ajout - AJOUTÉ le champ is_active -->
                            <div class="bg-secondary rounded p-4">
                                <h4 class="text-white mb-4">Ajouter un événement</h4>
                                <form method="post" action="event_dashboard.php?action=create">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="titre" class="form-label">Titre *</label>
                                            <input type="text" class="form-control" id="titre" name="titre" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="lieu" class="form-label">Lieu *</label>
                                            <input type="text" class="form-control" id="lieu" name="lieu" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="date_debut" class="form-label">Date début *</label>
                                            <input type="date" class="form-control" id="date_debut" name="date_debut" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="date_fin" class="form-label">Date fin *</label>
                                            <input type="date" class="form-control" id="date_fin" name="date_fin" required>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label for="description" class="form-label">Description</label>
                                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="sponsor_id" class="form-label">Sponsor</label>
                                            <select class="form-control" id="sponsor_id" name="sponsor_id">
                                                <option value="">Aucun sponsor</option>
                                                <?php
                                                if (class_exists('SponsorController')) {
                                                    $sponsorsList = SponsorController::listSponsor($conn);
                                                    foreach($sponsorsList as $sponsor): 
                                                ?>
                                                <option value="<?= $sponsor['sponsor_id'] ?>" 
    <?= (isset($_POST['sponsor_id']) && $_POST['sponsor_id'] == $sponsor['sponsor_id']) ? 'selected' : '' ?>>
    <?= htmlspecialchars($sponsor['nom'] ?? '') ?> - <?= htmlspecialchars($sponsor['societe'] ?? '') ?>
</option>
                                                <?php 
                                                    endforeach;
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <!-- AJOUTÉ: Champ pour le statut -->
                                        <div class="col-md-6 mb-3">
                                            <label for="is_active" class="form-label">Statut</label>
                                            <select class="form-control" id="is_active" name="is_active">
                                                <option value="1" selected>Actif (visible sur le site)</option>
                                                <option value="0">Inactif (masqué sur le site)</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary">Créer</button>
                                            <a href="event_dashboard.php" class="btn btn-outline-light">Annuler</a>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <?php elseif ($isValidEdit): ?>
                            <!-- Formulaire de modification - AJOUTÉ le champ is_active -->
                            <div class="bg-secondary rounded p-4">
                                <h4 class="text-white mb-4">Modifier l'événement</h4>
                                <form method="post" action="event_dashboard.php?action=edit&id=<?= $id ?>">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="titre" class="form-label">Titre *</label>
                                            <input type="text" class="form-control" id="titre" name="titre" value="<?= htmlspecialchars($editEvent['titre']) ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="lieu" class="form-label">Lieu *</label>
                                            <input type="text" class="form-control" id="lieu" name="lieu" value="<?= htmlspecialchars($editEvent['lieu']) ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="date_debut" class="form-label">Date début *</label>
                                            <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?= htmlspecialchars($editEvent['date_debut']) ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="date_fin" class="form-label">Date fin *</label>
                                            <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?= htmlspecialchars($editEvent['date_fin']) ?>" required>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label for="description" class="form-label">Description</label>
                                            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($editEvent['description']) ?></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="sponsor_id" class="form-label">Sponsor</label>
                                            <select class="form-control" id="sponsor_id" name="sponsor_id">
                                                <option value="">Aucun sponsor</option>
                                                <?php
                                                if (class_exists('SponsorController')) {
                                                    $sponsorsList = SponsorController::listSponsor($conn);
                                                    foreach($sponsorsList as $sponsor): 
                                                ?>
                                               <option value="<?= $sponsor['id'] ?>" 
    <?= (!empty($editEvent['sponsor_id']) && $editEvent['sponsor_id'] == $sponsor['id']) ? 'selected' : '' ?>>
    <?= htmlspecialchars($sponsor['nom'] ?? '') ?> - <?= htmlspecialchars($sponsor['societe'] ?? '') ?>
</option>
                                                <?php 
                                                    endforeach;
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <!-- AJOUTÉ: Champ pour le statut -->
                                        <div class="col-md-6 mb-3">
                                            <label for="is_active" class="form-label">Statut</label>
                                            <select class="form-control" id="is_active" name="is_active">
                                                <option value="1" <?= ($editEvent['is_active'] ?? 1) == 1 ? 'selected' : '' ?>>Actif (visible sur le site)</option>
                                                <option value="0" <?= ($editEvent['is_active'] ?? 1) == 0 ? 'selected' : '' ?>>Inactif (masqué sur le site)</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary">Mettre à jour</button>
                                            <a href="event_dashboard.php" class="btn btn-outline-light">Annuler</a>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <?php else: ?>
                            <!-- Prochain événement important (uniquement actif) -->
                            <?php if ($closestEvent): ?>
                            <div class="bg-secondary rounded p-4 mb-4">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="text-white">Prochain Événement Important</h5>
                                        <h4 class="text-primary"><?= htmlspecialchars($closestEvent['titre']) ?></h4>
                                        <p class="text-light mb-1"><i class="fa fa-map-marker-alt me-2"></i><?= htmlspecialchars($closestEvent['lieu']) ?></p>
                                        <p class="text-light mb-1">
                                            <i class="fa fa-handshake me-2"></i>
                                            <?php if (!empty($closestEvent['sponsor_nom'])): ?>
                                                <?= htmlspecialchars($closestEvent['sponsor_nom']) ?> - <?= htmlspecialchars($closestEvent['sponsor_societe']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">Aucun sponsor</span>
                                            <?php endif; ?>
                                        </p>
                                        <p class="text-light"><i class="fa fa-calendar me-2"></i><?= $closestEvent['date_debut'] ?> → <?= $closestEvent['date_fin'] ?></p>
                                    </div>
                                    <span class="badge badge-upcoming">Prochain</span>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Événements à venir -->
                            <div class="bg-secondary rounded p-4 mb-4">
                                <h5 class="text-white mb-4">Événements à Venir (<?= $totalUpcoming ?>)</h5>
                                
                                <?php 
                                // Filtrer les événements selon le filtre sélectionné
                                $filteredUpcomingEvents = $upcomingEvents;
                                if (isset($_GET['filter'])) {
                                    switch ($_GET['filter']) {
                                        case 'active':
                                            $filteredUpcomingEvents = array_filter($upcomingEvents, fn($e) => $e['is_active'] == 1);
                                            break;
                                        case 'inactive':
                                            $filteredUpcomingEvents = array_filter($upcomingEvents, fn($e) => $e['is_active'] == 0);
                                            break;
                                    }
                                }
                                ?>
                                
                                <?php if(count($filteredUpcomingEvents) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Titre</th>
                                                <th>Période</th>
                                                <th>Lieu</th>
                                                <th>Sponsor</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($filteredUpcomingEvents as $e): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($e['titre']) ?></td>
                                                <td><?= $e['date_debut'] ?> → <?= $e['date_fin'] ?></td>
                                                <td><?= htmlspecialchars($e['lieu']) ?></td>
                                                <td>
                                                    <?php if (!empty($e['sponsor_nom'])): ?>
                                                        <?= htmlspecialchars($e['sponsor_nom']) ?> - <?= htmlspecialchars($e['sponsor_societe']) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Aucun sponsor</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($e['is_active'] == 1): ?>
                                                        <span class="badge badge-upcoming"><i class="fa fa-check me-1"></i>Actif</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-inactive"><i class="fa fa-ban me-1"></i>Inactif</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-action-group">
                                                        <a class="btn btn-sm btn-primary" href="event_dashboard.php?action=edit&id=<?= $e['id'] ?>" title="Modifier">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                        <a class="btn btn-sm <?= $e['is_active'] ? 'btn-warning' : 'btn-success' ?>" 
                                                           href="event_dashboard.php?action=toggle_status&id=<?= $e['id'] ?>" 
                                                           onclick="return confirm('Voulez-vous vraiment <?= $e['is_active'] ? 'désactiver' : 'activer' ?> cet événement ?')"
                                                           title="<?= $e['is_active'] ? 'Désactiver' : 'Activer' ?>">
                                                            <i class="fa <?= $e['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>
                                                        </a>
                                                        <a class="btn btn-sm btn-danger" href="event_dashboard.php?action=delete&id=<?= $e['id'] ?>" 
                                                           onclick="return confirm('Voulez-vous vraiment supprimer cet événement ?')" title="Supprimer">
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
                                    <i class="fa fa-calendar fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Aucun événement à venir pour le moment.</p>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Événements terminés -->
                            <div class="bg-secondary rounded p-4">
                                <h5 class="text-white mb-4">Événements Terminés (<?= $totalPast ?>)</h5>
                                
                                <?php 
                                // Filtrer les événements selon le filtre sélectionné
                                $filteredPastEvents = $pastEvents;
                                if (isset($_GET['filter'])) {
                                    switch ($_GET['filter']) {
                                        case 'active':
                                            $filteredPastEvents = array_filter($pastEvents, fn($e) => $e['is_active'] == 1);
                                            break;
                                        case 'inactive':
                                            $filteredPastEvents = array_filter($pastEvents, fn($e) => $e['is_active'] == 0);
                                            break;
                                    }
                                }
                                ?>
                                
                                <?php if(count($filteredPastEvents) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Titre</th>
                                                <th>Période</th>
                                                <th>Lieu</th>
                                                <th>Sponsor</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($filteredPastEvents as $e): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($e['titre']) ?></td>
                                                <td><?= $e['date_debut'] ?> → <?= $e['date_fin'] ?></td>
                                                <td><?= htmlspecialchars($e['lieu']) ?></td>
                                                <td>
                                                    <?php if (!empty($e['sponsor_nom'])): ?>
                                                        <?= htmlspecialchars($e['sponsor_nom']) ?> - <?= htmlspecialchars($e['sponsor_societe']) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Aucun sponsor</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($e['is_active'] == 1): ?>
                                                        <span class="badge badge-past"><i class="fa fa-check me-1"></i>Terminé (Actif)</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-inactive"><i class="fa fa-ban me-1"></i>Terminé (Inactif)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-action-group">
                                                        <a class="btn btn-sm btn-primary" href="event_dashboard.php?action=edit&id=<?= $e['id'] ?>" title="Modifier">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                        <a class="btn btn-sm <?= $e['is_active'] ? 'btn-warning' : 'btn-success' ?>" 
                                                           href="event_dashboard.php?action=toggle_status&id=<?= $e['id'] ?>" 
                                                           onclick="return confirm('Voulez-vous vraiment <?= $e['is_active'] ? 'désactiver' : 'activer' ?> cet événement ?')"
                                                           title="<?= $e['is_active'] ? 'Désactiver' : 'Activer' ?>">
                                                            <i class="fa <?= $e['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>
                                                        </a>
                                                        <a class="btn btn-sm btn-danger" href="event_dashboard.php?action=delete&id=<?= $e['id'] ?>" 
                                                           onclick="return confirm('Voulez-vous vraiment supprimer cet événement ?')" title="Supprimer">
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
                                    <i class="fa fa-history fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Aucun événement terminé pour le moment.</p>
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

    <!-- Template Javascript -->
    <script src="cntrlsaisie.js"></script>

    <script>
        // Script pour gérer les fonctionnalités
        $(document).ready(function() {
            // Cacher le spinner après le chargement
            setTimeout(function() {
                $('#spinner').removeClass('show');
            }, 500);
            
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

            // AJOUTÉ: Confirmation pour l'activation/désactivation
            $(document).on('click', 'a[href*="toggle_status"]', function(e) {
                if (!confirm('Êtes-vous sûr de vouloir changer le statut de cet événement ?')) {
                    e.preventDefault();
                }
            });
        });
        
    </script>
</body>
</html>