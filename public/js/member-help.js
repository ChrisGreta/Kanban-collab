const help = document.querySelector('[data-member-help]');

if (help) {
    const now = new Date();
    const today = `${now.getFullYear()}-${now.getMonth() + 1}-${now.getDate()}`;
    const key = `kanban-member-help:${help.dataset.memberHelp}`;

    try {
        help.open = localStorage.getItem(key) !== today;
        if (help.open) localStorage.setItem(key, today);
    } catch (error) {
        console.warn('Impossible de mémoriser l’affichage quotidien de l’aide.', error);
    }
}
