<?php
include '../../controller/DonationD.php';

$donationD = new DonationD();

// Tri (par défaut croissant)
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';
$donations = $donationD->listDonations($order);

// Recherche
if (isset($_POST['search']) && !empty(trim($_POST['search']))) {
    $donations = $donationD->chercher($_POST['search']);
}

$events = [];
foreach ($donations as $don) {
    $startTime = '10:00:00';
    $endTime   = '11:00:00';

    $events[] = [
        'id'       => $don['id_donation'],
        'title'    => $don['nom'] . " (" . number_format($don['montant'], 2) . " DT)",
        'start'    => $don['date_don'] . 'T' . $startTime,
        'end'      => $don['date_don'] . 'T' . $endTime,
        'status'   => $don['status'],
        'equipement' => $don['equipement_materiel'] ?? 'Aucun'
    ];
}
$eventsJson = json_encode($events, JSON_UNESCAPED_UNICODE);





?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Futurix - Liste des donations</title>
  <link rel="stylesheet" href="../assets/style.css?v=4">

  
 <!-- FullCalendar v6 - Fichiers CORRECTS (global) -->
 <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<style>
        #calendar {
            max-width: 1000px;
            height: 650px;
            margin: 40px auto;
            border: 1px solid #ccc;
            border-radius: 12px;
            background-color: #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .fc-toolbar-title { color: #27ae60; font-weight: bold; }
        .fc-button { background-color: #27ae60 !important; border: none !important; }
        .fc-button:hover { background-color: #1e8449 !important; }
        .fc-daygrid-event { background-color: #2980b9 !important; border: none !important; }
    </style>


</head>




  <style>
    .donations-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 20px;
      margin-top: 30px;
    }

    .donation-card {
      background: white;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .donation-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.12);
    }

    .donation-card h3 {
      margin: 0 0 12px 0;
      color: #2c3e50;
      font-size: 1.3rem;
    }

    .info {
      margin: 10px 0;
      color: #555;
      font-size: 0.95rem;
    }

    .info strong {
      color: #2c3e50;
      min-width: 100px;
      display: inline-block;
    }

    .status {
      display: inline-block;
      padding: 5px 12px;
      border-radius: 20px;
      font-size: 0.9rem;
      font-weight: 600;
      text-transform: uppercase;
    }

    .status.validée { background: #e6f7ed; color: #27ae60; }
    .status.en-attente { background: #fff4e5; color: #f39c12; }
    .status.refusée { background: #fce8e6; color: #e74c3c; }

    .montant {
      font-size: 1.5rem;
      font-weight: bold;
      color: #2980b9;
      margin: 15px 0;
    }

    .search-bar {
      margin: 25px 0;
      display: flex;
      gap: 10px;
      max-width: 500px;
    }

    .search-bar input {
      flex: 1;
      padding: 12px 15px;
      border: 2px solid #ddd;
      border-radius: 8px;
      font-size: 1rem;
    }

    .search-bar button {
      padding: 12px 20px;
      background: #2980b9;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
    }

    .no-results {
      text-align: center;
      padding: 60px 20px;
      color: #777;
      font-size: 1.2rem;
    }

    
  </style>
  <style>
    #calendar {
        max-width: 900px;
        height: 600px; /* obligatoire */
        margin: 40px auto;
        border: 1px solid #ccc;
        border-radius: 12px;
        background-color: #fff;
    }
  </style>
</head>
<body class="frontoffice">
  <div class="container">
    <!-- Navigation -->
    <header class="header">
      <a href="#" class="logo">Futurix</a>
      <nav>
        <ul>
          <li><a href="#">Accueil</a></li>
          <li><a href="listdonation.php">Donations</a></li>
          <li><a href="listequipement.php">Équipements</a></li>
          <li><a href="#">À propos</a></li>
          <li><a href="#">Projets</a></li>
          <li><a href="#">Contact</a></li>
        </ul>
      </nav>
    </header>

    <!-- Hero -->
    <section class="hero">
      <div class="overlay-box">
        <h1>Liste des donations</h1>
        <p>Consultez toutes les contributions reçues pour nos projets.</p>
      </div>
    </section>


    <body>

<h1 style="text-align:center;">Calendrier des Donations</h1>

<!-- DIV pour le calendrier -->
<div id="calendar"></div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
      var calendarEl = document.getElementById('calendar');

      var events = <?= $eventsJson; ?>; // tes événements PHP

      var calendar = new FullCalendar.Calendar(calendarEl, {
          initialView: 'dayGridMonth',
          headerToolbar: {
              left: 'prev,next today',
              center: 'title',
              right: 'dayGridMonth,timeGridWeek,timeGridDay'
          },
          events: events,
          eventClick: function(info) {
              alert(
                  'Donateur : ' + info.event.title + '\n' +
                  'Statut : ' + info.event.extendedProps.status + '\n' +
                  'Équipement : ' + info.event.extendedProps.equipement
              );
          }
      });

      calendar.render();
  });
</script>

</body>









  
    <main class="front-main">
  <div class="front-wrapper" style="background:#d4f7dc; padding:40px; border-radius:25px;">

    <!-- Barre de recherche / filtre -->
    <form method="POST" class="search-bar" style="display:flex; gap:12px; max-width:500px; margin-bottom:30px;">
      <input type="text" name="search" placeholder="Rechercher par nom..." 
             value="<?= isset($_POST['search']) ? htmlspecialchars($_POST['search']) : '' ?>" 
             style="flex:1; padding:12px 15px; border-radius:12px; border:2px solid #a3e4c7; outline:none; background:#ffffff; color:#2c3e50; font-size:1rem; transition:0.3s;">
      <button type="submit" 
              style="padding:12px 22px; border:none; background:#27ae60; color:white; border-radius:12px; font-weight:bold; cursor:pointer; font-size:1rem; transition:0.3s;">
        Rechercher
      </button>
    </form>

    <!-- Tri -->
    <div class="sort" style="font-size:0.95rem; display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:30px;">
      <strong style="color:#2c3e50;">Trier par montant :</strong>
      <a href="?order=ASC" style="margin:0 5px; color:#27ae60; text-decoration:underline; font-weight:600;">Croissant</a>
      <a href="?order=DESC" style="margin:0 5px; color:#27ae60; text-decoration:underline; font-weight:600;">Décroissant</a>
    </div>

    <!-- Liste en cartes -->
    <div class="donations-grid" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:25px;">
      <?php if (!empty($donations)): ?>
        <?php foreach ($donations as $d): ?>
          <div class="donation-card" style="background:#fff; border-radius:18px; padding:25px 20px; box-shadow:0 6px 20px rgba(0,0,0,0.08); transition:0.3s; display:flex; flex-direction:column; justify-content:flex-start;">
            
            <!-- Nom donateur avec icône -->
            <h3 style="margin:0 0 15px 0; font-size:1.4rem; color:#34495e; font-weight:600; display:flex; align-items:center;">
              <span style="margin-right:8px;">🙋‍♂️</span>
              <?= htmlspecialchars($d['nom']) ?>
            </h3>

            <!-- Montant avec badge -->
            <div class="montant" style="font-size:1.6rem; font-weight:700; color:#2980b9; margin-bottom:15px; display:flex; align-items:center;">
              <span style="background:#27ae60; color:white; padding:4px 12px; border-radius:20px;">
                <?= number_format($d['montant'], 2) ?> DT
              </span>
            </div>

            <div class="info" style="margin:6px 0; color:#555; font-size:0.95rem;"><strong>Date :</strong> <?= date('d/m/Y', strtotime($d['date_don'])) ?></div>
            
            <div class="info" style="margin:6px 0; color:#555; font-size:0.95rem; max-height:50px; overflow-y:auto;">
              <strong>Équipement :</strong> <?= isset($d['equipement_materiel']) ? htmlspecialchars($d['equipement_materiel']) : '<em>Aucun</em>' ?>
            </div>

            <div class="info" style="margin:6px 0; color:#555; font-size:0.95rem;">
              <strong>Statut :</strong>
              <?php
                switch($d['status']){
                  case 'Validée':
                    $bg_color = '#27ae60'; $text_color = '#ffffff'; break;
                  case 'En attente':
                    $bg_color = '#f39c12'; $text_color = '#ffffff'; break;
                  case 'Annulé':
                    $bg_color = '#e74c3c'; $text_color = '#ffffff'; break;
                  default:
                    $bg_color = '#bdc3c7'; $text_color = '#2c3e50';
                }
              ?>
              <span class="status" style="display:inline-block; padding:6px 14px; border-radius:25px; font-size:0.85rem; font-weight:600; text-transform:uppercase; background:<?= $bg_color ?>; color:<?= $text_color ?>;">
                <?= htmlspecialchars($d['status']) ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="no-results" style="text-align:center; padding:60px 20px; color:#777; font-size:1.2rem;">
          <p>Aucune donation trouvée.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<style>

#calendar {
    max-width: 900px;
    height: 600px; /* <-- obligatoire */
    margin: 40px auto;
    border: 1px solid #ccc;
    border-radius: 12px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    background-color: #ffffff;
}


