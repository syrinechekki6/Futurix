<?php
session_start();

$host = 'localhost';
$dbname = 'futurix4';
$username = 'root';
$password = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} 
catch(PDOException $e)
{
    die("Erreur connexion : " . $e->getMessage());
}

// Récupération des statistiques par jour de la semaine (AVANT la vérification de session)
// pour permettre l'accès via AJAX
if(isset($_GET['stats']) && $_GET['stats'] === 'weekly'){
    try {
        // Vérifier si l'utilisateur est connecté pour les stats
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Non autorisé']);
            exit;
        }
        
        // Vérifier si la colonne date_soumission existe
        $checkColumn = $pdo->query("SHOW COLUMNS FROM idee LIKE 'date_soumission'");
        $columnExists = $checkColumn->rowCount() > 0;
        
        if (!$columnExists) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'La colonne date_soumission n\'existe pas. Veuillez exécuter le script add_date_soumission_field.sql']);
            exit;
        }
        
        // Récupérer TOUTES les soumissions groupées par jour (simplifié et robuste)
        $stmt = $pdo->query("
            SELECT 
                DATE(date_soumission) as submission_date,
                COUNT(*) as count
            FROM idee 
            WHERE date_soumission IS NOT NULL 
            GROUP BY DATE(date_soumission)
            ORDER BY submission_date DESC
            LIMIT 30
        ");
        
        $allResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Créer un tableau avec les 7 derniers jours
        $today = new DateTime();
        $weekData = [];
        $dayNamesFr = [
            'Sunday' => 'Dimanche',
            'Monday' => 'Lundi', 
            'Tuesday' => 'Mardi',
            'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',
            'Friday' => 'Vendredi',
            'Saturday' => 'Samedi'
        ];
        
        // Créer un tableau associatif avec les dates et leurs counts
        $dataByDate = [];
        foreach($allResults as $row) {
            if(isset($row['submission_date'])) {
                $dataByDate[$row['submission_date']] = (int)$row['count'];
            }
        }
        
        // Remplir les 7 derniers jours
        for($i = 6; $i >= 0; $i--){
            $date = clone $today;
            $date->modify("-$i days");
            $dateOnly = $date->format('Y-m-d');
            
            // Obtenir le nom du jour en français
            $dayOfWeek = (int)$date->format('w'); // 0 = Dimanche, 1 = Lundi, etc.
            $dayNames = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
            $dayName = $dayNames[$dayOfWeek];
            
            $weekData[] = [
                'day' => $dayName,
                'date' => $dateOnly,
                'count' => isset($dataByDate[$dateOnly]) ? $dataByDate[$dateOnly] : 0
            ];
        }
        
        header('Content-Type: application/json');
        echo json_encode($weekData);
        exit;
    } catch(Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
        exit;
    }
}

