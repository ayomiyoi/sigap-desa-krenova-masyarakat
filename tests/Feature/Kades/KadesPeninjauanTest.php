<?php

namespace Tests\Feature\Kades;

use App\Enums\LaporanStatus;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class KadesPeninjauanTest extends TestCase
{
    use RefreshDatabase;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_kades_can_accept_or_reject_peninjauan_ulang(): void
    {
        $this->actingAs($this->kades)
            ->get(route('kades.peninjauan.index'))
            ->assertOk()
            ->assertSee('LAP-KDS-005');

        $laporan = Laporan::where('nomor_laporan', 'LAP-KDS-005')->firstOrFail();

        $this->actingAs($this->kades)
            ->post(route('kades.peninjauan.proses', $laporan), [
                'keputusan' => 'terima',
                'catatan_kades' => 'Diterima untuk peninjauan ulang pada rapat minggu ini.',
            ])
            ->assertRedirect(route('kades.laporan.show', $laporan))
            ->assertSessionHas('success');

        $this->assertSame(LaporanStatus::DIAJUKAN_KE_KADES, $laporan->fresh()->status);
        $this->assertTrue(Activity::where('log_name', 'kades_peninjauan')->where('subject_id', $laporan->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $laporan->user_id)->where('judul', 'Peninjauan Ulang Diterima')->exists());

        // Test reject path pada laporan peninjauan kedua
        $laporan2 = $laporan->replicate();
        $laporan2->nomor_laporan = 'LAP-KDS-006';
        $laporan2->status = LaporanStatus::DITINJAU_ULANG;
        $laporan2->save();

        // Negative path: alasan kosong saat tolak
        $this->actingAs($this->kades)
            ->post(route('kades.peninjauan.proses', $laporan2), ['keputusan' => 'tolak', 'catatan_kades' => ''])
            ->assertSessionHasErrors('catatan_kades');

        // Happy path: tolak valid
        $this->actingAs($this->kades)
            ->post(route('kades.peninjauan.proses', $laporan2), [
                'keputusan' => 'tolak',
                'catatan_kades' => 'Lokasi yang diajukan berada di luar batas kewenangan aset desa.',
            ])
            ->assertRedirect(route('kades.peninjauan.index'));

        $this->assertSame(LaporanStatus::DITOLAK_RT, $laporan2->fresh()->status);
    }

    public function test_kades_cannot_process_peninjauan_when_status_is_not_ditinjau_ulang(): void
    {
        $nonPeninjauan = Laporan::where('nomor_laporan', 'LAP-KDS-001')->firstOrFail();

        $this->actingAs($this->kades)
            ->post(route('kades.peninjauan.proses', $nonPeninjauan), [
                'keputusan' => 'terima',
            ])
            ->assertSessionHas('error');

        $this->assertSame(LaporanStatus::DIAJUKAN_KE_KADES, $nonPeninjauan->fresh()->status);
    }

    public function test_kades_peninjauan_reject_requires_catatan_minimal_10_chars(): void
    {
        $peninjauan = Laporan::where('status', LaporanStatus::DITINJAU_ULANG->value)->firstOrFail();

        $this->actingAs($this->kades)
            ->post(route('kades.peninjauan.proses', $peninjauan), [
                'keputusan' => 'tolak',
                'catatan_kades' => 'Pendek',
            ])
            ->assertSessionHasErrors('catatan_kades');

        $this->assertSame(LaporanStatus::DITINJAU_ULANG, $peninjauan->fresh()->status);
    }
}
