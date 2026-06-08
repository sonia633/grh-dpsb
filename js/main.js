// ============================================================
// main.js - Shared utilities, Auth check, Toast notifications
// ============================================================

const API_BASE = window.location.pathname.replace(/\/[^/]*$/, '') + '/api';

// ---- Auth ----
async function checkAuth() {
    try {
        const res = await fetch(`${API_BASE}/auth.php?action=check`, { credentials: 'include' });
        const data = await res.json();
        if (!data.logged_in) {
            window.location.href = '/grh_project/index.html';
        } else {
            const usernameEl = document.getElementById('sidebar-username');
            if (usernameEl) usernameEl.textContent = data.username.toUpperCase();
        }
    } catch (e) {
        window.location.href = '/grh_project/index.html';
    }
}

async function logout() {
    await fetch(`${API_BASE}/auth.php?action=logout`, { method: 'POST', credentials: 'include' });
    window.location.href = '/grh_project/index.html';
}

// ---- API Helper ----
async function apiCall(endpoint, method = 'GET', body = null, params = '') {
    const url = `${API_BASE}/${endpoint}${params ? '?' + params : ''}`;
    const opts = {
        method,
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include'
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(url, opts);
    const data = await res.json();
    return data;
}

// ---- Toast ----
function showToast(msg, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span>${icons[type] || '✅'}</span><span>${msg}</span>`;
    container.appendChild(toast);
    requestAnimationFrame(() => { requestAnimationFrame(() => toast.classList.add('show')); });
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, 3500);
}

// ---- Modal ----
function openModal(modalId) {
    document.getElementById(modalId)?.classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId)?.classList.remove('active');
}

// Close modal on overlay click
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
    }
});

// ---- Sidebar Active Link ----
function setActiveNav() {
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.nav-item').forEach(item => {
        const href = item.getAttribute('href') || '';
        if (href.includes(currentPage)) item.classList.add('active');
        else item.classList.remove('active');
    });
}

// ---- Format date ----
function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('fr-DZ', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

// ---- Statut badge ----
function statutBadge(statut, date) {
    const labels = {
        present: '🟢 En présent', absent: '🔴 Absent',
        conge: '🟡 En congé', mission: '🔵 En mission', depart: '⚫ Départ'
    };
    const dateStr = date ? `<br><small style="font-size:11px;color:var(--text-muted)">${formatDate(date)}</small>` : '';
    return `<span class="badge badge-${statut}">${labels[statut] || statut}</span>${dateStr}`;
}

// ---- Confirm dialog ----
function confirmAction(msg) {
    return confirm(msg);
}

// Init
document.addEventListener('DOMContentLoaded', () => {
    setActiveNav();
    const logoutBtn = document.getElementById('btn-logout');
    if (logoutBtn) logoutBtn.addEventListener('click', logout);
});
