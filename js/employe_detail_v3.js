// ============================================================
// employe_detail_v3.js — Fiche employé + suivi avec édition/suppression
// ============================================================

const empId = new URLSearchParams(window.location.search).get('id');
let currentEmployee = null;
let currentSuiviData = {};   // cache des données suivi par type
let editingRecord = null;    // { type, id, data } en cours d'édition

document.addEventListener('DOMContentLoaded', async () => {
    try {
        await checkAuth();
        if (!empId) { showToast('ID employé manquant', 'error'); return; }

        await loadEmployee();
        await loadSuivi();
        initTabs();

        document.getElementById('btn-add-suivi')?.addEventListener('click', () => {
            editingRecord = null;
            resetSuiviModal();
            document.getElementById('modal-suivi-title').textContent = '➕ Nouvel évènement';
            switchSuiviForm();
            openModal('modal-suivi');
        });
        document.getElementById('suivi-type')?.addEventListener('change', switchSuiviForm);
        document.getElementById('form-suivi')?.addEventListener('submit', handleSaveSuivi);

        document.getElementById('btn-edit-emp')?.addEventListener('click', () => {
            window.location.href = `employes.html?edit=${empId}`;
        });
    } catch (err) {
        console.error('Erreur au démarrage:', err);
    }
});

// ============================================================
// Chargement employé
// ============================================================
async function loadEmployee() {
    const res = await apiCall('employes.php', 'GET', null, `id=${empId}`);
    if (!res.success) { showToast('Employé non trouvé', 'error'); return; }
    currentEmployee = res.data;
    renderEmployeeCard(currentEmployee);
}

function renderEmployeeCard(e) {
    if (!e) return;
    const safeSet = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = val || '—';
    };
    const initials = ((e.nom && e.nom[0]) || '') + ((e.prenom && e.prenom[0]) || '');
    if (e.photo) {
        const avatarDiv = document.getElementById('emp-avatar');
        if (avatarDiv) avatarDiv.innerHTML = `<img src="${e.photo}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">`;
    } else {
        safeSet('emp-avatar', initials.toUpperCase() || '??');
    }
    safeSet('emp-name', `${e.nom || ''} ${e.prenom || ''}`.trim());
    safeSet('emp-poste', e.poste || 'Poste non défini');
    safeSet('emp-matricule', e.matricule);
    safeSet('emp-email', e.email);
    safeSet('emp-tel', e.telephone);
    safeSet('emp-service', e.service);
    safeSet('emp-bureau', `${e.numero_bureau || ''} ${e.bureau || ''}`.trim());
    safeSet('emp-echelon', `Échelon ${e.echelon || '—'}`);
    safeSet('emp-entree', formatDate(e.date_entree));
    safeSet('emp-type', e.type_employeur);
    safeSet('emp-poste-sup', e.poste_superieur);
    safeSet('emp-naissance', formatDate(e.date_naissance));
    safeSet('emp-sexe', !e.sexe ? '—' : (e.sexe === 'M' ? '👨 Masculin' : '👩 Féminin'));
    safeSet('emp-adresse', e.adresse);
}

// ============================================================
// Chargement suivi
// ============================================================
async function loadSuivi() {
    const res = await apiCall('suivi.php', 'GET', null, `id=${empId}`);
    if (!res.success) return;

    const map = {
        conges: 'conges', absences: 'absences', missions: 'missions',
        sanctions: 'sanctions', promotions: 'promotions', avancements: 'avancements',
        departs: 'departs', diplomes: 'diplomes'
    };

    for (const [key, panelKey] of Object.entries(map)) {
        const arr = res.data[key] || [];
        currentSuiviData[panelKey] = arr;
        renderPanel(panelKey, arr);
        const tab = document.getElementById('tab-' + panelKey);
        if (tab) {
            if (arr.length > 0) tab.setAttribute('data-count', arr.length);
            else tab.removeAttribute('data-count');
        }
    }
}

