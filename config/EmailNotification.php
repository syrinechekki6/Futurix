<?php
/**
 * Fonction helper pour envoyer des notifications par email à l'administrateur
 * lors d'actions sur les utilisateurs (création, modification, suppression)
 */

// Adresse email de l'administrateur
define('ADMIN_EMAIL', 'marnaoui.ahmed@esprit.tn');

/**
 * Fonction pour envoyer un email via SMTP (utilise la fonction existante)
 */
function sendEmailNotification($to, $subject, $message) {
    // Charger la configuration email depuis le backoffice
    $configFile = __DIR__ . '/../View/BackOffice/email_config.php';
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
        error_log("SMTP Password non configuré pour EmailNotification");
        return false;
    }
    
    // Log avant envoi
    error_log("Tentative d'envoi email notification - De: $from, Vers: $to, Sujet: $subject");
    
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
        return false;
    }
    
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
        error_log("Email notification envoyé avec succès vers: $to");
        return true;
    } else {
        error_log("Erreur SMTP envoi: $response");
        return false;
    }
}

/**
 * Envoyer une notification lors de l'inscription d'un nouvel utilisateur
 */
function notifyUserRegistration($userData) {
    $action = "Inscription d'un nouvel utilisateur";
    $actionIcon = "✅";
    $actionColor = "#00ffa0";
    
    $userTypeLabels = [
        'admin' => 'Administrateur',
        'porteur' => 'Porteur d\'Idée',
        'donateur' => 'Donateur',
        'entreprise' => 'Entreprise'
    ];
    
    $userTypeLabel = $userTypeLabels[$userData['type_user']] ?? $userData['type_user'];
    
    $details = "
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>ID Utilisateur:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['user_id'] ?? 'N/A') . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Username:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['username'] ?? 'N/A') . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Email:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['email'] ?? 'N/A') . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Type d'utilisateur:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userTypeLabel) . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Date d'inscription:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . date('d/m/Y H:i:s') . "</td>
    </tr>";
    
    // Ajouter les détails spécifiques selon le type d'utilisateur
    if (in_array($userData['type_user'], ['porteur', 'donateur'])) {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['nom'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Prénom:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['prenom'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Date de naissance:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['date_naissance'] ?? 'N/A') . "</td>
        </tr>";
    } elseif ($userData['type_user'] === 'entreprise') {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom de l'entreprise:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['nom_entreprise'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Lieu:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['lieu'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Domaine:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['domaine'] ?? 'N/A') . "</td>
        </tr>";
    }
    
    $message = generateEmailTemplate($action, $actionIcon, $actionColor, $details);
    $subject = "🔔 " . $action . " - Futurix";
    
    return sendEmailNotification(ADMIN_EMAIL, $subject, $message);
}

/**
 * Envoyer une notification lors de la modification d'un utilisateur
 */
function notifyUserUpdate($oldUserData, $newUserData) {
    // Vérifier que les données sont valides
    if (empty($oldUserData) || empty($newUserData)) {
        error_log("notifyUserUpdate: Données manquantes - oldUserData: " . (empty($oldUserData) ? 'VIDE' : 'OK') . ", newUserData: " . (empty($newUserData) ? 'VIDE' : 'OK'));
        return false;
    }
    
    $action = "Modification d'un utilisateur";
    $actionIcon = "✏️";
    $actionColor = "#ffc107";
    
    $userTypeLabels = [
        'admin' => 'Administrateur',
        'porteur' => 'Porteur d\'Idée',
        'donateur' => 'Donateur',
        'entreprise' => 'Entreprise'
    ];
    
    $userTypeLabel = $userTypeLabels[$newUserData['type_user'] ?? ''] ?? ($newUserData['type_user'] ?? 'Inconnu');
    
    $details = "
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>ID Utilisateur:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['user_id'] ?? 'N/A') . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Type d'utilisateur:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userTypeLabel) . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Date de modification:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . date('d/m/Y H:i:s') . "</td>
    </tr>";
    
    // Afficher les changements
    $details .= "<tr><td colspan='2' style='padding: 15px 10px; background-color: #f9f9f9;'><strong>Modifications effectuées:</strong></td></tr>";
    
    if (isset($oldUserData['username']) && isset($newUserData['username']) && $oldUserData['username'] !== $newUserData['username']) {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Username:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['username']) . "</span> 
                → <strong>" . htmlspecialchars($newUserData['username']) . "</strong>
            </td>
        </tr>";
    } else {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Username:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['username'] ?? 'N/A') . "</td>
        </tr>";
    }
    
    if (isset($oldUserData['email']) && isset($newUserData['email']) && $oldUserData['email'] !== $newUserData['email']) {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Email:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['email']) . "</span> 
                → <strong>" . htmlspecialchars($newUserData['email']) . "</strong>
            </td>
        </tr>";
    } elseif (isset($newUserData['email'])) {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Email:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['email']) . "</td>
        </tr>";
    }
    
    // Ajouter les détails spécifiques selon le type d'utilisateur
    if (in_array($newUserData['type_user'], ['porteur', 'donateur'])) {
        if (isset($oldUserData['nom']) && isset($newUserData['nom']) && $oldUserData['nom'] !== $newUserData['nom']) {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                    <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['nom']) . "</span> 
                    → <strong>" . htmlspecialchars($newUserData['nom']) . "</strong>
                </td>
            </tr>";
        } else {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['nom'] ?? 'N/A') . "</td>
            </tr>";
        }
        
        if (isset($oldUserData['prenom']) && isset($newUserData['prenom']) && $oldUserData['prenom'] !== $newUserData['prenom']) {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Prénom:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                    <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['prenom']) . "</span> 
                    → <strong>" . htmlspecialchars($newUserData['prenom']) . "</strong>
                </td>
            </tr>";
        } else {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Prénom:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['prenom'] ?? 'N/A') . "</td>
            </tr>";
        }
        
        if (isset($oldUserData['date_naissance']) && isset($newUserData['date_naissance']) && $oldUserData['date_naissance'] !== $newUserData['date_naissance']) {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Date de naissance:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                    <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['date_naissance']) . "</span> 
                    → <strong>" . htmlspecialchars($newUserData['date_naissance']) . "</strong>
                </td>
            </tr>";
        } else {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Date de naissance:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['date_naissance'] ?? 'N/A') . "</td>
            </tr>";
        }
    } elseif ($newUserData['type_user'] === 'entreprise') {
        if (isset($oldUserData['nom_entreprise']) && isset($newUserData['nom_entreprise']) && $oldUserData['nom_entreprise'] !== $newUserData['nom_entreprise']) {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom de l'entreprise:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                    <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['nom_entreprise']) . "</span> 
                    → <strong>" . htmlspecialchars($newUserData['nom_entreprise']) . "</strong>
                </td>
            </tr>";
        } else {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom de l'entreprise:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['nom_entreprise'] ?? 'N/A') . "</td>
            </tr>";
        }
        
        if (isset($oldUserData['lieu']) && isset($newUserData['lieu']) && $oldUserData['lieu'] !== $newUserData['lieu']) {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Lieu:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                    <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['lieu']) . "</span> 
                    → <strong>" . htmlspecialchars($newUserData['lieu']) . "</strong>
                </td>
            </tr>";
        } else {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Lieu:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['lieu'] ?? 'N/A') . "</td>
            </tr>";
        }
        
        if (isset($oldUserData['domaine']) && isset($newUserData['domaine']) && $oldUserData['domaine'] !== $newUserData['domaine']) {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Domaine:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>
                    <span style='text-decoration: line-through; color: #999;'>" . htmlspecialchars($oldUserData['domaine']) . "</span> 
                    → <strong>" . htmlspecialchars($newUserData['domaine']) . "</strong>
                </td>
            </tr>";
        } else {
            $details .= "
            <tr>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Domaine:</strong></td>
                <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($newUserData['domaine'] ?? 'N/A') . "</td>
            </tr>";
        }
    }
    
    // Indiquer si le mot de passe a été modifié
    if (isset($newUserData['password_changed']) && $newUserData['password_changed']) {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Mot de passe:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><span style='color: #ffc107;'>⚠️ Modifié</span></td>
        </tr>";
    }
    
    $message = generateEmailTemplate($action, $actionIcon, $actionColor, $details);
    $subject = "🔔 " . $action . " - Futurix";
    
    return sendEmailNotification(ADMIN_EMAIL, $subject, $message);
}