// Fonction pour envoyer un email via Gmail SMTP (utilise uniquement les fonctions natives PHP)
function sendEmailViaOutlook($to, $subject, $message) {
    // Charger la configuration email
    $configFile = __DIR__ . '/email_config.php';
    if (file_exists($configFile)) {
        include $configFile;
    } else {
        error_log("Fichier email_config.php non trouvé!");
        return false;
    }
    
    // Utiliser les valeurs de la config ou valeurs par défaut
    $from = isset($smtp_from) ? $smtp_from : 'chekkisyrine@gmail.com';
    $fromName = isset($smtp_from_name) ? $smtp_from_name : 'Futurix';
    $smtp_host = isset($smtp_host) ? $smtp_host : 'smtp.gmail.com';
    $smtp_port = isset($smtp_port) ? $smtp_port : 587;
    $smtp_user = isset($smtp_user) ? $smtp_user : 'chekkisyrine@gmail.com';
    $smtp_pass = isset($smtp_pass) ? $smtp_pass : '';
    
    // Vérifier que le mot de passe est configuré
    if (empty($smtp_pass)) {
        error_log("SMTP Password non configuré pour EmailServiceSMTP");
        return false;
    }
    
    // Log avant envoi
    error_log("Tentative d'envoi email Gmail - De: $from, Vers: $to, Sujet: $subject");
    
    // Utiliser stream_socket_client pour une meilleure gestion TLS
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ]);
    
    $smtp = @stream_socket_client(
        "tcp://$smtp_host:$smtp_port",
        $errno,
        $errstr,
        30,
        STREAM_CLIENT_CONNECT,
        $context
    );
    
    if (!$smtp) {
        error_log("Erreur SMTP connexion: $errstr ($errno)");
        return false;
    }
    
    // Lire la réponse initiale du serveur
    $response = fgets($smtp, 515);
    if (substr($response, 0, 3) != '220') {
        fclose($smtp);
        error_log("Erreur SMTP: Réponse initiale invalide: $response");
        return false;
    }
    
    // Envoyer EHLO
    fputs($smtp, "EHLO " . gethostname() . "\r\n");
    $response = '';
    while ($line = fgets($smtp, 515)) {
        $response .= $line;
        if (substr($line, 3, 1) == ' ') break;
    }
    
    // Démarrer TLS
    fputs($smtp, "STARTTLS\r\n");
    $response = fgets($smtp, 515);
    if (substr($response, 0, 3) != '220') {
        fclose($smtp);
        error_log("Erreur SMTP STARTTLS: $response");
        return false;
    }
    
    // Activer le cryptage TLS
    $crypto_method = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
    if (defined('STREAM_CRYPTO_METHOD_TLS_CLIENT')) {
        $crypto_method = STREAM_CRYPTO_METHOD_TLS_CLIENT;
    }
    
    if (!@stream_socket_enable_crypto($smtp, true, $crypto_method)) {
        fclose($smtp);
        error_log("Erreur SMTP: Échec du cryptage TLS");
        return false;
    }
    
    // Ré-envoyer EHLO après TLS
    fputs($smtp, "EHLO " . gethostname() . "\r\n");
    $response = '';
    while ($line = fgets($smtp, 515)) {
        $response .= $line;
        if (substr($line, 3, 1) == ' ') break;
    }
    
    // Essayer AUTH LOGIN avec le mot de passe d'application
    fputs($smtp, "AUTH LOGIN\r\n");
    $response = fgets($smtp, 515);
    if (substr($response, 0, 3) != '334') {
        fclose($smtp);
        error_log("Erreur SMTP AUTH LOGIN: $response");
        return false;
    }
    
    // Envoyer l'utilisateur
    fputs($smtp, base64_encode($smtp_user) . "\r\n");
    $response = fgets($smtp, 515);
    if (substr($response, 0, 3) != '334') {
        fclose($smtp);
        error_log("Erreur SMTP USER: $response");
        return false;
    }
    
    // Envoyer le mot de passe d'application
    fputs($smtp, base64_encode($smtp_pass) . "\r\n");
    $response = fgets($smtp, 515);
    
    if (substr($response, 0, 3) != '235') {
        fclose($smtp);
        error_log("Authentification échouée: $response");
        error_log("Détails debug: User=$smtp_user, Pass configuré=" . (empty($smtp_pass) ? 'NON' : 'OUI'));
        return false;
    }
    
    error_log("Authentification réussie!");
    
    // MAIL FROM
    fputs($smtp, "MAIL FROM: <$from>\r\n");
    $response = fgets($smtp, 515);
    if (substr($response, 0, 3) != '250') {
        fclose($smtp);
        error_log("Erreur SMTP MAIL FROM: $response");
        return false;
    }
    
    // RCPT TO
    fputs($smtp, "RCPT TO: <$to>\r\n");
    $response = fgets($smtp, 515);
    if (substr($response, 0, 3) != '250') {
        fclose($smtp);
        error_log("Erreur SMTP RCPT TO: $response");
        return false;
    }
    
    // DATA
    fputs($smtp, "DATA\r\n");
    $response = fgets($smtp, 515);
    if (substr($response, 0, 3) != '354') {
        fclose($smtp);
        error_log("Erreur SMTP DATA: $response");
        return false;
    }
    
    // En-têtes et message
    $headers = "From: $fromName <$from>\r\n";
    $headers .= "To: <$to>\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    fputs($smtp, $headers . "\r\n" . $message . "\r\n.\r\n");
    $response = fgets($smtp, 515);
    
    // QUIT
    fputs($smtp, "QUIT\r\n");
    fclose($smtp);
    
    if (substr($response, 0, 3) == '250') {
        error_log("Email envoyé avec succès vers: $to");
        return true;
    } else {
        error_log("Erreur SMTP envoi: $response");
        return false;
    }
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login1.php');
    exit;
}

