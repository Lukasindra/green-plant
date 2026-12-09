import './foto-katalog.js';
import './pengiriman-formulir.js';

const formJasa = document.querySelector('[data-pemesanan-jasa]');

if (formJasa) {
    pasangEstimasiJasa(formJasa);
}

document.querySelectorAll('[data-pemilih-jadwal]').forEach(pasangPilihanJam);

document.querySelectorAll('[data-peran-pengguna]').forEach((peran) => {
    const panelUsername = peran.form.querySelector('[data-username-kurir]');
    const username = panelUsername.querySelector('input');
    function aturUsername() {
        const kurir = peran.value === 'kurir';
        panelUsername.hidden = !kurir;
        username.disabled = !kurir;
    }
    peran.addEventListener('change', aturUsername);
    aturUsername();
});

document.querySelectorAll('[data-lihat-sandi]').forEach((tombol) => {
    const kolom = document.getElementById(tombol.getAttribute('aria-controls'));
    tombol.hidden = false;
    tombol.addEventListener('click', () => {
        const tampil = kolom.type === 'password';
        kolom.type = tampil ? 'text' : 'password';
        tombol.setAttribute('aria-pressed', String(tampil));
        tombol.textContent = tampil ? 'Sembunyikan' : 'Lihat';
    });
});

// Delegasi event global pengganti inline onclick/onchange/onsubmit (kompatibel CSP ketat tanpa unsafe-inline).
document.addEventListener('submit', (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    const pesan = form?.dataset.konfirmasi;
    if (pesan && !window.confirm(pesan)) {
        event.preventDefault();
    }
});

document.addEventListener('change', (event) => {
    const target = event.target instanceof HTMLElement ? event.target : null;
    if (target?.hasAttribute('data-auto-submit') && 'form' in target && target.form instanceof HTMLFormElement) {
        target.form.submit();
    }
});

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) {
        return;
    }

    const tombolSandi = target.closest('[data-toggle-password]');
    if (tombolSandi instanceof HTMLElement) {
        const kolom = document.getElementById(tombolSandi.dataset.togglePassword ?? '');
        if (kolom instanceof HTMLInputElement) {
            kolom.type = kolom.type === 'password' ? 'text' : 'password';
        }
        return;
    }

    if (target.closest('[data-cetak-halaman]')) {
        window.print();
    }
});

function pasangEstimasiJasa(form) {
    const jumlah = form.elements.qty;
    const estimasi = form.querySelector('#estimasi-jasa');
    const formatRupiah = new Intl.NumberFormat('id-ID');
    const harga = Number(form.dataset.harga);

    jumlah.addEventListener('input', () => {
        estimasi.textContent = jumlah.validity.valid ? `Rp ${formatRupiah.format(jumlah.valueAsNumber * harga)}` : '—';
    });
}

function pasangPilihanJam(form) {
    const inputJadwal = form.elements.jadwal;
    const panelManual = form.querySelector('[data-jadwal-manual]');
    const panelPilihan = form.querySelector('[data-pilihan-jam]');
    const panelJadwal = panelPilihan.querySelector('[data-jadwal-tersedia]');
    const inputTanggal = panelJadwal.querySelector('input');
    const pilihanJam = panelJadwal.querySelector('select');
    const status = panelJadwal.querySelector('[role="status"]');
    const tombolMode = panelPilihan.querySelector('[data-ganti-jadwal]');
    let tanggalAktif;
    let permintaanAktif;

    function cocokkanPilihan() {
        const indeks = Array.from(pilihanJam.options).findIndex((opsi) => opsi.value === inputJadwal.value);
        pilihanJam.selectedIndex = Math.max(0, indeks);
    }

    async function muatJam() {
        const tanggal = inputTanggal.value;
        if (!inputTanggal.validity.valid) {
            permintaanAktif?.abort();
            tanggalAktif = undefined;
            pilihanJam.replaceChildren(new Option('Pilih tanggal terlebih dahulu', ''));
            status.textContent = '';
            return;
        }
        if (tanggal === tanggalAktif) {
            cocokkanPilihan();
            return;
        }

        tanggalAktif = tanggal;
        permintaanAktif?.abort();
        const permintaan = new AbortController();
        permintaanAktif = permintaan;
        pilihanJam.replaceChildren(new Option('Memuat jadwal…', ''));
        status.textContent = '';

        try {
            const url = new URL(form.dataset.jadwalUrl, location.href);
            url.searchParams.set('tanggal', tanggal);
            const respons = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: permintaan.signal,
            });
            if (!respons.ok) {
                throw new Error('Jadwal tidak tersedia');
            }
            const { jam } = await respons.json();
            if (permintaan.signal.aborted) {
                return;
            }

            pilihanJam.replaceChildren(new Option('Pilih jam', ''));
            jam.forEach((waktu) => pilihanJam.add(new Option(waktu.split('T')[1], waktu)));
            status.textContent = jam.length ? '' : 'Belum ada pilihan jam untuk tanggal ini. Coba tanggal lain.';
            cocokkanPilihan();
        } catch {
            if (!permintaan.signal.aborted) {
                tanggalAktif = undefined;
                pilihanJam.replaceChildren(new Option('Jadwal belum bisa dimuat', ''));
                status.textContent = 'Masukkan jadwal secara manual atau muat ulang halaman.';
            }
        }
    }

    function tampilkanMode(manual) {
        panelManual.hidden = !manual;
        inputJadwal.type = manual ? 'datetime-local' : 'hidden';
        panelJadwal.hidden = manual;
        panelJadwal.disabled = manual;
        tombolMode.setAttribute('aria-expanded', String(manual));
        tombolMode.textContent = manual ? 'Lihat pilihan jam' : 'Masukkan jadwal manual';
        if (!manual) {
            inputTanggal.value = inputJadwal.value.split('T')[0] || inputTanggal.value || inputTanggal.min;
            muatJam();
        }
    }

    panelPilihan.hidden = false;
    inputTanggal.addEventListener('change', () => {
        inputJadwal.value = '';
        muatJam();
    });
    pilihanJam.addEventListener('change', () => {
        inputJadwal.value = pilihanJam.value;
    });
    tombolMode.addEventListener('click', () => tampilkanMode(panelManual.hidden));
    tampilkanMode(form.dataset.jadwalBermasalah === 'true'
        || (inputJadwal.value !== '' && inputJadwal.value < inputJadwal.min));
}
