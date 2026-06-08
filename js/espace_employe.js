// ============================================================
// Espace Employé — profil + suivi (lecture seule) + demandes
// Toutes les données viennent de mon_espace.php, qui utilise
// l'id employé de la session (jamais un paramètre de l'URL).
// ============================================================
const API = window.location.pathname.replace(/\/[^/]*$/, '') + '/api';

function fmtDate(d) {
    if (!d) return '—';
    const x = new Date(d);
    return isNaN(x) ? d : x.toLocaleDateString('fr-FR');
}
function esc(s) {
    return (s ?? '').toString().replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
}
function set(id, val) { const el = document.getElementById(id); if (el) el.textContent = (val ?? '—'); }

async function api(method, body) {
    const opt = { method, credentials: 'include', headers: { 'Content-Type': 'application/json' } };
    if (body) opt.body = JSON.stringify(body);
    const res = await fetch(`${API}/mon_espace.php`, opt);
    return res.json();
}

// ---- Rendu du profil ----
function renderProfil(e) {
    const initials = `${(e.prenom || '')[0] || ''}${(e.nom || '')[0] || ''}`.toUpperCase();
    const avatar = document.getElementById('emp-avatar');
    if (avatar) {
        if (e.photo) {
            avatar.innerHTML = `<img src="${e.photo}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">`;
        } else {
            avatar.textContent = initials || '??';
        }
    }
    set('emp-name', `${e.prenom || ''} ${e.nom || ''}`.trim());
    set('emp-poste', e.poste || 'Poste non défini');
    set('emp-matricule', e.matricule);
    set('emp-email', e.email);
    set('emp-tel', e.telephone);
    set('emp-service', e.service);
    set('emp-bureau', `${e.numero_bureau || ''} ${e.bureau || ''}`.trim() || '—');
    set('emp-echelon', `Échelon ${e.echelon || '—'}`);
    set('emp-entree', fmtDate(e.date_entree));
    set('emp-type', e.type_employeur);
    set('emp-adresse', e.adresse);
    document.getElementById('sidebar-username').textContent = `${e.prenom || ''} ${e.nom || ''}`.trim();
}

// ---- Rendu du suivi (lecture seule) ----
function table(headers, rows) {
    if (!rows.length) return '<p class="empty">Aucun enregistrement.</p>';
    return `<table class="mini-table"><thead><tr>${headers.map(h => `<th>${h}</th>`).join('')}</tr></thead>`
        + `<tbody>${rows.join('')}</tbody></table>`;
}
function statutBadge(s) {
    const k = (s || 'en_attente').toLowerCase();
    return `<span class="badge-statut badge-${k}">${esc(s || 'en_attente')}</span>`;
}
function renderSuivi(s) {
    const blocks = [];

    blocks.push(['🌴 Congés', table(['Type', 'Du', 'Au', 'Statut'],
        (s.conges || []).map(c => `<tr><td>${esc(c.type_conge)}</td><td>${fmtDate(c.date_debut)}</td><td>${fmtDate(c.date_fin)}</td><td>${statutBadge(c.statut)}</td></tr>`))]);

    blocks.push(['✈️ Missions', table(['Lieu', 'Du', 'Au', 'Objet'],
        (s.missions || []).map(m => `<tr><td>${esc(m.lieu)}</td><td>${fmtDate(m.date_debut)}</td><td>${fmtDate(m.date_fin)}</td><td>${esc(m.objet)}</td></tr>`))]);

    blocks.push(['❌ Absences', table(['Date', 'Motif', 'Justifiée'],
        (s.absences || []).map(a => `<tr><td>${fmtDate(a.date_absence)}</td><td>${esc(a.motif)}</td><td>${a.justifiee == 1 ? 'Oui' : 'Non'}</td></tr>`))]);

    blocks.push(['⚠️ Sanctions', table(['Type', 'Date', 'Motif'],
        (s.sanctions || []).map(x => `<tr><td>${esc(x.type_sanction)}</td><td>${fmtDate(x.date_sanction)}</td><td>${esc(x.motif)}</td></tr>`))]);

    blocks.push(['⬆️ Promotions', table(['Ancien poste', 'Nouveau poste', 'Date'],
        (s.promotions || []).map(p => `<tr><td>${esc(p.ancien_poste)}</td><td>${esc(p.nouveau_poste)}</td><td>${fmtDate(p.date_promotion)}</td></tr>`))]);

    blocks.push(['📈 Avancements', table(['Ancien échelon', 'Nouvel échelon', 'Date'],
        (s.avancements || []).map(a => `<tr><td>${esc(a.ancien_echelon)}</td><td>${esc(a.nouvel_echelon)}</td><td>${fmtDate(a.date_avancement)}</td></tr>`))]);

    blocks.push(['🎓 Diplômes', table(['Spécialité', 'Établissement', 'Date', 'Niveau'],
        (s.diplomes || []).map(d => `<tr><td>${esc(d.specialite)}</td><td>${esc(d.etablissement)}</td><td>${fmtDate(d.date_obtention)}</td><td>${esc(d.niveau)}</td></tr>`))]);

    document.getElementById('suivi-container').innerHTML =
        blocks.map(([title, html]) => `<div class="suivi-block"><h4>${title}</h4>${html}</div>`).join('');
}

// ---- Chargement ----
async function load() {
    const r = await api('GET');
    if (!r.success) {
        // non connecté ou pas un employé → retour à la connexion
        window.location.href = 'index.html';
        return;
    }
    renderProfil(r.data.profil);
    renderSuivi(r.data.suivi);
}

// ---- Fenêtres (modales) ----
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

document.getElementById('btn-conge').addEventListener('click', () => openModal('modal-conge'));
document.getElementById('btn-attestation').addEventListener('click', () => window.open('attestation.html', '_blank'));

// Boutons de fermeture (✕ et Annuler)
document.querySelectorAll('[data-close]').forEach(btn =>
    btn.addEventListener('click', () => closeModal(btn.getAttribute('data-close'))));
// Fermer en cliquant en dehors de la fenêtre
document.querySelectorAll('.em-overlay').forEach(ov =>
    ov.addEventListener('click', e => { if (e.target === ov) ov.classList.remove('open'); }));

// ---- Soumission des demandes ----
function flashOk(msg) {
    const el = document.getElementById('msg-ok');
    el.textContent = '✅ ' + msg;
    el.style.display = 'block';
    setTimeout(() => { el.style.display = 'none'; }, 3500);
}

document.getElementById('form-conge').addEventListener('submit', async (e) => {
    e.preventDefault();
    const r = await api('POST', {
        type: 'conge',
        type_conge: document.getElementById('c-type').value,
        date_debut: document.getElementById('c-debut').value,
        date_fin: document.getElementById('c-fin').value,
        motif: document.getElementById('c-motif').value
    });
    if (r.success) { e.target.reset(); closeModal('modal-conge'); flashOk('Demande de congé enregistrée.'); load(); }
    else alert(r.message || 'Erreur');
});

document.getElementById('btn-logout').addEventListener('click', async () => {
    await fetch(`${API}/auth.php?action=logout`, { method: 'POST', credentials: 'include' });
    window.location.href = 'index.html';
});

load();
