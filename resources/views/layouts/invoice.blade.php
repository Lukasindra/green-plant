<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Invoice') | Green Plant</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 14mm; }
        @media print {
            .tanpa-cetak { display: none !important; }
            body { background: #fff !important; color: #111; min-height: 0; }
            main, .kertas { margin: 0; padding: 0; max-width: none; }
            .kertas { box-shadow: none !important; border: 0 !important; }
            thead { display: table-header-group; }
            tr, .total-invoice { break-inside: avoid; }
        }
    </style>
</head>
<body class="min-h-screen bg-gray-100 font-sans text-gray-800 antialiased">
    <main class="mx-auto max-w-3xl px-4 py-8">
        <div class="tanpa-cetak mb-4 flex items-center justify-between gap-2">
            <a href="@yield('kembali', url('/'))" class="text-sm text-brand-700 hover:underline">&larr; Kembali</a>
            <button id="cetak-invoice" type="button" onclick="window.print()"
                class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                Cetak / Simpan PDF
            </button>
        </div>
        <noscript>
            <style>#cetak-invoice { display: none; }</style>
            <p class="tanpa-cetak mb-4 text-sm text-gray-700">Untuk mencetak atau menyimpan PDF, pilih Cetak dari menu browser.</p>
        </noscript>

        <div class="kertas rounded-xl border border-gray-200 bg-white p-3 shadow-sm sm:p-8">
            @yield('isi')
        </div>
    </main>
</body>
</html>
