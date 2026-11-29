<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\Keluarga;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Services\SuratService;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuratPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private JenisSurat $jenis;

    private Surat $surat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PengaturanSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $rt = Wilayah::create([
            'tipe' => 'rt',
            'nama' => 'RT 01',
            'kode' => 'RT-01',
        ]);

        $keluarga = Keluarga::create([
            'no_kk' => '3301010101011001',
            'rt_id' => $rt->id,
            'alamat' => 'Jl. Melati No. 5',
        ]);

        $pemohon = User::factory()->create([
            'name' => 'Budi Warga',
            'email' => 'budi.warga@sigap.test',
            'rt_id' => $rt->id,
        ]);
        $pemohon->assignRole(RoleName::MASYARAKAT->value);

        Warga::create([
            'user_id' => $pemohon->id,
            'keluarga_id' => $keluarga->id,
            'rt_id' => $rt->id,
            'nik' => '3301010101012002',
            'nama_lengkap' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1992-05-12',
            'tempat_lahir' => 'Semarang',
            'agama' => 'Islam',
            'pekerjaan' => 'Wiraswasta',
            'alamat' => 'Jl. Melati No. 5',
        ]);

        $this->jenis = JenisSurat::create([
            'nama' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'kode_klasifikasi' => '470',
            'template_isi' => 'Menerangkan bahwa {{ $warga->nama }} berdomisili tetap untuk {{ $data_isian.keperluan }}.',
            'aktif' => true,
        ]);

        $this->surat = Surat::create([
            'user_id' => $pemohon->id,
            'jenis_surat_id' => $this->jenis->id,
            'rt_id' => $rt->id,
            'data_isian' => ['keperluan' => 'Pembuatan Rekening Bank'],
            'status' => SuratStatus::DIAJUKAN,
        ]);
    }

    public function test_surat_service_generates_formatted_auto_increment_number_per_year(): void
    {
        $service = app(SuratService::class);
        $year = (int) now()->year;

        $nomor1 = $service->generateNomor($this->jenis, $year);
        $nomor2 = $service->generateNomor($this->jenis, $year);

        $this->assertSame("470/0001/DS-CONTOH/{$year}", $nomor1);
        $this->assertSame("470/0002/DS-CONTOH/{$year}", $nomor2);

        $this->assertDatabaseHas('surat_penomoran', [
            'jenis_surat_id' => $this->jenis->id,
            'tahun' => $year,
            'counter' => 2,
        ]);
    }

    public function test_admin_can_generate_preview_and_download_surat_pdf(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->get(route('admin.surat.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.surat.show', $this->surat))->assertOk();

        // Preview stream sebelum digenerate mengembalikan PDF header inline
        $previewResponse = $this->actingAs($this->admin)->get(route('admin.surat.preview', $this->surat));
        $previewResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $previewResponse->getContent());

        // Generate & simpan PDF
        $this->actingAs($this->admin)
            ->post(route('admin.surat.generate', $this->surat))
            ->assertRedirect(route('admin.surat.show', $this->surat))
            ->assertSessionHas('success');

        $this->surat->refresh();
        $year = (int) now()->year;

        $this->assertSame("470/0001/DS-CONTOH/{$year}", $this->surat->nomor_surat);
        $this->assertSame("surat/470-0001-DS-CONTOH-{$year}.pdf", $this->surat->file_pdf);
        Storage::disk('public')->assertExists($this->surat->file_pdf);

        $bytes = Storage::disk('public')->get($this->surat->file_pdf);
        $this->assertStringStartsWith('%PDF-', $bytes);

        // Download memiliki header attachment
        $downloadResponse = $this->actingAs($this->admin)->get(route('admin.surat.download', $this->surat));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResponse->headers->get('Content-Disposition'));
    }

    public function test_download_uncreated_pdf_returns_404_and_non_admin_is_forbidden(): void
    {
        Storage::fake('public');

        // Negative path: file PDF belum digenerate
        $this->actingAs($this->admin)
            ->get(route('admin.surat.download', $this->surat))
            ->assertNotFound();

        // Negative path: non-admin ditolak
        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)
            ->post(route('admin.surat.generate', $this->surat))
            ->assertForbidden();
    }
}
