if (document.querySelector('[data-keranjang]')) {
    pasangKeranjang();
}

function pasangKeranjang() {
    const kunciPilihan = 'green-plant:keranjang:produk-tidak-dipilih';
    const pilihSemua = document.getElementById('pilih-semua-keranjang');
    const items = Array.from(document.querySelectorAll('.pilih-item-keranjang'));
    const totalEl = document.getElementById('total-terpilih');
    const jumlahEl = document.getElementById('jumlah-terpilih');
    const tombolEl = document.getElementById('tombol-checkout-keranjang');
    if (!pilihSemua || !tombolEl || !items.length) {
        simpanPilihan();
        return;
    }

    const labelCheckout = tombolEl.textContent.trim();

    function simpanPilihan() {
        const dilewati = items.filter((item) => !item.checked)
            .map((item) => item.value);

        try {
            if (dilewati.length) {
                sessionStorage.setItem(kunciPilihan, JSON.stringify(dilewati));
            } else {
                sessionStorage.removeItem(kunciPilihan);
            }
        } catch {
            // Pilihan masih berfungsi selama halaman ini terbuka.
        }
    }

    function pulihkanPilihan() {
        try {
            const dilewati = JSON.parse(sessionStorage.getItem(kunciPilihan)) ?? [];
            if (Array.isArray(dilewati)) {
                items.forEach((item) => { item.checked = !dilewati.includes(item.value); });
            }
        } catch {
            // Gunakan pilihan yang tersedia pada halaman.
        }

        sinkronkan();
    }

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    }

    function sinkronkan() {
        const terpilih = items.filter((item) => item.checked);
        const total = terpilih.reduce((jumlah, item) => jumlah + (Number(item.dataset.subtotal) || 0), 0);

        pilihSemua.checked = terpilih.length === items.length;
        pilihSemua.indeterminate = terpilih.length > 0 && terpilih.length < items.length;

        if (totalEl) totalEl.textContent = formatRupiah(total);
        if (jumlahEl) jumlahEl.textContent = String(terpilih.length);

        tombolEl.disabled = terpilih.length === 0;
        tombolEl.textContent = terpilih.length > 0
            ? labelCheckout + ' (' + terpilih.length + ')'
            : 'Pilih produk untuk checkout';
    }

    pilihSemua.hidden = false;
    pilihSemua.addEventListener('change', () => {
        items.forEach((item) => { item.checked = pilihSemua.checked; });
        simpanPilihan();
        sinkronkan();
    });

    items.forEach((item) => {
        item.addEventListener('change', () => {
            simpanPilihan();
            sinkronkan();
        });
    });

    window.addEventListener('pageshow', pulihkanPilihan);
    pulihkanPilihan();
    simpanPilihan();
}
