<?php

namespace Database\Seeders;

use App\Models\FasilitasDesa;
use Illuminate\Database\Seeder;

class FasilitasSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Balai Desa Contoh',
                'kategori' => 'umum',
                'deskripsi' => 'Pusat pelayanan administrasi pemerintahan dan musyawarah desa.',
                'latitude' => -7.150975,
                'longitude' => 110.140259,
                'alamat' => 'Jl. Balai Desa No. 1',
            ],
            [
                'nama' => 'SD Negeri 01 Contoh',
                'kategori' => 'pendidikan',
                'deskripsi' => 'Sekolah dasar negeri tingkat desa.',
                'latitude' => -7.151800,
                'longitude' => 110.141400,
                'alamat' => 'Jl. Pendidikan No. 4',
            ],
            [
                'nama' => 'Poskesdes Sehat Mandiri',
                'kategori' => 'kesehatan',
                'deskripsi' => 'Pos kesehatan desa & layanan posyandu warga.',
                'latitude' => -7.150200,
                'longitude' => 110.139100,
                'alamat' => 'Jl. Kesehatan No. 2',
            ],
            [
                'nama' => 'Masjid Jami Al-Ikhlas',
                'kategori' => 'ibadah',
                'deskripsi' => 'Masjid utama desa untuk ibadah dan kegiatan keagamaan.',
                'latitude' => -7.151100,
                'longitude' => 110.142600,
                'alamat' => 'Dusun Krajan RT 01',
            ],
            [
                'nama' => 'Lapangan Olahraga Krida Muda',
                'kategori' => 'olahraga',
                'deskripsi' => 'Sarana olahraga sepak bola dan upacara kemasyarakatan.',
                'latitude' => -7.153000,
                'longitude' => 110.138800,
                'alamat' => 'Jl. Pemuda Desa',
            ],
        ];

        foreach ($items as $item) {
            FasilitasDesa::query()->firstOrCreate(['nama' => $item['nama']], $item);
        }
    }
}
