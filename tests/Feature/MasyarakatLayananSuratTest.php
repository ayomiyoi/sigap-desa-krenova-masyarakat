<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\JenisSuratSeeder;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasyarakatLayananSuratTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $otherWarga;

    private User $admin;

    private Wilayah $rt;

    private JenisSurat $jenisDomisili;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            PengaturanSeeder::class,
            WilayahSeeder::class,
            JenisSuratSeeder::class,
        ]);

        $this->rt = Wilayah::where('kode', 'RT-01')->firstOrFail();
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $this->warga = User::factory()->create([
            'name' => 'Siti Warga',
            'rt_id' => $this->rt->id,
            'is_active' => true,
        ]);
        $this->warga->assignRole(RoleName::MASYARAKAT->value);

        $this->otherWarga = User::factory()->create([
            'name' => 'Warga Lain',
            'rt_id' => $this->rt->id,
            'is_active' => true,
        ]);
        $this->otherWarga->assignRole(RoleName::MASYARAKAT->value);

        $this->jenisDomisili = JenisSurat::where('slug', 'surat-keterangan-domisili')->firstOrFail();
    }

    public function test_katalog_and_persyaratan_pages_display_active_jenis_surat_and_search(): void
    {
        JenisSurat::create([
            'nama' => 'Surat Nonaktif',
            'slug' => 'surat-nonaktif',
            'aktif' => false,
        ]);

        $this->actingAs($this->warga)
            ->get(route('masyarakat.surat.index', ['q' => 'Domisili']))
            ->assertOk()
            ->assertSee('Surat Keterangan Domisili')
            ->assertDontSee('Surat Keterangan Usaha')
            ->assertDontSee('Surat Nonaktif');

        $this->actingAs($this->warga)
            ->get(route('masyarakat.surat.persyaratan', $this->jenisDomisili))
            ->assertOk()
            ->assertSee('Fotokopi KTP')
            ->assertSee('Fotokopi Kartu Keluarga')
            ->assertSee('Checklist Kelengkapan Persyaratan');
    }

    public function test_submission_fails_when_required_persyaratan_files_or_nik_are_missing(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->warga)
            ->post(route('masyarakat.surat.store', $this->jenisDomisili), [
                'rt_id' => $this->rt->id,
                'pemohon' => [
                    'nama' => 'Siti Warga',
                    'nik' => '',
                    'alamat' => '',
                ],
                'isian' => [
                    'lama_tinggal' => '5 Tahun',
                    'keperluan' => 'Administrasi Bank',
                ],
            ]);

        $response->assertSessionHasErrors([
            'pemohon.nik',
            'pemohon.alamat',
            'checklist',
            'berkas',
        ]);

        $this->assertDatabaseCount('surat', 0);
    }

    public function test_warga_can_submit_surat_with_checklist_and_private_persyaratan_files(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->warga)
            ->post(route('masyarakat.surat.store', $this->jenisDomisili), [
                'rt_id' => $this->rt->id,
                'pemohon' => [
                    'nama' => 'Siti Warga',
                    'nik' => '3301010101010009',
                    'tempat_lahir' => 'Semarang',
                    'tanggal_lahir' => '1994-03-15',
                    'jenis_kelamin' => 'P',
                    'agama' => 'Islam',
                    'pekerjaan' => 'Karyawan Swasta',
                    'alamat' => 'Jl. Melati No. 8',
                ],
                'isian' => [
                    'lama_tinggal' => '6 Tahun',
                    'keperluan' => 'Pembukaan Rekening Bank',
                ],
                'checklist' => [
                    0 => '1',
                    1 => '1',
                ],
                'berkas' => [
                    0 => UploadedFile::fake()->image('ktp.jpg'),
                    1 => UploadedFile::fake()->create('kk.pdf', 200, 'application/pdf'),
                ],
            ]);

        $surat = Surat::latest('id')->firstOrFail();
        $response->assertRedirect(route('masyarakat.pengajuan.show', $surat))
            ->assertSessionHas('success');

        $this->assertSame(SuratStatus::DIAJUKAN, $surat->status);
        $this->assertStringStartsWith('SRT-', (string) ($surat->data_isian['_nomor_pengajuan'] ?? ''));

        $berkas = $surat->data_isian['_berkas'] ?? [];
        $this->assertCount(2, $berkas);
        Storage::disk('local')->assertExists($berkas[0]['path']);
        Storage::disk('local')->assertExists($berkas[1]['path']);

        $this->assertTrue(
            Notifikasi::query()->where('user_id', $this->admin->id)->exists()
        );

        // Pemilik dapat mengunduh berkas privat, warga lain dilarang
        $this->actingAs($this->warga)
            ->get(route('masyarakat.pengajuan.berkas', ['surat' => $surat, 'index' => 0]))
            ->assertOk();

        $this->actingAs($this->otherWarga)
            ->get(route('masyarakat.pengajuan.berkas', ['surat' => $surat, 'index' => 0]))
            ->assertForbidden();
    }

    public function test_warga_can_revise_and_resubmit_draft_pengajuan(): void
    {
        Storage::fake('local');
        $pathKtp = UploadedFile::fake()->image('ktp.jpg')->store("surat-persyaratan/{$this->warga->id}", 'local');
        $pathKk = UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf')->store("surat-persyaratan/{$this->warga->id}", 'local');

        $surat = Surat::create([
            'user_id' => $this->warga->id,
            'jenis_surat_id' => $this->jenisDomisili->id,
            'rt_id' => $this->rt->id,
            'data_isian' => [
                'lama_tinggal' => '2 Tahun',
                'keperluan' => 'Berkas Lama',
                '_nomor_pengajuan' => 'SRT-20261201-0001',
                '_pemohon' => [
                    'nama' => 'Siti Warga',
                    'nik' => '3301010101010009',
                    'alamat' => 'Jl. Melati No. 8',
                ],
                '_berkas' => [
                    0 => ['persyaratan' => 'Fotokopi KTP', 'path' => $pathKtp, 'original_name' => 'ktp.jpg'],
                    1 => ['persyaratan' => 'Fotokopi Kartu Keluarga', 'path' => $pathKk, 'original_name' => 'kk.pdf'],
                ],
            ],
            'status' => SuratStatus::DRAFT,
            'catatan_kades' => 'Mohon perbaiki tujuan keperluan surat agar lebih spesifik.',
        ]);

        $this->actingAs($this->warga)
            ->get(route('masyarakat.pengajuan.show', $surat))
            ->assertOk()
            ->assertSee('Perbaiki &amp; Kirim Ulang', false)
            ->assertSee('Mohon perbaiki tujuan keperluan surat agar lebih spesifik.');

        $this->actingAs($this->warga)
            ->get(route('masyarakat.pengajuan.edit', $surat))
            ->assertOk();

        $this->actingAs($this->warga)
            ->put(route('masyarakat.pengajuan.update', $surat), [
                'rt_id' => $this->rt->id,
                'pemohon' => [
                    'nama' => 'Siti Warga',
                    'nik' => '3301010101010009',
                    'alamat' => 'Jl. Melati No. 8',
                ],
                'isian' => [
                    'lama_tinggal' => '5 Tahun',
                    'keperluan' => 'Pendaftaran Beasiswa Anak',
                ],
                'checklist' => [0 => '1', 1 => '1'],
            ])
            ->assertRedirect(route('masyarakat.pengajuan.show', $surat));

        $surat->refresh();
        $this->assertSame(SuratStatus::DIAJUKAN, $surat->status);
        $this->assertSame('Pendaftaran Beasiswa Anak', $surat->data_isian['keperluan']);
    }

    public function test_pdf_download_and_arsip_only_allow_diterbitkan_and_enforce_ownership(): void
    {
        Storage::fake('public');

        $diajukan = Surat::create([
            'user_id' => $this->warga->id,
            'jenis_surat_id' => $this->jenisDomisili->id,
            'rt_id' => $this->rt->id,
            'data_isian' => ['lama_tinggal' => '5 Tahun', 'keperluan' => 'Bank'],
            'status' => SuratStatus::DIAJUKAN,
        ]);

        // Belum diterbitkan -> tombol unduh tidak tersedia dan endpoint PDF ditolak
        $this->actingAs($this->warga)
            ->get(route('masyarakat.pengajuan.show', $diajukan))
            ->assertOk()
            ->assertDontSee('Unduh Surat Resmi (PDF)');

        $this->actingAs($this->warga)
            ->get(route('masyarakat.pengajuan.pdf', $diajukan))
            ->assertForbidden();

        // Diterbitkan -> masuk Arsip dan PDF bisa diunduh oleh pemiliknya saja
        $terbit = Surat::create([
            'user_id' => $this->warga->id,
            'jenis_surat_id' => $this->jenisDomisili->id,
            'rt_id' => $this->rt->id,
            'nomor_surat' => '470/0009/DS-CONTOH/2026',
            'data_isian' => ['lama_tinggal' => '5 Tahun', 'keperluan' => 'Bank'],
            'status' => SuratStatus::DITERBITKAN,
            'tanggal_terbit' => now(),
        ]);

        $this->actingAs($this->warga)
            ->get(route('masyarakat.arsip.index'))
            ->assertOk()
            ->assertSee('470/0009/DS-CONTOH/2026');

        $pdfResponse = $this->actingAs($this->warga)
            ->get(route('masyarakat.pengajuan.pdf', $terbit));
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->streamedContent());

        // Cross-user & non-masyarakat role guard
        $this->actingAs($this->otherWarga)
            ->get(route('masyarakat.pengajuan.pdf', $terbit))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('masyarakat.surat.index'))
            ->assertForbidden();
    }
}
