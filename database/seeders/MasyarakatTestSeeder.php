<?php

namespace Database\Seeders;

use App\Enums\LaporanStatus;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasyarakatTestSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PengaturanSeeder::class,
            WilayahSeeder::class,
            KategoriLaporanSeeder::class,
        ]);

        $rt01 = Wilayah::query()->firstOrCreate(
            ['kode' => 'RT-01'],
            ['parent_id' => Wilayah::query()->where('kode', 'RW-01')->value('id'), 'tipe' => 'rt', 'nama' => 'RT 01'],
        );
        $rt02 = Wilayah::query()->firstOrCreate(
            ['kode' => 'RT-02'],
            ['parent_id' => Wilayah::query()->where('kode', 'RW-01')->value('id'), 'tipe' => 'rt', 'nama' => 'RT 02'],
        );

        $kategori = KategoriLaporan::query()->firstOrCreate(
            ['slug' => 'jalan-rusak'],
            ['nama' => 'Jalan Rusak', 'ikon' => 'road', 'deskripsi' => 'Laporan kerusakan jalan desa.', 'aktif' => true],
        );

        $masyarakat = User::query()->firstOrCreate(
            ['email' => 'warga.demo@sigap.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'rt_id' => $rt01->id,
                'no_hp' => '081234000002',
                'is_active' => true,
            ],
        );
        if (! $masyarakat->hasVerifiedEmail()) {
            $masyarakat->markEmailAsVerified();
        }
        $masyarakat->syncRoles(['masyarakat']);

        $ketuaRt = User::query()->firstOrCreate(
            ['email' => 'rt01.demo@sigap.test'],
            [
                'name' => 'Ketua RT 01',
                'password' => Hash::make('password'),
                'rt_id' => $rt01->id,
                'is_active' => true,
            ],
        );
        if (! $ketuaRt->hasVerifiedEmail()) {
            $ketuaRt->markEmailAsVerified();
        }
        $ketuaRt->syncRoles(['ketua_rt']);

        Laporan::query()->firstOrCreate([
            'nomor_laporan' => 'LAP-MS-001',
        ], [
            'user_id' => $masyarakat->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt01->id,
            'judul' => 'Sumur Tercedera di RT 01',
            'deskripsi' => 'Kedalaman air menurun setelah pemeliharaan terakhir.',
            'latitude' => -7.1502,
            'longitude' => 110.1394,
            'alamat_lokasi' => 'Dusun Krajan RT 01',
            'prioritas' => 'sedang',
            'status' => LaporanStatus::BARU->value,
        ]);
    }
}