/**
 * Envoyer une notification lors de la suppression d'un utilisateur
 */
function notifyUserDeletion($userData) {
    $action = "Suppression d'un utilisateur";
    $actionIcon = "❌";
    $actionColor = "#ff4d4d";
    
    $userTypeLabels = [
        'admin' => 'Administrateur',
        'porteur' => 'Porteur d\'Idée',
        'donateur' => 'Donateur',
        'entreprise' => 'Entreprise'
    ];
    
    $userTypeLabel = $userTypeLabels[$userData['type_user']] ?? $userData['type_user'];
    
    $details = "
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>ID Utilisateur:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['user_id'] ?? 'N/A') . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Username:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['username'] ?? 'N/A') . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Email:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['email'] ?? 'N/A') . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Type d'utilisateur:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userTypeLabel) . "</td>
    </tr>
    <tr>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Date de suppression:</strong></td>
        <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . date('d/m/Y H:i:s') . "</td>
    </tr>";
    
    // Ajouter les détails spécifiques selon le type d'utilisateur
    if (in_array($userData['type_user'], ['porteur', 'donateur'])) {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['nom'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Prénom:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['prenom'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Date de naissance:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['date_naissance'] ?? 'N/A') . "</td>
        </tr>";
    } elseif ($userData['type_user'] === 'entreprise') {
        $details .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Nom de l'entreprise:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['nom_entreprise'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Lieu:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['lieu'] ?? 'N/A') . "</td>
        </tr>
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Domaine:</strong></td>
            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($userData['domaine'] ?? 'N/A') . "</td>
        </tr>";
    }
    
    $message = generateEmailTemplate($action, $actionIcon, $actionColor, $details);
    $subject = "🔔 " . $action . " - Futurix";
    
    return sendEmailNotification(ADMIN_EMAIL, $subject, $message);
}

/**
 * Générer le template HTML de l'email
 */
function generateEmailTemplate($action, $icon, $color, $details) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(90deg, rgba(13,31,24,0.8), rgba(15,95,55,0.8)); color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 5px 5px; }
            .action-badge { display: inline-block; background-color: $color; color: white; padding: 10px 20px; border-radius: 5px; margin: 15px 0; font-weight: bold; font-size: 18px; }
            .details-table { width: 100%; border-collapse: collapse; background: white; border-radius: 5px; overflow: hidden; margin: 20px 0; }
            .details-table td { padding: 10px; }
            .footer { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666; text-align: center; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Futurix - Notification Système</h1>
            </div>
            <div class='content'>
                <p>Bonjour,</p>
                <p>Une action a été effectuée sur un utilisateur dans le système Futurix.</p>
                <div class='action-badge'>$icon $action</div>
                <table class='details-table'>
                    $details
                </table>
                <p>Cordialement,<br>Le système Futurix</p>
            </div>
            <div class='footer'>
                <p>Cet email a été généré automatiquement par le système Futurix</p>
                <p>Date: " . date('d/m/Y H:i:s') . "</p>
            </div>
        </div>
    </body>
    </html>
    ";
}
?>

