/** Navigation latérale sur ordinateur et mobile. */

export function initSidebar() {
    const sidebar = document.querySelector('#sidebar');
    const trigger = document.querySelector('[data-action="toggle-sidebar"]');
    if (!sidebar || !trigger) return;

    const isMobile = () => window.innerWidth <= 900;
    const updateTrigger = () => {
        const open = isMobile()
            ? sidebar.classList.contains('is-open')
            : !document.body.classList.contains('sidebar-collapsed');
        trigger.setAttribute('aria-expanded', String(open));
        trigger.setAttribute('aria-label', open ? 'Réduire la navigation' : 'Afficher la navigation');
    };
    const setMobileOpen = (open) => {
        sidebar.classList.toggle('is-open', open);
        document.body.classList.toggle('sidebar-open', open);
        updateTrigger();
    };

    document.body.classList.toggle('sidebar-collapsed', localStorage.getItem('kanban-sidebar-collapsed') === 'true');
    updateTrigger();
    trigger.addEventListener('click', () => {
        if (isMobile()) {
            setMobileOpen(!sidebar.classList.contains('is-open'));
        } else {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('kanban-sidebar-collapsed', String(collapsed));
            updateTrigger();
        }
    });

    document.addEventListener('click', (event) => {
        if (!document.body.classList.contains('sidebar-open')) return;
        if (sidebar.contains(event.target) || trigger.contains(event.target)) return;
        setMobileOpen(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isMobile()) setMobileOpen(false);
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) setMobileOpen(false);
        else updateTrigger();
    });
}
