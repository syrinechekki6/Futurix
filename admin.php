<?php
session_start();
require_once __DIR__ . '/../../Controller/UserController.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Connexion à la base de données pour les idées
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

$message = '';
$messageType = '';

// Gestion des requêtes POST pour les utilisateurs
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $controller = new UserController();
    
    if ($_POST['action'] === 'update') {
        ob_start();
        $controller->update();
        $output = ob_get_clean();
        $result = json_decode($output, true);
        if ($result && isset($result['success'])) {
            $_SESSION['admin_message'] = $result['message'];
            $_SESSION['admin_message_type'] = $result['success'] ? 'success' : 'error';
        }
        header('Location: admin.php');
        exit;
    } elseif ($_POST['action'] === 'delete') {
        ob_start();
        $controller->delete();
        $output = ob_get_clean();
        $result = json_decode($output, true);
        if ($result && isset($result['success'])) {
            $_SESSION['admin_message'] = $result['message'];
            $_SESSION['admin_message_type'] = $result['success'] ? 'success' : 'error';
        }
        header('Location: admin.php');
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

// Gestion des réponses aux messages d'aide
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_aide') {
    $id = intval($_POST['id'] ?? 0);
    $reponse = trim($_POST['reponse'] ?? '');
    
    if ($id === 0 || empty($reponse)) {
        echo json_encode(['success' => false, 'error' => 'Données invalides']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE idee 
            SET reponse_admin = ?, date_reponse = NOW(), lu_par_user = 0, lu_par_admin = 1
            WHERE id = ? AND type = 'aide'
        ");
        $stmt->execute([$reponse, $id]);
        
        echo json_encode(['success' => true, 'message' => 'Réponse envoyée avec succès']);
    } catch(PDOException $e) {
        error_log("Erreur réponse aide: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur lors de l\'envoi de la réponse']);
    }
    exit;
}

// Gestion des requêtes POST pour les idées
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    
    if (isset($data['id'], $data['statut'])) {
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
    
    if (isset($data['delete']) && isset($data['id'])) {
        $id = intval($data['id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM idee WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        } catch(Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
}

// Récupération des statistiques hebdomadaires
if(isset($_GET['stats']) && $_GET['stats'] === 'weekly'){
    try {
        $checkColumn = $pdo->query("SHOW COLUMNS FROM idee LIKE 'date_soumission'");
        $columnExists = $checkColumn->rowCount() > 0;
        
        if (!$columnExists) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'La colonne date_soumission n\'existe pas.']);
            exit;
        }
        
        $stmt = $pdo->query("
            SELECT 
                DATE(date_soumission) as submission_date,
                COUNT(*) as count
            FROM idee 
            WHERE date_soumission IS NOT NULL 
            GROUP BY DATE(date_soumission)
            ORDER BY submission_date DESC
            LIMIT 7
        ");
        
        $allResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $today = new DateTime();
        $weekData = [];
        $dataByDate = [];
        
        foreach($allResults as $row) {
            if(isset($row['submission_date'])) {
                $dataByDate[$row['submission_date']] = (int)$row['count'];
            }
        }
        
        for($i = 6; $i >= 0; $i--){
            $date = clone $today;
            $date->modify("-$i days");
            $dateOnly = $date->format('Y-m-d');
            $dayOfWeek = (int)$date->format('w');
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

// Récupération des messages d'aide pour l'admin
if(isset($_GET['action']) && $_GET['action'] === 'get_aide_messages'){
    try {
        // Vérifier si la colonne type existe
        $checkType = $pdo->query("SHOW COLUMNS FROM idee LIKE 'type'");
        if ($checkType->rowCount() === 0) {
            // Si la colonne n'existe pas, retourner un tableau vide
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'messages' => [], 'unreadCount' => 0]);
            exit;
        }
        
        $stmt = $pdo->query("
            SELECT id, username, email, description, reponse_admin, date_soumission, date_reponse, lu_par_admin
            FROM idee 
            WHERE type = 'aide' OR (type IS NULL AND titre = 'Message d\'aide')
            ORDER BY date_soumission DESC
        ");
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Compter les non lus
        $unreadCount = 0;
        foreach ($messages as $msg) {
            if (!$msg['lu_par_admin']) {
                $unreadCount++;
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'messages' => $messages, 'unreadCount' => $unreadCount]);
    } catch(PDOException $e) {
        error_log("Erreur récupération messages aide: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Erreur lors de la récupération: ' . $e->getMessage()]);
    }
    exit;
}

// Récupération des idées pour JSON - Optimisé avec colonnes spécifiques
if(isset($_SERVER['HTTP_ACCEPT']) && $_SERVER['HTTP_ACCEPT'] === 'application/json'){
    $stmt = $pdo->query("
        SELECT idee.id, idee.type, idee.username, idee.titre, idee.categorie, idee.impact, 
               idee.niveau_priorite, idee.importance, idee.statut, categorie.nom_cat
        FROM idee 
        LEFT JOIN categorie ON idee.id = categorie.id1
        ORDER BY idee.id DESC
        LIMIT 1000
    ");
    $idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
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

// Récupération des messages de session
if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message'];
    $messageType = $_SESSION['admin_message_type'] ?? 'success';
    unset($_SESSION['admin_message']);
    unset($_SESSION['admin_message_type']);
}

// Récupération des utilisateurs
$controller = new UserController();
$usersData = $controller->getAllUsers();
$porteurs = $usersData['porteurs'];
$donateurs = $usersData['donateurs'];
$entreprises = $usersData['entreprises'];

// Statistiques utilisateurs
$countPorteurs = count($porteurs);
$countDonateurs = count($donateurs);
$countEntreprises = count($entreprises);
$totalUsers = $countPorteurs + $countDonateurs + $countEntreprises;

// Statistiques idées - Utiliser COUNT() directement dans SQL au lieu de charger toutes les idées
$stmtTotal = $pdo->query("SELECT COUNT(*) as total FROM idee");
$totalIdees = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'];

$stmtApproved = $pdo->query("SELECT COUNT(*) as count FROM idee WHERE statut = 'Approuvé'");
$approvedIdees = $stmtApproved->fetch(PDO::FETCH_ASSOC)['count'];

$stmtPending = $pdo->query("SELECT COUNT(*) as count FROM idee WHERE statut = 'En attente'");
$pendingIdees = $stmtPending->fetch(PDO::FETCH_ASSOC)['count'];

$stmtRejected = $pdo->query("SELECT COUNT(*) as count FROM idee WHERE statut = 'Rejeté'");
$rejectedIdees = $stmtRejected->fetch(PDO::FETCH_ASSOC)['count'];

// Ne charger toutes les idées que si nécessaire (pour l'affichage JSON)
$allIdees = [];

// Données pour les graphiques
$chartData = [
    'porteurs' => $countPorteurs,
    'donateurs' => $countDonateurs,
    'entreprises' => $countEntreprises,
    'total' => $totalUsers
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Administration - Futurix</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <!-- <link href="img/favicon.ico" rel="icon"> -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@500;700&display=swap" rel="stylesheet"> 
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    
    <style>
        .alert-message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
        }
        .alert-success {
            background-color: rgba(76, 175, 80, 0.1);
            border: 1px solid #4CAF50;
            color: #4CAF50;
        }
        .alert-error {
            background-color: rgba(244, 67, 54, 0.1);
            border: 1px solid #f44336;
            color: #f44336;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
        }
        .modal.show {
            display: block;
        }
        .modal-dialog {
            position: relative;
            margin: 5% auto;
            max-width: 600px;
        }
        .modal-content {
            background-color: #191C24;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.5);
        }
        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #2B3035;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-title {
            color: #00FF9C;
            font-size: 20px;
            margin: 0;
        }
        .btn-close {
            background: transparent;
            border: none;
            font-size: 24px;
            color: #fff;
            cursor: pointer;
            opacity: 0.7;
        }
        .btn-close:hover {
            opacity: 1;
        }
        .modal-body {
            padding: 20px;
        }
        .modal-footer {
            padding: 20px;
            border-top: 1px solid #2B3035;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .form-label {
            color: #B0B3B8;
            margin-bottom: 5px;
            display: block;
        }
        .form-control {
            background-color: #2B3035;
            border: 1px solid #3A3E47;
            color: #fff;
            padding: 10px;
            border-radius: 4px;
            width: 100%;
            margin-bottom: 15px;
        }
        .form-control:focus {
            background-color: #2B3035;
            border-color: #00FF9C;
            color: #fff;
            outline: none;
        }
        .btn-secondary {
            background-color: #6C757D;
            border: none;
            padding: 8px 20px;
            border-radius: 4px;
            cursor: pointer;
            color: #fff;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .section-content {
            display: none;
        }
        .section-content.active {
            display: block;
        }
        .status-approved { color: #00ffa0; }
        .status-pending { color: #ffc107; }
        .status-rejected { color: #ff4d4d; }
        .custom-bg { background: rgba(255,255,255,0.02); }
        .custom-border { border: 1px solid rgba(255,255,255,0.05); }
        th.sort-asc::after {
            content: " ▲";
            color: #00FF9C;
            font-size: 0.8em;
        }
        th.sort-desc::after {
            content: " ▼";
            color: #00FF9C;
            font-size: 0.8em;
        }
        th[style*="cursor: pointer"]:hover {
            background-color: rgba(0, 255, 156, 0.1);
        }
        /* Bouton plein écran - Positionné à côté du bouton de musique (si présent) */
        .fullscreen-btn {
            position: fixed;
            bottom: 20px;
            right: 20px; /* Par défaut à droite, sera ajusté par JavaScript si le bouton de musique existe */
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(13, 31, 24, 0.95), rgba(15, 95, 55, 0.95));
            border: 2px solid rgba(0, 255, 156, 0.3);
            border-radius: 50%;
            color: #00FF9C;
            font-size: 20px;
            cursor: pointer;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5), 0 0 15px rgba(0, 255, 156, 0.3);
            transition: all 0.3s ease;
        }
        .fullscreen-btn:hover {
            transform: scale(1.1);
            border-color: #00FF9C;
            box-shadow: 0 6px 30px rgba(0, 0, 0, 0.6), 0 0 25px rgba(0, 255, 156, 0.5);
            background: linear-gradient(135deg, rgba(15, 95, 55, 0.95), rgba(13, 31, 24, 0.95));
        }
        .fullscreen-btn:active {
            transform: scale(0.95);
        }
        .fullscreen-btn i {
            transition: transform 0.3s ease;
        }
        
        /* Responsive pour mobile */
        @media (max-width: 768px) {
            .fullscreen-btn {
                bottom: 10px;
                width: 50px;
                height: 50px;
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid position-relative d-flex p-0">
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
        
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="index.html" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-tachometer-alt me-2"></i>Futurix</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <img class="rounded-circle" src="img/logo.png" alt="" style="width: 40px; height: 40px;" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'%3E%3Crect width=\'40\' height=\'40\' fill=\'%23666\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23fff\' font-size=\'16\'%3EUser%3C/text%3E%3C/svg%3E';">
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></h6>
                        <span>Administrateur</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="#" class="nav-item nav-link active" onclick="showSection('dashboard'); return false;"><i class="fa fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="#" class="nav-item nav-link" onclick="showSection('user'); return false;"><i class="fa fa-users me-2"></i>Gestion des Utilisateurs</a>
                    <a href="#" class="nav-item nav-link" onclick="showSection('idees'); return false;"><i class="fa fa-lightbulb me-2"></i>Gestion des Idées</a>
                    <a href="../../index.php?controller=Auth&action=logout" class="nav-item nav-link"><i class="fa fa-sign-out-alt me-2"></i>Déconnexion</a>
                </div>
            </nav>
        </div>
        
        <div class="content">
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="index.html" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-tachometer-alt"></i></h2>
                </a>
                <a href="#" class="sidebar-toggler flex-shrink-0">
                    <i class="fa fa-bars"></i>
                </a>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <img class="rounded-circle me-lg-2" src="img/logo.png" alt="" style="width: 40px; height: 40px;" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'%3E%3Crect width=\'40\' height=\'40\' fill=\'%23666\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23fff\' font-size=\'16\'%3EUser%3C/text%3E%3C/svg%3E';">
                            <span class="d-none d-lg-inline-flex"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="../../index.php?controller=Auth&action=logout" class="dropdown-item">Déconnexion</a>
                        </div>
                    </div>
                </div>
            </nav>
            
            <?php if (!empty($message)): ?>
                <div class="container-fluid pt-4 px-4">
                    <div class="alert-message <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- DASHBOARD - Statistiques combinées -->
            <div id="dashboardView" class="section-content active">
                <div class="container-fluid pt-4 px-4">
                    <h2 class="mb-4">Dashboard</h2>
                    
                    <!-- Statistiques Utilisateurs -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <h4 class="mb-3 text-white">Statistiques Utilisateurs</h4>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-users fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Porteurs d'Idées</p>
                                    <h6 class="mb-0"><?php echo $countPorteurs; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-heart fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Donateurs</p>
                                    <h6 class="mb-0"><?php echo $countDonateurs; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-building fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Entreprises</p>
                                    <h6 class="mb-0"><?php echo $countEntreprises; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-user-friends fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Total Utilisateurs</p>
                                    <h6 class="mb-0"><?php echo $totalUsers; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="bg-secondary rounded h-100 p-4">
                                <h6 class="mb-4 text-white">Distribution des Utilisateurs</h6>
                                <div class="d-flex justify-content-center" style="height: 300px; max-width: 400px; margin: 0 auto;">
                                    <canvas id="user-stats-chart" style="max-width: 100%; max-height: 100%;"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Statistiques Idées -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <h4 class="mb-3 text-white">Statistiques Idées</h4>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-lightbulb fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Total des idées</p>
                                    <h6 class="mb-0" id="totalIdeas"><?php echo $totalIdees; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-check fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Approuvées</p>
                                    <h6 class="mb-0" id="approvedIdeas"><?php echo $approvedIdees; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-clock fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">En attente</p>
                                    <h6 class="mb-0" id="pendingIdeas"><?php echo $pendingIdees; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4">
                                <i class="fa fa-times fa-3x text-primary"></i>
                                <div class="ms-3">
                                    <p class="mb-2">Rejetées</p>
                                    <h6 class="mb-0" id="rejectedIdeas"><?php echo $rejectedIdees; ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="bg-secondary rounded h-100 p-4">
                                <h6 class="mb-4 text-white">Répartition des Idées par Statut</h6>
                                <div class="d-flex justify-content-center" style="height: 300px; max-width: 400px; margin: 0 auto;">
                                    <canvas id="idees-stats-chart" style="max-width: 100%; max-height: 100%;"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="bg-secondary rounded p-4">
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <h6 class="mb-0 text-white">Soumissions d'idées par jour de la semaine</h6>
                                </div>
                                <div class="chart-container" style="position: relative; height: 400px; width: 100%;">
                                    <canvas id="weeklySubmissionsChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION USER -->
            <div id="userView" class="section-content">
                <div class="container-fluid pt-4 px-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Gestion des Utilisateurs</h2>
                        <button class="btn btn-primary" onclick="showSection('dashboard')">
                            <i class="fa fa-arrow-left me-2"></i>Retour au Dashboard
                        </button>
                    </div>
                    
                    <!-- Barre de recherche globale -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="bg-secondary rounded p-4">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="text-white mb-2"><i class="fa fa-search me-2"></i>Rechercher dans tous les utilisateurs:</label>
                                        <input type="text" id="globalUserSearch" class="form-control bg-dark text-white" placeholder="Rechercher par nom, prénom, username, email...">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="text-white mb-2"><i class="fa fa-filter me-2"></i>Filtrer par type:</label>
                                        <select id="userTypeFilter" class="form-control bg-dark text-white">
                                            <option value="all">Tous les types</option>
                                            <option value="porteur">Porteurs d'Idées</option>
                                            <option value="donateur">Donateurs</option>
                                            <option value="entreprise">Entreprises</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <button class="btn btn-secondary w-100" onclick="resetUserFilters()">
                                            <i class="fa fa-refresh me-2"></i>Réinitialiser
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-12" id="porteursSection">
                            <div class="bg-secondary text-center rounded p-4">
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <h6 class="mb-0">Porteurs d'Idées</h6>
                                    <div class="d-flex gap-2 align-items-center">
                                        <input type="text" class="form-control bg-dark text-white user-search-input" 
                                               data-user-type="porteur" 
                                               placeholder="Rechercher..." 
                                               style="width: 200px;">
                                        <span class="badge bg-primary" id="porteurCount"><?php echo $countPorteurs; ?></span>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="porteursTable" class="table text-start align-middle table-bordered table-hover mb-0">
                                        <thead>
                                            <tr class="text-white">
                                                <th scope="col">ID</th>
                                                <th scope="col">Username</th>
                                                <th scope="col">Nom</th>
                                                <th scope="col">Prénom</th>
                                                <th scope="col">Date de Naissance</th>
                                                <th scope="col">Date de Création</th>
                                                <th scope="col">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($porteurs)): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center">Aucun porteur d'idées enregistré</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($porteurs as $porteur): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($porteur['user_id']); ?></td>
                                                        <td><?php echo htmlspecialchars($porteur['username']); ?></td>
                                                        <td><?php echo htmlspecialchars($porteur['nom'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($porteur['prenom'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($porteur['date_naissance'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($porteur['created_at'] ?? ''); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary" onclick='editUser(<?php echo json_encode($porteur); ?>, "porteur")'>Modifier</button>
                                                            <button class="btn btn-sm btn-danger" onclick='deleteUser(<?php echo $porteur["user_id"]; ?>, "porteur")'>Supprimer</button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-12" id="donateursSection">
                            <div class="bg-secondary text-center rounded p-4">
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <h6 class="mb-0">Donateurs</h6>
                                    <div class="d-flex gap-2 align-items-center">
                                        <input type="text" class="form-control bg-dark text-white user-search-input" 
                                               data-user-type="donateur" 
                                               placeholder="Rechercher..." 
                                               style="width: 200px;">
                                        <span class="badge bg-primary" id="donateurCount"><?php echo $countDonateurs; ?></span>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="donateursTable" class="table text-start align-middle table-bordered table-hover mb-0">
                                        <thead>
                                            <tr class="text-white">
                                                <th scope="col">ID</th>
                                                <th scope="col">Username</th>
                                                <th scope="col">Nom</th>
                                                <th scope="col">Prénom</th>
                                                <th scope="col">Date de Naissance</th>
                                                <th scope="col">Email</th>
                                                <th scope="col">Date de Création</th>
                                                <th scope="col">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($donateurs)): ?>
                                                <tr>
                                                    <td colspan="8" class="text-center">Aucun donateur enregistré</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($donateurs as $donateur): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($donateur['user_id']); ?></td>
                                                        <td><?php echo htmlspecialchars($donateur['username']); ?></td>
                                                        <td><?php echo htmlspecialchars($donateur['nom'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($donateur['prenom'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($donateur['date_naissance'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($donateur['email'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($donateur['created_at'] ?? ''); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary" onclick='editUser(<?php echo json_encode($donateur); ?>, "donateur")'>Modifier</button>
                                                            <button class="btn btn-sm btn-danger" onclick='deleteUser(<?php echo $donateur["user_id"]; ?>, "donateur")'>Supprimer</button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-12" id="entreprisesSection">
                            <div class="bg-secondary text-center rounded p-4">
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <h6 class="mb-0">Entreprises</h6>
                                    <div class="d-flex gap-2 align-items-center">
                                        <input type="text" class="form-control bg-dark text-white user-search-input" 
                                               data-user-type="entreprise" 
                                               placeholder="Rechercher..." 
                                               style="width: 200px;">
                                        <span class="badge bg-primary" id="entrepriseCount"><?php echo $countEntreprises; ?></span>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="entreprisesTable" class="table text-start align-middle table-bordered table-hover mb-0">
                                        <thead>
                                            <tr class="text-white">
                                                <th scope="col">ID</th>
                                                <th scope="col">Username</th>
                                                <th scope="col">Nom d'Entreprise</th>
                                                <th scope="col">Lieu</th>
                                                <th scope="col">Domaine</th>
                                                <th scope="col">Date de Création</th>
                                                <th scope="col">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($entreprises)): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center">Aucune entreprise enregistrée</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($entreprises as $entreprise): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($entreprise['user_id']); ?></td>
                                                        <td><?php echo htmlspecialchars($entreprise['username']); ?></td>
                                                        <td><?php echo htmlspecialchars($entreprise['nom_entreprise'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($entreprise['lieu'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($entreprise['domaine'] ?? ''); ?></td>
                                                        <td><?php echo htmlspecialchars($entreprise['created_at'] ?? ''); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary" onclick='editUser(<?php echo json_encode($entreprise); ?>, "entreprise")'>Modifier</button>
                                                            <button class="btn btn-sm btn-danger" onclick='deleteUser(<?php echo $entreprise["user_id"]; ?>, "entreprise")'>Supprimer</button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION GESTION DES IDÉES -->
            <div id="ideesView" class="section-content">
                <div class="container-fluid pt-4 px-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Gestion des Idées</h2>
                        <button class="btn btn-primary" onclick="showSection('dashboard')">
                            <i class="fa fa-arrow-left me-2"></i>Retour au Dashboard
                        </button>
                    </div>
                    
                    <!-- Boutons de filtrage -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="bg-secondary rounded p-4">
                                <div class="d-flex gap-3 flex-wrap">
                                    <button class="btn btn-primary" onclick="filterIdees('all')">
                                        <i class="fa fa-list me-2"></i>Toutes les idées
                                    </button>
                                    <button class="btn btn-success" onclick="filterIdees('Approuvé')">
                                        <i class="fa fa-check me-2"></i>Idées approuvées
                                    </button>
                                    <button class="btn btn-warning" onclick="filterIdees('En attente')">
                                        <i class="fa fa-clock me-2"></i>Idées en attente
                                    </button>
                                    <button class="btn btn-danger" onclick="filterIdees('Rejeté')">
                                        <i class="fa fa-times me-2"></i>Idées rejetées
                                    </button>
                                    <button class="btn btn-info" onclick="showAideMessages()" title="Messages d'aide" style="position: relative; padding: 8px 12px;">
                                        <i class="fa fa-question-circle" style="font-size: 20px;"></i>
                                        <span id="aideBadge" style="position: absolute; top: -5px; right: -5px; background:red; color:white; border-radius:50%; padding:2px 6px; font-size:11px; min-width:18px; text-align:center; display:none;">0</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section Messages d'aide -->
                    <div id="aideMessagesSection" style="display:none;" class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="bg-secondary rounded p-4">
                                <h5 class="text-white mb-4">Messages d'aide en attente</h5>
                                <div id="aideMessagesList">
                                    <p class="text-white-50">Chargement...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="bg-secondary text-center rounded p-4">
                                <div class="d-flex align-items-center justify-content-between mb-4">
                                    <h6 class="mb-0" id="ideesTableTitle">Toutes les idées</h6>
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
                                                <th scope="col" id="statutHeader" style="display: none;">Statut</th>
                                                <th scope="col" id="actionsHeader">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="ideesTableBody">
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour modifier utilisateur -->
    <div id="editModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier l'utilisateur</h5>
                    <button type="button" class="btn-close" onclick="closeModal()">&times;</button>
                </div>
                <form id="editForm" method="POST" action="admin.php" onsubmit="return handleEditFormSubmit(event);">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" id="user-type" name="user_type">
                        <input type="hidden" id="user-id" name="user_id">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username:</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>

                        <div id="porteur-donateur-fields" style="display: none;">
                            <div class="mb-3">
                                <label for="nom" class="form-label">Nom:</label>
                                <input type="text" class="form-control" id="nom" name="nom">
                            </div>
                            <div class="mb-3">
                                <label for="prenom" class="form-label">Prénom:</label>
                                <input type="text" class="form-control" id="prenom" name="prenom">
                            </div>
                            <div class="mb-3">
                                <label for="date_naissance" class="form-label">Date de Naissance:</label>
                                <input type="date" class="form-control" id="date_naissance" name="date_naissance">
                            </div>
                        </div>

                        <div id="donateur-email" style="display: none;">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email:</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>

                        <div id="entreprise-fields" style="display: none;">
                            <div class="mb-3">
                                <label for="nom_entreprise" class="form-label">Nom d'Entreprise:</label>
                                <input type="text" class="form-control" id="nom_entreprise" name="nom_entreprise">
                            </div>
                            <div class="mb-3">
                                <label for="lieu" class="form-label">Lieu:</label>
                                <input type="text" class="form-control" id="lieu" name="lieu">
                            </div>
                            <div class="mb-3">
                                <label for="domaine" class="form-label">Domaine:</label>
                                <input type="text" class="form-control" id="domaine" name="domaine">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Nouveau Mot de Passe (laisser vide pour ne pas changer):</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="deleteForm" method="POST" action="admin.php" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" id="delete-user-type" name="user_type">
        <input type="hidden" id="delete-user-id" name="user_id">
    </form>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script>
        // S'assurer que jQuery est chargé avant de continuer
        if (typeof jQuery === 'undefined') {
            console.error('jQuery n\'a pas pu être chargé depuis le CDN');
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/chart/chart.min.js" onerror="this.onerror=null; this.src='https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js';"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/tempusdominus/js/moment.min.js"></script>
    <script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>
    <script src="js/main.js?v=<?php echo time(); ?>"></script>

    <script>
        // Navigation entre sections
        function showSection(section) {
            document.querySelectorAll('.section-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
            
            if (section === 'dashboard') {
                document.getElementById('dashboardView').classList.add('active');
                document.querySelectorAll('.nav-link')[0].classList.add('active');
            } else if (section === 'user') {
                document.getElementById('userView').classList.add('active');
                document.querySelectorAll('.nav-link')[1].classList.add('active');
            } else if (section === 'idees') {
                document.getElementById('ideesView').classList.add('active');
                document.querySelectorAll('.nav-link')[2].classList.add('active');
                currentFilter = 'all';
                loadIdees();
                loadAideMessages(); // Charger les messages d'aide
            }
        }

        // Filtrage des idées
        let currentFilter = 'all';
        let ideesLoaded = false;
        
        function filterIdees(filter) {
            // Éviter les appels multiples
            if (currentFilter === filter && ideesLoaded) {
                return;
            }
            
            currentFilter = filter;
            
            // Afficher la section idées si ce n'est pas déjà fait
            if (!document.getElementById('ideesView').classList.contains('active')) {
                showSection('idees');
            }
            
            // Mettre à jour l'état actif des boutons
            document.querySelectorAll('#ideesView .btn').forEach(btn => {
                btn.classList.remove('active');
            });
            if (event && event.target) {
            event.target.classList.add('active');
            }
            
            // Charger les idées seulement si elles ne sont pas déjà chargées
            if (!ideesLoaded || allIdees.length === 0) {
                loadIdees();
            } else {
            displayIdees();
            }
        }

        // Graphique utilisateurs
        var chartData = <?php echo json_encode($chartData); ?>;
        if (chartData.total > 0) {
            var ctx = document.getElementById('user-stats-chart').getContext('2d');
            var userStatsChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Porteurs d\'Idées', 'Donateurs', 'Entreprises'],
                    datasets: [{
                        data: [chartData.porteurs, chartData.donateurs, chartData.entreprises],
                        backgroundColor: [
                            'rgba(0, 255, 156, 0.8)',
                            'rgba(255, 99, 132, 0.8)',
                            'rgba(54, 162, 235, 0.8)'
                        ],
                        borderColor: ['#191C24', '#191C24', '#191C24'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: '#B0B3B8' }
                        }
                    }
                }
            });
        }

        // Graphique idées par statut (comme Distribution des Utilisateurs)
        function createIdeesStatsChart(approved, pending, rejected, total) {
            if (total === 0) {
                console.log('Aucune idée à afficher');
                return;
            }

            // Détruire l'ancien graphique s'il existe
            if (window.ideesStatsChart && typeof window.ideesStatsChart.destroy === 'function') {
                window.ideesStatsChart.destroy();
                window.ideesStatsChart = null;
            }

            // Vérifier que le canvas existe
            const canvas = document.getElementById('idees-stats-chart');
            if (!canvas) {
                console.error('Canvas idees-stats-chart non trouvé');
                return;
            }

            try {
                const ctx = canvas.getContext('2d');
                window.ideesStatsChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Approuvées', 'En attente', 'Rejetées'],
                        datasets: [{
                            data: [approved, pending, rejected],
                            backgroundColor: [
                                'rgba(0, 255, 160, 0.8)',
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(255, 77, 77, 0.8)'
                            ],
                            borderColor: ['#191C24', '#191C24', '#191C24'],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        cutout: '70%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: '#B0B3B8' }
                            }
                        }
                    }
                });
                console.log('✓ Graphique idées par statut créé:', { approved, pending, rejected, total });
            } catch (error) {
                console.error('Erreur lors de la création du graphique idées:', error);
                console.error('Stack:', error.stack);
            }
        }

        // Fonction pour mettre à jour le graphique idées par statut
        function updateIdeesStatsChart() {
            if (!allIdees || allIdees.length === 0) {
                return;
            }
            
            const approved = allIdees.filter(i => i.statut === 'Approuvé').length;
            const pending = allIdees.filter(i => i.statut === 'En attente').length;
            const rejected = allIdees.filter(i => i.statut === 'Rejeté').length;
            const total = allIdees.length;
            
            // Mettre à jour les compteurs dans le DOM
            document.getElementById('totalIdeas').textContent = total;
            document.getElementById('approvedIdeas').textContent = approved;
            document.getElementById('pendingIdeas').textContent = pending;
            document.getElementById('rejectedIdeas').textContent = rejected;
            
            // Mettre à jour le graphique s'il existe
            if (window.ideesStatsChart && total > 0) {
                window.ideesStatsChart.data.datasets[0].data = [approved, pending, rejected];
                window.ideesStatsChart.update('active');
            } else if (total > 0) {
                // Recréer le graphique s'il n'existe pas
                createIdeesStatsChart(approved, pending, rejected, total);
            }
        }

        // Graphique hebdomadaire
        function loadWeeklySubmissionsChart() {
            fetch('admin.php?stats=weekly')
                .then(resp => resp.json())
                .then(data => {
                    if (data.error) {
                        console.error('Erreur:', data.error);
                        return;
                    }
                    
                    if (!data || data.length === 0) {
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
                    
                    if (window.weeklyChart) {
                        window.weeklyChart.destroy();
                        window.weeklyChart = null;
                    }
                    
                    const canvas = document.getElementById('weeklySubmissionsChart');
                    if (!canvas) {
                        console.error('Canvas weeklySubmissionsChart non trouvé');
                        return;
                    }
                    
                    const ctx = canvas.getContext('2d');
                    console.log('Création du graphique hebdomadaire avec', labels.length, 'jours');
                    
                    window.weeklyChart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Nombre de soumissions',
                                data: counts,
                                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                                borderColor: 'rgba(220, 53, 69, 1)',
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
                                    labels: { color: '#fff' }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { color: '#fff', stepSize: 1 },
                                    grid: { color: 'rgba(255, 255, 255, 0.1)' }
                                },
                                x: {
                                    ticks: { color: '#fff' },
                                    grid: { color: 'rgba(255, 255, 255, 0.1)' }
                                }
                            }
                        }
                    });
                })
                .catch(err => console.error('Erreur:', err));
        }

        // Charger les idées
        let allIdees = [];
        let isLoadingIdees = false;
        
        function loadIdees() {
            // Éviter les appels multiples simultanés
            if (isLoadingIdees) {
                return;
            }
            
            isLoadingIdees = true;
            fetch('admin.php', { headers: { 'Accept': 'application/json' } })
                .then(resp => resp.json())
                .then(data => {
                    allIdees = data;
                    ideesLoaded = true;
                    displayIdees();
                    updateIdeesStatsChart();
                    isLoadingIdees = false;
                })
                .catch(err => {
                    console.error(err);
                    isLoadingIdees = false;
                });
        }

        // Fonctions pour les messages d'aide
        function showAideMessages() {
            const aideSection = document.getElementById('aideMessagesSection');
            const ideesTableContainer = document.querySelector('#ideesView .row.g-4:last-child');
            
            // Toggle : inverser l'affichage
            if (aideSection.style.display === 'none' || aideSection.style.display === '') {
                // Afficher les messages d'aide
                aideSection.style.display = 'block';
                // Masquer le tableau des idées
                if (ideesTableContainer) {
                    ideesTableContainer.style.display = 'none';
                }
                // Charger les messages
                loadAideMessages();
            } else {
                // Masquer les messages d'aide
                aideSection.style.display = 'none';
                // Afficher le tableau des idées
                if (ideesTableContainer) {
                    ideesTableContainer.style.display = 'block';
                }
            }
        }
        
        function loadAideMessages() {
            fetch('admin.php?action=get_aide_messages')
                .then(resp => {
                    if (!resp.ok) {
                        throw new Error('Erreur HTTP: ' + resp.status);
                    }
                    return resp.text();
                })
                .then(text => {
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            displayAideMessages(data.messages);
                            updateAideBadge(data.unreadCount);
                        } else {
                            document.getElementById('aideMessagesList').innerHTML = '<p class="text-white-50">Erreur: ' + (data.error || 'Erreur inconnue') + '</p>';
                        }
                    } catch(e) {
                        console.error('Erreur parsing JSON:', e);
                        console.error('Réponse reçue:', text);
                        document.getElementById('aideMessagesList').innerHTML = '<p class="text-white-50">Erreur: Réponse invalide du serveur. Vérifiez la console pour plus de détails.</p>';
                    }
                })
                .catch(err => {
                    console.error('Erreur:', err);
                    document.getElementById('aideMessagesList').innerHTML = '<p class="text-white-50">Erreur lors du chargement: ' + err.message + '</p>';
                });
        }
        
        function displayAideMessages(messages) {
            const listDiv = document.getElementById('aideMessagesList');
            
            if (messages.length === 0) {
                listDiv.innerHTML = '<p class="text-white-50">Aucun message d\'aide en attente.</p>';
                return;
            }
            
            let html = '';
            messages.forEach(msg => {
                const isUnread = !msg.lu_par_admin;
                const dateCreation = new Date(msg.date_soumission).toLocaleString('fr-FR');
                
                html += `
                    <div class="mb-3 p-3 bg-dark rounded" style="border: 1px solid ${isUnread ? 'rgba(255,193,7,0.5)' : 'rgba(255,255,255,0.1)'};">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <strong class="text-white">De: ${escapeHtml(msg.username)}</strong>
                                ${msg.email ? `<small class="text-white-50 d-block">${escapeHtml(msg.email)}</small>` : ''}
                                <small class="text-white-50 d-block">${dateCreation}</small>
                            </div>
                            ${isUnread ? '<span class="badge bg-warning">Nouveau</span>' : ''}
                        </div>
                        <div class="mb-3">
                            <strong class="text-white">Message:</strong>
                            <p class="text-white-50 mt-2" style="white-space: pre-wrap;">${escapeHtml(msg.description)}</p>
                        </div>
                        ${msg.reponse_admin ? `
                            <div class="mb-3 p-2 bg-secondary rounded">
                                <strong class="text-success">Votre réponse:</strong>
                                <p class="text-white mt-2" style="white-space: pre-wrap;">${escapeHtml(msg.reponse_admin)}</p>
                            </div>
                        ` : `
                            <div class="mb-3">
                                <label class="text-white">Répondre:</label>
                                <textarea id="reponse_${msg.id}" rows="4" class="form-control bg-dark text-white" placeholder="Tapez votre réponse..."></textarea>
                            </div>
                            <button class="btn btn-success btn-sm" onclick="sendAideReply(${msg.id})">
                                <i class="fa fa-paper-plane me-1"></i>Envoyer la réponse
                            </button>
                        `}
                    </div>
                `;
            });
            
            listDiv.innerHTML = html;
        }
        
        function sendAideReply(id) {
            const reponse = document.getElementById('reponse_' + id).value.trim();
            
            if (!reponse) {
                alert('Veuillez écrire une réponse');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'reply_aide');
            formData.append('id', id);
            formData.append('reponse', reponse);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(resp => resp.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    loadAideMessages();
                } else {
                    alert('Erreur: ' + (data.error || 'Erreur inconnue'));
                }
            })
            .catch(err => {
                console.error('Erreur:', err);
                alert('Erreur lors de l\'envoi de la réponse');
            });
        }
        
        function updateAideBadge(count) {
            const badge = document.getElementById('aideBadge');
            if (count > 0) {
                badge.textContent = count;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function displayIdees() {
            const tbody = document.getElementById('ideesTableBody');
            const titleElement = document.getElementById('ideesTableTitle');
            tbody.innerHTML = '';
            
            // Filtrer les idées selon le filtre actuel (exclure les messages d'aide)
            let filteredIdees = allIdees.filter(i => !i.type || i.type !== 'aide');
            let title = 'Toutes les idées';
            
            if (currentFilter === 'Approuvé') {
                filteredIdees = filteredIdees.filter(i => i.statut === 'Approuvé');
                title = 'Idées approuvées';
            } else if (currentFilter === 'En attente') {
                filteredIdees = filteredIdees.filter(i => i.statut === 'En attente');
                title = 'Idées en attente';
            } else if (currentFilter === 'Rejeté') {
                filteredIdees = filteredIdees.filter(i => i.statut === 'Rejeté');
                title = 'Idées rejetées';
            }
            
            titleElement.textContent = title;
            
            // Afficher/masquer la colonne Statut selon le filtre
            const statutHeader = document.getElementById('statutHeader');
            const actionsHeader = document.getElementById('actionsHeader');
            
            if (currentFilter === 'all') {
                // Dans "Toutes les idées" : afficher les deux colonnes (Statut + Actions)
                statutHeader.style.display = 'table-cell';
                actionsHeader.textContent = 'Actions';
            } else {
                // Dans les autres filtres : masquer la colonne Statut, Actions devient Statut
                statutHeader.style.display = 'none';
                actionsHeader.textContent = 'Statut';
            }
            
            if (filteredIdees.length === 0) {
                const colspan = currentFilter === 'all' ? 9 : 8;
                tbody.innerHTML = `<tr><td colspan="${colspan}" class="text-center">Aucune idée trouvée</td></tr>`;
                return;
            }
            
            filteredIdees.forEach(i => {
                const tr = document.createElement('tr');
                
                const categorieAffichage = i.categorie_affichage || i.categorie || '-';
                const username = i.username || 'Non assigné';
                const titre = i.titre || '-';
                const impact = i.impact || '-';
                const priorite = i.niveau_priorite !== null && i.niveau_priorite !== undefined ? i.niveau_priorite : '-';
                const importance = i.importance || '-';
                
                // Déterminer le statut et la couleur
                const statut = i.statut || 'En attente';
                let statutClass = '';
                let statutColor = '';
                
                if(statut === 'Approuvé') {
                    statutClass = 'status-approved';
                    statutColor = '#00ffa0';
                } else if(statut === 'En attente') {
                    statutClass = 'status-pending';
                    statutColor = '#ffc107';
                } else if(statut === 'Rejeté') {
                    statutClass = 'status-rejected';
                    statutColor = '#ff4d4d';
                } else {
                    statutClass = 'status-pending';
                    statutColor = '#ffc107';
                }
                
                // Contenu de la colonne Statut (toujours affiché dans "Toutes les idées")
                const statutContent = `<span class="${statutClass}" style="color: ${statutColor}; font-weight: bold;">${statut}</span>`;
                
                // Contenu de la colonne Actions
                let actionsContent = '';
                if (currentFilter === 'all') {
                    // Dans "Toutes les idées" : afficher les boutons d'action
                    actionsContent = `
                        <div class="d-flex gap-2 flex-wrap">
                            <button class="btn btn-sm btn-success" onclick="updateStatus(${i.id}, 'Approuvé')">
                                <i class="fa fa-check me-1"></i>Approuver
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="updateStatus(${i.id}, 'En attente')">
                                <i class="fa fa-clock me-1"></i>En attente
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="updateStatus(${i.id}, 'Rejeté')">
                                <i class="fa fa-times me-1"></i>Rejeter
                            </button>
                            <button class="btn btn-sm btn-dark" onclick="deleteIdea(${i.id})">
                                <i class="fa fa-trash me-1"></i>Supprimer
                            </button>
                        </div>
                    `;
                } else {
                    // Dans les autres filtres : afficher seulement le statut dans la colonne Actions
                    actionsContent = statutContent;
                }
                
                // Construire le HTML de la ligne
                if (currentFilter === 'all') {
                    // Dans "Toutes les idées" : afficher Statut + Actions
                    tr.innerHTML = `
                        <td>${i.id}</td>
                        <td>${username}</td>
                        <td>${titre}</td>
                        <td>${categorieAffichage}</td>
                        <td>${impact}</td>
                        <td>${priorite}</td>
                        <td>${importance}</td>
                        <td>${statutContent}</td>
                        <td>${actionsContent}</td>
                    `;
                } else {
                    // Dans les autres filtres : afficher seulement Actions (qui contient le statut)
                    tr.innerHTML = `
                        <td>${i.id}</td>
                        <td>${username}</td>
                        <td>${titre}</td>
                        <td>${categorieAffichage}</td>
                        <td>${impact}</td>
                        <td>${priorite}</td>
                        <td>${importance}</td>
                        <td>${actionsContent}</td>
                    `;
                }
                
                tbody.appendChild(tr);
            });
        }

        function updateStatus(id, statut) {
            const ideaIndex = allIdees.findIndex(i => i.id == id);
            if (ideaIndex !== -1) {
                allIdees[ideaIndex].statut = statut;
            }
            
            fetch('admin.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id, statut})
            })
            .then(resp => resp.json())
            .then(res => {
                if(res.success) {
                    // Recharger les idées et réafficher avec le filtre actuel
                    displayIdees();
                    updateIdeesStatsChart();
                    loadIdees();
                } else {
                    alert('Erreur lors de la mise à jour du statut');
                    loadIdees();
                }
            })
            .catch(err => {
                console.error('Erreur:', err);
                loadIdees();
            });
        }

        function deleteIdea(id) {
            if (confirm("Voulez-vous vraiment supprimer cette idée ?")) {
                fetch('admin.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ delete: true, id })
                })
                .then(resp => resp.json())
                .then(res => {
                    if (res.success) {
                        alert("Idée supprimée avec succès !");
                        const ideaIndex = allIdees.findIndex(i => i.id == id);
                        if (ideaIndex !== -1) {
                            allIdees.splice(ideaIndex, 1);
                        }
                        displayIdees();
                        updateIdeesStatsChart();
                        loadIdees();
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

        // Fonctions utilisateurs
        function editUser(user, userType) {
            document.getElementById('user-type').value = userType;
            document.getElementById('user-id').value = user.user_id || user.id;
            document.getElementById('username').value = user.username;
            document.getElementById('password').value = '';
            
            document.getElementById('porteur-donateur-fields').style.display = 'none';
            document.getElementById('donateur-email').style.display = 'none';
            document.getElementById('entreprise-fields').style.display = 'none';
            
            if (userType === 'porteur') {
                document.getElementById('porteur-donateur-fields').style.display = 'block';
                document.getElementById('nom').value = user.nom || '';
                document.getElementById('prenom').value = user.prenom || '';
                document.getElementById('date_naissance').value = user.date_naissance || '';
            } else if (userType === 'donateur') {
                document.getElementById('porteur-donateur-fields').style.display = 'block';
                document.getElementById('donateur-email').style.display = 'block';
                document.getElementById('nom').value = user.nom || '';
                document.getElementById('prenom').value = user.prenom || '';
                document.getElementById('date_naissance').value = user.date_naissance || '';
                document.getElementById('email').value = user.email || '';
            } else if (userType === 'entreprise') {
                document.getElementById('entreprise-fields').style.display = 'block';
                document.getElementById('nom_entreprise').value = user.nom_entreprise || '';
                document.getElementById('lieu').value = user.lieu || '';
                document.getElementById('domaine').value = user.domaine || '';
            }
            
            document.getElementById('editModal').classList.add('show');
        }

        function closeModal() {
            document.getElementById('editModal').classList.remove('show');
        }

        function handleEditFormSubmit(event) {
            event.preventDefault();
            
            const form = document.getElementById('editForm');
            const formData = new FormData(form);
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                try {
                    const result = JSON.parse(data);
                    if (result.success) {
                        alert('Utilisateur mis à jour avec succès');
                        closeModal();
                        // Recharger la page pour afficher les changements
                        location.reload();
                    } else {
                        alert('Erreur: ' + (result.message || 'Erreur inconnue'));
                    }
                } catch (e) {
                    // Si ce n'est pas du JSON, c'est probablement une redirection HTML
                    // Dans ce cas, recharger la page
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de la mise à jour');
            });
            
            return false;
        }

        function deleteUser(userId, userType) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')) {
                // Utiliser AJAX pour éviter le rafraîchissement de page
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('user_type', userType);
                formData.append('user_id', userId);
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    try {
                        const result = JSON.parse(data);
                        if (result.success) {
                            alert('Utilisateur supprimé avec succès');
                            // Recharger seulement la section utilisateurs
                            location.reload();
                        } else {
                            alert('Erreur: ' + (result.message || 'Erreur inconnue'));
                        }
                    } catch (e) {
                        // Si ce n'est pas du JSON, c'est probablement une redirection HTML
                        // Dans ce cas, recharger la page
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de la suppression');
                });
            }
        }

        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeModal();
            }
        };

        // Variables pour éviter les initialisations multiples
        let chartsInitialized = false;
        let initAttempts = 0;
        const MAX_INIT_ATTEMPTS = 10;

        // Initialisation - Attendre que le DOM et Chart.js soient chargés
        function initializeCharts() {
            // Éviter les initialisations multiples
            if (chartsInitialized) {
                return;
            }
            
            // Limiter le nombre de tentatives
            if (initAttempts >= MAX_INIT_ATTEMPTS) {
                console.warn('Nombre maximum de tentatives d\'initialisation atteint');
                return;
            }
            
            initAttempts++;
            
            // Vérifier que Chart.js est disponible
            if (typeof Chart === 'undefined') {
                if (initAttempts < MAX_INIT_ATTEMPTS) {
                    setTimeout(initializeCharts, 200);
                }
                    return;
                }
                
            // Vérifier que les canvas existent et sont visibles avant de créer les graphiques
            const ideesStatsCanvas = document.getElementById('idees-stats-chart');
            const weeklyCanvas = document.getElementById('weeklySubmissionsChart');
            
            if (ideesStatsCanvas) {
                console.log('Canvas idées trouvé');
                // Créer le graphique idées par statut une seule fois
                if (!window.ideesStatsChart) {
                    console.log('Création du graphique idées par statut...');
                    createIdeesStatsChart(<?php echo $approvedIdees; ?>, <?php echo $pendingIdees; ?>, <?php echo $rejectedIdees; ?>, <?php echo $totalIdees; ?>);
            } else {
                    console.log('Graphique idées déjà créé');
                }
            } else {
                console.warn('Canvas idees-stats-chart non trouvé, nouvelle tentative...', {
                    attempt: initAttempts
                });
                if (initAttempts < MAX_INIT_ATTEMPTS) {
                    setTimeout(initializeCharts, 300);
                }
                return;
            }
            
            // Charger le graphique hebdomadaire une seule fois
            if (weeklyCanvas && !window.weeklyChart) {
                setTimeout(() => {
                    loadWeeklySubmissionsChart();
                }, 500);
            }
            
            chartsInitialized = true;
        }
        
        // Initialiser une seule fois après le chargement du DOM et de Chart.js
        function waitForChartJS() {
            if (typeof Chart !== 'undefined') {
                console.log('Chart.js est disponible, initialisation des graphiques...');
                // Attendre un peu pour que tout soit prêt
                setTimeout(function() {
                    initializeCharts();
                }, 200);
            } else {
                console.log('En attente de Chart.js...');
                setTimeout(waitForChartJS, 100);
            }
        }
        
        if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
                console.log('DOM chargé, attente de Chart.js...');
                waitForChartJS();
                // Fallback pour cacher le spinner si jQuery échoue
                setTimeout(function() {
                    const spinner = document.getElementById('spinner');
                    if (spinner && spinner.classList.contains('show')) {
                        spinner.classList.remove('show');
                    }
                }, 1000);
            });
        } else {
            console.log('DOM déjà chargé, attente de Chart.js...');
            waitForChartJS();
            // Fallback pour cacher le spinner si jQuery échoue
            setTimeout(function() {
                const spinner = document.getElementById('spinner');
                if (spinner && spinner.classList.contains('show')) {
                    spinner.classList.remove('show');
                }
            }, 1000);
        }

        // Fonctions de recherche et filtrage pour la gestion des utilisateurs
        function searchUsers(searchTerm, userType) {
            const tableId = userType === 'porteur' ? 'porteursTable' : 
                           userType === 'donateur' ? 'donateursTable' : 'entreprisesTable';
            const table = document.getElementById(tableId);
            if (!table) return;
            
            const tbody = table.querySelector('tbody');
            if (!tbody) return;
            
            const rows = tbody.querySelectorAll('tr');
            const term = searchTerm.toLowerCase().trim();
            let visibleCount = 0;
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (term === '' || text.includes(term)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Mettre à jour le badge de comptage
            const countBadge = document.getElementById(`${userType}Count`);
            if (countBadge) {
                countBadge.textContent = visibleCount;
            }
        }

        function sortTable(tableId, columnIndex, isNumeric = false) {
            const table = document.getElementById(tableId);
            if (!table) return;
            
            const tbody = table.querySelector('tbody');
            if (!tbody) return;
            
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const isAscending = table.dataset.sortOrder !== 'asc' || table.dataset.sortColumn != columnIndex;
            
            rows.sort((a, b) => {
                const aText = a.cells[columnIndex]?.textContent.trim() || '';
                const bText = b.cells[columnIndex]?.textContent.trim() || '';
                
                if (isNumeric) {
                    const aNum = parseInt(aText) || 0;
                    const bNum = parseInt(bText) || 0;
                    return isAscending ? aNum - bNum : bNum - aNum;
                } else {
                    return isAscending ? aText.localeCompare(bText) : bText.localeCompare(aText);
                }
            });
            
            // Réorganiser les lignes
            rows.forEach(row => tbody.appendChild(row));
            
            // Mettre à jour l'état de tri
            table.dataset.sortColumn = columnIndex;
            table.dataset.sortOrder = isAscending ? 'asc' : 'desc';
            
            // Mettre à jour les indicateurs de tri dans les en-têtes
            const headers = table.querySelectorAll('thead th');
            headers.forEach((header, index) => {
                header.classList.remove('sort-asc', 'sort-desc');
                if (index === columnIndex) {
                    header.classList.add(isAscending ? 'sort-asc' : 'sort-desc');
                }
            });
        }

        // Fonction de recherche globale
        function performGlobalUserSearch() {
            const searchTerm = document.getElementById('globalUserSearch').value.toLowerCase().trim();
            const userTypeFilter = document.getElementById('userTypeFilter').value;
            
            const sections = {
                'porteur': document.getElementById('porteursSection'),
                'donateur': document.getElementById('donateursSection'),
                'entreprise': document.getElementById('entreprisesSection')
            };
            
            const tables = {
                'porteur': document.querySelector('#porteursTable tbody'),
                'donateur': document.querySelector('#donateursTable tbody'),
                'entreprise': document.querySelector('#entreprisesTable tbody')
            };
            
            let totalVisible = 0;
            
            Object.keys(tables).forEach(type => {
                const section = sections[type];
                const tbody = tables[type];
                
                if (userTypeFilter !== 'all' && userTypeFilter !== type) {
                    // Masquer seulement la section de table si le filtre ne correspond pas
                    if (section) section.style.display = 'none';
                    return;
                } else {
                    // Toujours afficher la section si elle correspond au filtre
                    if (section) section.style.display = '';
                }
                
                if (!tbody) return;
                
                const rows = tbody.querySelectorAll('tr');
                let visibleCount = 0;
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (searchTerm === '' || text.includes(searchTerm)) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                totalVisible += visibleCount;
                
                // Mettre à jour le badge de comptage
                const countBadge = document.getElementById(`${type}Count`);
                if (countBadge) {
                    countBadge.textContent = visibleCount;
                }
            });
        }

        function resetUserFilters() {
            document.getElementById('globalUserSearch').value = '';
            document.getElementById('userTypeFilter').value = 'all';
            
            // Afficher toutes les sections de tables
            const sections = ['porteursSection', 'donateursSection', 'entreprisesSection'];
            sections.forEach(sectionId => {
                const section = document.getElementById(sectionId);
                if (section) section.style.display = '';
            });
            
            // Afficher toutes les lignes
            document.querySelectorAll('#userView table tbody tr').forEach(row => {
                row.style.display = '';
            });
            
            // Réinitialiser les compteurs
            document.getElementById('porteurCount').textContent = '<?php echo $countPorteurs; ?>';
            document.getElementById('donateurCount').textContent = '<?php echo $countDonateurs; ?>';
            document.getElementById('entrepriseCount').textContent = '<?php echo $countEntreprises; ?>';
        }

        // Initialiser les fonctionnalités de recherche et tri pour chaque table
        document.addEventListener('DOMContentLoaded', function() {
            // Recherche globale
            const globalSearch = document.getElementById('globalUserSearch');
            if (globalSearch) {
                globalSearch.addEventListener('input', performGlobalUserSearch);
            }
            
            const userTypeFilter = document.getElementById('userTypeFilter');
            if (userTypeFilter) {
                userTypeFilter.addEventListener('change', performGlobalUserSearch);
            }
            
            // Ajouter les écouteurs de recherche individuels
            const searchInputs = document.querySelectorAll('.user-search-input');
            searchInputs.forEach(input => {
                input.addEventListener('input', function(e) {
                    const userType = this.dataset.userType;
                    const tbody = document.querySelector(`#${userType}sTable tbody`);
                    if (!tbody) return;
                    
                    const searchTerm = e.target.value.toLowerCase().trim();
                    const rows = tbody.querySelectorAll('tr');
                    let visibleCount = 0;
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        if (searchTerm === '' || text.includes(searchTerm)) {
                            row.style.display = '';
                            visibleCount++;
                        } else {
                            row.style.display = 'none';
                        }
                    });
                    
                    // Mettre à jour le badge
                    const countBadge = document.getElementById(`${userType}Count`);
                    if (countBadge) {
                        countBadge.textContent = visibleCount;
                    }
                });
            });
            
            // Ajouter les écouteurs de tri sur les en-têtes
            const tableIds = ['porteursTable', 'donateursTable', 'entreprisesTable'];
            tableIds.forEach(tableId => {
                const table = document.getElementById(tableId);
                if (!table) return;
                
                const headers = table.querySelectorAll('thead th');
                headers.forEach((header, colIndex) => {
                    // Ne pas rendre la colonne Actions triable
                    if (header.textContent.trim().toLowerCase() === 'actions') return;
                    
                    header.style.cursor = 'pointer';
                    header.title = 'Cliquer pour trier';
                    header.addEventListener('click', function() {
                        const isNumeric = colIndex === 0; // ID est numérique
                        sortTable(tableId, colIndex, isNumeric);
                    });
                });
            });
        });
        
        // Ajuster la position du bouton plein écran selon la présence du bouton de musique
        function adjustFullscreenButtonPosition() {
            const fullscreenBtn = document.getElementById('fullscreenBtn');
            const musicBtn = document.getElementById('music-open-btn');
            
            if (!fullscreenBtn) return;
            
            // Attendre un peu pour que le bouton de musique soit créé
            setTimeout(() => {
                const musicBtnCheck = document.getElementById('music-open-btn');
                if (musicBtnCheck) {
                    // Si le bouton de musique existe, positionner à gauche
                    fullscreenBtn.style.right = '90px';
                } else {
                    // Sinon, positionner à droite
                    fullscreenBtn.style.right = '20px';
                }
            }, 500);
            
            // Vérifier aussi après un délai plus long
            setTimeout(() => {
                const musicBtnCheck = document.getElementById('music-open-btn');
                if (musicBtnCheck && fullscreenBtn.style.right !== '90px') {
                    fullscreenBtn.style.right = '90px';
                }
            }, 1000);
        }
        
        // Fonctionnalité plein écran
        function toggleFullscreen() {
            const btn = document.getElementById('fullscreenBtn');
            const icon = btn.querySelector('i');
            
            if (!document.fullscreenElement && !document.webkitFullscreenElement && 
                !document.mozFullScreenElement && !document.msFullscreenElement) {
                // Entrer en plein écran
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen();
                } else if (document.documentElement.webkitRequestFullscreen) {
                    document.documentElement.webkitRequestFullscreen();
                } else if (document.documentElement.mozRequestFullScreen) {
                    document.documentElement.mozRequestFullScreen();
                } else if (document.documentElement.msRequestFullscreen) {
                    document.documentElement.msRequestFullscreen();
                }
                icon.classList.remove('fa-expand');
                icon.classList.add('fa-compress');
                btn.title = 'Sortir du plein écran';
            } else {
                // Sortir du plein écran
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                } else if (document.mozCancelFullScreen) {
                    document.mozCancelFullScreen();
                } else if (document.msExitFullscreen) {
                    document.msExitFullscreen();
                }
                icon.classList.remove('fa-compress');
                icon.classList.add('fa-expand');
                btn.title = 'Plein écran';
            }
        }
        
        // Écouter les changements de plein écran
        document.addEventListener('fullscreenchange', updateFullscreenIcon);
        document.addEventListener('webkitfullscreenchange', updateFullscreenIcon);
        document.addEventListener('mozfullscreenchange', updateFullscreenIcon);
        document.addEventListener('MSFullscreenChange', updateFullscreenIcon);
        
        function updateFullscreenIcon() {
            const btn = document.getElementById('fullscreenBtn');
            if (!btn) return;
            const icon = btn.querySelector('i');
            const isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || 
                                   document.mozFullScreenElement || document.msFullscreenElement);
            
            if (isFullscreen) {
                icon.classList.remove('fa-expand');
                icon.classList.add('fa-compress');
                btn.title = 'Sortir du plein écran';
            } else {
                icon.classList.remove('fa-compress');
                icon.classList.add('fa-expand');
                btn.title = 'Plein écran';
            }
        }
        
        // Ajuster la position au chargement
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', adjustFullscreenButtonPosition);
        } else {
            adjustFullscreenButtonPosition();
        }
        
        // Observer les changements du DOM pour détecter l'ajout du bouton de musique
        if (typeof MutationObserver !== 'undefined') {
            const observer = new MutationObserver(function(mutations) {
                const musicBtn = document.getElementById('music-open-btn');
                const fullscreenBtn = document.getElementById('fullscreenBtn');
                if (musicBtn && fullscreenBtn) {
                    fullscreenBtn.style.right = '90px';
                }
            });
            
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    </script>
    
    <!-- Bouton plein écran -->
    <button id="fullscreenBtn" class="fullscreen-btn" onclick="toggleFullscreen()" title="Plein écran">
        <i class="fa fa-expand"></i>
    </button>
</body>
</html>
