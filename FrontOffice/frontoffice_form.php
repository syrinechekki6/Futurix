<?php
// Démarrer la session pour vérifier si l'utilisateur est connecté
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$loggedInUsername = $_SESSION['username'] ?? null;
$isLoggedIn = !empty($loggedInUsername);
?>
<!-- Version fusionnée avec le loader du premier fichier, sans modifier le reste du code -->
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Futurix idée form</title>
<link rel="stylesheet" href="music-player.css">
<link rel="stylesheet" href="fullscreen-button.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
/* ==== Reset ==== */
html, body {
  margin:0;
  padding:0;
  font-family: Arial, sans-serif;
  overflow-x: hidden;
}

/* ==== Background ==== */
body {
  background-color: #0a0f0d; /* Couleur de fond par défaut */
  background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('bg.jpeg');
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  background-attachment: fixed;
  color: #fff;
}

/* ==== NEW LOADER FROM FIRST FILE ==== */
:root {
    --green: #00ff7f;
    --green-light: #2fffa5;
    --green-dark: #00cc66;
    --green-darker: #138f5d;
    --green-glow: rgba(0, 255, 127, 0.4);
    --green-shadow: rgba(0, 255, 127, 0.2);
}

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

/* ==== Header ==== */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  padding: 20px 50px;
  background: linear-gradient(90deg, rgba(13,31,24,0.8), rgba(15,95,55,0.8));
  color: #fff;
  position: sticky;
  top: 0;
  z-index: 100;
}

.header .logo { 
  font-size: 1.8rem; 
  font-weight: bold;
  text-decoration: none;
  color: #fff;
  }

.header nav ul { display: flex; list-style: none; margin: 0; padding: 0; }
.header nav ul li { margin-left: 30px; position: relative; }
.header nav ul li a { color: #fff; text-decoration: none; transition: color 0.3s; }
.header nav ul li a:hover { color: #00ff7f; }
.header nav ul li a.active { color: #00ff7f; font-weight: bold; }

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

/* ==== Wrapper Form ==== */
.wrapper {
  max-width:500px;
  width:90%;
  margin:40px auto;
  background: rgba(0,0,0,0.7);
  border-radius:15px;
  padding:25px 20px;
}

/* ==== Form ==== */
form {
  display:flex;
  flex-direction:column;
  gap:10px;
}

input, textarea, select {
  width:100%;
  padding:8px;
  border-radius:6px;
  border:none;
  background: rgba(15,95,55,0.3);
  color:#fff;
}

#customCategoryDiv { display:none; }

button {
  padding:12px 20px;
  border:none;
  border-radius:10px;
  background-color: rgba(15,95,55,0.8);
  color:#fff;
  font-weight:bold;
  cursor:pointer;
}
button:hover { background-color:#1a3d2f; }

span.error-msg { color:red; font-size:12px; }

/* ==== Responsive ==== */
@media(max-width:768px){
  .header { flex-direction:column; padding:15px 20px; }
  .header nav ul { flex-direction:column; gap:10px; margin-top:10px; }
}

/* ==== Captcha Modal ==== */
#captchaModal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.7);
  z-index: 10000;
  justify-content: center;
  align-items: center;
}

#captchaModal.active {
  display: flex;
}

#captchaBox {
  background: linear-gradient(135deg, rgba(13,31,24,0.95) 0%, rgba(15,95,55,0.95) 100%);
  border-radius: 8px;
  width: 90%;
  max-width: 320px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.5);
  animation: slideIn 0.3s ease-out;
  overflow: hidden;
  border: 1px solid rgba(0,255,127,0.3);
}

@keyframes slideIn {
  from {
    transform: translateY(-50px);
    opacity: 0;
  }
  to {
    transform: translateY(0);
    opacity: 1;
  }
}

#captchaHeader {
  background: linear-gradient(90deg, rgba(13,31,24,0.9), rgba(15,95,55,0.9));
  color: #00ff7f;
  padding: 15px;
  border-radius: 8px 8px 0 0;
  font-size: 14px;
  font-weight: 500;
  text-align: center;
  border-bottom: 1px solid rgba(0,255,127,0.3);
}

#captchaContent {
  padding: 0;
  position: relative;
  background: rgba(10,15,13,0.8);
}

#captchaGrid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 2px;
  width: 100%;
  aspect-ratio: 1;
  position: relative;
  padding: 5px;
  background: rgba(10,15,13,0.5);
}

.captcha-image {
  width: 100%;
  height: 100%;
  background: rgba(26,37,32,0.8);
  border: 2px solid rgba(0,255,127,0.2);
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.2s;
  overflow: hidden;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 30px;
  min-height: 60px;
}

.captcha-image:hover {
  border-color: rgba(0,255,127,0.5);
  background: rgba(15,95,55,0.3);
}

