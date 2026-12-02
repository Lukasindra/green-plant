const menu = Array.from(document.querySelectorAll('details[data-lonceng], #menu-akun-desktop'));
const navigasiMobile = document.getElementById('navigasi-mobile');

document.addEventListener('click', (event) => {
    menu.forEach((panel) => {
        if (panel.open && !panel.contains(event.target)) {
            panel.open = false;
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    menu.forEach((panel) => {
        if (!panel.open) return;

        if (panel.contains(document.activeElement)) panel.querySelector('summary').focus();
        panel.open = false;
    });
});

navigasiMobile?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && navigasiMobile.open) {
        navigasiMobile.open = false;
        navigasiMobile.querySelector('summary').focus();
    }
});