.fc-toolbar-title {
    color: #27ae60;
    font-weight: bold;
}

.fc-daygrid-event {
    background-color: #2980b9 !important;
    color: #fff !important;
    border-radius: 6px;
    font-size: 0.9rem;
}

.fc-button {
    background-color: #27ae60;
    border: none;
    color: #fff;
    border-radius: 6px;
    padding: 5px 12px;
}

.fc-button:hover {
    background-color: #1e8449;
}



  /* Cards hover */
  .donation-card:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: 0 12px 28px rgba(0,0,0,0.15);
  }

  /* Input focus */
  .search-bar input:focus {
    border-color: #27ae60;
    box-shadow: 0 0 6px rgba(39,174,96,0.3);
  }

  /* Button hover */
  .search-bar button:hover {
    background: #1e8449;
  }

  /* Tri hover */
  .sort a:hover {
    color: #1e8449;
  }

  /* Scrollbar pour équipements longs */
  .info::-webkit-scrollbar {
    width: 5px;
  }
  .info::-webkit-scrollbar-thumb {
    background-color: rgba(0,0,0,0.2);
    border-radius: 10px;
  }
</style>







    
  </div>
</div>
</main>
</div>
</div>

<!-- CHATBOT FLOTTANT – VERSION PROFESSIONNELLE PREMIUM -->
<div id="futurix-chatbot" class="chatbot-closed">
  <div class="chatbot-header">
    <div class="chatbot-avatar">
      <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M12 2a10 10 0 00-10 10c0 4.42 2.87 8.17 6.84 9.5.5.08.66-.23.66-.5v-2.08c-2.66.58-3.22-1.28-3.22-1.28-.44-1.12-1.07-1.42-1.07-1.42-.87-.6.07-.58.07-.58 1 .07 1.47 1 1.47 1 .86 1.48 2.26 1.05 2.8.8.1-.63.33-1.05.6-1.3-2.2-.25-4.5-1.1-4.5-4.88 0-1.08.48-1.96 1.22-2.65.13-.32.6-1.25.6-1.25.5-1.58 2-1.12 2-1.12h.04c.3.88 1.2 1.5 2 1.12.8-.65 1.67-1 2.56-1 .9 0 1.77.35 2.56 1 1.2-.87 2.5-.74 2.5-.74s.47.93.6 1.25c.74.69 1.22 1.57 1.22 2.65 0 3.8-2.3 4.63-4.5 4.87.35.3.67.9.67 1.82v2.7c0 .28.16.58.66.5A10 10 0 0022 12 10 10 0 0012 2z"/>
      </svg>
    </div>
    <div class="chatbot-title">
      <strong>Assistant Futurix</strong>
      <div class="chatbot-status">En ligne • Réponse instantanée</div>
    </div>
    <button id="chatbot-toggle" class="chatbot-btn">
    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
  <path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/>
