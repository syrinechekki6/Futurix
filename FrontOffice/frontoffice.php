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

// Fonction pour envoyer un email via SMTP
function sendEmailViaOutlook($to, $subject, $message) {
    // Charger la configuration email depuis le backoffice
    $configFile = __DIR__ . '/../BackOffice/email_config.php';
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
    error_log("Tentative d'envoi email - De: $from, Vers: $to, Sujet: $subject");
    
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

// Suppression d'une idée
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = $_POST['delete_id'];

    try {
        // Démarrer une transaction pour garantir la cohérence
        $pdo->beginTransaction();

        // Étape 1: Supprimer de la table idee d'abord (table principale)
        $stmt = $pdo->prepare("DELETE FROM idee WHERE id = ?");
        $stmt->execute([$id]);
        
        // Vérifier si une ligne a été supprimée
        if ($stmt->rowCount() > 0) {
            // Étape 2: Supprimer de la table categorie (si elle existe)
            // Si categorie.id1 = idee.id, on supprime la catégorie correspondante
            try {
                $stmtCat = $pdo->prepare("DELETE FROM categorie WHERE id1 = ?");
                $stmtCat->execute([$id]);
            } catch(Exception $e) {
                // Si la table categorie n'a pas d'entrée, ce n'est pas grave
            }

            // Valider la transaction
            $pdo->commit();
            
            // Retirer l'ID de la session si présent
            if(isset($_SESSION['my_ideas']) && is_array($_SESSION['my_ideas'])) {
                $_SESSION['my_ideas'] = array_values(array_filter($_SESSION['my_ideas'], function($val) use ($id) {
                    return $val != $id;
                }));
            }
            echo json_encode(['success'=>true, 'message'=>'Idée supprimée avec succès']);
        } else {
            // Annuler la transaction si aucune ligne n'a été supprimée
            $pdo->rollBack();
            echo json_encode(['success'=>false, 'error'=>'Aucune idée trouvée avec cet ID']);
        }
    } catch(Exception $e) {
        // En cas d'erreur, annuler la transaction
        if($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
    }
    exit;
}

// Ajout d'une idée
// Ne traiter que si ce n'est pas une modification (pas d'ID dans POST et pas depuis edit_idee.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id']) && !isset($_POST['id'])) {
    $titre = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $impact = $_POST['impact'] ?? '';
    $importance = $_POST['importance'] ?? '';
    $priorite = intval($_POST['priority'] ?? 0);
    $userEmail = $_POST['email'] ?? '';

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
        INSERT INTO idee (titre, description, categorie, impact, importance, niveau_priorite, fichier_joint, email)
        VALUES (:titre, :description, :categorie, :impact, :importance, :niveau_priorite, :fichier_joint, :email)
    ");
    $stmt->execute([
        ':titre' => $titre,
        ':description' => $description,
        ':categorie' => $categoryForIdea,
        ':impact' => $impact,
        ':importance' => $importance,
        ':niveau_priorite' => $priorite,
        ':fichier_joint' => $fichier_joint,
        ':email' => !empty($userEmail) && filter_var($userEmail, FILTER_VALIDATE_EMAIL) ? $userEmail : null
    ]);
    $lastId = $pdo->lastInsertId();

    // Enregistrer dans la table categorie SEULEMENT si c'est "Autre"
    if($category === 'Autre' && $otherCategory !== ''){
        $stmtCat = $pdo->prepare("
            INSERT INTO categorie (id1, nom_cat, titre1)
            VALUES (:id1, :nom_cat, :titre1)
        ");
        $stmtCat->execute([
            ':id1' => $lastId,
            ':nom_cat' => $categoryName,
            ':titre1' => $titre
        ]);
    }

    if(!isset($_SESSION['my_ideas'])) $_SESSION['my_ideas'] = [];
    $_SESSION['my_ideas'][] = $lastId;

    // Envoyer un email de confirmation lorsque l'idée est soumise (statut "En attente")
    if (!empty($userEmail) && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        $titreIdea = htmlspecialchars($titre);
        
        $subject = "Votre idée a été soumise avec succès - Futurix";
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
                .status { padding: 10px 20px; border-radius: 5px; display: inline-block; margin: 10px 0; font-weight: bold; background-color: #ffc107; color: #000; }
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
                    <p>Nous vous confirmons que votre idée a été <strong>soumise avec succès</strong> et est actuellement <strong>en cours d'examen</strong> par notre équipe.</p>
                    <div class='idea-title'>Titre de votre idée : $titreIdea</div>
                    <div class='status'>Statut : En attente</div>
                    <p>Notre équipe va examiner votre idée et vous informera de sa décision dans les plus brefs délais.</p>
                    <p>Vous recevrez un email de notification dès que votre idée sera approuvée ou rejetée.</p>
                    <p>Merci de votre contribution à Futurix !</p>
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
        $emailSent = sendEmailViaOutlook($userEmail, $subject, $message);
        if ($emailSent) {
            error_log("✓ Email de confirmation envoyé avec succès à: " . $userEmail);
        } else {
            error_log("✗ ÉCHEC envoi email de confirmation à: " . $userEmail . " - Vérifiez la configuration SMTP du serveur");
        }
    } else {
        error_log("✗ Email invalide ou vide pour la nouvelle idée - L'email de confirmation ne sera pas envoyé");
    }

}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>futurix3 Idées</title>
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
  flex-wrap: wrap;
  gap: 20px;
}
.header .logo { font-size: 1.8rem; font-weight:bold; }
.header nav ul { display:flex; list-style:none; margin: 0; padding: 0; }
.header nav ul li { margin-left:30px; }
.header nav ul li a { color:#fff; text-decoration:none; }
.header nav ul li a:hover { color: rgba(15,95,55,0.8); }

/* ==== Search Bar in Header ==== */
.search-container {
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;
  max-width: 500px;
  margin: 0 auto;
}

.search-form {
  display: flex;
  width: 100%;
  gap: 0;
  position: relative;
}

.search-input {
  flex: 1;
  padding: 12px 45px 12px 15px;
  border: 2px solid rgba(0,255,127,0.3);
  border-radius: 25px 0 0 25px;
  background: rgba(0,0,0,0.4);
  color: #fff;
  font-size: 14px;
  outline: none;
  transition: all 0.3s ease;
}

.search-input::placeholder {
  color: rgba(255,255,255,0.6);
}

.search-input:focus {
  border-color: #00ff7f;
  background: rgba(0,0,0,0.6);
  box-shadow: 0 0 15px rgba(0,255,127,0.3);
}

.search-btn {
  padding: 12px 25px;
  border: 2px solid #00ff7f;
  border-left: none;
  border-radius: 0 25px 25px 0;
  background: linear-gradient(135deg, #00ff7f 0%, #138f5d 100%);
  color: #1a3d2f;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 100px;
}

.search-btn:hover {
  background: linear-gradient(135deg, #00e673 0%, #0f7a4d 100%);
  box-shadow: 0 5px 20px rgba(0,255,127,0.5);
  transform: translateY(-2px);
}

.search-btn:active {
  transform: translateY(0);
}

body {
  margin:0;
  min-height:100vh;
  font-family: Arial, sans-serif;
  background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('bg.jpeg');
  background-size: cover;
  background-position: center;
  color: #fff;
}

/* ==== Container ==== */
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
  transition: transform 0.3s ease;
  margin: 40px auto;
}

.container:hover {
  transform: translateY(-5px);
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
  transition: all 0.3s ease;
}
button:hover { 
  opacity:0.8; 
  transform: translateY(-3px);
  box-shadow: 0 5px 15px rgba(0,255,127,0.4);
}

.chatbot-btn-img {
  background: transparent;
  border: 2px solid #00ff7f;
  padding: 8px 12px;
  border-radius: 50%;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
}

.chatbot-btn-img:hover {
  background: rgba(0,255,127,0.2);
  border-color: #00e673;
  box-shadow: 0 5px 20px rgba(0,255,127,0.5);
  transform: translateY(-3px) scale(1.1);
}

.chatbot-btn-img img {
  filter: drop-shadow(0 0 5px rgba(0,255,127,0.5));
}

/* ==== Filtres et Tri ==== */
.filter-sort-container button:hover {
  background: rgba(0,255,127,0.2) !important;
  box-shadow: 0 0 10px rgba(0,255,127,0.4);
  transform: translateY(-2px);
}

.filter-sort-container select:hover {
  border-color: #00ff7f !important;
  box-shadow: 0 0 8px rgba(0,255,127,0.3);
}

.filter-sort-container select:focus {
  outline: none;
  border-color: #00ff7f !important;
  box-shadow: 0 0 10px rgba(0,255,127,0.5);
}

table {
  width:100%;
  margin:20px 0;
  border-collapse: collapse;
  background: rgba(0,0,0,0.5);
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 5px 15px rgba(0,0,0,0.3);
  transition: all 0.3s ease;
}

table:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0,255,127,0.2);
  border: 1px solid rgba(0,255,127,0.3);
}

th, td {
  padding:10px;
  border-bottom: 1px solid rgba(0,255,127,0.3);
  text-align:left;
}
th { background: rgba(0,255,127,0.2); font-weight:bold; }

.action-btn { 
  padding:6px 12px; 
  border:none; 
  border-radius:6px; 
  cursor:pointer; 
  font-weight:bold; 
  margin:2px; 
  transition: all 0.3s ease;
}
.action-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 3px 8px rgba(0,0,0,0.2);
}
.modif { 
  background:#ffa500; 
  color:#fff; 
}
.modif:hover {
  background:#e59400;
}
.suppr { 
  background:#ff4d4d; 
  color:white; 
}
.suppr:hover {
  background:#e60000;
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
  table, th, td{ font-size:14px; }
  button{ font-size:14px; padding:8px 16px; }
  .header { flex-direction:column; padding:15px 20px; }
  .header nav ul { flex-direction:column; gap:10px; margin-top:10px; }
  .search-container { max-width: 100%; order: 2; }
  .header .logo { order: 1; }
  .header nav { order: 3; width: 100%; }
  .search-form { flex-direction: column; }
  .search-input { border-radius: 25px; }
  .search-btn { border-radius: 25px; border-left: 2px solid #00ff7f; }
}

/* ==== Loader ==== */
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
  border-top-color: #00ff7f;
  animation: spin 1.2s linear infinite;
}

