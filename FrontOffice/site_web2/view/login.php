<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <link rel="stylesheet" href="tplt.css">
    <script src="control.js?v=2.0" defer></script>
    <style>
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
            background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('../../bg.jpeg');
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
                <li><a href="../../index.html">Accueil</a></li>
                <li><a href="../../login.php">Connexion</a></li>
                <li><a href="../../signup.php">Inscription</a></li>
            </ul>
        </nav>
    </header>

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
</body>
</html>

