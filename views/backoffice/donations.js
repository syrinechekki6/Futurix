// Use server-side storage via API
const API_URL = '../../controller/donationController.php';
const PROJ_KEY = 'futurix_projects';

async function loadDonations(){
  try{
    const res = await fetch(API_URL + '?action=data');
    if(!res.ok) return [];
    const txt = await res.text();
    // Parse returned HTML rows into donation objects
    const tmp = document.createElement('tbody');
    tmp.innerHTML = txt;
    const rows = Array.from(tmp.querySelectorAll('tr'));
    return rows.map(tr => ({
      id: tr.dataset.id || '',
      amount: Number(tr.dataset.amount || 0),
      type: tr.dataset.type || '',
      origin: tr.dataset.origin || '',
      projectId: tr.dataset.projectid || '',
      date: Number(tr.dataset.date || Date.now()),
      status: tr.dataset.status || ''
    }));
  }catch(e){ console.error(e); return []; }
}

async function createDonation(donation){
  // Not used in backoffice UI — keep as placeholder that uses form POST if needed
  const form = new FormData();
  form.append('amount', donation.amount);
  form.append('type', donation.type);
  form.append('projectId', donation.projectId || '');
  form.append('date', donation.date || Date.now());
  const res = await fetch(API_URL, { method: 'POST', body: form });
  return res.ok;
}

async function updateDonation(donation){
  // Controller doesn't accept PUT JSON. For simple approval/assignment we use GET assign.
  if(!donation.id) throw new Error('missing id');
  const url = API_URL + '?action=assign&id=' + encodeURIComponent(donation.id) + '&projectId=' + encodeURIComponent(donation.projectId || '');
  const res = await fetch(url, { method: 'GET' });
  return res.ok;
}

async function apiDeleteDonation(id){
  const url = API_URL + '?action=delete&id=' + encodeURIComponent(id);
  const res = await fetch(url, { method: 'GET' });
  return res.ok;
}

function loadProjects(){ return JSON.parse(localStorage.getItem(PROJ_KEY) || '[]'); }

function saveProjects(list){ localStorage.setItem(PROJ_KEY, JSON.stringify(list)); }

function genId(){ return 'd_' + Date.now().toString(36) + Math.random().toString(36).slice(2,6); }

// Renderers
function renderProjects(){
  const ul = document.getElementById('projectsList');
  const select = document.getElementById('projectSelect');
  const projects = loadProjects();
  ul.innerHTML = '';
  select.innerHTML = '<option value="">— Aucun —</option>';
  projects.forEach(p => {
    const li = document.createElement('li');
    li.style.padding = '6px 8px';
    li.style.borderRadius = '8px';
    li.style.background = 'rgba(255,255,255,0.01)';
    li.textContent = p.name + ' (' + p.id + ')';
    ul.appendChild(li);
    const opt = document.createElement('option'); opt.value = p.id; opt.textContent = p.name; select.appendChild(opt);
  });
}