// ============================================================
// Rendu des panneaux avec boutons Modifier / Supprimer
// ============================================================
function renderPanel(type, data) {
    const panel = document.getElementById('panel-' + type);
    if (!panel) return;

    if (!data || data.length === 0) {
        panel.innerHTML = `<p class="empty-msg">Aucune donnée enregistrée</p>`;
        return;
    }

    // Définition colonnes et mapping par type
    const configs = {
        conges: {
            headers: ['Type de congé', 'Début', 'Fin', 'Statut'],
            row: r => `<td>${r.type_conge || '—'}</td><td>${formatDate(r.date_debut)}</td><td>${formatDate(r.date_fin)}</td><td><span class="badge-statut badge-${r.statut}">${r.statut}</span></td>`
        },
        absences: {
            headers: ['Date', 'Jours', 'Motif', 'Justifiée'],
            row: r => `<td>${formatDate(r.date_absence)}</td><td>${r.duree_jours}</td><td>${r.motif || '—'}</td><td>${r.justifiee ? '✅ Oui' : '❌ Non'}</td>`
        },
        missions: {
            headers: ['Lieu', 'Début', 'Fin', 'Objet'],
            row: r => `<td>${r.lieu || '—'}</td><td>${formatDate(r.date_debut)}</td><td>${formatDate(r.date_fin)}</td><td>${r.objet || '—'}</td>`
        },
        sanctions: {
            headers: ['Type de sanction', 'Date', 'Cause'],
            row: r => `<td><span class="badge-sanction">${r.type_sanction || '—'}</span></td><td>${formatDate(r.date_sanction)}</td><td>${r.motif || '—'}</td>`
        },
        promotions: {
            headers: ['Date promo', 'Nouveau Poste', 'Motif'],
            row: r => `<td>${formatDate(r.date_promotion)}</td><td>${r.nouveau_poste || '—'}</td><td>${r.motif || '—'}</td>`
        },
        avancements: {
            headers: ['Date Avanc.', 'Nouveau Échelon', 'Condition'],
            row: r => `<td>${formatDate(r.date_avancement)}</td><td>Échelon ${r.nouvel_echelon || '—'}</td><td>${r.condition_seniority || '—'}</td>`
        },
        departs: {
            headers: ['Date', 'Type Dép.', 'Provisoire/Définitif', 'Motif'],
            row: r => `<td>${formatDate(r.date_depart)}</td><td>${r.type_depart || '—'}</td><td>${r.prov_def || '—'}</td><td>${r.motif || '—'}</td>`
        },
        diplomes: {
            headers: ['Le Diplôme', 'Date'],
            row: r => `<td>${r.specialite || '—'} — ${r.etablissement || '—'}</td><td>${formatDate(r.date_obtention)}</td>`
        }
    };

    const cfg = configs[type];
    if (!cfg) return;

    // Singulier du type pour les actions API
    const singMap = {
        conges: 'conge', absences: 'absence', missions: 'mission',
        sanctions: 'sanction', promotions: 'promotion', avancements: 'avancement',
        departs: 'depart', diplomes: 'diplome'
    };
    const typeSing = singMap[type];

    // Notification : congés en attente de réponse du RH
    let banner = '';
    if (type === 'conges') {
        const pending = data.filter(r => r.statut === 'en_attente').length;
        if (pending > 0) {
            banner = `<div style="background:#fff3cd;color:#856404;padding:10px 14px;border-radius:8px;margin-bottom:12px;font-weight:600;">🔔 ${pending} demande(s) de congé en attente de votre réponse</div>`;
        }
    }

    let html = `<div class="suivi-table-wrap"><table class="suivi-table"><thead><tr>`;
    html += cfg.headers.map(h => `<th>${h}</th>`).join('');
    html += `<th style="width:150px;text-align:center;">Actions</th></tr></thead><tbody>`;

    html += data.map(r => `
        <tr ondblclick="confirmDeleteRecord('${typeSing}', ${r.id})" title="Double-clic pour supprimer" style="cursor:pointer;">
            ${cfg.row(r)}
            <td class="actions-cell" ondblclick="event.stopPropagation()">
                ${repondreActions(typeSing, r)}
                <button class="btn-action btn-edit-record" title="Modifier"
                    onclick="event.stopPropagation(); openEditRecord('${typeSing}', ${r.id})">✏️</button>
                <button class="btn-action btn-delete-record" title="Supprimer"
                    onclick="event.stopPropagation(); confirmDeleteRecord('${typeSing}', ${r.id})">🗑️</button>
            </td>
        </tr>
    `).join('');

    html += `</tbody></table></div>`;
    panel.innerHTML = banner + html;
}

