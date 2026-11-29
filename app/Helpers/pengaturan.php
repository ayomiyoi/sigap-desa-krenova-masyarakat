<?php

use App\Models\Pengaturan;

if (! function_exists('pengaturan')) {
    /**
     * Ambil nilai konfigurasi desa dari tabel pengaturan dengan cache dan fallback aman.
     */
    function pengaturan(string $key, mixed $default = null): mixed
    {
        return Pengaturan::getValue($key, $default);
    }
}
