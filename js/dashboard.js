// ============================================================
// dashboard.js - Statistiques & Charts (Chart.js)
// ============================================================

document.addEventListener('DOMContentLoaded', async () => {
    await checkAuth();
    loadDashboard();                                   // 1er chargement (avec animation)
    setInterval(() => loadDashboard(false), 15000);    // mise à jour auto toutes les 15 s
});

async function loadDashboard(animate = true) {
    try {
        const res = await apiCall('dashboard.php');
        if (!res.success) { showToast('Erreur chargement statistiques', 'error'); return; }
        const d = res.data;

        // Stat cards
        document.getElementById('stat-total').textContent     = d.total_employes;
        document.getElementById('stat-conges').textContent    = d.conges_mois;
        document.getElementById('stat-sanctions').textContent = d.total_sanctions;
        document.getElementById('stat-missions').textContent  = d.missions_actives;
        document.getElementById('stat-attente').textContent   = d.conges_en_attente;
        document.getElementById('stat-depart').textContent    = d.departs_actifs ?? (d.par_statut.find(s=>s.statut==='depart')?.total || 0);

        // Statuts
        const statutData = convertToChartData(d.par_statut, 'statut');
        const statutLabels = statutData.labels.map(l => {
            const map = { present: '🟢 En présent', absent: '🔴 Absent', conge: '🟡 En congé', mission: '🔵 En mission', depart: '⚫ Départ' };
            return map[l] || l;
        });
        renderPieChart('chart-statut', 'Statut des employés', statutLabels, statutData.values, [
            '#10b981', '#ef4444', '#f59e0b', '#2563eb', '#6b7280'
        ], animate);

        // Par service
        const serviceData = convertToChartData(d.par_service, 'service');
        renderPieChart('chart-service', 'Employés par service', serviceData.labels, serviceData.values, [
            '#2563eb', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#84cc16'
        ], animate);

        // Par sexe
        const sexeData = convertToChartData(d.par_sexe, 'sexe');
        renderPieChart('chart-sexe', 'Répartition Hommes/Femmes',
            sexeData.labels.map(l => l === 'M' ? '👨 Hommes' : '👩 Femmes'),
            sexeData.values, ['#2563eb', '#ec4899'], animate
        );

        // ============================================================
    } catch (err) {
        showToast('Impossible de charger le tableau de bord', 'error');
        console.error(err);
    }
}

function formatMois(m) {
    if (!m) return m;
    const [y, mo] = m.split('-');
    const noms = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
    return noms[parseInt(mo) - 1] + ' ' + y;
}

function convertToChartData(arr, labelKey) {
    return {
        labels: arr.map(r => r[labelKey] || 'N/A'),
        values: arr.map(r => parseInt(r.total) || 0)
    };
}

function renderPieChart(canvasId, title, labels, data, colors, animate = true) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    if (ctx._chart) ctx._chart.destroy();
    ctx._chart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data,
                backgroundColor: colors,
                borderWidth: 3,
                borderColor: '#fff',
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { font: { family: 'Inter', size: 12 }, padding: 12, usePointStyle: true }
                },
                tooltip: {
                    callbacks: {
                        label: ctx => ` ${ctx.label}: ${ctx.raw} (${Math.round(ctx.parsed / ctx.dataset.data.reduce((a, b) => a + b, 0) * 100)}%)`
                    }
                }
            },
            animation: animate ? { animateRotate: true, duration: 800 } : false
        }
    });
}

function renderBarChart(canvasId, label, labels, data, color) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    if (ctx._chart) ctx._chart.destroy();
    ctx._chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label,
                data,
                backgroundColor: color + 'cc',
                borderColor: color,
                borderWidth: 1,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { family: 'Inter' } },
                    grid: { color: '#f1f5f9' }
                },
                x: {
                    ticks: { font: { family: 'Inter', size: 10 }, maxRotation: 45 },
                    grid: { display: false }
                }
            }
        }
    });
}

function renderLineChart(canvasId, labels, datasets) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    if (ctx._chart) ctx._chart.destroy();
    ctx._chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: datasets.map(ds => ({
                label: ds.label,
                data: ds.data,
                borderColor: ds.color,
                backgroundColor: ds.color + '22',
                borderWidth: 2.5,
                pointRadius: 4,
                pointBackgroundColor: ds.color,
                fill: true,
                tension: 0.35
            }))
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'top',
                    labels: { font: { family: 'Inter', size: 12 }, usePointStyle: true, padding: 16 }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { family: 'Inter' } },
                    grid: { color: '#f1f5f9' }
                },
                x: {
                    ticks: { font: { family: 'Inter', size: 10 }, maxRotation: 45 },
                    grid: { display: false }
                }
            }
        }
    });
}