// Boutons Accepter / Refuser pour une demande de congé en attente
function repondreActions(typeSing, r) {
    if (typeSing === 'conge' && r.statut === 'en_attente') {
        return `<button class="btn-action" style="background:#d1e7dd;color:#0a3622" title="Accepter"
                    onclick="event.stopPropagation(); repondreConge(${r.id}, 'accepte')">✅</button>
                <button class="btn-action" style="background:#f8d7da;color:#842029" title="Refuser"
                    onclick="event.stopPropagation(); repondreConge(${r.id}, 'refuse')">❌</button>`;
    }
    return '';
}

// Répondre à une demande de congé (accepter / refuser) → enregistré dans l'historique
async function repondreConge(recordId, statut) {
    const rec = (currentSuiviData.conges || []).find(r => r.id == recordId);
    if (!rec) { showToast('Demande introuvable', 'error'); return; }
    const fields = {
        type_conge: rec.type_conge,
        date_debut: rec.date_debut,
        date_fin: rec.date_fin,
        motif: rec.motif || '',
        statut: statut
    };
    try {
        const res = await fetch(
            `${API_BASE}/suivi.php?type=conge&record_id=${recordId}`,
            { method: 'PUT', headers: { 'Content-Type': 'application/json' }, credentials: 'include', body: JSON.stringify(fields) }
        );
        const data = await res.json();
        if (data.success) {
            showToast(statut === 'accepte' ? 'Congé accepté ✅' : 'Congé refusé ❌', 'success');
            await loadSuivi();
        } else {
            showToast('Erreur : ' + (data.message || 'Réponse échouée'), 'error');
        }
    } catch (err) {
        showToast('Erreur réseau : ' + err.message, 'error');
    }
}

// ============================================================
// Onglets
// ============================================================
function initTabs() {
    document.querySelectorAll('.suivi-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.suivi-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.suivi-panel').forEach(p => p.classList.remove('active'));
            tab.classList.add('active');
            const target = document.getElementById('panel-' + tab.dataset.tab);
            if (target) target.classList.add('active');
        });
    });
}

// ============================================================
// Ouvrir le modal d'édition
// ============================================================
function openEditRecord(typeSing, recordId) {
    // trouver la donnée dans le cache
    const pluralMap = {
        conge: 'conges', absence: 'absences', mission: 'missions',
        sanction: 'sanctions', promotion: 'promotions', avancement: 'avancements',
        depart: 'departs', diplome: 'diplomes'
    };
    const plural = pluralMap[typeSing];
    const arr = currentSuiviData[plural] || [];
    const record = arr.find(r => r.id == recordId);
    if (!record) { showToast('Enregistrement introuvable', 'error'); return; }

    editingRecord = { type: typeSing, id: recordId, data: record };

    // Régler le select sur le bon type
    const selType = document.getElementById('suivi-type');
    if (selType) selType.value = typeSing;
    selType.dispatchEvent(new Event('change'));

    // Remplir les champs après que switchSuiviForm() ait dessiné le formulaire
    setTimeout(() => fillEditForm(typeSing, record), 50);

    document.getElementById('modal-suivi-title').textContent = '✏️ Modifier l\'évènement';
    openModal('modal-suivi');
}

