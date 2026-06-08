// ============================================================
// employes.js - Employee list, search, CRUD + filtre poste
// ============================================================

let allServices = [], allBureaux = [], allPostes = [], allPostesSup = [];

document.addEventListener('DOMContentLoaded', async () => {
    await checkAuth();
    await loadReferentials();
    loadEmployes();

    const params = new URLSearchParams(window.location.search);
    if (params.get('action') === 'add') openAddModal();
    if (params.get('edit')) openEditModal(params.get('edit'));

    document.getElementById('btn-add-employe').addEventListener('click', openAddModal);

    const btnPrint = document.getElementById('btn-print-employes');
    if (btnPrint) btnPrint.addEventListener('click', () => window.print());

    document.getElementById('search-nom').addEventListener('input', debounce(searchEmployes, 300));
    document.getElementById('search-prenom').addEventListener('input', debounce(searchEmployes, 300));
    document.getElementById('btn-search').addEventListener('click', searchEmployes);

    const filterPoste = document.getElementById('filter-poste');
    if (filterPoste) filterPoste.addEventListener('change', searchEmployes);

    const filterStatut = document.getElementById('filter-statut');
    if (filterStatut) filterStatut.addEventListener('change', searchEmployes);

    document.getElementById('form-add-employe').addEventListener('submit', handleAddEmploye);

    document.getElementById('add-photo').addEventListener('change', function (e) {
        const file = e.target.files[0];
        const fileNameElem = document.getElementById('photo-filename');
        if (file) {
            if (fileNameElem) fileNameElem.textContent = file.name;
            const reader = new FileReader();
            reader.onload = function (evt) {
                const img = document.getElementById('preview-photo');
                img.src = evt.target.result;
                document.getElementById('add-photo').dataset.base64 = evt.target.result;
            };
            reader.readAsDataURL(file);
        } else {
            if (fileNameElem) fileNameElem.textContent = "Photo";
            document.getElementById('preview-photo').src = "assets/default-avatar.png";
            document.getElementById('add-photo').dataset.base64 = "";
        }
    });
});

async function loadReferentials() {
    const [svcRes, buxRes, pstRes, pstpRes] = await Promise.all([
        apiCall('services.php'),
        apiCall('bureaux.php'),
        apiCall('postes.php'),
        apiCall('postes_superieurs.php')
    ]);
    allServices = svcRes.data || [];
    allBureaux = buxRes.data || [];
    allPostes = pstRes.data || [];
    allPostesSup = pstpRes.data || [];
    populateSelects();
    populateFilterPoste();
}

function populateSelects() {
    const selects = ['add-service', 'add-bureau', 'add-poste', 'add-poste-sup'];
    const [svc, bux, pst, psp] = selects.map(id => document.getElementById(id));
    allServices.forEach(s => svc.innerHTML += `<option value="${s.id}">${s.libelle}</option>`);
    allBureaux.forEach(b => bux.innerHTML += `<option value="${b.id}">${b.numero} - ${b.libelle}</option>`);
    allPostes.forEach(p => pst.innerHTML += `<option value="${p.id}">${p.libelle}</option>`);
    allPostesSup.forEach(p => psp.innerHTML += `<option value="${p.id}">${p.libelle}</option>`);
}

function populateFilterPoste() {
    const sel = document.getElementById('filter-poste');
    if (!sel) return;
    allPostes.forEach(p => sel.innerHTML += `<option value="${p.id}">${p.libelle}</option>`);
}

async function loadEmployes(search = '', idPoste = '', statut = '') {
    const tbody = document.getElementById('employe-tbody');
    tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--text-muted)">⏳ Chargement...</td></tr>`;

    try {
        let paramParts = [];
        if (search) paramParts.push(`search=${encodeURIComponent(search)}`);
        if (idPoste) paramParts.push(`id_poste=${encodeURIComponent(idPoste)}`);
        if (statut) paramParts.push(`statut=${encodeURIComponent(statut)}`);
        const params = paramParts.join('&');

        const res = await apiCall('employes.php', 'GET', null, params);

        if (!res || !res.success) {
            showToast(res?.message || 'Erreur de chargement des employés', 'error');
            tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--danger)">❌ Erreur lors de la récupération des données</td></tr>`;
            return;
        }

        const employes = res.data || [];
        document.getElementById('employe-count').textContent = `${employes.length} employé(s)`;

        if (employes.length === 0) {
            tbody.innerHTML = `<tr><td colspan="9"><div class="empty-state"><div class="empty-icon">👤</div><h3>Aucun employé trouvé</h3><p>Cliquez sur + pour en ajouter un</p></div></td></tr>`;
            return;
        }

        const defaultAvatar = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='40' height='40'%3E%3Ccircle cx='12' cy='12' r='11' fill='%23e2e8f0'/%3E%3Cpath d='M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-6 9c0-3.3 2.7-6 6-6s6 2.7 6 6' fill='%2394a3b8'/%3E%3C/svg%3E";

        tbody.innerHTML = employes.map(e => `
            <tr>
                <td><span class="matricule-badge">${e.matricule}</span></td>
                <td><img src="${(e.photo || defaultAvatar).replace(/"/g, '&quot;').replace(/'/g, '&#39;')}" style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:1px solid #e2e8f0;"></td>
                <td><strong>${e.nom}</strong> ${e.prenom}</td>
                <td>${e.email ? `<a href="mailto:${e.email}" style="color:var(--primary)">${e.email}</a>` : '—'}</td>
                <td>${e.telephone || '—'}</td>
                <td>${e.service || '—'}</td>
                <td>${e.poste ? `<span style="background:#eff6ff;color:#2563eb;border-radius:5px;padding:2px 8px;font-size:12px;font-weight:600;">💼 ${e.poste}</span>` : '—'}</td>
                <td>${e.echelon || 1}</td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        <a href="employe_detail.html?id=${e.id}" class="btn-icon btn-view" title="Voir fiche">👁️</a>
                        <button class="btn-icon btn-edit" title="Modifier" onclick="openEditModal(${e.id})">✏️</button>
                        <button class="btn-icon btn-delete" title="Supprimer" onclick="deleteEmploye(${e.id}, '${e.nom} ${e.prenom}')">🗑️</button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        console.error(err);
        showToast('Erreur critique de chargement', 'error');
        tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--danger)">❌ Une erreur inattendue est survenue</td></tr>`;
    }
}

