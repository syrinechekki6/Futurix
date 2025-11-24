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

function loadProjects(){ return JSON.parse(localStorage.getItem(PROJ_KEY) || '[]'); }

function saveProjects(list){ localStorage.setItem(PROJ_KEY, JSON.stringify(list)); }

function renderProjects(){
  const sel = document.getElementById('projectSelect');
  const projects = loadProjects();
  sel.innerHTML = '<option value="">— Aucun —</option>';
  projects.forEach(p=>{ const o = document.createElement('option'); o.value = p.id; o.textContent = p.name; sel.appendChild(o); });
}

document.addEventListener('DOMContentLoaded', ()=>{
  const giveForm = document.getElementById('giveForm');
  if(giveForm) giveForm.noValidate = true; // use JS validation

  const viewBtn = document.getElementById('viewBtn');
  const message = document.getElementById('message');

  // Inline validation: show messages under fields instead of alert()
  function clearErrors(){ document.querySelectorAll('.field-error').forEach(el=>el.textContent=''); }
  function showError(fieldId, msg){ const el = document.getElementById('err_' + fieldId); if(el) el.textContent = msg; }

  // Clear specific field error on input/change
  ['amount','type','origin','project'].forEach(fid=>{
    const selector = fid === 'project' ? '#projectSelect' : '#' + fid;
    const el = document.querySelector(selector);
    if(el) el.addEventListener('input', ()=>{ const e = document.getElementById('err_' + fid); if(e) e.textContent = ''; });
    if(el && el.tagName === 'SELECT') el.addEventListener('change', ()=>{ const e = document.getElementById('err_' + fid); if(e) e.textContent = ''; });
  });

  giveForm.addEventListener('submit', function(e){
    clearErrors();
    let valid = true;
    const amount = Number(document.getElementById('amount').value);
    const type = document.getElementById('type').value;
    const origin = document.getElementById('origin').value.trim();

    if(!amount || amount <= 0){ showError('amount','Montant invalide — entrez un nombre supérieur à 0'); valid = false; }
    if(!type || !['euro','dollar','dinar'].includes(type)){ showError('type','Veuillez choisir une devise: Euro, Dollar ou Dinar'); valid = false; }
    if(!origin || origin.length < 2){ showError('origin','Veuillez entrer un nom ou un email valide (au moins 2 caractères)'); valid = false; }

    if(!valid) e.preventDefault(); // stop native POST
    // otherwise let the form submit (server handles insertion and redirect)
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
    saveProjects([{id:'p_education',name:'Education'},{id:'p_health',name:'Santé'},{id:'p_env',name:'Environnement'}]);
  }
  renderProjects();
});
