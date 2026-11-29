<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use Illuminate\Database\Seeder;

class JenisSuratSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Surat Keterangan Domisili',
                'slug' => 'surat-keterangan-domisili',
                'kode_klasifikasi' => '470',
                'deskripsi' => 'Keterangan tempat tinggal resmi warga di wilayah desa.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi Kartu Keluarga'],
                'template_isi' => 'Bahwa {{ $warga->nama }} benar berdomisili tetap di wilayah desa kami dan memerlukan surat ini untuk {{ $data_isian.keperluan }}.',
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Usaha',
                'slug' => 'surat-keterangan-usaha',
                'kode_klasifikasi' => '517',
                'deskripsi' => 'Keterangan kepemilikan usaha/UMKM warga untuk perbankan atau perizinan.',
                'persyaratan' => ['Fotokopi KTP', 'Surat Pengantar RT'],
                'template_isi' => 'Bahwa {{ $warga->nama }} benar memiliki kegiatan usaha produktif di wilayah desa guna keperluan {{ $data_isian.keperluan }}.',
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Pengantar SKCK',
                'slug' => 'surat-pengantar-skck',
                'kode_klasifikasi' => '331',
                'deskripsi' => 'Pengantar pengurusan Surat Keterangan Catatan Kepolisian.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi KK', 'Pas Foto 4x6'],
                'template_isi' => 'Menerangkan bahwa {{ $warga->nama }} berkelakuan baik di lingkungan masyarakat dan mengajukan surat untuk {{ $data_isian.keperluan }}.',
                'aktif' => true,
            ],
        ];

        foreach ($items as $item) {
            JenisSurat::query()->firstOrCreate(['slug' => $item['slug']], $item);
        }
    }
}
