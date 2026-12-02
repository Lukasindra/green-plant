document.querySelectorAll('[data-pembayaran]').forEach(pasangPembayaran);

function pasangPembayaran(panel) {
    const { urlStatus, urlKembali, urlDetail, token } = panel.dataset;
    const label = panel.querySelector('#label-status-bayar');
    const pesan = panel.querySelector('#pesan-status-bayar');
    const tombol = panel.querySelector('#tombol-bayar');
    const tautan = panel.querySelector('#cek-status-bayar');
    if (!label || !pesan || !tautan) return;

    const teksCek = tautan.textContent.trim();
    const mulai = Date.now();
    let konfirmasi = panel.dataset.menunggu === 'true';
    let memeriksa = false;
    let snapTerbuka = false;

    function tulis(judul, teks) {
        if (label.textContent.trim() !== judul) label.textContent = judul;
        if (pesan.textContent.trim() !== teks) pesan.textContent = teks;
        if (tombol && !snapTerbuka) {
            tombol.textContent = konfirmasi ? 'Buka Kembali Midtrans' : 'Bayar Sekarang';
            tombol.dataset.utama = String(!konfirmasi);
            tautan.dataset.utama = String(konfirmasi);
            if (konfirmasi && tombol.nextElementSibling === tautan) {
                const tombolBerfokus = document.activeElement === tombol;
                tautan.after(tombol);
                if (tombolBerfokus) tombol.focus({ preventScroll: true });
            }
        }
    }

    async function cek(manual = false) {
        if (memeriksa || (!manual && (document.hidden || snapTerbuka || Date.now() - mulai > 30 * 60 * 1000))) return;

        memeriksa = true;
        if (manual) {
            tautan.setAttribute('aria-busy', 'true');
            tautan.textContent = 'Memeriksa.';
        }

        try {
            const respons = await fetch(urlStatus, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!respons.ok) throw new Error('Status tidak tersedia');
            const data = await respons.json();

            if (['paid', 'refunded', 'dibatalkan'].includes(data.status)) {
                window.location.assign(urlDetail);
            } else if (data.status === 'failed' && token) {
                window.location.replace(urlKembali);
            } else if (data.status === 'pending' && token) {
                konfirmasi = konfirmasi || !data.belum_ada;
                if (konfirmasi) {
                    tulis('Menunggu konfirmasi', 'Pembayaran belum dikonfirmasi Midtrans. Jika sudah membayar, pilih Cek Status Pembayaran.');
                } else if (manual) {
                    tulis('Menunggu pembayaran', 'Midtrans belum menerima transaksi. Gunakan Bayar Sekarang untuk melanjutkan.');
                }
            } else if (manual && !['pending', 'failed'].includes(data.status)) {
                tulis(label.textContent.trim(), 'Status terbaru belum dapat diperiksa. Coba lagi beberapa saat.');
            }
        } catch {
            if (manual) tulis(label.textContent.trim(), 'Cek Status belum berhasil. Periksa koneksi lalu coba lagi.');
        } finally {
            memeriksa = false;
            tautan.removeAttribute('aria-busy');
            tautan.textContent = teksCek;
        }
    }

    tautan.addEventListener('click', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        cek(true);
    });

    if (tombol) {
        function tutupSnap() {
            snapTerbuka = false;
            tombol.disabled = false;
            tombol.removeAttribute('aria-busy');
        }

        tombol.addEventListener('click', function () {
            if (!window.snap) {
                tulis(label.textContent.trim(), 'Jendela Midtrans belum dapat dibuka. Muat ulang halaman lalu coba lagi.');
                return;
            }

            snapTerbuka = true;
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
            tombol.textContent = 'Membuka.';

            try {
                window.snap.pay(token, {
                    onSuccess() { window.location.assign(tautan.href); },
                    onPending() {
                        tutupSnap();
                        konfirmasi = true;
                        tulis('Menunggu konfirmasi', 'Ikuti instruksi Midtrans. Jika sudah membayar, pilih Cek Status Pembayaran.');
                        cek();
                    },
                    onError() {
                        tutupSnap();
                        tulis(label.textContent.trim(), 'Midtrans melaporkan kendala. Cek status sebelum mencoba lagi.');
                        cek();
                    },
                    onClose() {
                        tutupSnap();
                        tulis(label.textContent.trim(), 'Jendela Midtrans ditutup. Pilih Cek Status Pembayaran jika sudah membayar.');
                        cek();
                    },
                });
            } catch {
                tutupSnap();
                tulis(label.textContent.trim(), 'Jendela Midtrans belum dapat dibuka. Muat ulang halaman lalu coba lagi.');
            }
        });
    }

    if (token) {
        setInterval(cek, 7000);
        document.addEventListener('visibilitychange', () => cek());
        cek();
    }
}