// CORRECTION: Gestion unifiée des requêtes POST
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    
    // Gestion du changement de statut
    if(isset($data['id'], $data['statut'])){
        $id = intval($data['id']);
        $nouveauStatut = $data['statut'];
        
        // Récupérer l'email et le titre de l'idée avant la mise à jour
        $stmtGet = $pdo->prepare("SELECT email, titre FROM idee WHERE id = ?");
        $stmtGet->execute([$id]);
        $idee = $stmtGet->fetch(PDO::FETCH_ASSOC);
        
        // Mettre à jour le statut
        $stmt = $pdo->prepare("UPDATE idee SET statut = ? WHERE id = ?");
        $stmt->execute([$nouveauStatut, $id]);
        
        // Préparer la réponse
        $response = ['success' => true];
        $emailMessage = '';
        
        // Envoyer un email si le statut est 'Approuvé' ou 'Rejeté' et qu'un email existe
        if (($nouveauStatut === 'Approuvé' || $nouveauStatut === 'Rejeté')) {
            // Log pour débugger
            $emailDebug = "ID: $id, Statut: $nouveauStatut, Email: " . (!empty($idee['email']) ? $idee['email'] : 'VIDE/NULL');
            error_log("Tentative d'envoi d'email - $emailDebug");
            
            if (!empty($idee['email']) && filter_var($idee['email'], FILTER_VALIDATE_EMAIL)) {
                $titreIdea = htmlspecialchars($idee['titre']);
                $statutText = $nouveauStatut === 'Approuvé' ? 'approuvée' : 'rejetée';
                
                $subject = "Votre idée a été $statutText - Futurix";
                $message = "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: linear-gradient(90deg, rgba(13,31,24,0.8), rgba(15,95,55,0.8)); color: white; padding: 20px; text-align: center; }
                        .content { background: #f9f9f9; padding: 30px; border-radius: 5px; margin-top: 20px; }
                        .idea-title { font-weight: bold; color: #0f5f37; font-size: 18px; margin: 15px 0; }
                        .status { padding: 10px 20px; border-radius: 5px; display: inline-block; margin: 10px 0; font-weight: bold; }
                        .approved { background-color: #00ffa0; color: #000; }
                        .rejected { background-color: #ff4d4d; color: #fff; }
                        .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; text-align: center; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>Futurix</h1>
                        </div>
                        <div class='content'>
                            <p>Bonjour,</p>
                            <p>Nous vous informons que votre idée a été <strong>$statutText</strong> par notre équipe.</p>
                            <div class='idea-title'>Titre de votre idée : $titreIdea</div>
                            <div class='status " . ($nouveauStatut === 'Approuvé' ? 'approved' : 'rejected') . "'>Statut : $nouveauStatut</div>
                            " . ($nouveauStatut === 'Approuvé' ? 
                                "<p>Félicitations ! Votre idée a été approuvée et sera prise en compte par notre équipe.</p>" : 
                                "<p>Nous vous remercions de votre contribution. N'hésitez pas à nous soumettre d'autres idées à l'avenir.</p>") . "
                            <p>Cordialement,<br>L'équipe Futurix</p>
                        </div>
                        <div class='footer'>
                            <p>Cet email a été envoyé depuis chekkisyrine@gmail.com</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                // Envoyer l'email
                $emailSent = sendEmailViaOutlook($idee['email'], $subject, $message);
                if ($emailSent) {
                    $emailMessage = "Email envoyé avec succès à " . $idee['email'];
                    error_log("✓ Email envoyé avec succès à: " . $idee['email']);
                } else {
                    $emailMessage = "Erreur: L'email n'a pas pu être envoyé. Vérifiez les logs et la configuration SMTP.";
                    error_log("✗ ÉCHEC envoi email à: " . $idee['email'] . " - Vérifiez la configuration SMTP du serveur");
                }
            } else {
                $emailMessage = "Aucun email trouvé pour cette idée. L'email ne sera pas envoyé.";
                error_log("✗ Email invalide ou vide pour l'idée ID: $id - Titre: " . ($idee['titre'] ?? 'N/A'));
            }
            $response['email_sent'] = isset($emailSent) ? $emailSent : false;
            $response['email_message'] = $emailMessage;
        }
        
        echo json_encode($response);
        exit;
    }
    
    // Gestion de la suppression bidirectionnelle
    // Avec les triggers configurés, supprimer de n'importe quelle table
    // supprimera automatiquement l'autre
    if (isset($data['delete']) && isset($data['id'])) {
        $id = intval($data['id']);
        
        try {
            // Supprimer de idee (le trigger supprimera automatiquement de categorie)
            // OU supprimer de categorie (le trigger supprimera automatiquement de idee)
            // On choisit de supprimer de idee car c'est la table principale
            $stmt = $pdo->prepare("DELETE FROM idee WHERE id = ?");
            $stmt->execute([$id]);

            echo json_encode(['success' => true]);
            exit;
        } catch(Exception $e) {
            // Si erreur, essayer de supprimer de categorie (le trigger supprimera idee)
            try {
                $stmtCat = $pdo->prepare("DELETE FROM categorie WHERE id1 = ?");
                $stmtCat->execute([$id]);
                echo json_encode(['success' => true]);
                exit;
            } catch(Exception $e2) {
                echo json_encode(['success' => false, 'error' => $e2->getMessage()]);
                exit;
            }
        }
    }
}

// CORRECTION: Récupération des données avec jointure correcte
if(isset($_SERVER['HTTP_ACCEPT']) && $_SERVER['HTTP_ACCEPT'] === 'application/json'){
    $stmt = $pdo->query("
        SELECT idee.*, categorie.nom_cat
        FROM idee 
        LEFT JOIN categorie ON idee.id = categorie.id1
        ORDER BY idee.id DESC
    ");
    $idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ajuster l'affichage des catégories pour les cas "Autre"
    foreach($idees as &$idee) {
        if($idee['categorie'] === 'Autre' && !empty($idee['nom_cat'])) {
            $idee['categorie_affichage'] = $idee['nom_cat'];
        } else {
            $idee['categorie_affichage'] = $idee['categorie'];
        }
    }
    
    echo json_encode($idees);
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Futurix - Gestion des Idées</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@500;700&display=swap" rel="stylesheet"> 
    
    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    
    <style>
    .custom-bg { background: rgba(255,255,255,0.02); }
    .custom-border { border: 1px solid rgba(255,255,255,0.05); }
    .bar { height: 16px; border-radius: 8px; overflow: hidden; transition: width 1s ease; }
    .status-approved { color: #00ffa0; }
    .status-pending { color: #ffc107; }
    .status-rejected { color: #ff4d4d; }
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
                    <h3 class="text-primary"><i class="fa fa-lightbulb me-2"></i>Futurix</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <img class="rounded-circle" src="img/syrine.jpeg" alt="Syrine Chekki" style="width: 40px; height: 40px;">
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0">Syrine Chekki</h6>
                        <span>Administratrice</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="#" class="nav-item nav-link active" data-filter="dashboard"><i class="fa fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="#" class="nav-item nav-link" data-filter="all"><i class="fa fa-list me-2"></i>Toutes les idées</a>
                    <a href="#" class="nav-item nav-link" data-filter="Approuvé"><i class="fa fa-check me-2"></i>Idées approuvées</a>
                    <a href="#" class="nav-item nav-link" data-filter="En attente"><i class="fa fa-clock me-2"></i>Idées en attente</a>
                    <a href="#" class="nav-item nav-link" data-filter="Rejeté"><i class="fa fa-times me-2"></i>Idées rejetées</a>
                </div>
            </nav>
        </div>
        <!-- Sidebar End -->

        <!-- Content Start -->
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="index.html" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-lightbulb"></i></h2>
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
                            <img class="rounded-circle me-lg-2" src="img/syrine.jpeg" alt="Syrine Chekki" style="width: 40px; height: 40px;">
                            <span class="d-none d-lg-inline-flex">Syrine Chekki</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">Mon Profil</a>
                            <a href="#" class="dropdown-item">Paramètres</a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->

            <!-- Dashboard View -->
            <div id="dashboardView">
                <!-- Statistics Start -->
                <div class="container-fluid pt-4 px-4">
                    <div class="row g-4">
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-lightbulb fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Total des idées</p>
                                    <h6 class="mb-0" id="totalIdeas">0</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-check fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Approuvées</p>
                                    <h6 class="mb-0" id="approvedIdeas">0</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-clock fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">En attente</p>
                                    <h6 class="mb-0" id="pendingIdeas">0</h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-times fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Rejetées</p>
                                    <h6 class="mb-0" id="rejectedIdeas">0</h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Statistics End -->

                <!-- Progress Bars Start - REMPLACÉ PAR CHART.JS -->
                <div class="container-fluid pt-4 px-4">
                    <div class="row g-4">
                        <div class="col-sm-12">
                            <div class="bg-secondary text-center rounded p-4">
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <h6 class="mb-0">Statistiques des idées</h6>
                                </div>
                                <div class="row text-center">
                                    <div class="col-md-4 mb-3">
                                        <canvas id="approvedChart" width="100" height="100"></canvas>
                                        <div class="mt-2">
                                            <span class="status-approved">Approuvées: <span id="percentApproved">0%</span></span>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <canvas id="pendingChart" width="100" height="100"></canvas>
                                        <div class="mt-2">
                                            <span class="status-pending">En attente: <span id="percentPending">0%</span></span>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <canvas id="rejectedChart" width="100" height="100"></canvas>
                                        <div class="mt-2">
                                            <span class="status-rejected">Rejetées: <span id="percentRejected">0%</span></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Progress Bars End -->

                <!-- Weekly Submissions Chart Start -->
                <div class="container-fluid pt-4 px-4">
                    <div class="row g-4">
                        <div class="col-sm-12">
                            <div class="bg-secondary rounded p-4">
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <h6 class="mb-0 text-white">Soumissions d'idées par jour de la semaine</h6>
                                </div>
                                <div class="chart-container" style="position: relative; height: 400px; width: 100%;">
                                    <canvas id="weeklySubmissionsChart" style="max-height: 400px;"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Weekly Submissions Chart End -->

                <!-- Ideas Table Start -->
                <div class="container-fluid pt-4 px-4">
                    <div class="bg-secondary text-center rounded p-4">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h6 class="mb-0">Toutes les idées</h6>
                        </div>
                        <div class="table-responsive">
                            <table class="table text-start align-middle table-bordered table-hover mb-0">
                                <thead>
                                    <tr class="text-white">
                                        <th scope="col">ID</th>
                                        <th scope="col">Username</th>
                                        <th scope="col">Titre</th>
                                        <th scope="col">Catégorie</th>
                                        <th scope="col">Impact</th>
                                        <th scope="col">Priorité</th>
                                        <th scope="col">Importance</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="dashboardTableBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <!-- Ideas Table End -->
            </div>

            <!-- Table View (Hidden by default) -->
            <div id="tableView" class="container-fluid pt-4 px-4" style="display: none;">
                <div class="bg-secondary text-center rounded p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h6 class="mb-0" id="tableTitle">Toutes les idées</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table text-start align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-white">
                                    <th scope="col">ID</th>
                                    <th scope="col">Username</th>
                                    <th scope="col">Titre</th>
                                    <th scope="col">Catégorie</th>
                                    <th scope="col">Impact</th>
                                    <th scope="col">Priorité</th>
                                    <th scope="col">Importance</th>
                                    <th scope="col">Statut</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        
            <!-- Footer End -->
        </div>

        <!-- Content End -->
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/chart/chart.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/tempusdominus/js/moment.min.js"></script>
    <script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>

    <script>
    let allIdeas = [];
    let charts = {};

    // Fonction pour créer les graphiques circulaires
    function createDonutCharts(approved, pending, rejected, total) {
        const approvedPercent = Math.round((approved/total)*100);
        const pendingPercent = Math.round((pending/total)*100);
        const rejectedPercent = Math.round((rejected/total)*100);

        // Configuration commune pour tous les graphiques
        const chartConfig = {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [100],
                    backgroundColor: ['rgba(0, 0, 0, 0.1)'],
                    borderWidth: 0
                }]
            },
            options: {
                cutout: '70%',
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                },
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        };

        // Détruire les anciens graphiques s'ils existent
        if (charts.approvedChart) charts.approvedChart.destroy();
        if (charts.pendingChart) charts.pendingChart.destroy();
        if (charts.rejectedChart) charts.rejectedChart.destroy();

        // Graphique pour les idées approuvées
        const approvedCtx = document.getElementById('approvedChart').getContext('2d');
        charts.approvedChart = new Chart(approvedCtx, {
            ...chartConfig,
            data: {
                datasets: [{
                    data: [approvedPercent, 100 - approvedPercent],
                    backgroundColor: ['#00ffa0', 'rgba(0, 255, 160, 0.1)'],
                    borderWidth: 0
                }]
            }
        });

        // Graphique pour les idées en attente
        const pendingCtx = document.getElementById('pendingChart').getContext('2d');
        charts.pendingChart = new Chart(pendingCtx, {
            ...chartConfig,
            data: {
                datasets: [{
                    data: [pendingPercent, 100 - pendingPercent],
                    backgroundColor: ['#ffc107', 'rgba(255, 193, 7, 0.1)'],
                    borderWidth: 0
                }]
            }
        });

        // Graphique pour les idées rejetées
        const rejectedCtx = document.getElementById('rejectedChart').getContext('2d');
        charts.rejectedChart = new Chart(rejectedCtx, {
            ...chartConfig,
            data: {
                datasets: [{
                    data: [rejectedPercent, 100 - rejectedPercent],
                    backgroundColor: ['#ff4d4d', 'rgba(255, 77, 77, 0.1)'],
                    borderWidth: 0
                }]
            }
        });
    }

    function loadIdeas() {
      fetch('backoffice.php', { headers: { 'Accept': 'application/json' } })
        .then(resp => resp.json())
        .then(data => { 
          allIdeas = data; 
          updateDashboard();
          loadDashboardTable();
        })
        .catch(err => console.error(err));
    }

    // Fonction pour charger et afficher le graphique des soumissions hebdomadaires
    function loadWeeklySubmissionsChart() {
      const canvas = document.getElementById('weeklySubmissionsChart');
      if (!canvas) {
        console.error('Canvas weeklySubmissionsChart non trouvé');
        return;
      }
      
      fetch('backoffice.php?stats=weekly')
        .then(resp => {
          console.log('Réponse reçue, status:', resp.status);
          if (!resp.ok) {
            return resp.text().then(text => {
              console.error('Erreur HTTP:', text);
              throw new Error('Erreur HTTP: ' + resp.status + ' - ' + text);
            });
          }
          return resp.json();
        })
        .then(data => {
          console.log('Données reçues:', data);
          
          // Vérifier si c'est une erreur
          if (data.error) {
            console.error('Erreur du serveur:', data.error);
            throw new Error(data.error);
          }
          
          if (!data || data.length === 0) {
            console.warn('Aucune donnée disponible');
            // Créer quand même un graphique vide
            data = [
              {day: 'Dimanche', count: 0},
              {day: 'Lundi', count: 0},
              {day: 'Mardi', count: 0},
              {day: 'Mercredi', count: 0},
              {day: 'Jeudi', count: 0},
              {day: 'Vendredi', count: 0},
              {day: 'Samedi', count: 0}
            ];
          }
          
          const labels = data.map(item => item.day);
          const counts = data.map(item => parseInt(item.count) || 0);
          const totalCount = counts.reduce((a, b) => a + b, 0);
          
          console.log('Labels:', labels);
          console.log('Counts:', counts);
          console.log('Total count:', totalCount);
          
          // Masquer le message de chargement
          const loadingDiv = document.getElementById('chartLoading');
          if (loadingDiv) {
            loadingDiv.style.display = 'none';
          }
          
          // Détruire l'ancien graphique s'il existe
          if (charts.weeklySubmissionsChart) {
            charts.weeklySubmissionsChart.destroy();
          }
          
          const ctx = canvas.getContext('2d');
          
          // Si toutes les valeurs sont à 0, afficher un message informatif
          if (totalCount === 0) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 18px Arial';
            ctx.textAlign = 'center';
            ctx.fillText('Aucune soumission cette semaine', canvas.width / 2, canvas.height / 2 - 20);
            ctx.font = '14px Arial';
            ctx.fillStyle = 'rgba(255, 255, 255, 0.7)';
            ctx.fillText('Les statistiques apparaîtront ici une fois que des idées seront soumises', canvas.width / 2, canvas.height / 2 + 10);
            return;
          }
          
          charts.weeklySubmissionsChart = new Chart(ctx, {
            type: 'bar',
            data: {
              labels: labels,
              datasets: [{
                label: 'Nombre de soumissions',
                data: counts,
                backgroundColor: [
                  'rgba(220, 53, 69, 0.7)',
                  'rgba(220, 53, 69, 0.6)',
                  'rgba(220, 53, 69, 0.5)',
                  'rgba(220, 53, 69, 0.4)',
                  'rgba(220, 53, 69, 0.3)',
                  'rgba(220, 53, 69, 0.2)',
                  'rgba(220, 53, 69, 0.1)'
                ],
                borderColor: [
                  'rgba(220, 53, 69, 1)',
                  'rgba(220, 53, 69, 1)',
                  'rgba(220, 53, 69, 1)',
                  'rgba(220, 53, 69, 1)',
                  'rgba(220, 53, 69, 1)',
                  'rgba(220, 53, 69, 1)',
                  'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 2
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: {
                  display: true,
                  position: 'top',
                  labels: {
                    color: '#fff',
                    font: {
                      size: 14
                    }
                  }
                },
                tooltip: {
                  enabled: true,
                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                  titleColor: '#fff',
                  bodyColor: '#fff',
                  borderColor: 'rgba(0, 255, 160, 1)',
                  borderWidth: 1
                }
              },
              scales: {
                y: {
                  beginAtZero: true,
                  ticks: {
                    color: '#fff',
                    stepSize: 1,
                    precision: 0
                  },
                  grid: {
                    color: 'rgba(255, 255, 255, 0.1)'
                  }
                },
                x: {
                  ticks: {
                    color: '#fff',
                    font: {
                      size: 12
                    }
                  },
                  grid: {
                    color: 'rgba(255, 255, 255, 0.1)'
                  }
                }
              },
              animation: {
                duration: 1000
              }
            }
          });
          console.log('Graphique créé avec succès');
        })
        .catch(err => {
          console.error('Erreur lors du chargement des statistiques hebdomadaires:', err);
          console.error('Stack trace:', err.stack);
          
          // Afficher un message d'erreur dans le canvas
          const canvas = document.getElementById('weeklySubmissionsChart');
          if (canvas) {
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#fff';
            ctx.font = '16px Arial';
            ctx.textAlign = 'center';
            ctx.fillText('Erreur: ' + err.message, canvas.width / 2, canvas.height / 2 - 20);
            ctx.fillText('Vérifiez la console pour plus de détails', canvas.width / 2, canvas.height / 2 + 20);
          }
          
          // Afficher aussi une alerte pour l'utilisateur
          alert('Erreur lors du chargement du graphique: ' + err.message);
        });
    }

    function updateDashboard() {
      let total = allIdeas.length;
      let approved = allIdeas.filter(i => i.statut==='Approuvé').length;
      let pending = allIdeas.filter(i => i.statut==='En attente').length;
      let rejected = allIdeas.filter(i => i.statut==='Rejeté').length;

      document.getElementById('totalIdeas').textContent = total;
      document.getElementById('approvedIdeas').textContent = approved;
      document.getElementById('pendingIdeas').textContent = pending;
      document.getElementById('rejectedIdeas').textContent = rejected;

      document.getElementById('percentApproved').textContent = Math.round((approved/total)*100) + '%';
      document.getElementById('percentPending').textContent = Math.round((pending/total)*100) + '%';
      document.getElementById('percentRejected').textContent = Math.round((rejected/total)*100) + '%';

      // Créer les graphiques circulaires
      createDonutCharts(approved, pending, rejected, total);
    }

    function loadDashboardTable() {
      const tbody = document.getElementById('dashboardTableBody');
      tbody.innerHTML = '';
      allIdeas.forEach(i=>{
        const tr = document.createElement('tr');
        let statusClass = '';
        if(i.statut === 'Approuvé') statusClass = 'status-approved';
        else if(i.statut === 'En attente') statusClass = 'status-pending';
        else if(i.statut === 'Rejeté') statusClass = 'status-rejected';
        
        // Utiliser categorie_affichage pour l'affichage correct
        const categorieAffichage = i.categorie_affichage || i.categorie;
        
        const username = i.username || 'Non assigné';
        const titre = i.titre || '-';
        const impact = i.impact || '-';
        const priorite = i.niveau_priorite !== null && i.niveau_priorite !== undefined ? i.niveau_priorite : '-';
        const importance = i.importance || '-';
        const categorieDisplay = categorieAffichage || '-';
        tr.innerHTML = `
          <td>${i.id}</td>
          <td>${username}</td>
          <td>${titre}</td>
          <td>${categorieDisplay}</td>
          <td>${impact}</td>
          <td>${priorite}</td>
          <td>${importance}</td>
          <td class="${statusClass}">${i.statut || 'En attente'}</td>
          <td>
            <button class="btn btn-sm btn-success" onclick="updateStatus(${i.id}, 'Approuvé')">Approuver</button>
            <button class="btn btn-sm btn-warning" onclick="updateStatus(${i.id}, 'En attente')">En attente</button>
            <button class="btn btn-sm btn-danger" onclick="updateStatus(${i.id}, 'Rejeté')">Rejeter</button>
            <button class="btn btn-sm btn-dark" onclick="deleteIdea(${i.id})">Supprimer</button>
          </td>
        `;
        tbody.appendChild(tr);
      });
    }

    function updateStatus(id, statut) {
      // Mise à jour immédiate dans le DOM (optimiste)
      const ideaIndex = allIdeas.findIndex(i => i.id == id);
      if (ideaIndex !== -1) {
        // Mettre à jour le tableau local
        allIdeas[ideaIndex].statut = statut;
        
        // Mettre à jour immédiatement l'affichage dans le tableau
        updateStatusInTable(id, statut);
        
        // Mettre à jour les statistiques
        updateDashboard();
      }
      
      // Envoyer la requête au serveur en arrière-plan
      fetch('backoffice.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({id, statut})
      })
      .then(resp=>resp.json())
      .then(res=>{
        if(!res.success){ 
          // En cas d'erreur, recharger depuis le serveur
          alert('Erreur lors de la mise à jour du statut');
          loadIdeas();
        }
        // Si succès, rien à faire, déjà mis à jour
      })
      .catch(err => {
        console.error('Erreur:', err);
        // En cas d'erreur réseau, recharger depuis le serveur
        loadIdeas();
      });
    }
    
    function updateStatusInTable(id, statut) {
      // Trouver la ligne dans le tableau
      const tbody = document.getElementById('dashboardTableBody');
      const rows = tbody.getElementsByTagName('tr');
      
      for (let row of rows) {
        const firstCell = row.cells[0];
        if (firstCell && firstCell.textContent.trim() == id) {
          // Mettre à jour la cellule du statut (index 7: id=0, username=1, titre=2, categorie=3, impact=4, priorite=5, importance=6, statut=7)
          const statusCell = row.cells[7];
          if (statusCell) {
            // Retirer les anciennes classes
            statusCell.classList.remove('status-approved', 'status-pending', 'status-rejected');
            
            // Ajouter la nouvelle classe
            let statusClass = '';
            if(statut === 'Approuvé') statusClass = 'status-approved';
            else if(statut === 'En attente') statusClass = 'status-pending';
            else if(statut === 'Rejeté') statusClass = 'status-rejected';
            
            statusCell.className = statusClass;
            statusCell.textContent = statut;
          }
          break;
        }
      }
    }

    // CORRECTION: Fonction de suppression améliorée
    function deleteIdea(id) {
      if (confirm("Voulez-vous vraiment supprimer cette idée et sa catégorie associée ?")) {
        fetch('backoffice.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ delete: true, id })
        })
        .then(resp => resp.json())
        .then(res => {
          if (res.success) {
            alert("Idée et catégorie supprimées avec succès !");
            loadIdeas();
          } else {
            alert("Erreur lors de la suppression: " + (res.error || 'Erreur inconnue'));
          }
        })
        .catch(error => {
          console.error('Erreur:', error);
          alert("Erreur réseau lors de la suppression");
        });
      }
    }

    // Navigation
    document.querySelectorAll('.nav-link[data-filter]').forEach(item=>{
      item.addEventListener('click',(e)=>{
        e.preventDefault();
        document.querySelectorAll('.nav-link[data-filter]').forEach(i=>i.classList.remove('active'));
        item.classList.add('active');
        const filter = item.dataset.filter;
        
        if(filter==='dashboard'){ 
          document.getElementById('dashboardView').style.display = 'block';
          document.getElementById('tableView').style.display = 'none';
        } else {
          document.getElementById('dashboardView').style.display = 'none';
          document.getElementById('tableView').style.display = 'block';
          showTable(filter);
        }
      });
    });

    function showTable(filter) {
      const tbody = document.getElementById('tableBody');
      tbody.innerHTML = '';
      
      let title = 'Toutes les idées';
      if(filter === 'Approuvé') title = 'Idées approuvées';
      else if(filter === 'En attente') title = 'Idées en attente';
      else if(filter === 'Rejeté') title = 'Idées rejetées';
      
      document.getElementById('tableTitle').textContent = title;
      
      const filteredIdeas = filter === 'all' ? allIdeas : allIdeas.filter(i => i.statut === filter);
      
      filteredIdeas.forEach(i => {
        let statusClass = '';
        if(i.statut === 'Approuvé') statusClass = 'status-approved';
        else if(i.statut === 'En attente') statusClass = 'status-pending';
        else if(i.statut === 'Rejeté') statusClass = 'status-rejected';
        
        // Utiliser categorie_affichage pour l'affichage correct
        const categorieAffichage = i.categorie_affichage || i.categorie || '-';
        const username = i.username || 'Non assigné';
        const titre = i.titre || '-';
        const impact = i.impact || '-';
        const priorite = i.niveau_priorite !== null && i.niveau_priorite !== undefined ? i.niveau_priorite : '-';
        const importance = i.importance || '-';
        
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${i.id}</td>
          <td>${username}</td>
          <td>${titre}</td>
          <td>${categorieAffichage}</td>
          <td>${impact}</td>
          <td>${priorite}</td>
          <td>${importance}</td>
          <td class="${statusClass}">${i.statut || 'En attente'}</td>
        `;
        tbody.appendChild(tr);
      });
    }

    // Load ideas on page load
    loadIdeas();
    
    // Charger le graphique après un court délai pour s'assurer que le DOM est prêt
    setTimeout(() => {
      loadWeeklySubmissionsChart();
    }, 500);
    </script>

</body>
</html>