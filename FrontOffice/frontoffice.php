<?php
session_start();

$host = 'localhost';
$dbname = 'futurix4';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Vérifier et ajouter les colonnes manquantes si elles n'existent pas (une seule fois via cache)
    $columnsChecked = $_SESSION['columns_checked'] ?? false;
    if (!$columnsChecked) {
        try {
            // Vérifier toutes les colonnes en une seule requête
            $checkColumns = $pdo->query("SHOW COLUMNS FROM idee");
            $existingColumns = [];
            while ($row = $checkColumns->fetch(PDO::FETCH_ASSOC)) {
                $existingColumns[] = $row['Field'];
            }
            
            // Ajouter les colonnes manquantes
            if (!in_array('username', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `username` VARCHAR(50) NULL AFTER `email`");
            }
            if (!in_array('statut', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `statut` ENUM('En attente', 'Approuvé', 'Rejeté') DEFAULT 'En attente'");
            }
            if (!in_array('date_soumission', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `date_soumission` DATETIME NULL");
            }
            if (!in_array('reponse_admin', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `reponse_admin` TEXT NULL AFTER `statut`");
            }
            if (!in_array('date_reponse', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `date_reponse` DATETIME NULL AFTER `reponse_admin`");
            }
            if (!in_array('lu_par_user', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `lu_par_user` TINYINT(1) DEFAULT 0 AFTER `date_reponse`");
            }
            if (!in_array('lu_par_admin', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `lu_par_admin` TINYINT(1) DEFAULT 0 AFTER `lu_par_user`");
            }
            if (!in_array('type', $existingColumns)) {
                $pdo->exec("ALTER TABLE `idee` ADD COLUMN `type` ENUM('idee', 'aide') DEFAULT 'idee' AFTER `id`");
            }
            
            $_SESSION['columns_checked'] = true;
        } catch(PDOException $e) {
            // Ignorer les erreurs silencieusement après la première vérification
        }
    }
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

// Vérifier si l'utilisateur est connecté (pour la navigation)
$loggedInUsername = $_SESSION['username'] ?? null;
$loggedInUserEmail = $_SESSION['email'] ?? null;
$isLoggedIn = !empty($loggedInUsername);

// Traitement des messages d'aide
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_aide') {
    $loggedInUsername = $_SESSION['username'] ?? null;
    $loggedInUserEmail = $_SESSION['email'] ?? null;
    
    if (empty($loggedInUsername)) {
        echo json_encode(['success' => false, 'error' => 'Vous devez être connecté pour envoyer un message d\'aide']);
        exit;
    }
    
    $message = trim($_POST['message'] ?? '');
    if (empty($message)) {
        echo json_encode(['success' => false, 'error' => 'Le message ne peut pas être vide']);
        exit;
    }
    
    try {
        // Insérer comme une idée avec type='aide'
        $stmt = $pdo->prepare("
            INSERT INTO idee (type, titre, description, email, username, statut, date_soumission, lu_par_admin)
            VALUES ('aide', 'Message d\'aide', ?, ?, ?, 'En attente', NOW(), 0)
        ");
        $stmt->execute([$message, $loggedInUserEmail, $loggedInUsername]);
        
        echo json_encode(['success' => true, 'message' => 'Votre message a été envoyé avec succès. Vous recevrez une réponse dans les notifications.']);
    } catch(PDOException $e) {
        error_log("Erreur envoi message d'aide: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur lors de l\'envoi du message: ' . $e->getMessage()]);
    }
    exit;
}

// Récupération des notifications (messages d'aide avec réponse)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_notifications') {
    $loggedInUsername = $_SESSION['username'] ?? null;
    
    if (empty($loggedInUsername)) {
        echo json_encode(['success' => false, 'error' => 'Non connecté']);
        exit;
    }
    
    try {
        // Récupérer les messages d'aide avec réponse
        $stmt = $pdo->prepare("
            SELECT id, description as message, reponse_admin as reponse, date_reponse, date_soumission, lu_par_user
            FROM idee 
            WHERE type = 'aide' AND username = ? AND reponse_admin IS NOT NULL
            ORDER BY date_reponse DESC
            LIMIT 50
        ");
        $stmt->execute([$loggedInUsername]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Compter les non lus avec une requête SQL optimisée
        $countStmt = $pdo->prepare("
            SELECT COUNT(*) as unreadCount
            FROM idee 
            WHERE type = 'aide' AND username = ? AND reponse_admin IS NOT NULL AND lu_par_user = 0
        ");
        $countStmt->execute([$loggedInUsername]);
        $unreadCount = $countStmt->fetch(PDO::FETCH_ASSOC)['unreadCount'];
        
        echo json_encode(['success' => true, 'notifications' => $notifications, 'unreadCount' => $unreadCount]);
    } catch(PDOException $e) {
        error_log("Erreur récupération notifications: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur lors de la récupération']);
    }
    exit;
}

// Marquer une notification comme lue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    $loggedInUsername = $_SESSION['username'] ?? null;
    $id = intval($_POST['id'] ?? 0);
    
    if (empty($loggedInUsername)) {
        echo json_encode(['success' => false, 'error' => 'Non connecté']);
        exit;
    }
    
    try {
        if ($id > 0) {
            // Marquer une notification spécifique
            $stmt = $pdo->prepare("
                UPDATE idee 
                SET lu_par_user = 1 
                WHERE id = ? AND username = ? AND type = 'aide'
            ");
            $stmt->execute([$id, $loggedInUsername]);
        } else {
            // Marquer toutes les notifications de l'utilisateur comme lues
            $stmt = $pdo->prepare("
                UPDATE idee 
                SET lu_par_user = 1 
                WHERE username = ? AND type = 'aide' AND reponse_admin IS NOT NULL AND lu_par_user = 0
            ");
            $stmt->execute([$loggedInUsername]);
        }
        
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        error_log("Erreur marquer comme lu: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur']);
    }
    exit;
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
// ET ce n'est pas un message d'aide ou une autre action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id']) && !isset($_POST['id']) && !isset($_POST['action'])) {
    error_log("=== DÉBUT TRAITEMENT SOUMISSION IDÉE ===");
    error_log("POST data: " . print_r($_POST, true));
    
    $titre = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $impact = $_POST['impact'] ?? '';
    $importance = $_POST['importance'] ?? '';
    $priorite = intval($_POST['priority'] ?? 0);
    
    error_log("Données reçues - Titre: '$titre', Description: " . strlen($description) . " chars, Impact: '$impact', Importance: " . strlen($importance) . " chars, Priorité: $priorite");
    
    // Récupérer le username et l'email de la session (utilisé pour la connexion)
    $loggedInUsername = $_SESSION['username'] ?? null;
    $loggedInUserEmail = $_SESSION['email'] ?? null;
    
    error_log("Session - Username: " . ($loggedInUsername ?? 'NULL') . ", Email: " . ($loggedInUserEmail ?? 'NULL'));
    
    // Si l'utilisateur est connecté (a un username) mais l'email n'est pas dans la session, le récupérer depuis la base
    if (!empty($loggedInUsername) && empty($loggedInUserEmail)) {
        try {
            $stmt = $pdo->prepare("SELECT email FROM users WHERE username = :username");
            $stmt->execute([':username' => $loggedInUsername]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($userData && !empty($userData['email'])) {
                $_SESSION['email'] = $userData['email'];
                $loggedInUserEmail = $userData['email'];
                error_log("Email récupéré depuis la base: $loggedInUserEmail");
            }
        } catch(PDOException $e) {
            error_log("Erreur lors de la récupération de l'email: " . $e->getMessage());
        }
    }
    
    // Si l'utilisateur n'est pas connecté ou n'a pas d'email, rediriger vers frontoffice.php (sans paramètre d'erreur)
    if (empty($loggedInUsername) || empty($loggedInUserEmail)) {
        error_log("ERREUR: Utilisateur non connecté ou email manquant - Redirection vers frontoffice.php");
        error_log("Username vide: " . (empty($loggedInUsername) ? 'OUI' : 'NON') . ", Email vide: " . (empty($loggedInUserEmail) ? 'OUI' : 'NON'));
        header('Location: /Integration2/View/FrontOffice/frontoffice.php');
        exit;
    }
    $userEmail = $loggedInUserEmail;
    
    error_log("Utilisateur connecté - Username: $loggedInUsername, Email: $userEmail");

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
        $uploadDir = __DIR__ . '/uploads/';
        if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $fichier_joint);
    }

    // Vérifier que les données ne sont pas vides avant insertion
    if (empty(trim($titre)) || empty(trim($description)) || empty(trim($categoryForIdea)) || empty(trim($impact)) || empty(trim($importance))) {
        error_log("ERREUR: Données manquantes - Titre: " . (empty($titre) ? 'VIDE' : $titre) . ", Description: " . (empty($description) ? 'VIDE' : 'OK') . ", Catégorie: " . (empty($categoryForIdea) ? 'VIDE' : $categoryForIdea) . ", Impact: " . (empty($impact) ? 'VIDE' : $impact) . ", Importance: " . (empty($importance) ? 'VIDE' : 'OK'));
        header('Location: /Integration2/View/FrontOffice/frontoffice.php?error=missing_data');
        exit;
    }
    
    // Insérer avec le username de la session
    try {
        $stmt = $pdo->prepare("
            INSERT INTO idee (titre, description, categorie, impact, importance, niveau_priorite, fichier_joint, email, username, statut, date_soumission)
            VALUES (:titre, :description, :categorie, :impact, :importance, :niveau_priorite, :fichier_joint, :email, :username, 'En attente', NOW())
        ");
        
        $result = $stmt->execute([
            ':titre' => trim($titre),
            ':description' => trim($description),
            ':categorie' => trim($categoryForIdea),
            ':impact' => trim($impact),
            ':importance' => trim($importance),
            ':niveau_priorite' => $priorite,
            ':fichier_joint' => $fichier_joint,
            ':email' => !empty($userEmail) && filter_var($userEmail, FILTER_VALIDATE_EMAIL) ? $userEmail : null,
            ':username' => $loggedInUsername
        ]);
        
        if (!$result) {
            $errorInfo = $stmt->errorInfo();
            error_log("ERREUR SQL lors de l'insertion: " . print_r($errorInfo, true));
            header('Location: /Integration2/View/FrontOffice/frontoffice.php?error=insert_failed');
            exit;
        }
        
        $lastId = $pdo->lastInsertId();
        
        if (empty($lastId)) {
            error_log("ERREUR: Aucun ID retourné après insertion - Vérifiez la table idee et la colonne AUTO_INCREMENT");
            header('Location: /Integration2/View/FrontOffice/frontoffice.php?error=no_id_returned');
            exit;
        }
        
        // Debug: Vérifier que les données sont bien insérées
        error_log("✓ Idée insérée avec succès - ID: $lastId, Titre: $titre, Catégorie: $categoryForIdea, Impact: $impact, Priorité: $priorite, Username: $loggedInUsername, Email: $userEmail");
        
        // Vérifier immédiatement que l'idée existe dans la base
        $verifyStmt = $pdo->prepare("SELECT id, titre, username, statut FROM idee WHERE id = ?");
        $verifyStmt->execute([$lastId]);
        $verifyResult = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        if ($verifyResult) {
            error_log("✓ VÉRIFICATION: Idée trouvée dans la base - ID: {$verifyResult['id']}, Titre: {$verifyResult['titre']}, Username: {$verifyResult['username']}, Statut: {$verifyResult['statut']}");
        } else {
            error_log("✗ ERREUR CRITIQUE: L'idée avec ID $lastId n'a pas été trouvée dans la base après insertion!");
        }
        
    } catch(PDOException $e) {
        error_log("ERREUR PDO lors de l'insertion de l'idée: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        error_log("Code erreur SQL: " . $e->getCode());
        header('Location: /Integration2/View/FrontOffice/frontoffice.php?error=database_error');
        exit;
    }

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

    // Envoyer automatiquement un email de confirmation à l'utilisateur connecté
    // L'email est obligatoire lors de l'inscription, donc $userEmail est toujours valide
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
    
    // Envoyer l'email automatiquement à l'utilisateur connecté
    $emailSent = sendEmailViaOutlook($userEmail, $subject, $message);
    if ($emailSent) {
        error_log("✓ Email de confirmation envoyé automatiquement à: " . $userEmail);
    } else {
        error_log("✗ ÉCHEC envoi email de confirmation à: " . $userEmail . " - Vérifiez la configuration SMTP du serveur");
    }

    // Vérifier une dernière fois que l'idée existe avant de rediriger
    $finalCheck = $pdo->prepare("SELECT id, titre, username FROM idee WHERE id = ?");
    $finalCheck->execute([$lastId]);
    $finalResult = $finalCheck->fetch(PDO::FETCH_ASSOC);
    
    if ($finalResult) {
        error_log("✓ CONFIRMATION FINALE: Idée ID $lastId trouvée - Titre: {$finalResult['titre']}, Username: {$finalResult['username']}");
        // Redirection pour éviter la double soumission (pattern POST-Redirect-GET)
        // Rediriger vers "Mes idées" pour que l'utilisateur voie immédiatement son idée soumise
        header('Location: /Integration2/View/FrontOffice/frontoffice.php?view=mine&success=1');
        exit;
    } else {
        error_log("✗ ERREUR CRITIQUE: L'idée ID $lastId n'existe pas dans la base après insertion!");
        // Rediriger quand même mais avec un message d'erreur
        header('Location: /Integration2/View/FrontOffice/frontoffice.php?view=mine&error=insert_failed');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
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
.header nav ul li { margin-left:30px; position: relative; }
.header nav ul li a { color:#fff; text-decoration:none; }
.header nav ul li a:hover { color: rgba(15,95,55,0.8); }

/* Dropdown Menu */
.dropdown {
  position: relative;
  display: inline-block;
}

.dropdown-content {
  display: none;
  position: absolute;
  right: 0;
  background: linear-gradient(90deg, rgba(13,31,24,0.8), rgba(15,95,55,0.8));
  min-width: 180px;
  box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.5);
  z-index: 1000;
  border-radius: 8px;
  border: 1px solid rgba(15,95,55,0.3);
  margin-top: 10px;
  overflow: hidden;
}

.dropdown-content a {
  color: #fff;
  padding: 12px 16px;
  text-decoration: none;
  display: block;
  transition: all 0.3s;
  border-bottom: 1px solid rgba(15,95,55,0.2);
}

.dropdown-content a:last-child {
  border-bottom: none;
}

.dropdown-content a:hover {
  color: rgba(15,95,55,0.8);
}

.dropdown.active .dropdown-content {
  display: block;
}

.dropdown:hover .dropdown-content {
  display: block;
}

.dropdown:hover > a,
.dropdown.active > a {
  color: rgba(15,95,55,0.8);
}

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

:root {
    --green: #00ff7f;
    --green-light: #2fffa5;
    --green-dark: #00cc66;
    --green-darker: #138f5d;
    --green-glow: rgba(0, 255, 127, 0.4);
    --green-shadow: rgba(0, 255, 127, 0.2);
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

/* Bouton plein écran - Positionné à côté du bouton de musique */
.fullscreen-btn {
  position: fixed;
  bottom: 20px;
  right: 90px; /* À gauche du bouton de musique (20px + 60px + 10px d'espace) */
  width: 60px;
  height: 60px;
  background: linear-gradient(135deg, rgba(13, 31, 24, 0.95), rgba(15, 95, 55, 0.95));
  border: 2px solid rgba(0, 255, 127, 0.3);
  border-radius: 50%;
  color: #00ff7f;
  font-size: 20px;
  cursor: pointer;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.5), 0 0 15px rgba(0, 255, 127, 0.3);
  transition: all 0.3s ease;
}
.fullscreen-btn:hover {
  transform: scale(1.1);
  border-color: #00ff7f;
  box-shadow: 0 6px 30px rgba(0, 0, 0, 0.6), 0 0 25px rgba(0, 255, 127, 0.5);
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
    right: 70px; /* Ajusté pour mobile (10px + 50px + 10px) */
    width: 50px;
    height: 50px;
    font-size: 18px;
  }
}

</style>
<link rel="stylesheet" href="music-player.css">
</head>
<body>

<!-- Charger le script de musique IMMÉDIATEMENT pour qu'il fonctionne pendant le loading -->
<script src="music-player.js"></script>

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
      <li><a href="index.html">Accueil</a></li>
      <li><a href="about.html">À propos</a></li>
      <li><a href="projects.html">Projets</a></li>
      <li><a href="contact.html">Contact</a></li>
      <?php if ($isLoggedIn && !empty($loggedInUsername)): ?>
        <li class="dropdown" id="profileDropdown">
          <a href="mon_profil.php" onclick="event.preventDefault(); toggleDropdown(); return false;">Mon Profil ▼</a>
          <div class="dropdown-content">
            <a href="mon_profil.php">Mon Profil</a>
            <a href="frontoffice.php?view=mine">Mes idées</a>
            <a href="frontoffice.php?view=all">Toutes les idées</a>
            <a href="#" onclick="handleLogout(); return false;">Déconnexion</a>
          </div>
        </li>
      <?php else: ?>
        <li><a href="login.php">Connecter</a></li>
      <?php endif; ?>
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

<?php
// Afficher le message de succès si l'idée a été soumise avec succès
if (isset($_GET['success']) && $_GET['success'] == '1') {
    echo '<div style="max-width: 800px; margin: 20px auto; padding: 15px; background: rgba(0,255,127,0.2); border: 2px solid #00ff7f; border-radius: 8px; color: #00ff7f; text-align: center; box-shadow: 0 0 15px rgba(0,255,127,0.5);">';
    echo '<strong style="font-size: 18px;">✓ Votre idée a été soumise avec succès !</strong><br>';
    echo '<span style="font-size: 14px;">Votre idée est maintenant en attente d\'examen par notre équipe.</span>';
    echo '</div>';
}

// Afficher les messages d'erreur
if (isset($_GET['error'])) {
    $errorMsg = '';
    switch($_GET['error']) {
        case 'not_logged_in':
            $errorMsg = '⚠️ Vous devez être connecté pour soumettre une idée. Veuillez vous <a href="login.php" style="color: #00ff7f;">connecter</a> ou vous <a href="signup.php" style="color: #00ff7f;">inscrire</a>.';
            break;
        case 'insert_failed':
            $errorMsg = '⚠️ Erreur lors de l\'enregistrement de votre idée. Veuillez réessayer ou consulter <a href="test_idees.php" style="color: #00ff7f;">test_idees.php</a> pour diagnostiquer.';
            break;
        case 'missing_data':
            $errorMsg = '⚠️ Des données sont manquantes. Veuillez remplir tous les champs obligatoires.';
            break;
        default:
            $errorMsg = '⚠️ Une erreur est survenue. Veuillez réessayer.';
    }
    echo '<div style="max-width: 800px; margin: 20px auto; padding: 15px; background: rgba(255,0,0,0.2); border: 2px solid #ff0000; border-radius: 8px; color: #ff0000; text-align: center; box-shadow: 0 0 15px rgba(255,0,0,0.5);">';
    echo '<strong style="font-size: 18px;">' . $errorMsg . '</strong>';
    echo '</div>';
}
?>

<div class="container">
  <h1>Gestion des idées futurix3</h1>

  <div class="actions">
    <button onclick="goToForm()">Poser votre idée</button>
    <button onclick="viewMine()">Mes idées</button>
    <button onclick="viewAll()">Toutes les idées</button>
    <button onclick="showAide(); return false;">Aide</button>
    <button onclick="showNotifications(); return false;" class="notification-btn" title="Notifications" style="position: relative; background: transparent; border: none; cursor: pointer; padding: 5px;">
      <i class="fa fa-bell" style="font-size: 24px; color: #00ff7f;"></i>
      <span id="notificationBadge" style="display:none; position: absolute; top: -5px; right: -5px; background:red; color:white; border-radius:50%; padding:2px 6px; font-size:11px; min-width:18px; text-align:center;">0</span>
    </button>
    <button onclick="window.location.href='chatbot.php'" class="chatbot-btn-img" title="Parler au Chatbot">
      <img src="chat.png" alt="Chatbot" style="width: 30px; height: 30px; vertical-align: middle;">
    </button>
  </div>
  
  <script>
  // Définir showAide immédiatement pour qu'elle soit disponible dès le chargement
  function showAide() {
    try {
      const overlay = document.getElementById('aideModalOverlay');
      if (!overlay) {
        console.error('Erreur: aideModalOverlay non trouvé');
        // Réessayer après un court délai
        setTimeout(function() {
          const overlayRetry = document.getElementById('aideModalOverlay');
          if (overlayRetry) {
            overlayRetry.style.display = 'flex';
            overlayRetry.style.visibility = 'visible';
            overlayRetry.style.opacity = '1';
            document.body.style.overflow = 'hidden';
          } else {
            console.error('Erreur: aideModalOverlay toujours non trouvé après délai');
            alert('Erreur: Impossible d\'afficher le formulaire d\'aide. Veuillez recharger la page.');
          }
        }, 100);
        return false;
      }
      
      overlay.style.display = 'flex';
      overlay.style.visibility = 'visible';
      overlay.style.opacity = '1';
      // Empêcher le scroll du body quand le modal est ouvert
      document.body.style.overflow = 'hidden';
      return false;
    } catch(error) {
      console.error('Erreur dans showAide():', error);
      alert('Erreur: Impossible d\'afficher le formulaire d\'aide.');
      return false;
    }
  }
  
  // S'assurer que la fonction est disponible globalement
  window.showAide = showAide;
  </script>
  
  <!-- Modal Aide -->
  <div id="aideModalOverlay" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 10000; align-items: center; justify-content: center;">
    <div id="aideSection" style="max-width: 600px; width: 90%; padding: 30px; background: rgba(13,31,24,0.95); border-radius: 12px; border: 2px solid rgba(0,255,127,0.5); box-shadow: 0 10px 40px rgba(0,0,0,0.5); position: relative;">
      <button onclick="hideAide()" style="position: absolute; top: 10px; right: 10px; background: transparent; border: none; color: #00ff7f; font-size: 24px; cursor: pointer; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s;" onmouseover="this.style.background='rgba(0,255,127,0.2)'" onmouseout="this.style.background='transparent'">×</button>
      <h2 style="color: #00ff7f; margin-bottom: 20px; margin-top: 0;">Besoin d'aide ?</h2>
      <p style="color: #ccc; margin-bottom: 20px;">Écrivez votre problème ci-dessous. L'administrateur vous répondra dans les notifications.</p>
      <form id="aideForm" onsubmit="sendAide(event)">
        <textarea id="aideMessageText" name="message" rows="6" style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid rgba(0,255,127,0.5); background: rgba(15,95,55,0.3); color: #00ff7f; font-size: 14px; resize: vertical; box-sizing: border-box;" placeholder="Décrivez votre problème..." required></textarea>
        <div style="margin-top: 15px; display: flex; gap: 10px; justify-content: flex-end;">
          <button type="button" onclick="hideAide()" style="padding: 10px 20px; border-radius: 5px; border: 1px solid rgba(0,255,127,0.5); background: transparent; color: #00ff7f; cursor: pointer; transition: all 0.3s;" onmouseover="this.style.background='rgba(0,255,127,0.1)'" onmouseout="this.style.background='transparent'">Annuler</button>
          <button type="submit" style="padding: 10px 20px; border-radius: 5px; border: none; background: rgba(15,95,55,0.8); color: #00ff7f; cursor: pointer; font-weight: bold; transition: all 0.3s;" onmouseover="this.style.background='rgba(15,95,55,1)'" onmouseout="this.style.background='rgba(15,95,55,0.8)'">Envoyer</button>
        </div>
      </form>
      <div id="aideMessageDiv" style="margin-top: 15px; display: none;"></div>
    </div>
  </div>
  
  <!-- Modal Notifications -->
  <div id="notificationsModalOverlay" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 10000; align-items: center; justify-content: center;">
    <div id="notificationsSection" style="max-width: 700px; width: 90%; max-height: 80vh; overflow-y: auto; padding: 30px; background: rgba(13,31,24,0.95); border-radius: 12px; border: 2px solid rgba(0,255,127,0.5); box-shadow: 0 10px 40px rgba(0,0,0,0.5); position: relative;">
      <button onclick="hideNotifications()" style="position: absolute; top: 10px; right: 10px; background: transparent; border: none; color: #00ff7f; font-size: 24px; cursor: pointer; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s;" onmouseover="this.style.background='rgba(0,255,127,0.2)'" onmouseout="this.style.background='transparent'">×</button>
      <h2 style="color: #00ff7f; margin-bottom: 20px; margin-top: 0;">Mes Notifications</h2>
      <div id="notificationsList" style="margin-top: 20px;">
        <p style="color: #ccc;">Chargement des notifications...</p>
      </div>
    </div>
  </div>
  
  <div id="ideasTable">
<?php
// Les variables $loggedInUsername, $loggedInUserEmail et $isLoggedIn sont déjà définies plus haut pour la navigation

$view = $_GET['view'] ?? '';
$filterCategory = $_GET['category'] ?? '';
$sortBy = $_GET['sort'] ?? 'titre_asc';

// Par défaut, ne pas afficher d'idées - juste les boutons
// L'utilisateur doit cliquer sur "Mes idées" ou "Toutes les idées" pour voir les idées

// Construire la clause WHERE
$whereConditions = [];
$params = [];

if ($view === 'mine') {
    if ($isLoggedIn && !empty($loggedInUsername)) {
        // Filtrer UNIQUEMENT par username de l'utilisateur connecté
        // L'email est maintenant obligatoire lors de l'inscription, donc toutes les nouvelles idées ont un username
        $whereConditions[] = "idee.username = ?";
        $params[] = $loggedInUsername;
        $viewTitle = "Mes idées";
    } else {
        // Si pas connecté, ne rien afficher
        $idees = [];
        $viewTitle = "Mes idées (vous devez être connecté)";
    }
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

if (!empty($viewTitle) && ($view === 'mine' || $view === 'all')) {
    // Ajouter le filtre pour exclure les messages d'aide (ne montrer que les idées)
    $whereConditions[] = "(idee.type = 'idee' OR idee.type IS NULL)";
    
    $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";
    
    $sql = "
        SELECT 
            idee.id, 
            idee.titre,
            idee.description,
            idee.categorie,
            idee.impact,
            idee.importance,
            idee.niveau_priorite,
            idee.fichier_joint,
            categorie.nom_cat,
            idee.username,
            idee.email,
            idee.statut,
            idee.date_soumission
        FROM idee 
        LEFT JOIN categorie ON idee.id = categorie.id1
        $whereClause
        ORDER BY $orderBy
        LIMIT 1000
    ";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("ERREUR SQL frontoffice: " . $e->getMessage());
        $idees = [];
    }
    
    echo "<h2>$viewTitle</h2>";
} else {
    $idees = [];
    if (!empty($viewTitle)) {
        echo "<h2>$viewTitle</h2>";
        echo "<p style='color: #fff; text-align: center; padding: 20px;'>Aucune idée trouvée.</p>";
    }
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
        // Afficher le username de l'idée (celui utilisé pour la connexion)
        $username = $idee['username'] ?? 'Non assigné';
        
        // Vérifier si c'est une idée de l'utilisateur connecté (pour la mettre en évidence dans "Toutes les idées")
        $isMyIdea = false;
        if ($isLoggedIn && $view === 'all') {
            // Vérifier si c'est l'idée de l'utilisateur connecté
            if (!empty($loggedInUsername) && $idee['username'] === $loggedInUsername) {
                $isMyIdea = true;
            } elseif (!empty($loggedInUserEmail) && $idee['email'] === $loggedInUserEmail && empty($idee['username'])) {
                $isMyIdea = true;
            }
        }
        
        // Style spécial pour les idées de l'utilisateur connecté dans "Toutes les idées"
        $rowStyle = $isMyIdea ? "vertical-align:middle; background-color: rgba(0,255,127,0.1); border-left: 3px solid #00ff7f;" : "vertical-align:middle";
        $myIdeaBadge = $isMyIdea ? " <span style='color: #00ff7f; font-size: 11px; font-weight: bold;'>(Mes idées)</span>" : "";
        
        // Récupérer les valeurs directement depuis le tableau - gérer les valeurs NULL correctement
        $titreVal = $idee['titre'] ?? null;
        $titre = ($titreVal !== null && trim($titreVal) !== '') ? htmlspecialchars($titreVal) : '-';
        
        $categorieVal = $idee['categorie'] ?? null;
        $categorie = ($categorieVal !== null && trim($categorieVal) !== '') 
            ? (($categorieVal === 'Autre' && !empty($idee['nom_cat'])) ? htmlspecialchars($idee['nom_cat']) : htmlspecialchars($categorieVal)) 
            : '-';
        
        $impactVal = $idee['impact'] ?? null;
        $impact = ($impactVal !== null && trim($impactVal) !== '') ? htmlspecialchars($impactVal) : '-';
        
        $priorite = (isset($idee['niveau_priorite']) && $idee['niveau_priorite'] !== null && $idee['niveau_priorite'] !== '') ? $idee['niveau_priorite'] : '-';
        
        // Debug temporaire pour voir ce qui est récupéré pour chaque idée
        if ($titre === '-' || $categorie === '-' || $impact === '-' || $priorite === '-') {
            error_log("DEBUG - Idée ID {$idee['id']}: titre=" . var_export($titreVal, true) . ", categorie=" . var_export($categorieVal, true) . ", impact=" . var_export($impactVal, true) . ", priorite=" . var_export($idee['niveau_priorite'] ?? 'NULL', true));
        }
        
        echo "<tr id='idee-{$idee['id']}' style='$rowStyle'>
                <td>{$idee['id']}</td>
                <td>{$username}{$myIdeaBadge}</td>
                <td>{$titre}</td>
                <td>{$categorie}</td>
                <td>{$impact}</td>
                <td>{$priorite}</td>";

        echo $idee['fichier_joint']
            ? "<td><a href='uploads/{$idee['fichier_joint']}'>Voir fichier</a></td>"
            : "<td>-</td>";

        echo "<td>";
        if($view === 'all') {
            echo "<a href='details_idee.php?id={$idee['id']}'>Voir détails</a>";
            
            // Afficher les boutons Modifier et Supprimer seulement si c'est l'idée de l'utilisateur connecté
            if ($isMyIdea) {
                echo " | <button class='action-btn modif' onclick='editIdea({$idee['id']})'>Modifier</button>
                      <button class='action-btn suppr' onclick='deleteIdea({$idee['id']})'>Supprimer</button>";
            }
        } else {
            // Dans "Mes idées", toujours afficher les boutons
            echo "<button class='action-btn modif' onclick='editIdea({$idee['id']})'>Modifier</button>
                  <button class='action-btn suppr' onclick='deleteIdea({$idee['id']})'>Supprimer</button>";
        }
        echo "</td></tr>";
    }
    echo "</table>";
} else if (empty($viewTitle) && $isLoggedIn) {
    // Message d'accueil si l'utilisateur est connecté mais n'a pas sélectionné de vue
    echo "<div style='text-align: center; padding: 40px; background: rgba(0,0,0,0.5); border-radius: 10px; margin: 20px 0;'>";
    echo "<h2 style='color: #00ff7f; margin-bottom: 20px;'>Bienvenue, " . htmlspecialchars($loggedInUsername ?? 'Utilisateur') . " !</h2>";
    echo "<p style='color: #e8e8e8; font-size: 1.1rem; margin-bottom: 15px;'>Sélectionnez une option ci-dessus pour commencer :</p>";
    echo "<ul style='list-style: none; padding: 0; color: #b0b0b0;'>";
    echo "<li style='margin: 10px 0;'>📝 <strong>Poser votre idée</strong> : Soumettez une nouvelle idée</li>";
    echo "<li style='margin: 10px 0;'>📋 <strong>Mes idées</strong> : Consultez vos idées soumises</li>";
    echo "<li style='margin: 10px 0;'>🌐 <strong>Toutes les idées</strong> : Explorez toutes les idées de la plateforme</li>";
    echo "<li style='margin: 10px 0;'>💬 <strong>Chatbot</strong> : Parlez avec notre assistant</li>";
    echo "</ul>";
    echo "</div>";
} else if (empty($viewTitle)) {
    // Message si l'utilisateur n'est pas connecté
    echo "<div style='text-align: center; padding: 40px; background: rgba(0,0,0,0.5); border-radius: 10px; margin: 20px 0;'>";
    echo "<h2 style='color: #00ff7f; margin-bottom: 20px;'>Bienvenue sur Futurix !</h2>";
    echo "<p style='color: #e8e8e8; font-size: 1.1rem;'>Veuillez vous connecter pour accéder à vos idées.</p>";
    echo "<a href='login.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: rgba(15,95,55,0.8); color: #00ff7f; text-decoration: none; border-radius: 5px;'>Se connecter</a>";
    echo "</div>";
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
function goToForm() { window.location.href = 'frontoffice_form.php'; }
function viewMine() { 
  window.location.href = 'frontoffice.php?view=mine';
}
function viewAll() { 
  window.location.href = 'frontoffice.php?view=all';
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
    fetch('frontoffice.php', {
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

// Dropdown menu toggle
function toggleDropdown() {
  const dropdown = document.getElementById('profileDropdown');
  dropdown.classList.toggle('active');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
  const dropdown = document.getElementById('profileDropdown');
  if (dropdown && !dropdown.contains(event.target)) {
    dropdown.classList.remove('active');
  }
});

// Handle logout
function handleLogout() {
  if (confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
    window.location.href = 'login.php';
  }
}

function hideAide() {
  const overlay = document.getElementById('aideModalOverlay');
  if (overlay) {
    overlay.style.display = 'none';
    // Réactiver le scroll du body
    document.body.style.overflow = 'auto';
    // Réinitialiser le formulaire
    const form = document.getElementById('aideForm');
    if (form) {
      form.reset();
    }
  }
}

// Fermer les modals si on clique sur l'overlay (en dehors du modal)
document.addEventListener('DOMContentLoaded', function() {
  // Modal Aide
  const aideOverlay = document.getElementById('aideModalOverlay');
  if (aideOverlay) {
    aideOverlay.addEventListener('click', function(e) {
      if (e.target === aideOverlay) {
        hideAide();
      }
    });
  }
  
  // Modal Notifications
  const notificationsOverlay = document.getElementById('notificationsModalOverlay');
  if (notificationsOverlay) {
    notificationsOverlay.addEventListener('click', function(e) {
      if (e.target === notificationsOverlay) {
        hideNotifications();
      }
    });
  }
  
  // Fermer avec la touche Escape
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      const aideOverlay = document.getElementById('aideModalOverlay');
      const notificationsOverlay = document.getElementById('notificationsModalOverlay');
      
      if (aideOverlay && aideOverlay.style.display === 'flex') {
        hideAide();
      } else if (notificationsOverlay && notificationsOverlay.style.display === 'flex') {
        hideNotifications();
      }
    }
  });
});

function sendAide(event) {
  event.preventDefault();
  const message = document.getElementById('aideMessageText').value.trim();
  
  if (!message) {
    alert('Veuillez écrire votre message');
    return;
  }
  
  const formData = new FormData();
  formData.append('action', 'send_aide');
  formData.append('message', message);
  
  fetch('frontoffice.php', {
    method: 'POST',
    body: formData
  })
  .then(response => {
    if (!response.ok) {
      throw new Error('Erreur HTTP: ' + response.status);
    }
    return response.text();
  })
  .then(text => {
    try {
      const data = JSON.parse(text);
      if (data.success) {
        alert(data.message);
        document.getElementById('aideMessageText').value = '';
        hideAide();
        loadNotifications(); // Recharger les notifications
      } else {
        alert('Erreur: ' + (data.error || 'Erreur inconnue'));
      }
    } catch(e) {
      console.error('Erreur parsing JSON:', e);
      console.error('Réponse reçue:', text);
      alert('Erreur: Réponse invalide du serveur. Vérifiez la console pour plus de détails.');
    }
  })
  .catch(error => {
    console.error('Erreur:', error);
    alert('Erreur lors de l\'envoi du message: ' + error.message);
  });
}

function showNotifications() {
  try {
    const overlay = document.getElementById('notificationsModalOverlay');
    if (!overlay) {
      console.error('Erreur: notificationsModalOverlay non trouvé');
      setTimeout(function() {
        const overlayRetry = document.getElementById('notificationsModalOverlay');
        if (overlayRetry) {
          overlayRetry.style.display = 'flex';
          overlayRetry.style.visibility = 'visible';
          overlayRetry.style.opacity = '1';
          document.body.style.overflow = 'hidden';
          loadNotifications();
        }
      }, 100);
      return false;
    }
    
    overlay.style.display = 'flex';
    overlay.style.visibility = 'visible';
    overlay.style.opacity = '1';
    // Empêcher le scroll du body quand le modal est ouvert
    document.body.style.overflow = 'hidden';
    // Charger les notifications
    loadNotifications();
    return false;
  } catch(error) {
    console.error('Erreur dans showNotifications():', error);
    return false;
  }
}

function hideNotifications() {
  // Marquer toutes les notifications non lues comme lues
  markAllNotificationsAsRead();
  
  try {
    const overlay = document.getElementById('notificationsModalOverlay');
    if (overlay) {
      overlay.style.display = 'none';
      // Réactiver le scroll du body
      document.body.style.overflow = 'auto';
    }
  } catch(error) {
    console.error('Erreur dans hideNotifications():', error);
  }
}

function markAllNotificationsAsRead() {
  // Marquer toutes les notifications comme lues en une seule requête
  const formData = new FormData();
  formData.append('action', 'mark_read');
  formData.append('id', 0); // 0 = marquer toutes les notifications
  
  fetch('frontoffice.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    // Mettre à jour le badge immédiatement
    updateNotificationBadge(0);
  })
  .catch(error => {
    console.error('Erreur marquer comme lu:', error);
    // Mettre à jour le badge quand même
    updateNotificationBadge(0);
  });
}

function loadNotifications() {
  const listDiv = document.getElementById('notificationsList');
  listDiv.innerHTML = '<p style="color: #ccc;">Chargement des notifications...</p>';
  
  fetch('frontoffice.php?action=get_notifications')
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        updateNotificationBadge(data.unreadCount);
        displayNotifications(data.notifications);
      } else {
        listDiv.innerHTML = '<p style="color: #ff0000;">Erreur: ' + (data.error || 'Erreur inconnue') + '</p>';
      }
    })
    .catch(error => {
      console.error('Erreur:', error);
      listDiv.innerHTML = '<p style="color: #ff0000;">Erreur lors du chargement des notifications</p>';
    });
}

function displayNotifications(notifications) {
  const listDiv = document.getElementById('notificationsList');
  
  if (notifications.length === 0) {
    listDiv.innerHTML = '<p style="color: #ccc;">Aucune notification pour le moment.</p>';
    return;
  }
  
  let html = '';
  notifications.forEach(notif => {
    const isUnread = !notif.lu_par_user;
    const dateReponse = notif.date_reponse ? new Date(notif.date_reponse).toLocaleString('fr-FR') : '';
    
    html += `
      <div data-notification-id="${notif.id}" data-is-unread="${isUnread}" style="margin-bottom: 15px; padding: 15px; background: ${isUnread ? 'rgba(0,255,127,0.1)' : 'rgba(0,0,0,0.3)'}; border-radius: 5px; border: 1px solid rgba(0,255,127,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
          <strong style="color: #00ff7f;">Votre message:</strong>
          ${isUnread ? '<span style="background: red; color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px;">Nouveau</span>' : ''}
        </div>
        <p style="color: #ccc; margin-bottom: 15px; white-space: pre-wrap;">${escapeHtml(notif.message)}</p>
        ${notif.reponse ? `
          <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid rgba(0,255,127,0.3);">
            <strong style="color: #00ff7f;">Réponse de l'administrateur:</strong>
            <p style="color: #fff; margin-top: 5px; white-space: pre-wrap;">${escapeHtml(notif.reponse)}</p>
            ${dateReponse ? `<small style="color: #888;">Répondu le: ${dateReponse}</small>` : ''}
          </div>
        ` : ''}
        ${isUnread ? `<button onclick="markAsRead(${notif.id})" style="margin-top: 10px; padding: 5px 15px; border-radius: 5px; border: 1px solid rgba(0,255,127,0.5); background: transparent; color: #00ff7f; cursor: pointer; font-size: 12px;">Marquer comme lu</button>` : ''}
      </div>
    `;
  });
  
  listDiv.innerHTML = html;
}

function markAsRead(id) {
  const formData = new FormData();
  formData.append('action', 'mark_read');
  formData.append('id', id);
  
  fetch('frontoffice.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      loadNotifications(); // Recharger les notifications
    }
  })
  .catch(error => {
    console.error('Erreur:', error);
  });
}

function updateNotificationBadge(count) {
  const badge = document.getElementById('notificationBadge');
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

// Charger les notifications au chargement de la page
window.addEventListener('DOMContentLoaded', function() {
  <?php if ($isLoggedIn): ?>
  loadNotifications();
  <?php endif; ?>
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
  
  // Vérifier aussi après un délai plus long (au cas où le lecteur de musique se charge plus tard)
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

// Ajuster la position au chargement et après un délai
window.addEventListener('DOMContentLoaded', function() {
  adjustFullscreenButtonPosition();
});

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
