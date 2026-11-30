const sedangDikirim = new Map();

document.addEventListener('submit', (event) => {
    const formulir = event.target;
    if (!(formulir instanceof HTMLFormElement) || formulir.method !== 'post' || event.defaultPrevented) {
        return;
    }
    if (sedangDikirim.has(formulir)) {
        event.preventDefault();
        return;
    }

    const tombol = event.submitter;
    if (!(tombol instanceof HTMLButtonElement)) {
        return;
    }

    sedangDikirim.set(formulir, { tombol, isi: Array.from(tombol.childNodes) });
    tombol.setAttribute('aria-disabled', 'true');
    tombol.setAttribute('aria-busy', 'true');
    tombol.textContent = 'Memproses…';
});

window.addEventListener('pageshow', () => {
    for (const { tombol, isi } of sedangDikirim.values()) {
        tombol.removeAttribute('aria-disabled');
        tombol.removeAttribute('aria-busy');
        tombol.replaceChildren(...isi);
    }
    sedangDikirim.clear();
});
