<?php

$host = 'localhost';
$dbname = 'futurix3';
$username = 'root';
$password = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} 
catch(PDOException $e)
{
    die("Erreur connexion : " . $e->getMessage());
}
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if(isset($data['id'], $data['statut'])){
        $stmt = $pdo->prepare("UPDATE idee SET statut = ? WHERE id = ?");
        $stmt->execute([$data['statut'], $data['id']]);
        echo json_encode(['success' => true]);
        exit;
    }
}
$data = json_decode(file_get_contents("php://input"), true);
if (isset($data['delete']) && isset($data['id'])) {
    $stmt = $pdo->prepare("DELETE FROM idee WHERE id = ?");
    $success = $stmt->execute([$data['id']]);
    echo json_encode(['success' => $success]);
    exit;
}
if(isset($_SERVER['HTTP_ACCEPT']) && $_SERVER['HTTP_ACCEPT'] === 'application/json'){
    $stmt = $pdo->query("SELECT * FROM idee ORDER BY id DESC");
    $idees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($idees);
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gestion des idées</title>
<style>
body {
  margin:0;
  min-height:100vh;
  font-family:Inter, Arial, sans-serif;
  background: radial-gradient(800px 400px at 10% 20%, rgba(0,242,160,0.04), transparent 8%),
              radial-gradient(700px 350px at 90% 80%, rgba(0,178,120,0.02), transparent 10%),
              linear-gradient(180deg,#071017,#04121a);
  color:#e8fff4;
  display:flex;
}
aside {
  width:220px; 
  background: #0a1014; 
  padding:20px; 
  display:flex; 
  flex-direction:column; 
  gap:12px;
}
aside div {
  padding:10px; 
  background: rgba(255,255,255,0.02); 
  border-radius:8px; 
  cursor:pointer;
  transition: background 0.2s;
}
aside div:hover { background: rgba(0,255,160,0.1); }
aside div.active { background: rgba(0,255,160,0.2); font-weight:bold; }
main { flex:1; padding:28px; }
table { width:100%; border-collapse:collapse; margin-top:10px; }
th, td { border:1px solid rgba(255,255,255,0.05); padding:8px; text-align:left; }
th { background: rgba(0,255,160,0.05); }
.bar { height:16px; border-radius:8px; overflow:hidden; transition: width 1s ease; }
button { cursor:pointer; padding:4px 8px; border:none; border-radius:4px; margin-right:4px; }
button:hover { opacity:0.8; }
.hidden { display:none; }
</style>
</head>
<body>
<aside>
  <div style="text-align:center; margin-bottom:20px;">
    <img src="Logo_futurix.png" alt="Logo futurix2" style="width:120px;">
  </div>
  <div data-filter="dashboard" class="active">Tableau de bord</div>
  <div data-filter="all">Toutes les idées</div>
  <div data-filter="Approuvé">Idées approuvées</div>
  <div data-filter="Rejeté">Idées rejetées</div>
  <div data-filter="En attente">Idées en attente</div>
</aside>
<main id="mainContent">
  <div id="dashboardView">
    <header style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;">
      <div>
        <h1 style="margin:0;font-size:24px;">Gestion des idées Dashboard</h1>
        <p style="margin:6px 0 0 0;color: rgba(255,255,255,0.8);">Gestion des idées</p>
      </div>
      <div style="text-align:right;">
        <p><strong>Administratrice :</strong> Syrine Chekki</p>
      </div>
    </header>
    <section style="display:flex;gap:18px;margin-bottom:24px;flex-wrap:wrap;">
      <div style="flex:1;min-width:160px;border-radius:14px;padding:16px;background:rgba(255,255,255,0.02);text-align:center;">
        <h3 style="margin:0 0 6px 0;color:#00ffa0;">Total des idées</h3>
        <p id="totalIdeas" style="font-size:22px;font-weight:bold;">0</p>
      </div>
      <div style="flex:1;min-width:160px;border-radius:14px;padding:16px;background:rgba(255,255,255,0.02);text-align:center;">
        <h3 style="margin:0 0 6px 0;color:#00ffa0;">Approuvées</h3>
        <p id="approvedIdeas" style="font-size:22px;font-weight:bold;">0</p>
      </div>
      <div style="flex:1;min-width:160px;border-radius:14px;padding:16px;background:rgba(255,255,255,0.02);text-align:center;">
        <h3 style="margin:0 0 6px 0;color:#00ffa0;">En attente</h3>
        <p id="pendingIdeas" style="font-size:22px;font-weight:bold;">0</p>
      </div>
      <div style="flex:1;min-width:160px;border-radius:14px;padding:16px;background:rgba(255,255,255,0.02);text-align:center;">
        <h3 style="margin:0 0 6px 0;color:#00ffa0;">Rejetées</h3>
        <p id="rejectedIdeas" style="font-size:22px;font-weight:bold;">0</p>
      </div>
    </section>
    <section style="border-radius:12px;padding:16px;background:rgba(255,255,255,0.02);box-shadow:0 12px 30px rgba(0,0,0,0.35);margin-bottom:24px;">
      <h3 style="margin-top:0;color:#00ffa0;"> Évolution des idées</h3>
      <div style="margin-bottom:12px;">
        <span>Approuvées: <span id="percentApproved">0%</span></span>
        <div style="background: rgba(255,255,255,0.05); border-radius:8px; overflow:hidden;">
          <div id="barApproved" class="bar" style="background:#00ffa0;width:0%;"></div>
        </div>
      </div>
      <div style="margin-bottom:12px;">
        <span>En attente: <span id="percentPending">0%</span></span>
        <div style="background: rgba(255,255,255,0.05); border-radius:8px; overflow:hidden;">
          <div id="barPending" class="bar" style="background:#ffc107;width:0%;"></div>
        </div>
      </div>
      <div>
        <span>Rejetées: <span id="percentRejected">0%</span></span>
        <div style="background: rgba(255,255,255,0.05); border-radius:8px; overflow:hidden;">
          <div id="barRejected" class="bar" style="background:#ff4d4d;width:0%;"></div>
        </div>
      </div>
    </section>
    <section style="border-radius:12px;padding:16px;background:rgba(255,255,255,0.02);box-shadow:0 12px 30px rgba(0,0,0,0.35);">
      <h3 style="margin-top:0;color:#00ffa0;">Toutes les idées</h3>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Titre</th>
            <th>Catégorie</th>
            <th>Impact</th>
            <th>Priorité</th>
            <th>Importance</th>
            <th>Statut</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="dashboardTableBody">
        </tbody>
      </table>
    </section>
  </div>
  <div id="tableView" class="hidden">
    <h3 id="tableTitle" style="margin-top:0;color:#00ffa0;">Toutes les idées</h3>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Titre</th>
          <th>Catégorie</th>
          <th>Impact</th>
          <th>Priorité</th>
          <th>Importance</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>

</main>

<script>
let allIdeas = [];

function loadIdeas() {
  fetch('backoffice.php', { headers: { 'Accept': 'application/json' } })
    .then(resp => resp.json())
    .then(data => { 
      allIdeas = data; 
      updateDashboard();
      loadDashboardTable();
    })
    .catch(err => console.error(err));
}

function updateDashboard() {
  let total = allIdeas.length;
  let approved = allIdeas.filter(i => i.statut==='Approuvé').length;
  let pending = allIdeas.filter(i => i.statut==='En attente').length;
  let rejected = allIdeas.filter(i => i.statut==='Rejeté').length;

  document.getElementById('totalIdeas').textContent = total;
  document.getElementById('approvedIdeas').textContent = approved;
  document.getElementById('pendingIdeas').textContent = pending;
  document.getElementById('rejectedIdeas').textContent = rejected;

  document.getElementById('percentApproved').textContent = Math.round((approved/total)*100) + '%';
  document.getElementById('percentPending').textContent = Math.round((pending/total)*100) + '%';
  document.getElementById('percentRejected').textContent = Math.round((rejected/total)*100) + '%';

  document.getElementById('barApproved').style.width = Math.round((approved/total)*100) + '%';
  document.getElementById('barPending').style.width = Math.round((pending/total)*100) + '%';
  document.getElementById('barRejected').style.width = Math.round((rejected/total)*100) + '%';
}

function loadDashboardTable() {
  const tbody = document.getElementById('dashboardTableBody');
  tbody.innerHTML = '';
  allIdeas.forEach(i=>{
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${i.id}</td>
      <td>${i.titre}</td>
      <td>${i.categorie}</td>
      <td>${i.impact}</td>
      <td>${i.niveau_priorite}</td>
      <td>${i.importance}</td>
      <td>${i.statut}</td>
      <td>
        <button onclick="updateStatus(${i.id}, 'Approuvé')">Approuver</button>
        <button onclick="updateStatus(${i.id}, 'En attente')">En attente</button>
        <button onclick="updateStatus(${i.id}, 'Rejeté')">Rejeter</button>
        <button onclick="deleteIdea(${i.id})">Supprimer</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function updateStatus(id, statut) {
  fetch('backoffice.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify({id, statut})
  })
  .then(resp=>resp.json())
  .then(res=>{
    if(res.success){ loadIdeas(); }
    else alert('Erreur lors de la mise à jour du statut');
  });
}
function deleteIdea(id) {
  if (confirm("Voulez-vous vraiment supprimer cette idée ?")) {
    fetch('backoffice.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ delete: true, id })
    })
    .then(resp => resp.json())
    .then(res => {
      if (res.success) {
        alert("Idée supprimée avec succès !");
        loadIdeas();
      } else {
        alert("Erreur lors de la suppression de l'idée.");
      }
    });
  }
}

document.querySelectorAll('aside div[data-filter]').forEach(item=>{
  item.addEventListener('click',()=>{
    document.querySelectorAll('aside div[data-filter]').forEach(i=>i.classList.remove('active'));
    item.classList.add('active');
    const filter = item.dataset.filter;
    if(filter==='dashboard'){ 
      document.getElementById('dashboardView').classList.remove('hidden');
      document.getElementById('tableView').classList.add('hidden');
    } else showTable(filter);
  });
});

function showTable(filter) {
  document.getElementById('dashboardView').classList.add('hidden');
  document.getElementById('tableView').classList.remove('hidden');
  const tbody = document.querySelector('#tableView tbody');
  tbody.innerHTML = '';
  document.getElementById('tableTitle').textContent = filter==='all' ? 'Toutes les idées' : 'Idées ' + filter;
  allIdeas.forEach(i => {
    if(filter==='all' || i.statut===filter){
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${i.id}</td>
        <td>${i.titre}</td>
        <td>${i.categorie}</td>
        <td>${i.impact}</td>
        <td>${i.niveau_priorite}</td>
        <td>${i.importance}</td>
      `;
      tbody.appendChild(tr);
    }
  });
}

loadIdeas();
</script>

</body>
</html>
