<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_uses_real_database_trends_status_breakdowns_and_notifications(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $kategori = KategoriLaporan::create(['nama' => 'Drainase', 'slug' => 'drainase']);
        $jenis = JenisSurat::create(['nama' => 'Surat Domisili', 'slug' => 'domisili']);

        Laporan::create([
            'nomor_laporan' => 'LAP-TREN-01',
            'user_id' => $admin->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt->id,
            'judul' => 'Saluran Air Tersumbat',
            'deskripsi' => 'Butuh pengerukan.',
            'latitude' => -7.15,
            'longitude' => 110.14,
            'status' => LaporanStatus::BARU->value,
        ]);

        Surat::create([
            'user_id' => $admin->id,
            'jenis_surat_id' => $jenis->id,
            'rt_id' => $rt->id,
            'status' => SuratStatus::DITERBITKAN->value,
        ]);

        Notifikasi::create([
            'user_id' => $admin->id,
            'judul' => 'Pengajuan Surat Baru',
            'pesan' => 'Ada permohonan surat menunggu pemeriksaan.',
            'tipe' => 'info',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Status Infrastruktur Sistem');
        $response->assertSee('Pengajuan Surat Baru');
        $response->assertSee('Notifikasi (1 belum dibaca)');

        $response->assertViewHas('tren', function (array $tren): bool {
            return count($tren) === 7 && collect($tren)->sum('val') === 2;
        });

        $response->assertViewHas('laporanStatusCounts', function (array $counts): bool {
            $baru = collect($counts)->firstWhere('enum', LaporanStatus::BARU);

            return $baru !== null && $baru['count'] === 1;
        });

        $response->assertViewHas('suratStatusCounts', function (array $counts): bool {
            $terbit = collect($counts)->firstWhere('enum', SuratStatus::DITERBITKAN);

            return $terbit !== null && $terbit['count'] === 1;
        });
    }
}