</svg>
    </button>
  </div>

  <div class="chatbot-body">
    <div id="chat-messages" class="chat-messages"></div>
    
    <div class="chatbot-footer">
      <input type="text" id="chat-input" placeholder="Écrivez votre message…" autocomplete="off">
      <button id="chat-send" title="Envoyer">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
  <path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/>
</svg>
      </button>
    </div>
  </div>
</div>

<!-- Bouton rond pour ouvrir le chat (quand le chat est fermé) -->
<button id="chatbot-launcher" class="chatbot-launcher">
  <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2">
    <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
  </svg>
  <span class="launcher-badge"></span>
</button>

<style>
/* ===== CHATBOT STYLE PROFESSIONNEL ===== */
#futurix-chatbot {
  position: fixed;
  bottom: 25px;
  right: 25px;
  width: 380px;
  height: 520px;
  background: #ffffff;
  border-radius: 20px;
  box-shadow: 0 20px 40px rgba(0,0,0,0.15);
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  z-index: 9999;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  border: 1px solid #e2e8f0;
}

.chatbot-header {
  background: linear-gradient(135deg, #2c5282, #3182ce);
  color: #ffffff;
  padding: 16px 20px;
  display: flex;
  align-items: center;
  gap: 12px;
  border-radius: 20px 20px 0 0;
}

.chatbot-avatar {
  width: 44px;
  height: 44px;
  background: rgba(255,255,255,0.2);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  backdrop-filter: blur(10px);
}

.chatbot-title strong { font-size: 1.1rem; font-weight: 600; }
.chatbot-status { font-size: 0.82rem; opacity: 0.9; margin-top: 2px; }

.chatbot-btn {
  margin-left: auto;
  background: none;
  border: none;
  color: white;
  cursor: pointer;
  padding: 6px;
  border-radius: 50%;
  transition: background 0.2s;
}
.chatbot-btn:hover { background: rgba(255,255,255,0.15); }

.chatbot-body {
  flex: 1;
  display: flex;
  flex-direction: column;
  background: #f8fafc;
}

.chat-messages {
  flex: 1;
  padding: 20px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.message {
  max-width: 80%;
 80%;
  padding: 12px 16px;
  border-radius: 18px;
  line-height: 1.5;
  animation: fadeIn 0.4s ease;
  word-wrap: break-word;
}
.message.user {
  align-self: flex-end;
  background: #3182ce;
  color: white;
  border-bottom-right-radius: 4px;
}
.message.assistant {
  align-self: flex-start;
  background: white;
  color: #2d3748;
  border: 1px solid #e2e8f0;
  border-bottom-left-radius: 4px;
}
.message.typing {
  font-style: italic;
  color: #718096;
  align-self: flex-start;
}

.chatbot-footer {
  padding: 16px 20px 20px;
  background: white;
  border-top: 1px solid #e2e8f0;
  display: flex;
  gap: 10px;
}
#chat-input {
  flex: 1;
  padding: 12px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 25px;
  font-size: 15px;
  outline: none;
  transition: border 0.2s;
}
#chat-input:focus {
  border-color: #3182ce;
  box-shadow: 0 0 0 3px rgba(49, 130, 206, 0.1);
}
#chat-send {
  width: 44px;
  height: 44px;
  background: #3182ce;
  color: white;
  border: none;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}
