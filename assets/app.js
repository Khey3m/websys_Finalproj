document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('#sidebar');
    if (toggle && sidebar) {
        toggle.removeAttribute('onclick');
        toggle.setAttribute('aria-controls', 'sidebar');
        toggle.setAttribute('aria-expanded', 'false');
        const close = () => { sidebar.classList.remove('show'); toggle.setAttribute('aria-expanded', 'false'); };
        toggle.addEventListener('click', () => { const open = !sidebar.classList.contains('show'); sidebar.classList.toggle('show', open); toggle.setAttribute('aria-expanded', String(open)); });
        const closeButton = document.createElement('button');
        closeButton.type = 'button'; closeButton.className = 'sidebar-close'; closeButton.textContent = 'Close menu';
        closeButton.addEventListener('click', () => { close(); toggle.focus(); }); sidebar.prepend(closeButton);
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && sidebar.classList.contains('show')) { close(); toggle.focus(); } });
        document.addEventListener('click', event => { if (!sidebar.contains(event.target) && !toggle.contains(event.target)) close(); });
    }
});