.loader-ring::after {
  top: 15px; left: 15px; right: 15px; bottom: 15px;
  border: 3px solid transparent;
  border-top-color: #138f5d;
  animation: spin 1.8s linear infinite reverse;
}

.loader-logo {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  font-size: 1.8rem;
  font-weight: 800;
  color: #00ff7f;
  text-shadow: 0 0 30px rgba(0,255,127,0.6);
}

@keyframes spin { to { transform: rotate(360deg); } }

.loader-text {
  margin-top: 30px;
  font-size: 1rem;
  color: #00ff7f;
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
  margin-left:-10px;
  margin-top:-10px;
  background:#00ff7f;
  border-radius:50%;
  box-shadow: 0 0 10px #00ff7f;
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

.loader-text {
  margin-top: 15px;
  font-size: 1.2rem;
  color: #00ff7f;
  font-weight: bold;
}

</style>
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
  
  <!-- Search Bar -->
  <div class="search-container">
    <form method="get" action="recherche.php" class="search-form">
      <input type="text" name="search_idee" placeholder="Rechercher une idée..." class="search-input" required>
      <button type="submit" class="search-btn">Rechercher</button>
    </form>
  </div>
  
  <nav>
    <ul>
      <li><a href="index_okhra.html">Accueil</a></li>
      <li><a href="about.html">À propos</a></li>
      <li><a href="projects.html">Projets</a></li>
      <li><a href="contact.html">Contact</a></li>
      <li><a href="connect.html">Connecter</a></li>
    </ul>
  </nav>
</div>

<!-- Filtres et Tri - Cadre séparé sous le header -->
<div class="filter-sort-container" style="max-width: 800px; margin: 15px auto; padding: 12px 15px; background: rgba(0,0,0,0.6); border-radius: 8px; border: 1px solid rgba(0,255,127,0.4); box-shadow: 0 3px 10px rgba(0,0,0,0.3);">
  <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; justify-content: center;">
    <select id="filterCategory" style="padding: 6px 12px; border-radius: 5px; border: 1px solid rgba(0,255,127,0.5); background: rgba(15,95,55,0.3); color: #00ff7f; cursor: pointer; font-size: 13px;">
      <option value="">Toutes les catégories</option>
      <option value="Technologie">Technologie</option>
      <option value="Environnement">Environnement</option>
      <option value="Éducation">Éducation</option>
      <option value="Santé">Santé</option>
      <option value="Humaine">Humaine</option>
      <option value="Autre">Autre</option>
    </select>
    
    <button onclick="applyFilters()" style="padding: 6px 15px; border-radius: 5px; border: none; background: rgba(15,95,55,0.8); color: #00ff7f; cursor: pointer; font-weight: bold; font-size: 13px; transition: all 0.3s;">Filtrer</button>
    <button onclick="resetFilters()" style="padding: 6px 15px; border-radius: 5px; border: 1px solid rgba(0,255,127,0.5); background: transparent; color: #00ff7f; cursor: pointer; font-weight: bold; font-size: 13px; transition: all 0.3s;">Réinitialiser</button>
    
    <label style="color: #00ff7f; font-weight: bold; font-size: 13px; margin: 0 5px 0 10px;">Trier:</label>
    <select id="sortBy" onchange="applySort()" style="padding: 6px 12px; border-radius: 5px; border: 1px solid rgba(0,255,127,0.5); background: rgba(15,95,55,0.3); color: #00ff7f; cursor: pointer; font-size: 13px;">
      <option value="titre_asc">Titre (A-Z)</option>
      <option value="titre_desc">Titre (Z-A)</option>
    </select>
  </div>
</div>

<div class="container">
  <h1>Gestion des idées futurix3</h1>

  <div class="actions">
    <button onclick="viewMine()">Mes idées</button>
    <button onclick="viewAll()">Toutes les idées</button>
    <button onclick="goToForm()">Retour au formulaire</button>
    <button onclick="window.location.href='chatbot.php'" class="chatbot-btn-img" title="Parler au Chatbot">
      <img src="chat.png" alt="Chatbot" style="width: 30px; height: 30px; vertical-align: middle;">
    </button>
  </div>

  <div id="ideasTable">
<?php
$view = $_GET['view'] ?? '';
$filterCategory = $_GET['category'] ?? '';
$sortBy = $_GET['sort'] ?? 'titre_asc';

// Construire la clause WHERE
$whereConditions = [];
$params = [];

if ($view === 'mine' && !empty($_SESSION['my_ideas'])) {
    $placeholders = implode(',', array_fill(0, count($_SESSION['my_ideas']), '?'));
    $whereConditions[] = "idee.id IN ($placeholders)";
    $params = array_merge($params, $_SESSION['my_ideas']);
    $viewTitle = "Mes idées";
} else if ($view === 'all') {
    $viewTitle = "Toutes les idées";
} else {
    $idees = [];
    $viewTitle = "";
}

// Ajouter les filtres
if (!empty($filterCategory)) {
    $whereConditions[] = "idee.categorie = ?";
    $params[] = $filterCategory;
}

// Construire la clause ORDER BY - trier par titre des idées
$orderBy = "idee.titre ASC";
switch ($sortBy) {
    case 'titre_asc':
        $orderBy = "idee.titre ASC";
        break;
    case 'titre_desc':
        $orderBy = "idee.titre DESC";
        break;
    default:
        $orderBy = "idee.titre ASC";
}

if (!empty($viewTitle)) {
    $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";
    
    $sql = "
        SELECT idee.id, idee.titre, idee.categorie, idee.impact, idee.niveau_priorite, idee.fichier_joint, categorie.nom_cat, users.username
        FROM idee 
        LEFT JOIN categorie ON idee.id = categorie.id1
        LEFT JOIN users ON idee.email = users.email
        $whereClause
        ORDER BY $orderBy
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h2>$viewTitle</h2>";
} else {
    $idees = [];
}
if (!empty($idees)) {
    echo "<table>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Titre</th>
                <th>Catégorie</th>
                <th>Impact</th>
                <th>Priorité</th>
                <th>Fichier</th>
                <th>Actions</th>
            </tr>";
    foreach ($idees as $idee) {
        $username = $idee['username'] ?? 'Non assigné';
        echo "<tr id='idee-{$idee['id']}' style='vertical-align:middle'>
                <td>{$idee['id']}</td>
                <td>{$username}</td>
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
// ==== Loader hide ====
window.addEventListener('load', function() {
    const loader = document.getElementById('loader');
    // Réduire le délai du loader pour améliorer la perception de vitesse
    setTimeout(() => {
        loader.style.opacity='0';
        setTimeout(()=>loader.style.display='none',300);
    }, 500); // Réduit de 1000ms à 500ms
});

// ==== Navigation ====
function goToForm() { window.location.href = 'frontoffice_form.html'; }
function viewMine() { 
  const params = new URLSearchParams(window.location.search);
  params.set('view', 'mine');
  window.location.href = '?' + params.toString();
}
function viewAll() { 
  const params = new URLSearchParams(window.location.search);
  params.set('view', 'all');
  window.location.href = '?' + params.toString();
}

function applyFilters() {
  const params = new URLSearchParams(window.location.search);
  const category = document.getElementById('filterCategory').value;
  
  if (category) {
    params.set('category', category);
  } else {
    params.delete('category');
  }
  
  // Préserver la vue actuelle
  if (!params.has('view')) {
    params.set('view', 'all');
  }
  
  window.location.href = '?' + params.toString();
}

function resetFilters() {
  const params = new URLSearchParams(window.location.search);
  params.delete('category');
  params.delete('sort');
  
  // Préserver la vue actuelle
  if (!params.has('view')) {
    params.set('view', 'all');
  }
  
  window.location.href = '?' + params.toString();
}

function applySort() {
  const params = new URLSearchParams(window.location.search);
  const sortBy = document.getElementById('sortBy').value;
  
  params.set('sort', sortBy);
  
  // Préserver la vue actuelle
  if (!params.has('view')) {
    params.set('view', 'all');
  }
  
  window.location.href = '?' + params.toString();
}

// Initialiser les valeurs des filtres depuis l'URL
window.addEventListener('DOMContentLoaded', function() {
  const params = new URLSearchParams(window.location.search);
  const category = params.get('category') || '';
  const sort = params.get('sort') || 'titre_asc';
  
  if (document.getElementById('filterCategory')) {
    document.getElementById('filterCategory').value = category;
  }
  if (document.getElementById('sortBy')) {
    document.getElementById('sortBy').value = sort;
  }
});
function editIdea(id) { window.location.href = 'edit_idee.php?id=' + id; }
function deleteIdea(id) {
  if(confirm("Voulez-vous vraiment supprimer cette idée ?")) {
    fetch('', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'delete_id=' + id
    })
    .then(response => response.json())
    .then(data => { 
      if(data.success) {
        const row = document.getElementById('idee-' + id);
        if(row) {
          row.remove();
          // Recharger la page pour mettre à jour la liste
          setTimeout(() => {
            window.location.reload();
          }, 500);
        }
      } else {
        alert('Erreur lors de la suppression: ' + (data.error || 'Erreur inconnue'));
        console.error('Erreur suppression:', data);
      }
    })
    .catch(error => {
      alert('Erreur lors de la suppression: ' + error.message);
      console.error('Erreur fetch:', error);
    }); 
  }
}

</script>
</body>
</html>
