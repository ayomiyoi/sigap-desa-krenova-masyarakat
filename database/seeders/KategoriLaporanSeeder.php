<?php

namespace Database\Seeders;

use App\Models\KategoriLaporan;
use Illuminate\Database\Seeder;

class KategoriLaporanSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['nama' => 'Jalan & Jembatan', 'slug' => 'jalan-jembatan', 'ikon' => 'road', 'deskripsi' => 'Kerusakan jalan desa, talud, atau jembatan penghubung.'],
            ['nama' => 'Drainase & Banjir', 'slug' => 'drainase-banjir', 'ikon' => 'droplets', 'deskripsi' => 'Saluran air tersumbat atau genangan di permukiman.'],
            ['nama' => 'Penerangan Jalan', 'slug' => 'penerangan-jalan', 'ikon' => 'lightbulb', 'deskripsi' => 'Lampu penerangan jalan umum mati atau rusak.'],
            ['nama' => 'Kebersihan & Lingkungan', 'slug' => 'kebersihan-lingkungan', 'ikon' => 'trash-2', 'deskripsi' => 'Permasalahan sampah liar dan kebersihan fasilitas umum.'],
        ];

        foreach ($items as $item) {
            KategoriLaporan::query()->firstOrCreate(['slug' => $item['slug']], $item + ['aktif' => true]);
        }
    }
}
