@props(['foto' => null, 'nama' => '', 'utama' => false, 'sizes' => '(min-width: 1280px) 17vw, (min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw'])
<x-foto-katalog tipe="produk" :foto="$foto" :nama="$nama" :utama="$utama" :sizes="$sizes" />