#chat-send:hover { background: #2c5282; transform: scale(1.05); }

/* Bouton rond d'ouverture */
.chatbot-launcher {
  position: fixed;
  bottom: 25px;
  right: 25px;
  width: 62px;
  height: 62px;
  background: linear-gradient(135deg, #2c5282, #3182ce);
  color: white;
  border: none;
  border-radius: 50%;
  box-shadow: 0 10px 25px rgba(0,0,0,0.2);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9998;
  transition: all 0.3s;
}
.chatbot-launcher:hover { transform: scale(1.1); box-shadow: 0 15px 30px rgba(0,0,0,0.3); }

.chatbot-closed { transform: translateY(700px); opacity: 0; pointer-events: none; }
.chatbot-closed .chatbot-body { display: none; }

@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }

/* Responsive */
@media (max-width: 480px) {
  #futurix-chatbot, .chatbot-launcher { right: 15px; bottom: 15px; }
  #futurix-chatbot { width: 94vw; height: 80vh; border-radius: 20px; }
}
</style>

<script>
// CHATBOT JS – VERSION PRO & ULTRA-FLUIDE
const chatbot = document.getElementById('futurix-chatbot');
const launcher = document.getElementById('chatbot-launcher');
const toggleBtn = document.getElementById('chatbot-toggle');
const chatMessages = document.getElementById('chat-messages');
const chatInput = document.getElementById('chat-input');
const sendBtn = document.getElementById('chat-send');

function openChat() {
  chatbot.classList.remove('chatbot-closed');
  launcher.style.display = 'none';
  setTimeout(() => chatInput.focus(), 300);
}
function closeChat() {
  chatbot.classList.add('chatbot-closed');
  launcher.style.display = 'flex';
}

launcher.addEventListener('click', openChat);
toggleBtn.addEventListener('click', closeChat);

function addMessage(content, type = 'assistant') {
  const msg = document.createElement('div');
  msg.className = `message ${type}`;
  msg.innerHTML = content.replace(/\n/g, '<br>');
  chatMessages.appendChild(msg);
  chatMessages.scrollTop = chatMessages.scrollHeight;
  return msg;
}

// Message de bienvenue
addMessage(`<strong>Bonjour !</strong><br>Je suis l'assistant virtuel de Futurix.<br>Comment puis-je vous aider concernant les dons, les équipements ou nos projets ?`);

function showTyping() {
  const typing = addMessage('Assistant est en train d’écrire…', 'typing');
  return typing;
}

function sendMessage() {
  const text = chatInput.value.trim();
  if (!text) return;

  addMessage(text, 'user');
  chatInput.value = '';
  const typingIndicator = showTyping();

  fetch('chatbot.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ message: text })
  })
  .then(r => r.json())
  .then(data => {
    typingIndicator.remove();
    if (data.error) {
      addMessage(`Erreur : ${data.error}`, 'assistant');
    } else {
      const reply = data.choices?.[0]?.message?.content?.trim() || "Désolé, je n’ai pas compris.";
      addMessage(reply, 'assistant');
    }
  })
  .catch(() => {
    typingIndicator.remove();
    addMessage("Connexion impossible. Vérifiez votre serveur.", 'assistant');
  });
}

sendBtn.addEventListener('click', sendMessage);
chatInput.addEventListener('keypress', e => {
  if (e.key === 'Enter') sendMessage();
});
</script>


</body>

</html>