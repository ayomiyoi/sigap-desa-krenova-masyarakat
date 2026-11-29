<?php

namespace Tests\Feature\Kades;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\Laporan;
use App\Models\Surat;
use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadesDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_kades_dashboard_renders_seeded_stats_charts_and_sidebar(): void
    {
        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);

        $kades = User::where('email', 'kades@sigap.test')->firstOrFail();

        $response = $this->actingAs($kades)->get(route('kades.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Kepala Desa')
            ->assertSee('Pengajuan dari RT')
            ->assertSee('Surat Menunggu Persetujuan')
            ->assertSee('Pengajuan Laporan')
            ->assertSee('Peninjauan Ulang')
            ->assertSee('Persetujuan Surat')
            ->assertSee('Lihat Statistik Desa')
            ->assertSee('backdrop-blur-2xl', false)
            ->assertSee('shadow-green', false)
            ->assertSee('viewBox="0 0 100 32"', false);

        $response->assertViewHas('stats', function (array $stats): bool {
            return $stats['total_laporan'] === 5
                && $stats['menunggu_keputusan'] === 1
                && $stats['dalam_penanganan'] === 2
                && $stats['total_penduduk'] === 3
                && $stats['total_surat'] === 3
                && $stats['surat_menunggu'] === 1;
        });

        $this->assertSame(5, Laporan::count());
        $this->assertSame(3, Surat::count());
        $this->assertTrue(Laporan::where('status', LaporanStatus::DIAJUKAN_KE_KADES->value)->exists());
    }

    public function test_non_kades_cannot_access_kades_dashboard(): void
    {
        $this->seed(KadesTestSeeder::class);

        $warga = User::where('email', 'warga.demo@sigap.test')->firstOrFail();
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $this->actingAs($warga)->get(route('kades.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('kades.dashboard'))->assertForbidden();
        $this->assertTrue($warga->hasRole(RoleName::MASYARAKAT->value));
    }

    public function test_kades_dashboard_lists_pending_laporan_and_surat_from_seeder(): void
    {
        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $kades = User::where('email', 'kades@sigap.test')->firstOrFail();

        $this->actingAs($kades)
            ->get(route('kades.dashboard'))
            ->assertOk()
            ->assertSee('LAP-KDS-001')
            ->assertSee('Surat Keterangan Domisili');
    }
}
