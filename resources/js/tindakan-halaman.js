const slider = document.getElementById('slider-maks');
const maksimum = document.getElementById('desktop-maks');
const rentang = document.getElementById('rentang-harga');

if (slider && maksimum && rentang) {
    rentang.hidden = false;
    slider.addEventListener('input', () => { maksimum.value = slider.value; });
    maksimum.addEventListener('input', () => { slider.value = maksimum.value || slider.max; });
}

document.querySelectorAll('[data-kirim-saat-ubah]').forEach((kolom) => {
    kolom.addEventListener('change', () => kolom.form.requestSubmit());
});

document.querySelectorAll('[data-cetak-invoice]').forEach((tombol) => {
    tombol.addEventListener('click', () => window.print());
});
