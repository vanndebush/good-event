const menuToggle = document.querySelector('[data-menu-toggle]');

if (menuToggle) {
    const menu = document.getElementById(menuToggle.getAttribute('aria-controls'));

    function setMenuOpen(open) {
        menuToggle.setAttribute('aria-expanded', String(open));
        menu.classList.toggle('hidden', !open);
        menu.classList.toggle('flex', open);
    }

    menuToggle.addEventListener('click', () => {
        setMenuOpen(menuToggle.getAttribute('aria-expanded') === 'false');
    });

    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });
}
