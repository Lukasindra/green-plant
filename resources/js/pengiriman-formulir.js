const sedangDikirim = new Map();

document.addEventListener('submit', (event) => {
    const formulir = event.target;
    if (!(formulir instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }
    const tombol = event.submitter;
    const metode = tombol?.getAttribute('formmethod') ?? formulir.method;
    if (metode.toLowerCase() !== 'post') {
        return;
    }
    if (sedangDikirim.has(formulir)) {
        event.preventDefault();
        return;
    }

    const konfirmasi = formulir.dataset.konfirmasi;
    if (konfirmasi && !window.confirm(konfirmasi)) {
        event.preventDefault();
        return;
    }

    if (!(tombol instanceof HTMLButtonElement)) {
        return;
    }

    sedangDikirim.set(formulir, { tombol, isi: Array.from(tombol.childNodes) });
    tombol.setAttribute('aria-disabled', 'true');
    tombol.setAttribute('aria-busy', 'true');
    tombol.textContent = formulir.dataset.judulMemproses || 'Memproses…';
});

window.addEventListener('pageshow', () => {
    for (const { tombol, isi } of sedangDikirim.values()) {
        tombol.removeAttribute('aria-disabled');
        tombol.removeAttribute('aria-busy');
        tombol.replaceChildren(...isi);
    }
    sedangDikirim.clear();
});
