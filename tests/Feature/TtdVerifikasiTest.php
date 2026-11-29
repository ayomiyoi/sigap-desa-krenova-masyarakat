<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Livewire\Admin\UserTable;
use App\Models\JenisSurat;
use App\Models\Surat;
use App\Models\SuratVerifikasi;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Services\SuratService;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TtdVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kades;

    private Surat $surat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PengaturanSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);

        $this->kades = User::factory()->create([
            'name' => 'H. Sudirman',
            'email' => 'kades@sigap.test',
            'is_active' => true,
        ]);
        $this->kades->assignRole(RoleName::KEPALA_DESA->value);

        $wargaUser = User::factory()->create(['name' => 'Siti Aminah']);
        $wargaUser->assignRole(RoleName::MASYARAKAT->value);

        Warga::create([
            'user_id' => $wargaUser->id,
            'rt_id' => $rt->id,
            'nik' => '3301010101013003',
            'nama_lengkap' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1995-03-20',
            'alamat' => 'Jl. Kenanga No. 8',
        ]);

        $jenis = JenisSurat::create([
            'nama' => 'Surat Keterangan Usaha',
            'slug' => 'sku',
            'kode_klasifikasi' => '517',
            'aktif' => true,
        ]);

        $this->surat = Surat::create([
            'user_id' => $wargaUser->id,
            'jenis_surat_id' => $jenis->id,
            'rt_id' => $rt->id,
            'data_isian' => ['keperluan' => 'Izin UMKM'],
            'status' => SuratStatus::DIAJUKAN,
        ]);
    }

    public function test_kades_ttd_upload_renders_only_for_diterbitkan_and_qr_verifies_valid_document(): void
    {
        Storage::fake('public');

        // Upload TTD lewat controller edit/update
        $ttdFile = UploadedFile::fake()->image('ttd-kades.png', 240, 120);

        $this->actingAs($this->admin)->put(route('admin.users.update', $this->kades), [
            'name' => $this->kades->name,
            'email' => $this->kades->email,
            'role' => RoleName::KEPALA_DESA->value,
            'is_active' => 1,
            'ttd' => $ttdFile,
        ])->assertRedirect(route('admin.users.index'));

        $this->kades->refresh();
        $this->assertNotNull($this->kades->ttd_path);
        $this->assertStringStartsWith('ttd/', $this->kades->ttd_path);
        Storage::disk('public')->assertExists($this->kades->ttd_path);

        $service = app(SuratService::class);

        // Status DIAJUKAN TIDAK boleh menampilkan TTD maupun QR
        $draftViewData = $service->buildViewData($this->surat);
        $this->assertNull($draftViewData['ttdBase64']);
        $this->assertNull($draftViewData['qrSvgBase64']);

        // Ubah status menjadi DITERBITKAN -> wajib tampilkan TTD + QR + PDF valid
        $this->surat->update([
            'status' => SuratStatus::DITERBITKAN,
            'tanggal_terbit' => now(),
        ]);

        $publishedViewData = $service->buildViewData($this->surat->fresh());
        $this->assertNotNull($publishedViewData['ttdBase64']);
        $this->assertStringStartsWith('data:image/png;base64,', $publishedViewData['ttdBase64']);
        $this->assertNotNull($publishedViewData['qrSvgBase64']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $publishedViewData['qrSvgBase64']);

        $pdfPath = $service->generatePdf($this->surat->fresh());
        Storage::disk('public')->assertExists($pdfPath);
        $this->assertStringStartsWith('%PDF-', Storage::disk('public')->get($pdfPath));

        // Halaman verifikasi publik mengembalikan SAH & mencatat scan
        $verifikasi = SuratVerifikasi::where('surat_id', $this->surat->id)->firstOrFail();

        $this->get(route('verifikasi.show', ['token' => $verifikasi->token]))
            ->assertOk()
            ->assertSee('SAH')
            ->assertSee($this->surat->fresh()->nomor_surat)
            ->assertSee('S*** A*****')
            ->assertDontSee('Siti Aminah');

        $verifikasi->refresh();
        $this->assertNotNull($verifikasi->scanned_at);
        $this->assertSame('127.0.0.1', $verifikasi->ip_address);

        // Scan kedua dari IP berbeda mencatat peringatan ke log
        Log::spy();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.10.25'])
            ->get(route('verifikasi.show', ['token' => $verifikasi->token]))
            ->assertOk()
            ->assertSee('SAH');

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_livewire_ttd_upload_remove_and_invalid_token_or_mime(): void
    {
        Storage::fake('public');

        // Negative path: token QR tidak dikenal
        $this->get(route('verifikasi.show', ['token' => 'token-tidak-valid']))
            ->assertOk()
            ->assertSee('Surat tidak ditemukan');

        // Livewire upload & remove TTD untuk kepala_desa
        $ttd = UploadedFile::fake()->image('ttd-livewire.png', 200, 100);
        Livewire::actingAs($this->admin)
            ->test(UserTable::class)
            ->call('openEditModal', $this->kades->id)
            ->set('ttdFile', $ttd)
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $this->kades->refresh();
        $this->assertNotNull($this->kades->ttd_path);
        Storage::disk('public')->assertExists($this->kades->ttd_path);

        // Hapus TTD
        $oldPath = $this->kades->ttd_path;
        Livewire::actingAs($this->admin)
            ->test(UserTable::class)
            ->call('openEditModal', $this->kades->id)
            ->call('removeTtd')
            ->assertDispatched('sigap-toast', type: 'info');

        $this->assertNull($this->kades->fresh()->ttd_path);
        Storage::disk('public')->assertMissing($oldPath);

        // Negative path: upload mime terlarang ditolak validasi
        $badTtd = UploadedFile::fake()->create('ttd.pdf', 100, 'application/pdf');
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->kades), [
            'name' => $this->kades->name,
            'email' => $this->kades->email,
            'role' => RoleName::KEPALA_DESA->value,
            'ttd' => $badTtd,
        ])->assertSessionHasErrors('ttd');
    }
}
