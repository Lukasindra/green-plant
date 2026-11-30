const tipeFoto = ['image/jpeg', 'image/png', 'image/webp'];
const ukuranMaksimum = 2 * 1024 * 1024;

for (const panel of document.querySelectorAll('[data-upload-foto]')) {
    const input = panel.querySelector('input[type="file"]');
    const hapus = panel.querySelector('[name="hapus_foto"]');
    const pratinjau = panel.querySelector('[data-pratinjau-foto]');
    const gambar = pratinjau.querySelector('img');
    const status = panel.querySelector('[data-status-foto]');
    const batalkan = panel.querySelector('[data-batalkan-foto]');
    let urlFoto;

    function aturGalat(pesan) {
        input.setCustomValidity(pesan);
        input.setAttribute('aria-invalid', 'true');
        status.textContent = pesan;
    }

    function perbarui() {
        const foto = input.files[0];
        if (urlFoto) {
            URL.revokeObjectURL(urlFoto);
            urlFoto = undefined;
        }
        gambar.removeAttribute('src');
        pratinjau.hidden = true;
        batalkan.hidden = !foto;
        status.textContent = '';
        input.setCustomValidity('');
        input.removeAttribute('aria-invalid');
        if (hapus) {
            hapus.disabled = Boolean(foto);
        }
        if (!foto) {
            return;
        }

        const formatSesuai = foto.type ? tipeFoto.includes(foto.type) : /\.(jpe?g|png|webp)$/i.test(foto.name);
        if (!formatSesuai) {
            aturGalat('Pilih file JPG, PNG, atau WebP.');
            return;
        }
        if (foto.size > ukuranMaksimum) {
            aturGalat('Ukuran foto maksimal 2 MB.');
            return;
        }

        urlFoto = URL.createObjectURL(foto);
        gambar.src = urlFoto;
        pratinjau.hidden = false;
        status.textContent = hapus ? 'Foto saat ini akan diganti setelah disimpan.' : 'Foto siap disimpan.';
    }

    input.addEventListener('change', perbarui);
    gambar.addEventListener('error', () => {
        if (urlFoto) {
            pratinjau.hidden = true;
            aturGalat('File foto tidak dapat dibuka.');
        }
    });
    batalkan.addEventListener('click', () => {
        input.value = '';
        perbarui();
        input.focus();
    });
}
