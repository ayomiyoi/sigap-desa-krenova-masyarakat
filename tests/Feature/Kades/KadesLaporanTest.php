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

class KadesLaporanTest extends TestCase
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

    public function test_kades_can_filter_view_map_and_approve_laporan_with_instruksi(): void
    {
        $this->actingAs($this->kades)
            ->get(route('kades.laporan.index'))
            ->assertOk()
            ->assertSee('LAP-KDS-001');

        $this->actingAs($this->kades)
            ->get(route('kades.laporan.index', ['view' => 'map']))
            ->assertOk()
            ->assertSee('Peta Sebaran Laporan Desa');

        $laporan = Laporan::where('nomor_laporan', 'LAP-KDS-001')->firstOrFail();

        $this->actingAs($this->kades)
            ->get(route('kades.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Setujui &amp; Beri Instruksi', false)
            ->assertDontSee('3301010101019001');

        $this->actingAs($this->kades)
            ->post(route('kades.laporan.approve', $laporan), [
                'catatan_kades' => 'Segera lakukan penambalan aspal dengan anggaran pemeliharaan jalan desa minggu ini.',
                'instruksi_penanggung_jawab' => 'Tim Desa',
                'instruksi_target_selesai' => now()->addDays(5)->toDateString(),
            ])
            ->assertRedirect(route('kades.laporan.show', $laporan))
            ->assertSessionHas('success');

        $laporan->refresh();
        $this->assertSame(LaporanStatus::DIINSTRUKSIKAN, $laporan->status);
        $this->assertSame('Tim Desa', $laporan->instruksi_penanggung_jawab);

        $this->assertTrue(Activity::where('log_name', 'kades_laporan')->where('subject_id', $laporan->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $laporan->user_id)->where('judul', 'Laporan Diinstruksikan')->exists());
    }

    public function test_kades_can_reject_and_validate_completed_laporan_with_status_guards(): void
    {
        $pending = Laporan::where('nomor_laporan', 'LAP-KDS-001')->firstOrFail();

        // Negative path: instruksi terlalu pendek
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.reject', $pending), ['catatan_kades' => 'Singkat'])
            ->assertSessionHasErrors('catatan_kades');

        // Happy path: reject valid
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.reject', $pending), [
                'catatan_kades' => 'Ruas jalan tersebut merupakan kewenangan jalan kabupaten sehingga diteruskan ke PU.',
            ])
            ->assertRedirect(route('kades.laporan.show', $pending));

        $this->assertSame(LaporanStatus::DITOLAK_KADES, $pending->fresh()->status);

        // Negative path: validasi gagal pada status DIINSTRUKSIKAN
        $diinstruksikan = Laporan::where('nomor_laporan', 'LAP-KDS-002')->firstOrFail();
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.validasi', $diinstruksikan), ['konfirmasi' => '1'])
            ->assertSessionHas('error');

        // Happy path: validasi sukses pada status SELESAI_RT
        $selesaiRt = Laporan::where('nomor_laporan', 'LAP-KDS-004')->firstOrFail();
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.validasi', $selesaiRt), [
                'konfirmasi' => '1',
                'catatan_validasi' => 'Sudah dicek lapangan dan sesuai.',
            ])
            ->assertRedirect(route('kades.laporan.show', $selesaiRt))
            ->assertSessionHas('success');

        $this->assertSame(LaporanStatus::DIVALIDASI_KADES, $selesaiRt->fresh()->status);
    }

    public function test_kades_laporan_tabs_filters_and_invalid_state_guards(): void
    {
        // Filter tab 'proses' menampilkan DIINSTRUKSIKAN & DALAM_PROSES
        $this->actingAs($this->kades)
            ->get(route('kades.laporan.index', ['tab' => 'proses']))
            ->assertOk()
            ->assertSee('LAP-KDS-002')
            ->assertSee('LAP-KDS-003');

        // Route alias instruksi bekerja identik dengan approve
        $pending = Laporan::where('nomor_laporan', 'LAP-KDS-001')->firstOrFail();
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.instruksi', $pending), [
                'catatan_kades' => 'Instruksi perbaikan sementara dengan batu pecah sebelum pengaspalan.',
                'instruksi_penanggung_jawab' => 'Ketua RT',
                'instruksi_target_selesai' => now()->addDays(4)->toDateString(),
            ])
            ->assertRedirect(route('kades.laporan.show', $pending));

        $this->assertSame(LaporanStatus::DIINSTRUKSIKAN, $pending->fresh()->status);

        // Tidak boleh approve ulang laporan yang sudah DIINSTRUKSIKAN
        $this->actingAs($this->kades)
            ->post(route('kades.laporan.approve', $pending), [
                'catatan_kades' => 'Percobaan approve kedua kali seharusnya ditolak sistem.',
                'instruksi_penanggung_jawab' => 'Tim Desa',
                'instruksi_target_selesai' => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHas('error');
    }

    public function test_kades_laporan_approve_requires_valid_catatan_and_target_date(): void
    {
        $pending = Laporan::where('nomor_laporan', 'LAP-KDS-001')->firstOrFail();

        $this->actingAs($this->kades)
            ->post(route('kades.laporan.approve', $pending), [
                'catatan_kades' => 'Singkat',
                'instruksi_penanggung_jawab' => '',
                'instruksi_target_selesai' => '',
            ])
            ->assertSessionHasErrors(['catatan_kades', 'instruksi_penanggung_jawab', 'instruksi_target_selesai']);

        $this->assertSame(LaporanStatus::DIAJUKAN_KE_KADES, $pending->fresh()->status);
    }
}
