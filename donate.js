const API_URL = '../../controller/donationController.php';
const PROJ_KEY = 'futurix_projects';

async function loadDonations(){
  try{
    const res = await fetch(API_URL + '?action=data');
    if(!res.ok) return [];
    const txt = await res.text();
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
  try{
    // Send as form data so the controller POST handler (expects $_POST) receives values
    const form = new FormData();
    form.append('amount', donation.amount);
    form.append('type', donation.type);
    form.append('projectId', donation.projectId || '');
    form.append('date', donation.date);
    if(donation.origin) form.append('origin', donation.origin);

    const res = await fetch(API_URL, { method: 'POST', body: form, redirect: 'follow' });
    if(!res.ok){
      let msg = 'Failed to create';
      try{ const txt = await res.text(); if(txt) msg = txt; }catch(_){ }
      throw new Error(msg);
    }
    // The controller currently redirects on success to donate.html?success=1
    // fetch follows redirects; check the final URL to detect success or error
    try{
      const finalUrl = res.url || '';
      if(finalUrl.indexOf('success=1') !== -1) return donation;
      if(finalUrl.indexOf('error=1') !== -1) throw new Error('Server returned error redirect');
      // If no explicit flag, consider it success (but allow the caller to handle unexpected)
      return donation;
    }catch(e){ throw e; }
  }catch(e){ console.error(e); throw e; }
}

async function updateDonation(donation){
  try{
    if(!donation.id) throw new Error('missing id');
    const url = API_URL + '?action=assign&id=' + encodeURIComponent(donation.id) + '&projectId=' + encodeURIComponent(donation.projectId || '');
    const res = await fetch(url, { method: 'GET' });
    return res.ok;
  }catch(e){ console.error(e); return false; }
}

async function deleteDonation(id){
  try{
    const url = API_URL + '?action=delete&id=' + encodeURIComponent(id);
    const res = await fetch(url, { method: 'GET' });
    return res.ok;
  }catch(e){ console.error(e); return false; }
}

function loadProjects(){ return JSON.parse(localStorage.getItem(PROJ_KEY) || '[]'); }

function renderProjects(){
  const sel = document.getElementById('projectSelect');
  const projects = loadProjects();
  sel.innerHTML = '<option value="">— Aucun —</option>';
  projects.forEach(p=>{ const o = document.createElement('option'); o.value = p.id; o.textContent = p.name; sel.appendChild(o); });
}

document.addEventListener('DOMContentLoaded', ()=>{
  const giveForm = document.getElementById('giveForm');
  const viewBtn = document.getElementById('viewBtn');
  const message = document.getElementById('message');

  giveForm.addEventListener('submit', function(e){
    // Simple client-side validation; allow normal form POST to the controller
    const amount = Number(document.getElementById('amount').value);
    if(!amount || amount <= 0){ e.preventDefault(); alert('Montant invalide'); return; }
    // let the browser submit the form normally; controller redirects back to this page with ?success=1
  });

  viewBtn.addEventListener('click', async function(){
    const origin = document.getElementById('viewerOrigin').value.trim().toLowerCase();
    const out = document.getElementById('myContribs');
    out.innerHTML = '';
    if(!origin){ out.textContent = 'Entrez un nom ou email.'; return; }
    const donations = await loadDonations();
    const projects = loadProjects();
    const filtered = donations.filter(d => (d.origin||'').toLowerCase().includes(origin));
    if(filtered.length===0){ out.textContent = 'Aucune contribution trouvée.'; return; }
    filtered.sort((a,b)=>b.date-a.date).forEach(d => {
      const div = document.createElement('div');
      div.style.padding = '8px'; div.style.borderBottom = '1px dashed rgba(255,255,255,0.04)';
      const pname = (projects.find(p=>p.id===d.projectId)||{}).name || '';
      div.innerHTML = `<strong>€ ${Number(d.amount).toFixed(2)}</strong> — ${d.type} <br><small>${pname} • ${new Date(d.date).toLocaleString()} • ${d.status||'Disponible'}</small>`;
      out.appendChild(div);
    });
  });

  if(loadProjects().length===0){
    localStorage.setItem(PROJ_KEY, JSON.stringify([{id:'p_education',name:'Education'},{id:'p_health',name:'Santé'},{id:'p_env',name:'Environnement'}]));
  }
  renderProjects();
});
