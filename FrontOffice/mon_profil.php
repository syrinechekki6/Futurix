<?php
session_start();

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
    header('Location: ../../index.php?controller=Auth&action=showLogin');
    exit;
}

// Récupérer les informations de l'utilisateur depuis la session
$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';
$userType = $_SESSION['user_type'] ?? '';
$userId = $_SESSION['user_id'] ?? '';

// Informations supplémentaires selon le type d'utilisateur
$nom = $_SESSION['nom'] ?? '';
$prenom = $_SESSION['prenom'] ?? '';
$dateNaissance = $_SESSION['date_naissance'] ?? '';
$nomEntreprise = $_SESSION['nom_entreprise'] ?? '';
$lieu = $_SESSION['lieu'] ?? '';
$domaine = $_SESSION['domaine'] ?? '';

// Traitement de la déconnexion
if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Futurix</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('bg.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: #fff;
            min-height: 100vh;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 50px;
            background: linear-gradient(90deg, rgba(13,31,24,0.8), rgba(15,95,55,0.8));
            color: #fff;
            margin-bottom: 30px;
            border-radius: 10px;
        }

        .header .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: #00ff7f;
        }

        .header nav ul {
            display: flex;
            list-style: none;
            gap: 20px;
        }

        .header nav ul li {
            position: relative;
        }

        .header nav ul li a {
            color: #fff;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .header nav ul li a:hover {
            background-color: rgba(0,255,127,0.2);
        }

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

        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(0,0,0,0.7);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.5);
            border: 1px solid rgba(0,255,127,0.3);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(0,255,127,0.3);
        }

        .profile-header h1 {
            color: #00ff7f;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .profile-header .user-type {
            display: inline-block;
            padding: 5px 15px;
            background: rgba(0,255,127,0.2);
            border-radius: 20px;
            font-size: 0.9rem;
            color: #00ff7f;
            margin-top: 10px;
        }

        .profile-info {
            margin-bottom: 30px;
        }

        .info-section {
            margin-bottom: 25px;
        }

        .info-section h2 {
            color: #00ff7f;
            font-size: 1.3rem;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0,255,127,0.2);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .info-item {
            background: rgba(15,95,55,0.2);
            padding: 15px;
            border-radius: 8px;
            border-left: 3px solid #00ff7f;
        }

        .info-label {
            font-size: 0.85rem;
            color: #aaa;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-value {
            font-size: 1.1rem;
            color: #fff;
            font-weight: bold;
        }

        .info-value.empty {
            color: #888;
            font-style: italic;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid rgba(0,255,127,0.3);
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            text-align: center;
        }

        .btn-primary {
            background: rgba(15,95,55,0.8);
            color: #00ff7f;
            border: 2px solid #00ff7f;
        }

        .btn-primary:hover {
            background: rgba(0,255,127,0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,255,127,0.4);
        }

        .btn-danger {
            background: rgba(255,68,68,0.8);
            color: #fff;
            border: 2px solid #ff4444;
        }

        .btn-danger:hover {
            background: rgba(255,68,68,0.6);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,68,68,0.4);
        }

        .btn-secondary {
            background: rgba(0,0,0,0.4);
            color: #fff;
            border: 2px solid rgba(255,255,255,0.3);
        }

        .btn-secondary:hover {
            background: rgba(0,0,0,0.6);
            transform: translateY(-2px);
        }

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

            .profile-container {
                padding: 20px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
    <link rel="stylesheet" href="music-player.css">
    <style>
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

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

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
    </style>
</head>
<body>

<!-- Charger le script de musique IMMÉDIATEMENT pour qu'il fonctionne pendant le loading -->
<script src="music-player.js"></script>

<!-- ==== Loader ==== -->
<div id="loader">
    <div class="loader-ring">
        <span class="loader-logo">F</span>
    </div>
    <div class="loader-text">Chargement</div>
</div>

    <!-- Header -->
    <div class="header">
        <div class="logo">Futurix</div>
        <nav>
            <ul>
                <li><a href="index.html">Accueil</a></li>
                <li><a href="about.html">À propos</a></li>
                <li><a href="projects.html">Projets</a></li>
                <li><a href="contact.html">Contact</a></li>
                <li class="dropdown" id="profileDropdown">
                    <a href="mon_profil.php" onclick="event.preventDefault(); toggleDropdown(); return false;">Mon Profil ▼</a>
                    <div class="dropdown-content">
                        <a href="mon_profil.php">Mon Profil</a>
                        <a href="frontoffice.php?view=mine">Mes idées</a>
                        <a href="frontoffice.php?view=all">Toutes les idées</a>
                        <a href="#" onclick="handleLogout(); return false;">Déconnexion</a>
                    </div>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Profile Container -->
    <div class="profile-container">
        <div class="profile-header">
            <h1>Mon Profil</h1>
            <p>Bienvenue, <strong><?php echo htmlspecialchars($username); ?></strong> !</p>
            <span class="user-type"><?php echo htmlspecialchars(ucfirst($userType)); ?></span>
        </div>

        <div class="profile-info">
            <!-- Informations de connexion -->
            <div class="info-section">
                <h2>Informations de Connexion</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Nom d'utilisateur</div>
                        <div class="info-value"><?php echo htmlspecialchars($username); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value <?php echo empty($email) ? 'empty' : ''; ?>">
                            <?php echo !empty($email) ? htmlspecialchars($email) : 'Non renseigné'; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Type d'utilisateur</div>
                        <div class="info-value"><?php echo htmlspecialchars(ucfirst($userType)); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">ID Utilisateur</div>
                        <div class="info-value"><?php echo htmlspecialchars($userId); ?></div>
                    </div>
                </div>
            </div>

            <!-- Informations personnelles (pour porteur et donateur) -->
            <?php if ($userType === 'porteur' || $userType === 'donateur'): ?>
            <div class="info-section">
                <h2>Informations Personnelles</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Nom</div>
                        <div class="info-value <?php echo empty($nom) ? 'empty' : ''; ?>">
                            <?php echo !empty($nom) ? htmlspecialchars($nom) : 'Non renseigné'; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Prénom</div>
                        <div class="info-value <?php echo empty($prenom) ? 'empty' : ''; ?>">
                            <?php echo !empty($prenom) ? htmlspecialchars($prenom) : 'Non renseigné'; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date de naissance</div>
                        <div class="info-value <?php echo empty($dateNaissance) ? 'empty' : ''; ?>">
                            <?php 
                            if (!empty($dateNaissance)) {
                                $date = new DateTime($dateNaissance);
                                echo htmlspecialchars($date->format('d/m/Y'));
                            } else {
                                echo 'Non renseigné';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Informations entreprise (pour entreprise) -->
            <?php if ($userType === 'entreprise'): ?>
            <div class="info-section">
                <h2>Informations Entreprise</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Nom de l'entreprise</div>
                        <div class="info-value <?php echo empty($nomEntreprise) ? 'empty' : ''; ?>">
                            <?php echo !empty($nomEntreprise) ? htmlspecialchars($nomEntreprise) : 'Non renseigné'; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Lieu</div>
                        <div class="info-value <?php echo empty($lieu) ? 'empty' : ''; ?>">
                            <?php echo !empty($lieu) ? htmlspecialchars($lieu) : 'Non renseigné'; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Domaine</div>
                        <div class="info-value <?php echo empty($domaine) ? 'empty' : ''; ?>">
                            <?php echo !empty($domaine) ? htmlspecialchars($domaine) : 'Non renseigné'; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="frontoffice.php" class="btn btn-secondary">Retour aux Idées</a>
            <a href="mon_profil.php?logout=1" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir vous déconnecter ?');">Se Déconnecter</a>
        </div>
    </div>

    <script>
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
    </script>

<script>
// Cacher le loader après le chargement
window.addEventListener('load', function() {
    const loader = document.getElementById('loader');
    if (loader) {
        setTimeout(() => {
            loader.style.opacity = '0';
            setTimeout(() => loader.style.display = 'none', 500);
        }, 1500);
    }
});
</script>
</body>
</html>

