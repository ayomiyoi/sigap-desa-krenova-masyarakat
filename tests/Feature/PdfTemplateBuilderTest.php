<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Livewire\Admin\JenisSuratStudio;
use App\Livewire\Admin\JenisSuratTable;
use App\Models\JenisSurat;
use App\Models\Surat;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\HtmlSanitizerService;
use App\Services\PdfTemplateImporterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PdfTemplateBuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Wilayah $rt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PengaturanSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $this->rt = Wilayah::create([
            'tipe' => 'rt',
            'nama' => 'RT 01',
            'kode' => 'RT-01',
        ]);
    }

    public function test_admin_can_upload_pdf_convert_to_visual_dompdf_template_and_sanitize_html(): void
    {
        Storage::fake('public');

        $pdfBinary = Pdf::loadHTML('
            <html><body>
                <p style="text-align:center;"><strong>PEMERINTAH KABUPATEN CONTOH</strong><br>KECAMATAN CONTOH<br>KANTOR KEPALA DESA CONTOH</p>
                <hr>
                <p style="text-align:center;"><strong>SURAT KETERANGAN USAHA</strong><br>Nomor: 517 / 001 / DS / 2026</p>
                <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
                <p>Nama Lengkap : ......................</p>
                <p>NIK : ......................</p>
                <p>Nama Usaha : [Nama Usaha]</p>
                <p>Bidang Usaha : ......................</p>
                <p>Keperluan : {keperluan}</p>
                <p>Demikian surat keterangan usaha ini dibuat untuk digunakan sebagaimana mestinya.</p>
                <p>Kepala Desa Contoh</p>
            </body></html>
        ')->output();

        $uploadedPdf = UploadedFile::fake()->createWithContent('contoh-sku.pdf', $pdfBinary);

        Livewire::actingAs($this->admin)
            ->test(JenisSuratStudio::class)
            ->set('pdfUpload', $uploadedPdf)
            ->assertDispatched('sigap-studio-set-html')
            ->assertDispatched('sigap-toast', type: 'success')
            ->assertSet('kode_klasifikasi', '517')
            ->assertSet('useBiodataTable', false)
            ->call('saveStudio', '<p>Usaha milik <strong>[[warga_nama]]</strong> bernama [[isian:nama_usaha]] untuk [[isian:keperluan]].</p><script>alert("xss")</script>')
            ->assertRedirect(route('admin.jenis-surat.index'));

        $jenis = JenisSurat::where('nama', 'Surat Keterangan Usaha')->firstOrFail();

        $this->assertSame('517', $jenis->kode_klasifikasi);
        $this->assertNotNull($jenis->source_pdf_path);
        Storage::disk('public')->assertExists($jenis->source_pdf_path);

        // XSS tag dibersihkan & token visual tersimpan rapi tanpa syntax kode Blade
        $this->assertStringNotContainsString('<script>', (string) $jenis->template_html);
        $this->assertStringContainsString('[[warga_nama]]', (string) $jenis->template_html);
        $this->assertStringContainsString('[[isian:nama_usaha]]', (string) $jenis->template_html);
        $this->assertFalse($jenis->effectiveTemplateSettings()['use_biodata_table']);

        $fieldKeys = collect($jenis->effectiveFormFields())->pluck('key')->all();
        $this->assertContains('nama_usaha', $fieldKeys);
        $this->assertContains('keperluan', $fieldKeys);
    }

    public function test_admin_studio_and_table_modal_render_real_live_dompdf_and_import_pdf(): void
    {
        Storage::fake('public');

        $pdfBinary = Pdf::loadHTML('
            <html><body>
                <p>SURAT KETERANGAN DOMISILI</p>
                <p>Nama : [Nama Warga]</p>
                <p>Lama Tinggal : ...............</p>
                <p>Keperluan : ...............</p>
            </body></html>
        ')->output();
        $uploadedPdf = UploadedFile::fake()->createWithContent('domisili.pdf', $pdfBinary);

        Livewire::actingAs($this->admin)
            ->test(JenisSuratTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Surat Domisili Kilat')
            ->set('pdfTemplateFile', $uploadedPdf)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('sigap-toast', type: 'success');

        $jenis = JenisSurat::where('nama', 'Surat Domisili Kilat')->firstOrFail();
        $this->assertNotEmpty($jenis->template_html);

        // Endpoint live preview studio Admin menghasilkan binary PDF valid
        $liveStudioPdf = $this->actingAs($this->admin)
            ->post(route('admin.jenis-surat.preview-live'), [
                'jenis_id' => $jenis->id,
                'nama' => 'Surat Domisili Kilat',
                'kode_klasifikasi' => '470',
                'template_html' => '<p>Menerangkan bahwa [[warga_nama]] tinggal selama [[isian:lama_tinggal]].</p>',
                'sample_pemohon' => ['nama' => 'Andi Wijaya'],
                'sample_isian' => ['lama_tinggal' => '12 Tahun'],
            ]);

        $liveStudioPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $liveStudioPdf->getContent());

        // Endpoint preview PDF jenis tersimpan menghasilkan binary PDF valid
        $savedPreview = $this->actingAs($this->admin)
            ->get(route('admin.jenis-surat.preview-pdf', $jenis));
        $savedPreview->assertOk();
        $this->assertStringStartsWith('%PDF-', $savedPreview->getContent());

        // Halaman edit visual studio dapat diakses Admin dan menampilkan UI editor tanpa kode mentah
        $this->actingAs($this->admin)
            ->get(route('admin.jenis-surat.edit', $jenis))
            ->assertOk()
            ->assertSee('Editor Visual Naskah DomPDF')
            ->assertSee('Pratinjau PDF Real (Live DomPDF)');
    }

    public function test_other_user_can_type_form_preview_real_live_dompdf_submit_and_check_submitted_data_and_pdf(): void
    {
        $wargaUser = User::factory()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina@sigap.test',
            'rt_id' => $this->rt->id,
            'is_active' => true,
        ]);
        $wargaUser->assignRole(RoleName::MASYARAKAT->value);

        $jenis = JenisSurat::create([
            'nama' => 'Surat Keterangan Usaha Mandiri',
            'slug' => 'sku-mandiri',
            'kode_klasifikasi' => '517',
            'deskripsi' => 'Surat keterangan kepemilikan usaha produktif.',
            'persyaratan' => ['Fotokopi KTP'],
            'template_html' => '<p>Menerangkan bahwa <strong>[[warga_nama]]</strong> (NIK: [[warga_nik]]) memiliki usaha <strong>[[isian:nama_usaha]]</strong> untuk keperluan [[isian:keperluan]].</p>',
            'form_fields' => [
                [
                    'key' => 'nama_usaha',
                    'label' => 'Nama Usaha',
                    'type' => 'text',
                    'required' => true,
                    'placeholder' => 'Nama toko/usaha',
                ],
                [
                    'key' => 'keperluan',
                    'label' => 'Keperluan / Tujuan',
                    'type' => 'text',
                    'required' => true,
                    'placeholder' => 'Tujuan pengajuan',
                ],
            ],
            'template_settings' => [
                'use_kop_desa' => true,
                'use_header_judul' => true,
                'use_biodata_table' => false,
                'use_ttd_kades' => true,
                'paper_size' => 'a4',
            ],
            'aktif' => true,
        ]);

        // 1. User non-admin membuka katalog layanan & halaman form
        $this->actingAs($wargaUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('masyarakat.dashboard'));

        $this->actingAs($wargaUser)
            ->get(route('surat.layanan.index'))
            ->assertOk()
            ->assertSee('Surat Keterangan Usaha Mandiri');

        $this->actingAs($wargaUser)
            ->get(route('surat.layanan.create', $jenis))
            ->assertOk()
            ->assertSee('Nama Usaha')
            ->assertSee('Pratinjau PDF Real Asli (Live DomPDF)');

        // 2. User mengetikkan data di form & memicu pratinjau PDF Real Live dari DomPDF
        $livePdfResponse = $this->actingAs($wargaUser)
            ->post(route('surat.layanan.preview-live'), [
                'jenis_surat_id' => $jenis->id,
                'rt_id' => $this->rt->id,
                'pemohon' => [
                    'nama' => 'Rina Kartika Sari',
                    'nik' => '3301020304050007',
                ],
                'isian' => [
                    'nama_usaha' => 'Bakmi Jawa Mbak Rina',
                    'keperluan' => 'Pengajuan Modal KUR Bank',
                ],
            ]);

        $livePdfResponse->assertOk();
        $livePdfBytes = $livePdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $livePdfBytes);

        // Pastikan teks hasil ketikan user benar-benar tercetak di PDF asli DomPDF
        $tmpPdf = tempnam(sys_get_temp_dir(), 'sigap_live_');
        file_put_contents($tmpPdf, $livePdfBytes);
        $extractedLiveText = app(PdfTemplateImporterService::class)->extractTextFromFile($tmpPdf);
        @unlink($tmpPdf);

        $this->assertStringContainsString('Rina Kartika Sari', $extractedLiveText);
        $this->assertStringContainsString('Bakmi Jawa Mbak Rina', $extractedLiveText);
        $this->assertStringContainsString('Pengajuan Modal KUR Bank', $extractedLiveText);

        // 3. User mengirim pengajuan surat dan memeriksa halaman hasil beserta PDF asli & data terkirim
        $storeResponse = $this->actingAs($wargaUser)
            ->post(route('surat.layanan.store', $jenis), [
                'rt_id' => $this->rt->id,
                'pemohon' => [
                    'nama' => 'Rina Kartika Sari',
                    'nik' => '3301020304050007',
                    'pekerjaan' => 'Pedagang',
                    'alamat' => 'Jl. Anggrek No. 12',
                ],
                'isian' => [
                    'nama_usaha' => 'Bakmi Jawa Mbak Rina',
                    'keperluan' => 'Pengajuan Modal KUR Bank',
                ],
            ]);

        $surat = Surat::latest('id')->firstOrFail();
        $storeResponse->assertRedirect(route('surat.layanan.show', $surat));
        $storeResponse->assertSessionHas('success');
        $this->assertSame(SuratStatus::DIAJUKAN, $surat->status);

        // Halaman cek data & PDF terkirim menampilkan seluruh data form yang sudah dikirim + iframe PDF DomPDF
        $this->actingAs($wargaUser)
            ->get(route('surat.layanan.show', $surat))
            ->assertOk()
            ->assertSee('Rina Kartika Sari')
            ->assertSee('Bakmi Jawa Mbak Rina')
            ->assertSee('Pengajuan Modal KUR Bank')
            ->assertSee(route('surat.layanan.pdf', $surat), false);

        // Endpoint PDF surat terkirim merender PDF asli DomPDF berisi data terkirim
        $submittedPdf = $this->actingAs($wargaUser)
            ->get(route('surat.layanan.pdf', $surat));
        $submittedPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $submittedPdf->getContent());

        // Admin juga dapat mengecek surat yang masuk lengkap dengan data terkirim & pratinjau PDF DomPDF
        $this->actingAs($this->admin)
            ->get(route('admin.surat.show', $surat))
            ->assertOk()
            ->assertSee('Bakmi Jawa Mbak Rina')
            ->assertSee(route('admin.surat.preview', $surat), false);
    }

    public function test_negative_paths_invalid_upload_missing_required_fields_and_cross_user_access(): void
    {
        $userA = User::factory()->create(['is_active' => true]);
        $userA->assignRole(RoleName::MASYARAKAT->value);

        $userB = User::factory()->create(['is_active' => true]);
        $userB->assignRole(RoleName::MASYARAKAT->value);

        $jenis = JenisSurat::create([
            'nama' => 'Surat Khusus',
            'slug' => 'surat-khusus',
            'form_fields' => [
                ['key' => 'tujuan', 'label' => 'Tujuan', 'type' => 'text', 'required' => true],
            ],
            'aktif' => true,
        ]);

        // 1. Non-admin dilarang akses preview live Studio Admin
        $this->actingAs($userA)
            ->post(route('admin.jenis-surat.preview-live'), ['nama' => 'Hack'])
            ->assertForbidden();

        // 2. Upload file bukan PDF ditolak
        $fakeTxt = UploadedFile::fake()->create('bukan-pdf.txt', 10, 'text/plain');
        Livewire::actingAs($this->admin)
            ->test(JenisSuratStudio::class)
            ->set('pdfUpload', $fakeTxt)
            ->assertHasErrors('pdfUpload');

        // 3. Wajib isi field dinamis ketika submit
        $this->actingAs($userA)
            ->post(route('surat.layanan.store', $jenis), [
                'rt_id' => $this->rt->id,
                'pemohon' => ['nama' => 'Pemohon A'],
                'isian' => ['tujuan' => ''],
            ])
            ->assertSessionHasErrors('isian.tujuan');

        // 4. User B tidak boleh memeriksa atau mengunduh PDF surat milik User A
        $suratA = Surat::create([
            'user_id' => $userA->id,
            'jenis_surat_id' => $jenis->id,
            'rt_id' => $this->rt->id,
            'data_isian' => ['tujuan' => 'Rahasia'],
            'status' => SuratStatus::DIAJUKAN,
        ]);

        $this->actingAs($userB)
            ->get(route('surat.layanan.show', $suratA))
            ->assertForbidden();

        $this->actingAs($userB)
            ->get(route('surat.layanan.pdf', $suratA))
            ->assertForbidden();

        // 5. Sanitasi HTML menghapus tag dan atribut event berbahaya
        $clean = app(HtmlSanitizerService::class)->sanitize(
            '<p onclick="evil()">Halo <strong onmouseover="steal()">[[warga_nama]]</strong></p><script>bad()</script><iframe src="https://evil.test"></iframe>'
        );
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onmouseover', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringContainsString('[[warga_nama]]', $clean);
    }
}
