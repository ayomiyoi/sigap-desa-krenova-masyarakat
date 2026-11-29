<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LaporanAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_admin_can_view_filter_and_export_laporan_without_approve_actions(): void
    {
        $rt1 = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $rt2 = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 02', 'kode' => 'RT-02']);
        $kategori = KategoriLaporan::create(['nama' => 'Jalan Rusak', 'slug' => 'jalan-rusak']);
        $pelapor = User::factory()->create(['name' => 'Pelapor Rahasia']);

        Laporan::create([
            'nomor_laporan' => 'LAP-2026-001',
            'user_id' => $pelapor->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt1->id,
            'judul' => 'Jalan Berlubang RT 01',
            'deskripsi' => 'Rusak parah.',
            'latitude' => -7.15,
            'longitude' => 110.14,
            'status' => LaporanStatus::BARU->value,
        ]);

        Laporan::create([
            'nomor_laporan' => 'LAP-2026-002',
            'user_id' => $pelapor->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt2->id,
            'judul' => 'Lampu Mati RT 02',
            'deskripsi' => 'Gelap malam hari.',
            'latitude' => -7.16,
            'longitude' => 110.15,
            'status' => LaporanStatus::DIVERIFIKASI_RT->value,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('LAP-2026-001')
            ->assertSee('LAP-2026-002');

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['rt_id' => $rt1->id, 'status' => LaporanStatus::BARU->value]))
            ->assertOk()
            ->assertSee('Jalan Berlubang RT 01')
            ->assertDontSee('Lampu Mati RT 02');

        $csvResponse = $this->actingAs($this->admin)->get(route('admin.laporan.export'));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('LAP-2026-001', $csvContent);
        $this->assertStringNotContainsString('Pelapor Rahasia', $csvContent);

        // Tidak ada route approve/reject laporan pada panel Admin
        $this->assertFalse(Route::has('admin.laporan.approve'));
        $this->assertFalse(Route::has('admin.laporan.reject'));
    }

    public function test_non_admin_cannot_access_admin_laporan_or_surat(): void
    {
        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.laporan.export'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.surat.index'))->assertForbidden();
    }
}
