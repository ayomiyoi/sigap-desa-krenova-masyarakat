<?php

namespace Database\Seeders;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Services\SuratService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KadesTestSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PengaturanSeeder::class,
            WilayahSeeder::class,
            KategoriLaporanSeeder::class,
            JenisSuratSeeder::class,
        ]);

        $rw = Wilayah::query()->where('kode', 'RW-01')->first();
        $rt01 = Wilayah::query()->firstOrCreate(
            ['kode' => 'RT-01'],
            ['parent_id' => $rw?->id, 'tipe' => 'rt', 'nama' => 'RT 01']
        );
        $rt02 = Wilayah::query()->firstOrCreate(
            ['kode' => 'RT-02'],
            ['parent_id' => $rw?->id, 'tipe' => 'rt', 'nama' => 'RT 02']
        );
        $rt03 = Wilayah::query()->firstOrCreate(
            ['kode' => 'RT-03'],
            ['parent_id' => $rw?->id, 'tipe' => 'rt', 'nama' => 'RT 03']
        );

        $katJalan = KategoriLaporan::query()->firstOrCreate(
            ['slug' => 'jalan-rusak'],
            ['nama' => 'Jalan Rusak', 'ikon' => 'road', 'deskripsi' => 'Laporan kerusakan jalan desa.', 'aktif' => true]
        );
        $katDrainase = KategoriLaporan::query()->where('slug', 'drainase-banjir')->first() ?? $katJalan;
        $katLampu = KategoriLaporan::query()->where('slug', 'penerangan-jalan')->first() ?? $katJalan;

        $kades = User::query()->firstOrCreate(
            ['email' => 'kades@sigap.test'],
            [
                'name' => 'H. Ahmad Subandi (Kepala Desa)',
                'password' => Hash::make('password'),
                'no_hp' => '081234000001',
                'is_active' => true,
            ]
        );
        if (! $kades->hasVerifiedEmail()) {
            $kades->markEmailAsVerified();
        }
        $kades->syncRoles([RoleName::KEPALA_DESA->value]);

        $ketuaRt1 = User::query()->firstOrCreate(
            ['email' => 'rt01.demo@sigap.test'],
            [
                'name' => 'Ketua RT 01',
                'password' => Hash::make('password'),
                'rt_id' => $rt01->id,
                'is_active' => true,
            ]
        );
        if (! $ketuaRt1->hasVerifiedEmail()) {
            $ketuaRt1->markEmailAsVerified();
        }
        $ketuaRt1->syncRoles([RoleName::KETUA_RT->value]);

        $wargaUser = User::query()->firstOrCreate(
            ['email' => 'warga.demo@sigap.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'rt_id' => $rt01->id,
                'no_hp' => '081234000002',
                'is_active' => true,
            ]
        );
        if (! $wargaUser->hasVerifiedEmail()) {
            $wargaUser->markEmailAsVerified();
        }
        $wargaUser->syncRoles([RoleName::MASYARAKAT->value]);

        $kk1 = Keluarga::query()->firstOrCreate(
            ['no_kk_hash' => hash('sha256', '3301010101018001')],
            ['no_kk' => '3301010101018001', 'rt_id' => $rt01->id, 'alamat' => 'Jl. Melati No. 10']
        );
        $kk2 = Keluarga::query()->firstOrCreate(
            ['no_kk_hash' => hash('sha256', '3301010101018002')],
            ['no_kk' => '3301010101018002', 'rt_id' => $rt02->id, 'alamat' => 'Jl. Anggrek No. 4']
        );

        Warga::query()->firstOrCreate(
            ['nik_hash' => hash('sha256', '3301010101019001')],
            [
                'user_id' => $wargaUser->id,
                'keluarga_id' => $kk1->id,
                'rt_id' => $rt01->id,
                'nik' => '3301010101019001',
                'nama_lengkap' => 'Budi Santoso',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Semarang',
                'tanggal_lahir' => '1991-04-12',
                'agama' => 'Islam',
                'pekerjaan' => 'Wiraswasta',
                'status_keluarga' => 'kepala_keluarga',
                'alamat' => 'Jl. Melati No. 10',
            ]
        );

        Warga::query()->firstOrCreate(
            ['nik_hash' => hash('sha256', '3301010101019002')],
            [
                'keluarga_id' => $kk1->id,
                'rt_id' => $rt01->id,
                'nik' => '3301010101019002',
                'nama_lengkap' => 'Siti Aminah',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Kendal',
                'tanggal_lahir' => '1993-08-21',
                'agama' => 'Islam',
                'pekerjaan' => 'Ibu Rumah Tangga',
                'status_keluarga' => 'istri',
                'alamat' => 'Jl. Melati No. 10',
            ]
        );

        Warga::query()->firstOrCreate(
            ['nik_hash' => hash('sha256', '3301010101019003')],
            [
                'keluarga_id' => $kk2->id,
                'rt_id' => $rt02->id,
                'nik' => '3301010101019003',
                'nama_lengkap' => 'Joko Prasetyo',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Demak',
                'tanggal_lahir' => '1986-11-05',
                'agama' => 'Islam',
                'pekerjaan' => 'Petani',
                'status_keluarga' => 'kepala_keluarga',
                'alamat' => 'Jl. Anggrek No. 4',
            ]
        );

        $laporanSeeds = [
            [
                'nomor_laporan' => 'LAP-KDS-001',
                'user_id' => $wargaUser->id,
                'kategori_id' => $katJalan->id,
                'rt_id' => $rt01->id,
                'judul' => 'Jalan Berlubang di Pertigaan Krajan',
                'deskripsi' => 'Aspal berlubang sedalam 20 cm dan membahayakan pengendara motor saat hujan.',
                'latitude' => -7.1502,
                'longitude' => 110.1394,
                'alamat_lokasi' => 'Pertigaan Jl. Melati RT 01',
                'prioritas' => 'tinggi',
                'status' => LaporanStatus::DIAJUKAN_KE_KADES->value,
                'catatan_rt' => 'Sudah dicek di lapangan, panjang kerusakan sekitar 6 meter dan perlu anggaran desa.',
            ],
            [
                'nomor_laporan' => 'LAP-KDS-002',
                'user_id' => $wargaUser->id,
                'kategori_id' => $katDrainase->id,
                'rt_id' => $rt02->id,
                'judul' => 'Saluran Air Tersumbat Endapan Lumpur',
                'deskripsi' => 'Air meluap ke halaman rumah warga ketika hujan deras.',
                'latitude' => -7.1511,
                'longitude' => 110.1421,
                'alamat_lokasi' => 'Jl. Anggrek Barat RT 02',
                'prioritas' => 'sedang',
                'status' => LaporanStatus::DIINSTRUKSIKAN->value,
                'catatan_rt' => 'Butuh dukungan armada angkut sedimen dari tim desa.',
                'catatan_kades' => 'Laksanakan normalisasi saluran minggu ini berkoordinasi dengan Tim Desa.',
                'instruksi_penanggung_jawab' => 'Tim Desa',
                'instruksi_target_selesai' => now()->addDays(5)->toDateString(),
            ],
            [
                'nomor_laporan' => 'LAP-KDS-003',
                'user_id' => $wargaUser->id,
                'kategori_id' => $katLampu->id,
                'rt_id' => $rt01->id,
                'judul' => 'Dua Tiang Lampu Jalan Utama Padam',
                'deskripsi' => 'Lampu PJU dekat pos ronda mati sejak 3 malam lalu.',
                'latitude' => -7.1496,
                'longitude' => 110.1398,
                'alamat_lokasi' => 'Pos Ronda RT 01',
                'prioritas' => 'sedang',
                'status' => LaporanStatus::DALAM_PROSES->value,
                'catatan_rt' => 'Teknisi listrik desa sedang mengganti ballast dan lampu LED.',
                'catatan_kades' => 'Segera ganti lampu dan laporkan foto hasil malam hari.',
                'instruksi_penanggung_jawab' => 'Ketua RT',
                'instruksi_target_selesai' => now()->addDays(3)->toDateString(),
            ],
            [
                'nomor_laporan' => 'LAP-KDS-004',
                'user_id' => $wargaUser->id,
                'kategori_id' => $katJalan->id,
                'rt_id' => $rt03->id,
                'judul' => 'Gorong-Gorong Jalan Tani Amblas',
                'deskripsi' => 'Beton penutup gorong-gorong retak dan sudah ditangani sementara bersama warga.',
                'latitude' => -7.1520,
                'longitude' => 110.1430,
                'alamat_lokasi' => 'Akses Sawah Timur RT 03',
                'prioritas' => 'tinggi',
                'status' => LaporanStatus::SELESAI_RT->value,
                'catatan_rt' => 'Pemasangan plat beton pengganti telah selesai 100%, siap divalidasi.',
                'catatan_kades' => 'Ganti plat beton bertulang agar aman dilalui traktor.',
                'instruksi_penanggung_jawab' => 'Ketua RT',
                'instruksi_target_selesai' => now()->subDay()->toDateString(),
            ],
            [
                'nomor_laporan' => 'LAP-KDS-005',
                'user_id' => $wargaUser->id,
                'kategori_id' => $katDrainase->id,
                'rt_id' => $rt02->id,
                'judul' => 'Usulan Penambahan Bak Sampah Terpilah RT 02',
                'deskripsi' => 'Warga mengusulkan 4 titik bak sampah organik & anorganik di gang utama.',
                'latitude' => -7.1516,
                'longitude' => 110.1415,
                'alamat_lokasi' => 'Gang Mawar RT 02',
                'prioritas' => 'rendah',
                'status' => LaporanStatus::DITINJAU_ULANG->value,
                'catatan_rt' => 'Sempat ditunda karena menunggu lokasi titik penempatan disepakati warga.',
                'alasan_peninjauan' => 'Ketua RT dan warga sudah menyepakati 4 lokasi lahan fasilitas umum yang siap dipasang.',
            ],
        ];

        foreach ($laporanSeeds as $data) {
            Laporan::query()->firstOrCreate(['nomor_laporan' => $data['nomor_laporan']], $data);
        }

        $domisili = JenisSurat::query()->where('slug', 'surat-keterangan-domisili')->first()
            ?? JenisSurat::query()->first();
        $usaha = JenisSurat::query()->where('slug', 'surat-keterangan-usaha')->first() ?? $domisili;
        $skck = JenisSurat::query()->where('slug', 'surat-pengantar-skck')->first() ?? $domisili;

        Surat::query()->firstOrCreate(
            [
                'user_id' => $wargaUser->id,
                'jenis_surat_id' => $domisili->id,
                'status' => SuratStatus::MENUNGGU_KADES->value,
            ],
            [
                'rt_id' => $rt01->id,
                'data_isian' => [
                    'lama_tinggal' => '10 Tahun',
                    'keperluan' => 'Persyaratan Pembukaan Rekening Bank',
                    'catatan_demo_kode' => 'KDS-SRT-1',
                ],
                'catatan_rt' => 'Pemohon benar berdomisili di RT 01.',
                'tanggal_pengajuan' => now()->subHours(6),
            ]
        );

        Surat::query()->firstOrCreate(
            [
                'user_id' => $wargaUser->id,
                'jenis_surat_id' => $usaha->id,
                'status' => SuratStatus::DISETUJUI_KADES->value,
            ],
            [
                'rt_id' => $rt01->id,
                'data_isian' => [
                    'nama_usaha' => 'Toko Kelontong Sejahtera',
                    'bidang_usaha' => 'Perdagangan Sembako',
                    'alamat_usaha' => 'Jl. Melati No. 10, RT 01',
                    'keperluan' => 'Pengajuan KUR Mikro',
                ],
                'catatan_rt' => 'Usaha aktif berjalan sejak 2022.',
                'tanggal_pengajuan' => now()->subDay(),
            ]
        );

        $suratTerbit = Surat::query()->firstOrCreate(
            [
                'user_id' => $wargaUser->id,
                'jenis_surat_id' => $skck->id,
                'status' => SuratStatus::DITERBITKAN->value,
            ],
            [
                'rt_id' => $rt01->id,
                'data_isian' => [
                    'keperluan' => 'Melamar Pekerjaan Swasta',
                ],
                'catatan_rt' => 'Berkelakuan baik di masyarakat.',
                'tanggal_pengajuan' => now()->subDays(2),
                'tanggal_terbit' => now()->subDay(),
            ]
        );

        if (blank($suratTerbit->file_pdf)) {
            app(SuratService::class)->generatePdf($suratTerbit);
        }

        if (Notifikasi::query()->where('user_id', $kades->id)->count() === 0) {
            Notifikasi::create([
                'user_id' => $kades->id,
                'judul' => 'Laporan Menunggu Keputusan',
                'pesan' => 'LAP-KDS-001 (Jalan Berlubang di Pertigaan Krajan) diajukan RT 01.',
                'tipe' => 'warning',
                'url' => route('kades.laporan.index'),
            ]);
            Notifikasi::create([
                'user_id' => $kades->id,
                'judul' => 'Surat Menunggu Persetujuan',
                'pesan' => 'Pengajuan Surat Keterangan Domisili atas nama Budi Santoso siap ditinjau.',
                'tipe' => 'info',
                'url' => route('kades.surat.index'),
            ]);
        }
    }
}