function fillEditForm(type, r) {
    const g = id => document.getElementById(id);
    const set = (id, val) => { if (g(id)) g(id).value = val || ''; };

    switch (type) {
        case 'conge':
            set('sf-debut', r.date_debut);
            set('sf-fin', r.date_fin);
            set('sf-type-conge', r.type_conge);
            set('sf-statut-conge', r.statut);
            break;
        case 'absence':
            set('sf-date-abs', r.date_absence);
            set('sf-duree', r.duree_jours);
            set('sf-motif', r.motif);
            set('sf-justifiee', r.justifiee ? '1' : '0');
            break;
        case 'mission':
            set('sf-debut', r.date_debut);
            set('sf-fin', r.date_fin);
            set('sf-lieu', r.lieu);
            set('sf-objet', r.objet);
            break;
        case 'sanction':
            set('sf-type-sanction', r.type_sanction);
            set('sf-date-sanction', r.date_sanction);
            set('sf-motif-sanction', r.motif);
            break;
        case 'promotion':
            set('sf-date-promo', r.date_promotion);
            set('sf-nouveau-poste', r.nouveau_poste);
            set('sf-motif-promo', r.motif);
            break;
        case 'avancement':
            set('sf-date-avanc', r.date_avancement);
            set('sf-nouvel-echelon', r.nouvel_echelon);
            set('sf-condition', r.condition_seniority);
            break;
        case 'depart':
            set('sf-date-depart', r.date_depart);
            set('sf-type-depart', r.type_depart);
            set('sf-prov-def', r.prov_def);
            set('sf-motif-depart', r.motif);
            break;
        case 'diplome':
            set('sf-diplome', r.specialite);
            set('sf-etablissement', r.etablissement);
            set('sf-date-diplome', r.date_obtention);
            break;
    }
}

