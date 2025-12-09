<?php
session_start();
$loggedInUsername = $_SESSION['username'] ?? '';
$isLoggedIn = !empty($loggedInUsername);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Futurix - Assistant IA Intelligent</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="music-player.css">
    <link rel="stylesheet" href="fullscreen-button.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
    :root {
        --green: #00ff7f;
        --green-light: #2fffa5;
        --green-dark: #00cc66;
        --green-darker: #138f5d;
        --green-glow: rgba(0, 255, 127, 0.4);
        --green-shadow: rgba(0, 255, 127, 0.2);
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

    /* Back button style */
    .back-btn {
      background: rgba(255,255,255,0.1);
      border: 1px solid rgba(255,255,255,0.3);
      color: #fff;
      padding: 8px 15px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 0.9rem;
      transition: all 0.3s;
      text-decoration: none;
      display: inline-block;
      margin-right: 8px;
    }

    .back-btn:hover {
      background: rgba(0,255,127,0.3);
      border-color: rgba(15,95,55,0.8);
      color: rgba(15,95,55,0.8);
    }

    .clear-btn {
      background: rgba(255,255,255,0.1);
      border: 1px solid rgba(255,255,255,0.3);
      color: #fff;
      padding: 8px 15px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 0.9rem;
      transition: all 0.3s;
    }

    .clear-btn:hover {
      background: rgba(255,0,0,0.3);
      border-color: rgba(255,0,0,0.5);
    }

    .header-btns {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      align-items: center;
    }
    </style>
</head>
<body>

<!-- Charger le script de musique IMMÉDIATEMENT pour qu'il fonctionne pendant le loading -->
<script src="music-player.js"></script>

<div id="loader">
  <div class="loader-ring">
    <span class="loader-logo">F</span>
  </div>
  <div class="loader-text">Chargement</div>
</div>

<div class="header">
  <div class="logo"><span>Futurix</span> AI Assistant</div>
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

<div class="main-container">
  <div class="chat-box">
    <div class="chat-header">
      <div class="chat-header-left">
        <div class="ai-avatar">🤖</div>
        <div class="chat-header-info">
          <h2>Futurix AI Assistant</h2>
          <div class="status"><span class="status-dot"></span> En ligne</div>
        </div>
      </div>
      <div class="header-btns">
        <a href="frontoffice.php" class="back-btn" title="Retour">← Retour</a>
        <button class="clear-btn" onclick="clearChat()">🗑️</button>
      </div>
    </div>

    <div class="messages" id="messages">
      <div class="welcome-text" id="welcomeText">
        <p>💬 Écrivez votre message ci-dessous pour commencer la conversation...</p>
      </div>
      <div class="typing" id="typing"><span class="typing-text">Réflexion</span><span></span><span></span><span></span></div>
    </div>

    <div class="input-area">
      <textarea id="userInput" placeholder="Écrivez votre message..." rows="1" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();send()}"></textarea>
      <button class="send-btn" id="sendBtn" onclick="send()">Envoyer ➤</button>
    </div>
  </div>
</div>

<script src="script.js"></script>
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
    window.location.href = 'mon_profil.php?logout=1';
  }
  }
</script>
<script src="fullscreen-button.js"></script>
</body>
</html>
