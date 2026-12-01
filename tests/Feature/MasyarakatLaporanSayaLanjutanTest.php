<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\MasyarakatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class MasyarakatLaporanSayaLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $kades;

    private KategoriLaporan $kategori;

    private Wilayah $rt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasyarakatTestSeeder::class);

        $this->warga = User::where('email', 'warga.demo@sigap.test')->firstOrFail();
        $this->kades = User::factory()->create(['is_active' => true]);
        $this->kades->assignRole(RoleName::KEPALA_DESA->value);

        $this->kategori = KategoriLaporan::where('slug', 'jalan-rusak')->firstOrFail();
        $this->rt = Wilayah::where('kode', 'RT-01')->firstOrFail();
    }

    public function test_detail_laporan_displays_progres_penanganan_and_riwayat_status_chronologically(): void
    {
        $laporan = Laporan::create([
            'nomor_laporan' => 'LAP-PROG-001',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt->id,
            'judul' => 'Drainase Tersumbat Parah',
            'deskripsi' => 'Saluran air di depan balai RT mampet.',
            'latitude' => -7.151,
            'longitude' => 110.141,
            'alamat_lokasi' => 'Jl. Melati RT 01',
            'status' => LaporanStatus::DALAM_PROSES->value,
            'catatan_rt' => 'Tim RT sudah membersihkan bagian hulu.',
            'catatan_kades' => 'Lanjutkan pengerukan bersama Tim Desa.',
            'instruksi_penanggung_jawab' => 'Tim Desa',
            'instruksi_target_selesai' => now()->addDays(4)->toDateString(),
        ]);

        $response = $this->actingAs($this->warga)
            ->get(route('masyarakat.laporan-saya.show', $laporan));

        $response->assertOk()
            ->assertSee('Progres Penanganan')
            ->assertSee('75%')
            ->assertSee('Tim Desa')
            ->assertSee('Tim RT sudah membersihkan bagian hulu.')
            ->assertSee('Lanjutkan pengerukan bersama Tim Desa.')
            ->assertSee('Riwayat Status')
            ->assertSee('masyarakat-laporan-map');
    }

    public function test_warga_can_submit_peninjauan_ulang_once_within_7_days_on_rejected_or_completed_laporan(): void
    {
        Storage::fake('public');

        $laporan = Laporan::create([
            'nomor_laporan' => 'LAP-REV-001',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt->id,
            'judul' => 'Lampu Jalan Mati',
            'deskripsi' => 'Lampu gang utama mati total.',
            'latitude' => -7.152,
            'longitude' => 110.142,
            'status' => LaporanStatus::DITOLAK_RT->value,
            'catatan_rt' => 'Lokasi belum ditemukan saat survei siang.',
        ]);

        $response = $this->actingAs($this->warga)
            ->post(route('masyarakat.laporan-saya.peninjauan', $laporan), [
                'alasan_peninjauan' => 'Lampu mati berada tepat di samping pos kamling gang 3.',
                'bukti_peninjauan' => UploadedFile::fake()->image('bukti-baru.jpg'),
            ]);

        $response->assertRedirect(route('masyarakat.laporan-saya.show', $laporan))
            ->assertSessionHas('success');

        $laporan->refresh();
        $this->assertSame(LaporanStatus::DITINJAU_ULANG, $laporan->status);
        $this->assertSame('Lampu mati berada tepat di samping pos kamling gang 3.', $laporan->alasan_peninjauan);
        $this->assertNotNull($laporan->bukti_peninjauan);
        Storage::disk('public')->assertExists($laporan->bukti_peninjauan);

        $this->assertTrue(
            Notifikasi::query()
                ->where('user_id', $this->kades->id)
                ->where('judul', 'like', '%LAP-REV-001%')
                ->exists()
        );

        // Pengajuan kedua kalinya harus ditolak karena dibatasi 1 kali per laporan
        $secondAttempt = $this->actingAs($this->warga)
            ->post(route('masyarakat.laporan-saya.peninjauan', $laporan), [
                'alasan_peninjauan' => 'Mencoba mengajukan peninjauan ulang kedua kalinya.',
            ]);

        $secondAttempt->assertRedirect(route('masyarakat.laporan-saya.show', $laporan))
            ->assertSessionHas('error');
    }

    public function test_peninjauan_ulang_is_blocked_after_7_days_and_when_status_not_final(): void
    {
        $expiredLaporan = Laporan::create([
            'nomor_laporan' => 'LAP-OLD-001',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt->id,
            'judul' => 'Jalan Rusak Lama',
            'deskripsi' => 'Sudah selesai minggu lalu.',
            'latitude' => -7.153,
            'longitude' => 110.143,
            'status' => LaporanStatus::DIVALIDASI_KADES->value,
        ]);

        // Geser timestamp lebih dari 7 hari lalu tanpa menyentuh updated_at otomatis
        Laporan::withoutTimestamps(function () use ($expiredLaporan): void {
            $expiredLaporan->forceFill([
                'created_at' => now()->subDays(10),
                'updated_at' => now()->subDays(8),
            ])->save();
        });
        Activity::query()
            ->where('subject_type', Laporan::class)
            ->where('subject_id', $expiredLaporan->id)
            ->update([
                'created_at' => now()->subDays(8),
                'updated_at' => now()->subDays(8),
            ]);

        $this->actingAs($this->warga)
            ->post(route('masyarakat.laporan-saya.peninjauan', $expiredLaporan), [
                'alasan_peninjauan' => 'Sudah lewat batas waktu 7 hari.',
            ])
            ->assertSessionHas('error');

        $this->assertSame(LaporanStatus::DIVALIDASI_KADES, $expiredLaporan->fresh()->status);

        $activeLaporan = Laporan::create([
            'nomor_laporan' => 'LAP-ACT-001',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt->id,
            'judul' => 'Laporan Masih Baru',
            'deskripsi' => 'Masih menunggu verifikasi.',
            'latitude' => -7.154,
            'longitude' => 110.144,
            'status' => LaporanStatus::BARU->value,
        ]);

        $this->actingAs($this->warga)
            ->post(route('masyarakat.laporan-saya.peninjauan', $activeLaporan), [
                'alasan_peninjauan' => 'Tidak boleh ditinjau ulang saat masih baru.',
            ])
            ->assertSessionHas('error');

        $this->assertSame(LaporanStatus::BARU, $activeLaporan->fresh()->status);
    }

    public function test_other_user_cannot_request_peninjauan_ulang(): void
    {
        $otherWarga = User::factory()->create(['is_active' => true]);
        $otherWarga->assignRole(RoleName::MASYARAKAT->value);

        $laporan = Laporan::create([
            'nomor_laporan' => 'LAP-OWN-001',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt->id,
            'judul' => 'Milik Budi',
            'deskripsi' => 'Laporan milik Budi.',
            'latitude' => -7.155,
            'longitude' => 110.145,
            'status' => LaporanStatus::DITOLAK_RT->value,
        ]);

        $this->actingAs($otherWarga)
            ->post(route('masyarakat.laporan-saya.peninjauan', $laporan), [
                'alasan_peninjauan' => 'Mencoba akses milik warga lain.',
            ])
            ->assertForbidden();
    }
}