// ============================================================
// Formulaires dynamiques par type
// ============================================================
function switchSuiviForm() {
    const type = document.getElementById('suivi-type').value;
    const body = document.getElementById('suivi-form-body');
    if (!body) return;

    const field = (label, id, inputHtml) =>
        `<div class="form-group"><label>${label}</label>${inputHtml.replace('id=', `id="${id}" `).replace('id="', `id="`)}</div>`;

    const inp = (id, type2, placeholder = '', extra = '') => {
        // For date inputs, always add min="" max="" to disable browser-imposed date constraints
        const dateAttrs = type2 === 'date' ? ' min="" max=""' : '';
        return `<input type="${type2}" id="${id}" class="form-control" placeholder="${placeholder}"${dateAttrs} ${extra}>`;
    };

    const sel = (id, options) =>
        `<select id="${id}" class="form-control">${options.map(o => `<option value="${o.v}">${o.l}</option>`).join('')}</select>`;

    const ta = (id, placeholder) =>
        `<textarea id="${id}" class="form-control" rows="2" placeholder="${placeholder}"></textarea>`;

    switch (type) {
        case 'conge':
            body.innerHTML = `
                <div class="form-row">
                    <div class="form-group"><label>Du</label>${inp('sf-debut', 'date', '', 'required')}</div>
                    <div class="form-group"><label>Au</label>${inp('sf-fin', 'date', '', 'required')}</div>
                </div>
                <div class="form-group"><label>Type Congé</label>
                    ${sel('sf-type-conge', [{v:'Annuel',l:'Annuel'},{v:'Maladie',l:'Maladie'},{v:'Maternité',l:'Maternité'},{v:'Sans solde',l:'Sans solde'},{v:'Autre',l:'Autre'}])}
                </div>
                <div class="form-group"><label>Statut</label>
                    ${sel('sf-statut-conge', [{v:'en_attente',l:'En attente'},{v:'accepte',l:'Accepté'},{v:'refuse',l:'Refusé'}])}
                </div>`;
            break;
        case 'absence':
            body.innerHTML = `
                <div class="form-row">
                    <div class="form-group"><label>Nbre de jours</label>${inp('sf-duree', 'number', '1')}</div>
                    <div class="form-group"><label>Date Abs.</label>${inp('sf-date-abs', 'date', '', 'required')}</div>
                </div>
                <div class="form-group"><label>Cause</label>${ta('sf-motif', 'Motif de l\'absence')}</div>
                <div class="form-group"><label>Justifiée ?</label>
                    ${sel('sf-justifiee', [{v:'0',l:'Non justifiée'},{v:'1',l:'Justifiée'}])}
                </div>`;
            break;
        case 'mission':
            body.innerHTML = `
                <div class="form-row">
                    <div class="form-group"><label>Nbre de jours / Date début</label>${inp('sf-debut', 'date', '', 'required')}</div>
                    <div class="form-group"><label>Date fin</label>${inp('sf-fin', 'date', '', 'required')}</div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Destination</label>${inp('sf-lieu', 'text', 'Lieu de mission')}</div>
                    <div class="form-group"><label>Raison</label>${inp('sf-objet', 'text', 'Objet de la mission')}</div>
                </div>`;
            break;
        case 'sanction':
            body.innerHTML = `
                <div class="form-group"><label>Type de Sanction</label>
                    ${sel('sf-type-sanction', [
                        {v:'Avertissement',l:'Avertissement'},{v:'Blâme',l:'Blâme'},
                        {v:'Mise à pied',l:'Mise à pied'},{v:'Licenciement',l:'Licenciement'}
                    ])}
                </div>
                <div class="form-group"><label>Date Sanction</label>${inp('sf-date-sanction', 'date', '', 'required')}</div>
                <div class="form-group"><label>Cause de la Sanction</label>${ta('sf-motif-sanction', 'Motif de la sanction')}</div>`;
            break;
        case 'promotion':
            body.innerHTML = `
                <div class="form-row">
                    <div class="form-group"><label>Date Promo</label>${inp('sf-date-promo', 'date', '', 'required')}</div>
                    <div class="form-group"><label>Nouveau Poste</label>${inp('sf-nouveau-poste', 'text', 'Nouveau poste')}</div>
                </div>
                <div class="form-group"><label>Motif</label>${ta('sf-motif-promo', 'Motif de la promotion')}</div>`;
            break;
        case 'avancement':
            body.innerHTML = `
                <div class="form-row">
                    <div class="form-group"><label>Date Avanc.</label>${inp('sf-date-avanc', 'date', '', 'required')}</div>
                    <div class="form-group"><label>Nouveau Échelon</label>${inp('sf-nouvel-echelon', 'number', 'Ex: 4')}</div>
                </div>
                <div class="form-group"><label>Condition / Séniorité</label>${inp('sf-condition', 'text', 'Ex: 3 ans de séniorité')}</div>`;
            break;
        case 'depart':
            body.innerHTML = `
                <div class="form-row">
                    <div class="form-group"><label>Date</label>${inp('sf-date-depart', 'date', '', 'required')}</div>
                    <div class="form-group"><label>Type Dép.</label>
                        ${sel('sf-type-depart', [
                            {v:'Retraite',l:'Retraite'},{v:'Démission',l:'Démission'},
                            {v:'Licenciement',l:'Licenciement'},{v:'Mutation',l:'Mutation'},{v:'Décès',l:'Décès'}
                        ])}
                    </div>
                </div>
                <div class="form-group"><label>Provisoire / Définitif</label>
                    ${sel('sf-prov-def', [{v:'Provisoire',l:'Provisoire'},{v:'Définitif',l:'Définitif'}])}
                </div>
                <div class="form-group"><label>Motif</label>${ta('sf-motif-depart', 'Motif du départ')}</div>`;
            break;
        case 'diplome':
            body.innerHTML = `
                <div class="form-group"><label>Spécialité</label>${inp('sf-diplome', 'text', 'Ex: Informatique')}</div>
                <div class="form-group"><label>Établissement</label>${inp('sf-etablissement', 'text', 'Ex: USTHB, Alger')}</div>
                <div class="form-group"><label>Date d\'obtention</label>${inp('sf-date-diplome', 'date', '', 'required')}</div>`;
            break;
        default:
            body.innerHTML = '';
    }
}

