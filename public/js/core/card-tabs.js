export function initCardTabs() {
    function select(tab) {
        const root = tab.closest('[data-card-tabs]');
        root.querySelectorAll('[role="tab"]').forEach((item) => {
            const active = item === tab;
            item.setAttribute('aria-selected', String(active));
            item.tabIndex = active ? 0 : -1;
            item.classList.toggle('is-active', active);
            const panel = document.getElementById(item.getAttribute('aria-controls'));
            if (panel) panel.hidden = !active;
        });
    }

    document.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-card-tabs] [role="tab"]');
        if (tab) select(tab);
    });
    document.addEventListener('keydown', (event) => {
        const tab = event.target.closest('[data-card-tabs] [role="tab"]');
        if (!tab || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const tabs = [...tab.closest('[role="tablist"]').querySelectorAll('[role="tab"]')];
        const index = tabs.indexOf(tab);
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1
            : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
        select(tabs[next]);
        tabs[next].focus();
    });
}
