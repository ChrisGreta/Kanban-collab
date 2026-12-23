/**
 * Tableau de bord : statistiques, graphiques Chart.js et activité récente.
 *
 * Chart.js est chargé depuis le CDN (le mode hors-ligne retombe proprement
 * sur un message d'information : les compteurs restent lisibles).
 */

import { api } from './core/api.js';
import { toast } from './core/toast.js';
import { escapeHtml, relativeTime } from './core/format.js';

const CHART_CDN = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';

const PALETTE = ['#2563eb', '#7c3aed', '#0891b2', '#16a34a', '#ea580c', '#db2777', '#ca8a04', '#0d9488'];

export default function initDashboard(config) {
    const statsBox = document.querySelector('[data-dashboard-stats]');
    if (!statsBox) return;

    loadStats();
    loadActivity(config);
    ensureChartJs()
        .then(() => loadCharts())
        .catch(() => {
            document.querySelectorAll('.chartbox').forEach((box) => {
                box.innerHTML = '<p class="placeholder-note">Graphiques indisponibles hors connexion — les compteurs ci-dessus restent à jour.</p>';
            });
        });
}

async function loadStats() {
    try {
        const stats = await api.get('/dashboard/stats');
        Object.entries(stats).forEach(([key, value]) => {
            const node = document.querySelector(`[data-stat="${key}"]`);
            if (node) node.textContent = String(value);
        });
        const archived = document.querySelector('[data-stat="boardsArchived"]');
        if (archived) archived.textContent = `${stats.boardsArchived} archivé(s)`;
    } catch (error) {
        toast.error(`Statistiques indisponibles : ${error.message}`);
    }
}

async function loadActivity(config) {
    const list = document.querySelector('[data-dashboard-activity]');
    if (!list) return;
    try {
        const activities = await api.get('/notifications');
        if (!Array.isArray(activities) || activities.length === 0) {
            list.innerHTML = '<li class="activityfeed__empty">Aucune activité enregistrée.</li>';
            return;
        }
        list.innerHTML = activities.slice(0, 20).map((entry) => `
            <li>
                <strong>${escapeHtml(entry.user_name || 'Système')}</strong>
                ${escapeHtml(entry.description || entry.action || '')}
                <time>${escapeHtml(relativeTime(entry.created_at))}</time>
            </li>`).join('');
    } catch {
        list.innerHTML = '<li class="activityfeed__empty">Journal d’activité indisponible.</li>';
    }
}

function ensureChartJs() {
    if (window.Chart) return Promise.resolve(window.Chart);
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = CHART_CDN;
        script.async = true;
        script.onload = () => resolve(window.Chart);
        script.onerror = () => reject(new Error('CDN indisponible'));
        document.head.appendChild(script);
    });
}

async function loadCharts() {
    const theme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const grid = theme === 'dark' ? 'rgba(148,163,184,0.18)' : 'rgba(100,116,139,0.18)';
    const text = theme === 'dark' ? '#b3c0d6' : '#475569';

    const [byColumn, byMember] = await Promise.all([
        api.get('/dashboard/stats?scope=columns'),
        api.get('/dashboard/stats?scope=members'),
    ]);

    const common = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'bottom',
                labels: { color: text, boxWidth: 12, font: { size: 11 } },
            },
            tooltip: { padding: 10, cornerRadius: 6 },
        },
        scales: {
            x: { ticks: { color: text, font: { size: 11 } }, grid: { color: grid } },
            y: { beginAtZero: true, ticks: { color: text, precision: 0 }, grid: { color: grid } },
        },
    };

    const columnsCanvas = document.getElementById('chart-columns');
    if (columnsCanvas && byColumn?.labels) {
        new window.Chart(columnsCanvas, {
            type: 'bar',
            data: {
                labels: byColumn.labels,
                datasets: [{
                    label: 'Cartes',
                    data: byColumn.values,
                    backgroundColor: byColumn.labels.map((_, i) => PALETTE[i % PALETTE.length]),
                    borderRadius: 5,
                    maxBarThickness: 46,
                }],
            },
            options: { ...common, plugins: { ...common.plugins, legend: { display: false } } },
        });
    }

    const membersCanvas = document.getElementById('chart-members');
    if (membersCanvas && byMember?.labels) {
        new window.Chart(membersCanvas, {
            type: 'doughnut',
            data: {
                labels: byMember.labels,
                datasets: [{
                    data: byMember.values,
                    backgroundColor: byMember.labels.map((_, i) => PALETTE[i % PALETTE.length]),
                    borderWidth: 2,
                    borderColor: theme === 'dark' ? '#131c2e' : '#ffffff',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: common.plugins,
            },
        });
    }

    // Redessine les graphiques au changement de thème
    document.addEventListener('kanban:theme', () => window.location.reload(), { once: true });
}

// Enregistrement auprès du noyau (app.js exécute ensuite ce module).
if (typeof window !== 'undefined' && window.Kanban?.App) {
    window.Kanban.App.register('dashboard', initDashboard);
}
