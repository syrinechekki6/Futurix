
<?php
include '../../controller/EquipementE.php';

// Instancier le contrôleur Equipement
$equipementE = new EquipementE();
$list = $equipementE->listEquipements();




// stattttttttttttttttt
// Calcul statistiques
$totalEquipements = count($list);
$totalQuantite = array_sum(array_column($list, 'quantite'));
$quantiteMoyenne = $totalEquipements ? round($totalQuantite / $totalEquipements, 2) : 0;

// Matériel le plus et le moins abondant
$quantites = array_column($list, 'quantite', 'materiel');
$maxEquip = $quantites ? array_search(max($quantites), $quantites) : '-';
$minEquip = $quantites ? array_search(min($quantites), $quantites) : '-';

// Pour graphiques
$labels = array_keys($quantites);
$data = array_values($quantites);
$labelsJson = json_encode($labels);
$dataJson = json_encode($data);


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


            






            <!-- Liste des Équipements -->
<div class="container-fluid pt-4 px-4">
    <div class="bg-dark text-center rounded p-4" style="border: 1px solid #444;">

        <!-- En-tête -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
            <h6 class="mb-0" style="color:#f1f1f1; font-weight:600;">Équipements</h6>

            <!-- Bouton Ajouter -->
            <a href="addequipement.php" class="btn btn-success btn-sm" style="font-weight:600; transition:0.3s;">
                + Ajouter
            </a>
        </div>

        <!-- Tableau responsive -->
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0" style="color:#f1f1f1; border-color:#555;">
                <thead>
                    <tr style="background:#1f1f1f; color:#ffffff;">
                        <th scope="col">ID</th>
                        <th scope="col">Matériel</th>
                        <th scope="col">Description</th>
                        <th scope="col">Quantité</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($list)) { ?>
                        <?php foreach ($list as $equip) { ?>
                            <tr style="border-bottom:1px solid #444;">
                                <td><?= htmlspecialchars($equip['id_equipement']); ?></td>
                                <td><?= htmlspecialchars($equip['materiel']); ?></td>
                                <td><?= htmlspecialchars($equip['description']); ?></td>
                                <td><?= htmlspecialchars($equip['quantite']); ?></td>
                                <td class="d-flex gap-2">
                                    <!-- Modifier -->
                                    <a class="btn btn-warning btn-sm px-2" 
                                    href="updateequipement.php?id=<?= $equip['id_equipement']; ?>">
                                        Modifier
                                    </a>

                                    <!-- Supprimer -->
                                    <a class="btn btn-danger btn-sm px-2" 
                                    href="deleteequipement.php?id=<?= $equip['id_equipement']; ?>" 
                                    onclick="return confirm('Voulez-vous vraiment supprimer cet équipement ?');"
                                    style="background-color:#e74c3c; border:1px solid #c0392b; color:white; font-weight:600;">
                                        Supprimer
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="5" class="text-center" style="color:#bbb;">Aucun équipement disponible.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* Hover ligne */
.table-hover tbody tr:hover {
    background-color: rgba(255,255,255,0.05);
    transition: background 0.3s;
}

/* Boutons */
.btn-success:hover { background-color: #28a745cc; }
.btn-warning:hover { background-color: #ffc107cc; }
.btn-danger:hover { background-color: #dc3545cc; }

/* Badge personnalisé si nécessaire */
.badge {
    font-size: 0.85rem;
    font-weight:600;
}

/* Responsive pour petits écrans */
@media (max-width:768px) {
    .d-flex.gap-2 {
        flex-direction: column;
    }
}

/* Bouton Supprimer plus visible sur fond sombre */
.btn-danger {
    background-color: #e74c3c;
    border: 1px solid #c0392b;
    color: #fff;
    font-weight: 600;
    transition: 0.3s;
}

.btn-danger:hover {
    background-color: #c0392b;
    border-color: #96281b;
    color: #fff;
}
</style>


<!-- Section Statistiques -->
<div class="mt-5 p-4 bg-dark rounded" style="border:1px solid #444;">
    <h5 class="text-white mb-4" style="font-weight:600;">Statistiques Professionnelles Équipements</h5>

    <!-- Cartes Résumé -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-3 col-6">
            <div class="p-3 bg-secondary rounded shadow-sm">
                <h6>Total Équipements</h6>
                <p class="fs-4 text-success fw-bold"><?= $totalEquipements ?></p>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 bg-secondary rounded shadow-sm">
                <h6>Total Quantité</h6>
                <p class="fs-4 text-info fw-bold"><?= $totalQuantite ?></p>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 bg-secondary rounded shadow-sm">
                <h6>Quantité Moyenne</h6>
                <p class="fs-4 text-warning fw-bold"><?= $quantiteMoyenne ?></p>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-3 bg-secondary rounded shadow-sm">
                <h6>Max / Min Matériel</h6>
                <p class="fs-6 text-light mb-1"><strong>Max:</strong> <?= $maxEquip ?></p>
                <p class="fs-6 text-light"><strong>Min:</strong> <?= $minEquip ?></p>
            </div>
        </div>
    </div>

    <!-- Graphiques -->
    <div class="row g-3">
        <div class="col-md-6 mb-3">
            <div class="p-3 bg-secondary rounded shadow-sm">
                <h6 class="text-white mb-3">Répartition Quantité (Barres)</h6>
                <canvas id="equipBarChart" height="200"></canvas>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="p-3 bg-secondary rounded shadow-sm">
                <h6 class="text-white mb-3">Répartition Quantité (Camembert)</h6>
                <canvas id="equipPieChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const labels = <?= $labelsJson ?>;
const data = <?= $dataJson ?>;

// Bar Chart
const ctxBar = document.getElementById('equipBarChart').getContext('2d');
new Chart(ctxBar, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Quantité',
            data: data,
            backgroundColor: 'rgba(54, 162, 235, 0.7)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            title: { display: true, text: 'Quantité par matériel', color:'#fff', font:{size:14,weight:'600'} }
        },
        scales: {
            x: { ticks: { color:'#fff' }, grid: { color:'rgba(255,255,255,0.1)' } },
            y: { ticks: { color:'#fff' }, grid: { color:'rgba(255,255,255,0.1)' }, beginAtZero: true }
        }
    }
});

// Pie Chart
const ctxPie = document.getElementById('equipPieChart').getContext('2d');
new Chart(ctxPie, {
    type: 'pie',
    data: {
        labels: labels,
        datasets: [{
            label: 'Quantité',
            data: data,
            backgroundColor: [
                '#1f77b4','#ff7f0e','#2ca02c','#d62728','#9467bd','#8c564b','#e377c2','#7f7f7f'
            ],
            borderColor: '#2c3e50',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position:'bottom', labels:{color:'#fff'} },
            title: { display: true, text: 'Répartition des équipements', color:'#fff', font:{size:14,weight:'600'} }
        }
    }
});
</script>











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