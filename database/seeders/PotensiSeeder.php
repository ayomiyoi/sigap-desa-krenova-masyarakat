<?php

namespace Database\Seeders;

use App\Models\PotensiDesa;
use Illuminate\Database\Seeder;

class PotensiSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Embong Wisata Puncak Hijau',
                'tipe' => 'wisata',
                'deskripsi' => 'Kawasan wisata alam dan panorama persawahan terasering desa.',
                'latitude' => -7.148900,
                'longitude' => 110.138500,
                'kontak' => '081200010001',
                'aktif' => true,
            ],
            [
                'nama' => 'Sentra Batik & Kerajinan Bambu',
                'tipe' => 'umkm',
                'deskripsi' => 'Pelaku UMKM lokal penghasil kerajinan anyaman bambu dan batik tulis.',
                'latitude' => -7.152100,
                'longitude' => 110.142200,
                'kontak' => '081200010002',
                'aktif' => true,
            ],
            [
                'nama' => 'Taman Edukasi Agrowisata Kopi',
                'tipe' => 'pertanian',
                'deskripsi' => 'Kebun kopi rakyat sekaligus wisata edukasi pengolahan pascapanen.',
                'latitude' => -7.154200,
                'longitude' => 110.136900,
                'kontak' => '081200010003',
                'aktif' => true,
            ],
        ];

        foreach ($items as $item) {
            PotensiDesa::query()->firstOrCreate(['nama' => $item['nama']], $item);
        }
    }
}
