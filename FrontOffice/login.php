<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <link rel="stylesheet" href="tplt.css">
    <link rel="stylesheet" href="music-player.css">
    <link rel="stylesheet" href="fullscreen-button.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="control.js?v=2.0" defer></script>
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
        .form-fields {
            display: none;
        }
        .form-fields.active {
            display: block;
        }
        .overlay-box {
            max-width: 500px;
            text-align: left;
        }
        .overlay-box form {
            display: flex;
            flex-direction: column;
        }
        .overlay-box label {
            color: #fff;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .overlay-box input,
        .overlay-box select {
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            font-size: 16px;
            background-color: rgba(255, 255, 255, 0.9);
        }
        .overlay-box input[type="submit"] {
            background-color: rgba(15, 95, 55, 0.8);
            color: white;
            border: none;
            cursor: pointer;
            font-size: 18px;
            padding: 12px 25px;
            margin-top: 10px;
        }
        .overlay-box input[type="submit"]:hover {
            background-color: #1a3d2f;
        }
        .overlay-box h1 {
            text-align: center;
            margin-bottom: 20px;
        }
        body {
            background-color: #0a0f0d;
            background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('bg.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">Futurix</div>
        <nav>
            <ul>
                <li><a href="index.html">Accueil</a></li>
                <li><a href="login.php">Connexion</a></li>
                <li><a href="signup.php">Inscription</a></li>
            </ul>
        </nav>
    </header>

    <!-- Charger le script de musique IMMÉDIATEMENT pour qu'il fonctionne pendant le loading -->
    <script src="music-player.js"></script>
    <script src="fullscreen-button.js"></script>

    <!-- Loader -->
    <div id="loader">
        <div class="loader-ring">
            <span class="loader-logo">F</span>
        </div>
        <div class="loader-text">Chargement</div>
    </div>

    <!-- Hero / Form Section -->
    <section class="hero">
        <div class="overlay-box">
            <h1>Connexion</h1>
            <form action="javascript:void(0);" method="post" id="loginForm" onsubmit="return false;">
            <label for="user_type">Type d'utilisateur:</label>
            <select id="user_type" name="user_type" required>
                <option value="">Sélectionnez un type</option>
                <option value="porteur">Porteur d'Idées</option>
                <option value="donateur">Donateur</option>
                <option value="entreprise">Entreprise</option>
                <option value="admin">Admin</option>
            </select>

            <div class="form-fields" id="main-fields">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>

               <br> <label for="password">Mot de Passe:</label>
                <input type="password" id="password" name="password" required>

                <input type="submit" value="Se connecter">
            </div>
        </form>
        </div>
    </section>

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