.captcha-image.selected {
  border: 3px solid #00ff7f;
  background: rgba(0,255,127,0.2);
  box-shadow: 0 0 15px rgba(0,255,127,0.6);
  transform: scale(1.05);
  z-index: 10;
}

#captchaFooter {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 20px;
  background: rgba(10,15,13,0.9);
  border-top: 1px solid rgba(0,255,127,0.3);
}

#captchaActions {
  display: flex;
  gap: 10px;
}

#captchaActions button {
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 5px;
  font-size: 18px;
  color: #00ff7f;
  transition: all 0.3s;
}

#captchaActions button:hover {
  color: #00ff7f;
  transform: scale(1.2);
  text-shadow: 0 0 10px rgba(0,255,127,0.6);
}

#verifyCaptcha {
  background: rgba(15,95,55,0.8);
  color: #00ff7f;
  border: 1px solid rgba(0,255,127,0.5);
  padding: 10px 20px;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.3s;
}

#verifyCaptcha:hover {
  background: rgba(0,255,127,0.2);
  box-shadow: 0 0 10px rgba(0,255,127,0.4);
}

#captchaStatus {
  padding: 10px 20px;
  text-align: center;
  font-size: 14px;
  color: #00ff7f;
  background: rgba(10,15,13,0.9);
}
</style>
</head>
<body>

<!-- Charger le script de musique IMMÉDIATEMENT pour qu'il fonctionne pendant le loading -->
<script src="music-player.js"></script>
<script src="fullscreen-button.js"></script>

<!-- ==== NEW LOADER FROM FIRST FILE ==== -->
<div id="loader">
  <div class="loader-ring">
    <span class="loader-logo">F</span>
  </div>
  <div class="loader-text">Chargement</div>
</div>

<div class="header">
  <a href="index.html" class="logo">Futurix</a>
  <nav>
    <ul>
      <li><a href="index.html" class="active">Accueil</a></li>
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
      <?php endif; ?>
    </ul>
  </nav>
  </div>

<div class="wrapper">
  <h1 style="text-align:center; margin-bottom:15px;">Soumettre une idée</h1>

  <form id="ideeForm" method="POST" action="frontoffice.php" enctype="multipart/form-data">
    <label for="title">Titre :</label>
    <input type="text" id="title" name="title">
    <span id="errorTitle" class="error-msg"></span>

    <label for="description">Description :</label>
    <textarea id="description" name="description" rows="4"></textarea>
    <span id="errorDescription" class="error-msg"></span>

    <label for="category">Catégorie :</label>
    <select id="category" name="category">
      <option value="">--Sélectionnez--</option>
      <option value="Technologie">Technologie</option>
      <option value="Environnement">Environnement</option>
      <option value="Éducation">Éducation</option>
      <option value="Santé">Santé</option>
      <option value="Humaine">Humaine</option>
      <option value="Autre">Autre</option>
    </select>

    <div id="customCategoryDiv">
      <label>Écrire votre catégorie :</label>
      <input type="text" id="customCategory" name="other_category">
    </div>
    <span id="errorCategory" class="error-msg"></span>

    <label for="impact">Niveau d'impact :</label>
    <select id="impact" name="impact">
      <option value="">--Sélectionnez--</option>
      <option value="Faible">Faible</option>
      <option value="Moyen">Moyen</option>
      <option value="Élevé">Élevé</option>
    </select>
    <span id="errorImpact" class="error-msg"></span>

    <label for="importance">Pourquoi cette idée est importante :</label>
    <textarea id="importance" name="importance" rows="3"></textarea>
    <span id="errorImportance" class="error-msg"></span>

    <label for="priority">Niveau de priorité :</label>
    <input type="range" id="priority" name="priority" min="0" max="100" value="50" step="25">

    <label for="email">Email :</label>
    <input type="email" id="email" name="email" value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>" readonly style="background-color: rgba(15,95,55,0.2); cursor: not-allowed;">
    <span id="errorEmail" class="error-msg"></span>

    <label for="file">Télécharger un fichier :</label>
    <input type="file" id="file" name="file" multiple>
    <span id="errorFile" class="error-msg"></span>

    <!-- Captcha Checkbox -->
    <div style="display: flex; align-items: center; gap: 10px; margin: 15px 0;">
      <input type="checkbox" id="robotCheck" style="width: 20px; height: 20px; cursor: pointer;">
      <label for="robotCheck" style="font-weight: bold; cursor: pointer; user-select: none;">Je ne suis pas un robot</label>
    </div>
    <span id="errorCaptcha" class="error-msg"></span>

    <button type="submit">Soumettre</button>
    <div id="formMessage" class="error-msg" style="text-align:center; margin-top:10px;"></div>
  </form>
</div>

