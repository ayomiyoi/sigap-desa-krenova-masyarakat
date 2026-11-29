<?php

namespace Database\Seeders;

use App\Models\Berita;
use App\Models\User;
use Illuminate\Database\Seeder;

class BeritaSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::query()->value('id');

        $items = [
            [
                'judul' => 'Peluncuran Layanan Publik Digital SIGAP Desa Contoh',
                'slug' => 'peluncuran-layanan-digital-sigap',
                'tipe' => 'berita',
                'ringkasan' => 'Pemerintah desa menghadirkan portal layanan pengaduan spasial dan persuratan daring.',
                'isi' => 'Melalui platform SIGAP KRENOVA, masyarakat dapat melaporkan kondisi infrastruktur dilengkapi titik peta dan mengakses administrasi surat digital secara transparan.',
                'published_at' => now()->subDays(2),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Jadwal Musyawarah Perencanaan Pembangunan Desa (Musrenbangdes)',
                'slug' => 'jadwal-musrenbangdes-tahunan',
                'tipe' => 'agenda',
                'ringkasan' => 'Undangan perwakilan RT/RW dalam penyusunan prioritas pembangunan desa.',
                'isi' => 'Kegiatan Musrenbangdes akan dilaksanakan di Balai Desa pukul 09.00 WIB hingga selesai.',
                'published_at' => now()->subDay(),
                'user_id' => $authorId,
            ],
        ];

        foreach ($items as $item) {
            Berita::query()->firstOrCreate(['slug' => $item['slug']], $item);
        }
    }
}