// ============================================================
// Sauvegarder (Ajouter ou Modifier)
// ============================================================
async function handleSaveSuivi(e) {
    e.preventDefault();
    const type = document.getElementById('suivi-type').value;
    const g = id => document.getElementById(id)?.value || '';

    let fields = buildFields(type, g);

    if (editingRecord) {
        // MODE MODIFICATION
        try {
            const res = await fetch(
                `${API_BASE}/suivi.php?type=${editingRecord.type}&record_id=${editingRecord.id}`,
                { method: 'PUT', headers: { 'Content-Type': 'application/json' }, credentials: 'include', body: JSON.stringify(fields) }
            );
            const data = await res.json();
            if (data.success) {
                showToast('Modifié avec succès !', 'success');
                closeModal('modal-suivi');
                editingRecord = null;
                await loadSuivi();
            } else {
                showToast('Erreur : ' + (data.message || 'Modification échouée'), 'error');
                console.error('PUT error:', data);
            }
        } catch (err) {
            showToast('Erreur réseau : ' + err.message, 'error');
            console.error('PUT exception:', err);
        }
    } else {
        // MODE AJOUT
        try {
            const res = await fetch(
                `${API_BASE}/suivi.php`,
                { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include', body: JSON.stringify({ id_employe: empId, type: type, ...fields }) }
            );
            const data = await res.json();
            if (data.success) {
                showToast('Enregistré avec succès !', 'success');
                closeModal('modal-suivi');
                await loadSuivi();
            } else {
                showToast('Erreur : ' + (data.message || 'Ajout échoué'), 'error');
                console.error('POST error:', data);
            }
        } catch (err) {
            showToast('Erreur réseau : ' + err.message, 'error');
            console.error('POST exception:', err);
        }
    }
}

function buildFields(type, g) {
    switch (type) {
        case 'conge':
            return { date_debut: g('sf-debut'), date_fin: g('sf-fin'), type_conge: g('sf-type-conge'), statut: g('sf-statut-conge') };
        case 'absence':
            return { date_absence: g('sf-date-abs'), duree_jours: g('sf-duree'), motif: g('sf-motif'), justifiee: g('sf-justifiee') };
        case 'mission':
            return { date_debut: g('sf-debut'), date_fin: g('sf-fin'), lieu: g('sf-lieu'), objet: g('sf-objet') };
        case 'sanction':
            return { type_sanction: g('sf-type-sanction'), date_sanction: g('sf-date-sanction'), motif: g('sf-motif-sanction') };
        case 'promotion':
            return { date_promotion: g('sf-date-promo'), nouveau_poste: g('sf-nouveau-poste'), motif: g('sf-motif-promo') };
        case 'avancement':
            return { date_avancement: g('sf-date-avanc'), nouvel_echelon: g('sf-nouvel-echelon'), condition_seniority: g('sf-condition') };
        case 'depart':
            return { date_depart: g('sf-date-depart'), type_depart: g('sf-type-depart'), prov_def: g('sf-prov-def'), motif: g('sf-motif-depart') };
        case 'diplome':
            return { specialite: g('sf-diplome'), etablissement: g('sf-etablissement'), date_obtention: g('sf-date-diplome') };
        default: return {};
    }
}

// ============================================================
// Supprimer un enregistrement
// ============================================================
function confirmDeleteRecord(typeSing, recordId) {
    if (!confirm('Confirmer la suppression de cet enregistrement ?')) return;
    deleteRecord(typeSing, recordId);
}

async function deleteRecord(typeSing, recordId) {
    try {
        const res = await fetch(
            `${API_BASE}/suivi.php?type=${typeSing}&record_id=${recordId}`,
            { method: 'DELETE', headers: { 'Content-Type': 'application/json' }, credentials: 'include' }
        );
        const data = await res.json();
        if (data.success) {
            showToast('Supprimé avec succès !', 'success');
            await loadSuivi();
        } else {
            showToast('Erreur : ' + (data.message || 'Suppression échouée'), 'error');
            console.error('DELETE error:', data);
        }
    } catch (err) {
        showToast('Erreur réseau : ' + err.message, 'error');
        console.error('DELETE exception:', err);
    }
}

// ============================================================
// Utilitaires
// ============================================================
function resetSuiviModal() {
    const sel = document.getElementById('suivi-type');
    if (sel) sel.value = 'conge';
}