function searchEmployes() {
    const nom = document.getElementById('search-nom').value.trim();
    const prenom = document.getElementById('search-prenom').value.trim();
    const search = (nom + ' ' + prenom).trim();
    const idPoste = document.getElementById('filter-poste')?.value || '';
    const statut = document.getElementById('filter-statut')?.value || '';
    loadEmployes(search, idPoste, statut);
}

function debounce(fn, delay) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
}

function openAddModal() {
    document.getElementById('form-add-employe').reset();
    document.getElementById('modal-add-title').textContent = '➕ Ajouter un employé';
    document.getElementById('form-add-employe').dataset.mode = 'add';
    document.getElementById('form-add-employe').dataset.id = '';
    const preview = document.getElementById('preview-photo');
    if (preview) preview.src = 'assets/default-avatar.png';
    const fileNameElem = document.getElementById('photo-filename');
    if (fileNameElem) fileNameElem.textContent = "Photo";
    const fileInput = document.getElementById('add-photo');
    if (fileInput) { fileInput.value = ''; fileInput.dataset.base64 = ''; }
    openModal('modal-add-employe');
}

async function openEditModal(id) {
    const res = await apiCall('employes.php', 'GET', null, `id=${id}`);
    if (!res.success) { showToast('Erreur chargement employé', 'error'); return; }
    const e = res.data;

    document.getElementById('modal-add-title').textContent = "✏️ Modifier l'employé";
    document.getElementById('form-add-employe').dataset.mode = 'edit';
    document.getElementById('form-add-employe').dataset.id = id;

    const set = (fieldId, val) => { const el = document.getElementById(fieldId); if (el) el.value = val || ''; };
    set('add-nom', e.nom); set('add-prenom', e.prenom);
    set('add-email', e.email); set('add-telephone', e.telephone);
    set('add-naissance', e.date_naissance); set('add-sexe', e.sexe);
    set('add-echelon', e.echelon); set('add-adresse', e.adresse);
    set('add-entree', e.date_entree); set('add-sortie', e.date_sortie);
    set('add-type', e.type_employeur); set('add-salaire', e.salaire);
    set('add-statut', e.statut); set('add-service', e.id_service);
    set('add-bureau', e.id_bureau); set('add-poste', e.id_poste);
    set('add-poste-sup', e.id_poste_superieur);

    const preview = document.getElementById('preview-photo');
    const fileInput = document.getElementById('add-photo');
    const fileNameElem = document.getElementById('photo-filename');
    if (e.photo && preview) {
        preview.src = e.photo;
        if (fileInput) fileInput.dataset.base64 = e.photo;
        if (fileNameElem) fileNameElem.textContent = "Photo Actuelle";
    } else {
        if (preview) preview.src = 'assets/default-avatar.png';
        if (fileInput) fileInput.dataset.base64 = '';
        if (fileNameElem) fileNameElem.textContent = "Aucune Photo";
    }

    openModal('modal-add-employe');
}

async function handleAddEmploye(e) {
    e.preventDefault();
    const form = e.target;
    const mode = form.dataset.mode;
    const id = form.dataset.id;

    const fileInput = document.getElementById('add-photo');
    const photoData = fileInput ? fileInput.dataset.base64 : null;

    const data = {
        nom: document.getElementById('add-nom').value,
        prenom: document.getElementById('add-prenom').value,
        email: document.getElementById('add-email').value,
        telephone: document.getElementById('add-telephone').value,
        date_naissance: document.getElementById('add-naissance').value,
        sexe: document.getElementById('add-sexe').value,
        echelon: document.getElementById('add-echelon').value,
        adresse: document.getElementById('add-adresse').value,
        date_entree: document.getElementById('add-entree').value,
        date_sortie: document.getElementById('add-sortie').value,
        type_employeur: document.getElementById('add-type').value,
        salaire: document.getElementById('add-salaire').value,
        statut: document.getElementById('add-statut').value,
        id_service: document.getElementById('add-service').value || null,
        id_bureau: document.getElementById('add-bureau').value || null,
        id_poste: document.getElementById('add-poste').value || null,
        id_poste_superieur: document.getElementById('add-poste-sup').value || null,
        photo: photoData || null
    };

    const res = mode === 'edit'
        ? await apiCall(`employes.php`, 'PUT', data, `id=${id}`)
        : await apiCall('employes.php', 'POST', data);

    if (res.success) {
        showToast(res.message, 'success');
        closeModal('modal-add-employe');
        loadEmployes();
    } else {
        showToast(res.message || 'Erreur', 'error');
    }
}

async function deleteEmploye(id, name) {
    if (!confirmAction(`Supprimer l'employé "${name}" ? Cette action est irréversible.`)) return;
    const res = await apiCall('employes.php', 'DELETE', null, `id=${id}`);
    if (res.success) { showToast('Employé supprimé.', 'success'); loadEmployes(); }
    else showToast(res.message, 'error');
}
