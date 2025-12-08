<?php
include '../../controller/DonationD.php';

$donationD = new DonationD();

// Vérifier si l'ID est passé dans l'URL
if (isset($_GET["id"])) {
    $id_donation = $_GET["id"];
    
    // Récupérer les détails du don
    $tab = $donationD->afficherDonation($id_donation);

    if (count($tab) > 0) {
        $donation = $tab[0];
    } else {
        echo "Donation non trouvée.";
        exit();
    }
} else {
    echo "ID manquant dans l'URL.";
    exit();
}

// Récupérer la liste des équipements pour le select
$equipements = $donationD->listEquipements();

// Vérifier si le formulaire a été soumis
if (isset($_POST["update"])) {

    $new_nom = $_POST["nom"];
    $new_montant = $_POST["montant"];
    $new_date_don = $_POST["date_don"];
    $new_status = $_POST["status"];
    $new_equipement = $_POST["equipement"];

    // Mise à jour via le contrôleur
    $donationD->updateDonation(
        $id_donation,
        $new_nom,
        $new_montant,
        $new_date_don,
        $new_status,
        $new_equipement
    );

    // Redirection
    header("Location: listdonation.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Futurix - Dashboard</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <!-- Favicon -->
    <link href="darkpan-1.0.0/img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@500;700&display=swap"
        rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="darkpan-1.0.0/lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="darkpan-1.0.0/lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />

    <!-- Customized Bootstrap Stylesheet -->
    <link href="darkpan-1.0.0/css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="darkpan-1.0.0/css/style.css" rel="stylesheet">

    <!-- Custom Styles to Override Cyan to Red -->
    <style>
        /* Override all primary colors from cyan to red */
        :root {
            --primary: #EB1616 !important;
        }

        /* Text colors */
        .text-primary,
        h3.text-primary,
        h6.text-primary,
        .text-info,
        a,
        a:hover,
        a:focus,
        a:visited {
            color: #EB1616 !important;
        }

        /* Navbar brand */
        .navbar-brand h3,
        .navbar-brand h3 i,
        .navbar-brand h2,
        .navbar-brand h2 i {
            color: #EB1616 !important;
        }

        /* Navigation links */
        .sidebar .navbar .navbar-nav .nav-link:hover,
        .sidebar .navbar .navbar-nav .nav-link.active {
            color: #EB1616 !important;
            border-color: #EB1616 !important;
        }

        .content .navbar .navbar-nav .nav-link:hover,
        .content .navbar .navbar-nav .nav-link.active {
            color: #EB1616 !important;
        }

        /* Icons */
        .fa.text-primary,
        i.text-primary,
        .fa-3x.text-primary {
            color: #EB1616 !important;
        }

        /* Buttons */
        .btn-primary {
            background-color: #EB1616 !important;
            border-color: #EB1616 !important;
            color: #fff !important;
        }

        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color: #c91414 !important;
            border-color: #c91414 !important;
            color: #fff !important;
        }

        /* Spinner */
        .spinner-border.text-primary {
            color: #EB1616 !important;
            border-color: #EB1616 transparent #EB1616 transparent !important;
        }

        /* Back to top button */
        .back-to-top {
            background-color: #EB1616 !important;
            border-color: #EB1616 !important;
        }

        .back-to-top:hover {
            background-color: #c91414 !important;
            border-color: #c91414 !important;
        }
    </style>
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Spinner Start -->
        <div id="spinner"
            class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
        <!-- Spinner End -->


        <!-- Sidebar Start -->
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="dashboard.html" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-hashtag me-2"></i>Futurix</h3>
                </a>
                <div class="navbar-nav w-100">
                    <a href="dashboard.html" class="nav-item nav-link active"><i
                            class="fa fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="listdonation.php" class="nav-item nav-link"><i class="fa fa-heart me-2"></i>Donations </a>





                    <a href="listequipement.php" class="nav-item nav-link"><i
                            class="fa fa-check-circle me-2"></i>Equipements</a>



                    <a href="donations.html?status=pending" class="nav-item nav-link"><i
                            class="fa fa-clock me-2"></i>Idées en attente</a>
                    <a href="donations.html?status=rejected" class="nav-item nav-link"><i
                            class="fa fa-times-circle me-2"></i>Idées rejetées</a>
                    <a href="analytics.html" class="nav-item nav-link"><i class="fa fa-chart-bar me-2"></i>Analytics</a>
                </div>
            </nav>
        </div>
        <!-- Sidebar End -->


        <!-- Content Start -->
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="dashboard.html" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-hashtag"></i></h2>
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
                            <i class="fa fa-bell me-lg-2"></i>
                            <span class="d-none d-lg-inline-flex">Notifications</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <h6 class="fw-normal mb-0">Nouveau don reçu</h6>
                                <small>Il y a 15 minutes</small>
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item text-center">Voir toutes les notifications</a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->


            <!-- Sale & Revenue Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-chart-line fa-3x text-primary"></i>
                            <div class="ms-3">
                                <p class="mb-2">Total Dons</p>
                                <h6 class="mb-0" id="totalDonations">0</h6>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-chart-bar fa-3x text-primary"></i>
                            <div class="ms-3">
                                <p class="mb-2">Montant Total</p>
                                <h6 class="mb-0" id="totalAmount">€0</h6>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-chart-area fa-3x text-primary"></i>
                            <div class="ms-3">
                                <p class="mb-2">Approuvés</p>
                                <h6 class="mb-0" id="approvedCount">0</h6>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                            <i class="fa fa-chart-pie fa-3x text-primary"></i>
                            <div class="ms-3">
                                <p class="mb-2">En Attente</p>
                                <h6 class="mb-0" id="pendingCount">0</h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Sale & Revenue End -->














            <body class="bg-dark text-white">

<div class="container mt-5">
    <div class="col-md-8 mx-auto">
        <div class="card bg-secondary text-white shadow-lg p-4">
            <div class="card-header text-center bg-warning text-dark rounded-top">
                <h4 class="mb-0">Modifier Donation</h4>
            </div>
            <div class="card-body">

                <form id="donationForm" method="POST">

                    <!-- Nom -->
                    <div class="mb-3">
                        <label class="form-label">Nom du donateur *</label>
                        <input type="text" class="form-control bg-dark text-white border-warning" id="nom" name="nom" value="<?= htmlspecialchars($donation['nom']); ?>">
                        <div class="text-danger small mt-1" id="error-nom"></div>
                    </div>

                    <!-- Montant -->
                    <div class="mb-3">
                        <label class="form-label">Montant (DT) *</label>
                        <input type="number" class="form-control bg-dark text-white border-warning" id="montant" name="montant" value="<?= htmlspecialchars($donation['montant']); ?>">
                        <div class="text-danger small mt-1" id="error-montant"></div>
                    </div>

                    <!-- Date -->
                    <div class="mb-3">
                        <label class="form-label">Date du don *</label>
                        <input type="date" class="form-control bg-dark text-white border-warning" id="date_don" name="date_don" value="<?= htmlspecialchars($donation['date_don']); ?>">
                        <div class="text-danger small mt-1" id="error-date"></div>
                    </div>

                    <!-- Statut -->
                    <div class="mb-3">
                        <label class="form-label">Statut *</label>
                        <select class="form-select bg-dark text-white border-warning" id="status" name="status">
                            <option value="">-- Choisir un statut --</option>
                            <option value="en attente" <?= $donation['status'] == 'en attente' ? 'selected' : ''; ?>>En attente</option>
                            <option value="validé" <?= $donation['status'] == 'validé' ? 'selected' : ''; ?>>Validé</option>
                            <option value="annulé" <?= $donation['status'] == 'annulé' ? 'selected' : ''; ?>>Annulé</option>
                        </select>
                        <div class="text-danger small mt-1" id="error-status"></div>
                    </div>

                    <!-- Équipement -->
                    <div class="mb-3">
                        <label class="form-label">Équipement associé (optionnel)</label>
                        <select class="form-select bg-dark text-white border-warning" id="equipement" name="equipement">
                            <option value="">-- Aucun équipement --</option>
                            <?php foreach ($equipements as $e): ?>
                                <option value="<?= $e['id_equipement']; ?>" <?= $e['id_equipement'] == $donation['equipement'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($e['materiel']); ?> (ID: <?= $e['id_equipement']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" name="update" class="btn btn-warning px-5 shadow-sm">Modifier</button>
                        <a href="listdonation.php" class="btn btn-light px-4 shadow-sm">Annuler</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .form-control:focus, .form-select:focus {
        border-color: #f39c12 !important;
        box-shadow: 0 0 6px rgba(243, 156, 18, 0.4);
        background-color: #2c3e50 !important;
        color: #fff !important;
    }
    .btn-warning {
        background-color: #f39c12;
        border: 1px solid #e67e22;
        color: #fff;
        font-weight: 600;
        transition: 0.3s;
    }
    .btn-warning:hover {
        background-color: #e67e22;
        border-color: #d35400;
    }
    .btn-light {
        background-color: #f8f9fa;
        color: #2c3e50;
        font-weight: 500;
        transition: 0.3s;
    }
    .btn-light:hover {
        background-color: #e2e6ea;
    }
</style>

<script>
// JS Validation avancée
document.getElementById('donationForm').addEventListener('submit', function(e) {
    let valid = true;

    const nom = document.getElementById('nom').value.trim();
    const montant = document.getElementById('montant').value.trim();
    const date_don = document.getElementById('date_don').value;
    const status = document.getElementById('status').value.trim();

    document.getElementById('error-nom').innerText = '';
    document.getElementById('error-montant').innerText = '';
    document.getElementById('error-date').innerText = '';
    document.getElementById('error-status').innerText = '';

    if (nom.length < 5) {
        document.getElementById('error-nom').innerText = 'Le nom doit contenir au moins 5 caractères.';
        valid = false;
    }
    if (montant === '' || isNaN(montant) || parseFloat(montant) <= 0) {
        document.getElementById('error-montant').innerText = 'Le montant doit être un nombre supérieur à 0.';
        valid = false;
    }
    if (date_don === '') {
        document.getElementById('error-date').innerText = 'La date du don est requise.';
        valid = false;
    } else {
        const today = new Date();
        today.setHours(0,0,0,0);
        const selectedDate = new Date(date_don);
        if (selectedDate < today) {
            document.getElementById('error-date').innerText = 'La date du don doit être aujourd\'hui ou ultérieure.';
            valid = false;
        }
    }
    if (status === '') {
        document.getElementById('error-status').innerText = 'Veuillez choisir un statut.';
        valid = false;
    }

    if (!valid) e.preventDefault();
});
</script>

</body>














            <!-- Footer Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#">Futurix</a>, Tous droits réservés.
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
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="darkpan-1.0.0/lib/chart/chart.min.js"></script>
    <script src="darkpan-1.0.0/lib/easing/easing.min.js"></script>
    <script src="darkpan-1.0.0/lib/waypoints/waypoints.min.js"></script>
    <script src="darkpan-1.0.0/lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="darkpan-1.0.0/lib/tempusdominus/js/moment.min.js"></script>
    <script src="darkpan-1.0.0/lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="darkpan-1.0.0/lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>

    <!-- Template Javascript -->
    <script src="darkpan-1.0.0/js/main.js"></script>

    <!-- Custom Dashboard Script -->
    <script>
        const API = '../../controller/donationController.php';

        // Load dashboard statistics
        async function loadDashboardStats() {
            try {
                const res = await fetch(`${API}?action=analytics_global`);
                const data = await res.json();

                document.getElementById('totalDonations').textContent = data.total_donations || 0;
                document.getElementById('totalAmount').textContent = `€${Number(data.total_amount || 0).toFixed(2)}`;
                document.getElementById('approvedCount').textContent = data.approved_count || 0;
                document.getElementById('pendingCount').textContent = data.pending_count || 0;
            } catch (e) {
                console.error('Error loading dashboard stats:', e);
            }
        }

        // Load recent donations
        async function loadRecentDonations() {
            try {
                const res = await fetch(`${API}?action=list`);
                const donations = await res.json();

                const tbody = document.getElementById('recentDonationsTable');
                tbody.innerHTML = '';

                // Show only the 5 most recent donations
                const recentDonations = donations.slice(0, 5);

                if (recentDonations.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Aucun don trouvé</td></tr>';
                    return;
                }

                recentDonations.forEach(don => {
                    const row = document.createElement('tr');
                    const statusBadge = don.statut === 'approved' ?
                        '<span class="badge bg-success">Approuvé</span>' :
                        '<span class="badge bg-warning">En attente</span>';

                    row.innerHTML = `
                        <td>${don.id}</td>
                        <td>${don.date_don || 'N/A'}</td>
                        <td>${don.nom || 'Anonyme'}</td>
                        <td>€${Number(don.montant || 0).toFixed(2)}</td>
                        <td>${don.type_don === 'argent' ? '💰 Argent' : '📦 Matériel'}</td>
                        <td>${statusBadge}</td>
                        <td><a class="btn btn-sm btn-primary" href="donations.html">Détail</a></td>
                    `;
                    tbody.appendChild(row);
                });
            } catch (e) {
                console.error('Error loading recent donations:', e);
                document.getElementById('recentDonationsTable').innerHTML =
                    '<tr><td colspan="7" class="text-center text-danger">Erreur de chargement</td></tr>';
            }
        }

        // Initialize charts with real data
        async function loadCharts() {
            try {
                const res = await fetch(`${API}?action=list`);
                const donations = await res.json();

                // Group donations by month for the bar chart
                const monthCounts = {};
                const monthNames = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];

                donations.forEach(don => {
                    if (don.date_don) {
                        const date = new Date(don.date_don);
                        const monthKey = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
                        monthCounts[monthKey] = (monthCounts[monthKey] || 0) + 1;
                    }
                });

                // Get last 6 months or all available months
                const sortedMonths = Object.keys(monthCounts).sort().slice(-6);
                const monthLabels = sortedMonths.map(m => {
                    const [year, month] = m.split('-');
                    return `${monthNames[parseInt(month) - 1]} ${year}`;
                });
                const monthData = sortedMonths.map(m => monthCounts[m]);

                // Bar chart - Donations per month
                var ctx1 = $("#worldwide-sales").get(0).getContext("2d");
                var myChart1 = new Chart(ctx1, {
                    type: "bar",
                    data: {
                        labels: monthLabels.length > 0 ? monthLabels : ["Aucune donnée"],
                        datasets: [{
                            label: "Dons par mois",
                            data: monthData.length > 0 ? monthData : [0],
                            backgroundColor: "rgba(235, 22, 22, .7)"
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true
                    }
                });

                // Doughnut chart - Donations by type
                const moneyDonations = donations.filter(d => d.type_don === 'argent').length;
                const materialDonations = donations.filter(d => d.type_don === 'materiel').length;

                var ctx2 = $("#salse-revenue").get(0).getContext("2d");
                var myChart2 = new Chart(ctx2, {
                    type: "doughnut",
                    data: {
                        labels: ["Argent", "Matériel"],
                        datasets: [{
                            data: [moneyDonations, materialDonations],
                            backgroundColor: [
                                "rgba(235, 22, 22, .7)",
                                "rgba(235, 22, 22, .3)"
                            ]
                        }]
                    },
                    options: {
                        responsive: true
                    }
                });
            } catch (e) {
                console.error('Error loading charts:', e);
            }
        }

        // Load all data on page load
        loadDashboardStats();
        loadRecentDonations();
        loadCharts();
    </script>
</body>

</html>






