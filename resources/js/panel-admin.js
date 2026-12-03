const panel = document.getElementById('sb');

if (panel) pasangPanelAdmin(panel);

function pasangPanelAdmin(panel) {
    const html = document.documentElement;
    const desktop = window.matchMedia('(min-width: 1024px)');
    const buka = document.getElementById('sb-toggle');
    const tutup = document.getElementById('sb-close');
    const konten = document.getElementById('sb-main');
    const lewati = document.getElementById('sb-skip-link');
    const latar = document.getElementById('sb-backdrop');
    const kunci = 'gp-admin-sidebar';
    let mobileTerbuka = false;
    let desktopTertutup = false;

    function bacaDesktop() {
        try {
            return localStorage.getItem(kunci) === 'closed';
        } catch {
            return false;
        }
    }

    function tampilkanPanel(terbuka) {
        panel.classList.toggle('hidden', !terbuka);
        panel.classList.toggle('flex', terbuka);
    }

    function aturMobile(terbuka) {
        mobileTerbuka = terbuka;
        html.classList.toggle('overflow-hidden', terbuka);
        latar.hidden = !terbuka;
        konten.inert = terbuka;
        lewati.inert = terbuka;
        tampilkanPanel(terbuka);
        if (terbuka) {
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-modal', 'true');
            tutup.focus();
        } else {
            panel.removeAttribute('role');
            panel.removeAttribute('aria-modal');
        }
        buka.setAttribute('aria-expanded', String(terbuka));
    }

    function tutupMobile() {
        if (!mobileTerbuka) return;

        aturMobile(false);
        buka.focus();
    }

    function aturDesktop(tertutup) {
        desktopTertutup = tertutup;
        tampilkanPanel(!tertutup);
        konten.classList.toggle('lg:pl-60', !tertutup);
        buka.setAttribute('aria-expanded', String(!tertutup));
    }

    function ubahDesktop() {
        const tertutup = !desktopTertutup;
        aturDesktop(tertutup);
        if (tertutup) buka.focus();
        try {
            localStorage.setItem(kunci, tertutup ? 'closed' : 'open');
        } catch {
            // Sidebar tetap dapat dibuka atau ditutup pada halaman aktif.
        }
    }

    function sinkronkanUkuran() {
        const fokusDiPanel = panel.contains(document.activeElement);
        if (mobileTerbuka || !desktop.matches) aturMobile(false);
        const tertutup = desktop.matches && bacaDesktop();
        if (desktop.matches) aturDesktop(tertutup);
        if (fokusDiPanel && (!desktop.matches || tertutup)) buka.focus();
    }

    buka.addEventListener('click', () => {
        if (desktop.matches) ubahDesktop();
        else if (mobileTerbuka) tutupMobile();
        else aturMobile(true);
    });

    tutup.addEventListener('click', () => {
        if (desktop.matches) ubahDesktop();
        else tutupMobile();
    });

    latar.addEventListener('click', tutupMobile);
    desktop.addEventListener('change', sinkronkanUkuran);
    document.addEventListener('keydown', (event) => {
        if (!mobileTerbuka) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            tutupMobile();
        } else if (event.key === 'Tab') {
            const fokus = Array.from(panel.querySelectorAll('a[href], button, input, select, textarea, [tabindex]'))
                .filter((item) => item.tabIndex >= 0 && !item.matches(':disabled') && item.getClientRects().length > 0);
            const awal = fokus[0];
            const akhir = fokus.at(-1);
            const asal = document.activeElement;
            if (!awal || !panel.contains(asal) || (event.shiftKey && asal === awal) || (!event.shiftKey && asal === akhir)) {
                event.preventDefault();
                (event.shiftKey ? akhir : awal)?.focus();
            }
        }
    });
    panel.classList.remove('lg:flex');
    sinkronkanUkuran();
}
