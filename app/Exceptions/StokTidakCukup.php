<?php

namespace App\Exceptions;

use RuntimeException;

/** Stok produk tidak mencukupi setelah memperhitungkan reservasi. */
class StokTidakCukup extends RuntimeException {}