<!-- Captcha Modal -->
<div id="captchaModal">
  <div id="captchaBox">
    <div id="captchaHeader">
      <div>Vérification : Je ne suis pas un robot</div>
    </div>
      <div id="captchaContent">
      <!-- Interface de sélection d'emojis -->
      <div id="emojiChallenge" style="padding: 20px;">
        <div id="captchaQuestion" style="text-align: center; color: #00ff7f; font-size: 14px; margin-bottom: 15px; font-weight: bold;"></div>
        <div id="emojiGrid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 15px;"></div>
      </div>
      
      <div id="captchaFooter">
        <div id="captchaActions">
          <button type="button" id="refreshCaptcha" title="Actualiser">🔄</button>
          <button type="button" id="infoCaptcha" title="Information">ℹ️</button>
        </div>
        <button type="button" id="verifyCaptcha">Vérifier</button>
      </div>
      <div id="captchaStatus"></div>
    </div>
  </div>
</div>

<script>
// ==== Loader hide (first file logic) ====
window.addEventListener('load', function() {
  const loader = document.getElementById('loader');
  setTimeout(() => {
    loader.style.opacity = '0';
    setTimeout(() => loader.style.display = 'none', 300);
  }, 1500);
});

// ==== Custom category logic ====
const categorySelect = document.getElementById('category');
const customDiv = document.getElementById('customCategoryDiv');
categorySelect.addEventListener('change', () => {
  customDiv.style.display = categorySelect.value === 'Autre' ? 'block' : 'none';
});

// ==== Captcha System ====
let captchaVerified = false;
let selectedEmojis = [];
let correctEmojis = [];
let currentQuestion = '';
let attemptCount = 0;

// Questions progressives
const captchaQuestions = [
  {
    question: 'Sélectionnez toutes les cases montrant des arbres',
    correct: ['🌳', '🌲', '🌴', '🌿'],
    all: ['🌳', '🌲', '🌴', '🌿', '🚗', '🏠', '☀️', '🌊', '⭐', '💡', '🎈', '🎁']
  },
  {
    question: 'Sélectionnez toutes les cases montrant des terres',
    correct: ['🌍', '🌎'],
    all: ['🌍', '🌎', '🚗', '🏠', '☀️', '🌊', '⭐', '💡', '🎈', '🎁', '🌱', '🌺']
  },
  {
    question: 'Sélectionnez toutes les cases montrant des étoiles',
    correct: ['⭐'],
    all: ['⭐', '🚗', '🏠', '☀️', '🌊', '💡', '🎈', '🎁', '🌱', '🌺', '🌳', '🌲']
  }
];


function generateCaptcha() {
  // Utiliser la question selon le nombre de tentatives
  const questionData = captchaQuestions[attemptCount] || captchaQuestions[0];
  currentQuestion = questionData.question;
  correctEmojis = [...questionData.correct];
  
  selectedEmojis = [];
  captchaVerified = false;
  
  // Mettre à jour la question
  document.getElementById('captchaQuestion').textContent = currentQuestion;
  
  // Créer la grille d'emojis
  const grid = document.getElementById('emojiGrid');
  grid.innerHTML = '';
  
  // Mélanger les emojis
  const shuffledEmojis = [...questionData.all].sort(() => Math.random() - 0.5);
  
  shuffledEmojis.forEach((emoji, index) => {
    const square = document.createElement('div');
    square.id = `emoji-${index}`;
    square.className = 'captcha-image';
    square.dataset.emoji = emoji;
    square.textContent = emoji;
    square.addEventListener('click', () => toggleEmoji(emoji, index));
    grid.appendChild(square);
  });
  
  document.getElementById('captchaStatus').textContent = '';
  document.getElementById('errorCaptcha').innerText = '';
}

function toggleEmoji(emoji, index) {
  const square = document.getElementById(`emoji-${index}`);
  const emojiIndex = selectedEmojis.indexOf(emoji);
  
  if (emojiIndex > -1) {
    // Désélectionner
    selectedEmojis.splice(emojiIndex, 1);
    square.classList.remove('selected');
  } else {
    // Sélectionner
    selectedEmojis.push(emoji);
    square.classList.add('selected');
  }
}