async function renderTable(){
  const tbody = document.querySelector('#donationsTable tbody');
  const donations = await loadDonations();
  const projects = loadProjects();
  const filterProject = document.getElementById('filterProject').value.toLowerCase();
  const filterOrigin = document.getElementById('filterOrigin').value.toLowerCase();
  tbody.innerHTML = '';
  donations.sort((a,b)=>b.date-a.date).forEach(d => {
    const projName = (projects.find(p=>p.id===d.projectId) || {}).name || d.projectId || '';
    if(filterProject && !projName.toLowerCase().includes(filterProject) && !d.projectId.includes(filterProject)) return;
    if(filterOrigin && !(d.origin||'').toLowerCase().includes(filterOrigin)) return;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">${d.id}</td>
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">€ ${Number(d.amount).toFixed(2)}</td>
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">${d.type}</td>
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">${d.origin||''}</td>
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">${projName}</td>
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">${new Date(d.date).toLocaleString()}</td>
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">${d.status||'En attente'}</td>
      <td style="border:1px solid rgba(255,255,255,0.05);padding:8px;">
        <button data-id="${d.id}" class="approveBtn" style="margin-right:6px;padding:6px;border-radius:6px;background:rgba(0,200,120,0.12);border:1px solid rgba(0,200,120,0.18);">Approuver</button>
        <button data-id="${d.id}" class="delBtn" style="padding:6px;border-radius:6px;background:rgba(255,0,80,0.06);border:1px solid rgba(255,0,80,0.12);">Suppr</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
  // attach handlers
  document.querySelectorAll('.approveBtn').forEach(b=>b.addEventListener('click', async () =>{
    const id = b.getAttribute('data-id');
    if(!id) return;
    const proj = prompt('Affecter à quel projet (laisser vide si aucun) ?');
    const url = API_URL + '?action=assign&id=' + encodeURIComponent(id) + '&projectId=' + encodeURIComponent(proj || '');
    try{
      const res = await fetch(url, { method: 'GET', redirect: 'follow' });
      if(!res.ok) { alert('Erreur lors de l\'approbation'); return; }
      // Optimistically update the UI: set the status cell to 'Approuvé' for the row clicked
      const tr = b.closest('tr');
      if(tr){
        const statusTd = tr.children[6];
        if(statusTd) statusTd.textContent = 'Approuvé';
      }
      // Refresh table to reflect persisted changes (if any)
      await renderTable();
    }catch(e){ console.error(e); alert('Erreur réseau lors de l\'approbation'); }
  }));
  document.querySelectorAll('.delBtn').forEach(b=>b.addEventListener('click', async ()=>{
    const id = b.getAttribute('data-id'); if(confirm('Supprimer ce don ?')){ await apiDeleteDonation(id); await renderTable(); }
  }));
}

async function computeStats(){
  const donations = await loadDonations();
  const total = donations.length;
  const approved = donations.filter(d=> (d.status||'').toLowerCase()==='approuvé' || (d.status||'').toLowerCase()==='approuvé' || (d.status||'').toLowerCase()==='approved').length;
  const pending = donations.filter(d=> !(d.status||'').toLowerCase().includes('approuv') && !(d.status||'').toLowerCase().includes('approved')).length;
  const el = document.getElementById('stats');
  if(el) el.textContent = `Total: ${total} • Approuvés: ${approved} • En attente: ${pending}`;
}

// Actions
async function approveDonation(id){
  const ds = await loadDonations();
  const d = ds.find(x=>x.id===id);
  if(!d) return alert('Donnée introuvable');
  d.status = 'Approuvé';
  await updateDonation(d);
}

function addProjectPrompt(){
  const name = prompt('Nom du projet');
  if(!name) return;
  const projects = loadProjects();
  const id = 'p_' + Date.now().toString(36).slice(-6);
  projects.push({id, name});
  saveProjects(projects);
  renderProjects();
  renderTable();
}

async function assignProject(donationId, projectId){
  const ds = await loadDonations();
  const d = ds.find(x=>x.id===donationId);
  if(!d) return alert('Donnée introuvable');
  d.projectId = projectId;
  await updateDonation(d);
}

async function markUsed(donationId){
  const ds = await loadDonations();
  const d = ds.find(x=>x.id===donationId);
  if(!d) return;
  d.status = 'Utilisé';
  await updateDonation(d);
}

async function deleteDonation(donationId){
  const ok = await apiDeleteDonation(donationId);
  return ok;
}

// Filters wiring + init
document.addEventListener('DOMContentLoaded', ()=>{
  document.getElementById('filterProject').addEventListener('input', () => renderTable());
  document.getElementById('filterOrigin').addEventListener('input', () => renderTable());
  document.getElementById('clearFilters').addEventListener('click', ()=>{ document.getElementById('filterProject').value=''; document.getElementById('filterOrigin').value=''; renderTable(); });
  const refreshBtn = document.getElementById('refreshBtn');
  if(refreshBtn) refreshBtn.addEventListener('click', async ()=>{ await renderTable(); await computeStats(); });
  document.getElementById('addProjectBtn').addEventListener('click', addProjectPrompt);

  // seed sample project if none
  if(loadProjects().length===0){
    saveProjects([{id:'p_education',name:'Education'},{id:'p_health',name:'Santé'},{id:'p_env',name:'Environnement'}]);
  }
  renderProjects();
  renderTable();
  computeStats();
});