function verifyCaptcha() {
  // Trier les tableaux pour comparer
  const selectedSorted = [...selectedEmojis].sort();
  const correctSorted = [...correctEmojis].sort();
  
  // Vérifier si toutes les bonnes réponses sont sélectionnées et aucune mauvaise
  const allCorrect = correctSorted.every(emoji => selectedSorted.includes(emoji));
  const noWrong = selectedSorted.every(emoji => correctSorted.includes(emoji));
  const correctCount = selectedSorted.length === correctSorted.length;
  
  if (allCorrect && noWrong && correctCount) {
    // Réponse correcte - valider le captcha et arrêter
    captchaVerified = true;
    document.getElementById('captchaStatus').textContent = '✓ Vérification réussie! Vous n\'êtes pas un robot.';
    document.getElementById('captchaStatus').style.color = '#4caf50';
    document.getElementById('errorCaptcha').innerText = '';
    // Fermer le modal après 1 seconde
    setTimeout(() => {
      document.getElementById('captchaModal').classList.remove('active');
    }, 1000);
  } else {
    // Réponse incorrecte - passer à la question suivante
    captchaVerified = false;
    attemptCount++;
    if (attemptCount >= captchaQuestions.length) {
      attemptCount = 0; // Recommencer depuis le début
    }
    document.getElementById('captchaStatus').textContent = 'Réponse incorrecte. Nouvelle question...';
    document.getElementById('captchaStatus').style.color = '#f44336';
    // Générer une nouvelle question
    setTimeout(() => {
      generateCaptcha();
    }, 1500);
  }
}

// Afficher le modal quand la case est cochée
document.getElementById('robotCheck').addEventListener('change', function() {
  const modal = document.getElementById('captchaModal');
  if (this.checked) {
    modal.classList.add('active');
    attemptCount = 0; // Réinitialiser le compteur
    generateCaptcha();
  } else {
    modal.classList.remove('active');
    captchaVerified = false;
    selectedEmojis = [];
    attemptCount = 0;
  }
});

// Fermer le modal en cliquant en dehors
document.getElementById('captchaModal').addEventListener('click', function(e) {
  if (e.target === this) {
    this.classList.remove('active');
    document.getElementById('robotCheck').checked = false;
    captchaVerified = false;
    selectedEmojis = [];
    attemptCount = 0;
  }
});

// Bouton vérifier
document.getElementById('verifyCaptcha').addEventListener('click', verifyCaptcha);

// Bouton actualiser
document.getElementById('refreshCaptcha').addEventListener('click', function() {
  attemptCount = 0; // Réinitialiser le compteur
  generateCaptcha();
});


// Bouton info
document.getElementById('infoCaptcha').addEventListener('click', function() {
  alert('Sélectionnez toutes les images qui correspondent à la question. Cliquez sur "Vérifier" une fois terminé.');
});

// ==== Form validation ====
document.getElementById('ideeForm').addEventListener('submit', function(e){
  e.preventDefault();
  ['errorTitle','errorDescription','errorCategory','errorImpact','errorImportance','errorFile','errorCaptcha','formMessage']
  .forEach(id => document.getElementById(id).innerText='');

  let title = document.getElementById('title').value.trim();
  let description = document.getElementById('description').value.trim();
  let category = document.getElementById('category').value;
  let impact = document.getElementById('impact').value;
  let importance = document.getElementById('importance').value.trim();
  let fileInput = document.getElementById('file');

  let hasError = false;
  if(title.length<5){ document.getElementById('errorTitle').innerText='Le titre doit contenir au moins 5 caractères.'; hasError=true;}
  if(description.length<10){ document.getElementById('errorDescription').innerText='La description doit contenir au moins 10 caractères.'; hasError=true;}
  if(category===""){ document.getElementById('errorCategory').innerText='Veuillez sélectionner une catégorie.'; hasError=true;}
  if(impact===""){ document.getElementById('errorImpact').innerText='Veuillez sélectionner un niveau d\'impact.'; hasError=true;}
  if(importance.length<10){ document.getElementById('errorImportance').innerText='Expliquez pourquoi cette idée est importante.'; hasError=true;}

  for(let f of fileInput.files){
    if(f.size > 5*1024*1024){ document.getElementById('errorFile').innerText='Chaque fichier doit faire moins de 5MB.'; hasError=true; }
  }

  // Vérification du captcha
  const robotCheck = document.getElementById('robotCheck');
  if(!robotCheck.checked) {
    document.getElementById('errorCaptcha').innerText='Veuillez cocher la case "Je ne suis pas un robot".';
    hasError = true;
  } else if(!captchaVerified) {
    document.getElementById('errorCaptcha').innerText='Veuillez compléter la vérification en sélectionnant les bonnes cases.';
    hasError = true;
  }

  if(!hasError) {
    // Afficher le loader immédiatement avant la soumission
    const loader = document.getElementById('loader');
    const loaderText = loader.querySelector('.loader-text');
    loaderText.textContent = 'Soumission en cours...';
    loader.style.display = 'flex';
    loader.style.opacity = '1';
    
    // Désactiver le bouton pour éviter les doubles soumissions
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Soumission...';
    
    // Soumettre le formulaire
    this.submit();
  } else {
    document.getElementById('formMessage').innerText='Veuillez corriger les erreurs.';
  }
});
</script>
</body>
</html>
