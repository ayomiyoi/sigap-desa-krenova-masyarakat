<?php

namespace Tests\Feature\Kades;

use App\Enums\SuratStatus;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\SuratVerifikasi;
use App\Models\User;
use App\Services\PdfTemplateImporterService;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class KadesSuratTest extends TestCase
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

    public function test_kades_can_approve_and_reject_surat(): void
    {
        $menunggu = Surat::where('status', SuratStatus::MENUNGGU_KADES->value)->firstOrFail();

        $this->actingAs($this->kades)
            ->get(route('kades.surat.show', $menunggu))
            ->assertOk()
            ->assertSee('•••• •••• 9001')
            ->assertDontSee('3301010101019001');

        // Preview PDF stream valid
        $preview = $this->actingAs($this->kades)->get(route('kades.surat.preview', $menunggu));
        $preview->assertOk();
        $this->assertStringStartsWith('%PDF-', $preview->getContent());

        // Approve
        $this->actingAs($this->kades)
            ->post(route('kades.surat.approve', $menunggu))
            ->assertRedirect(route('kades.surat.show', $menunggu))
            ->assertSessionHas('success');

        $this->assertSame(SuratStatus::DISETUJUI_KADES, $menunggu->fresh()->status);

        // Test reject surat menunggu lainnya
        $suratReject = $menunggu->replicate();
        $suratReject->nomor_surat = null;
        $suratReject->file_pdf = null;
        $suratReject->status = SuratStatus::MENUNGGU_KADES;
        $suratReject->save();

        $this->actingAs($this->kades)
            ->post(route('kades.surat.reject', $suratReject), [
                'catatan_kades' => 'Data lampiran pengantar RT tidak sesuai dengan alamat tinggal saat ini.',
                'mode' => 'tolak',
            ])
            ->assertRedirect(route('kades.surat.show', $suratReject));

        $this->assertSame(SuratStatus::DITOLAK_KADES, $suratReject->fresh()->status);
        $this->assertTrue(Activity::where('log_name', 'kades_surat')->where('subject_id', $suratReject->id)->exists());
    }

    public function test_kades_terbitkan_requires_ttd_and_generates_pdf_with_qr_verification(): void
    {
        $disetujui = Surat::where('status', SuratStatus::DISETUJUI_KADES->value)->firstOrFail();

        // Negative path: gagal terbitkan sebelum upload TTD
        $this->actingAs($this->kades)
            ->post(route('kades.surat.terbitkan', $disetujui))
            ->assertSessionHas('error');

        $this->assertSame(SuratStatus::DISETUJUI_KADES, $disetujui->fresh()->status);

        // Upload TTD di profil Kades
        $ttdFile = UploadedFile::fake()->image('ttd-kades.png', 220, 100);
        $this->actingAs($this->kades)
            ->put(route('kades.profil.update'), [
                'name' => $this->kades->name,
                'email' => $this->kades->email,
                'ttd' => $ttdFile,
            ])
            ->assertSessionHasNoErrors();

        $this->kades->refresh();
        $this->assertNotNull($this->kades->ttd_path);
        Storage::disk('public')->assertExists($this->kades->ttd_path);

        // Terbitkan surat
        $this->actingAs($this->kades)
            ->post(route('kades.surat.terbitkan', $disetujui))
            ->assertRedirect(route('kades.surat.show', $disetujui))
            ->assertSessionHas('success');

        $disetujui->refresh();
        $this->assertSame(SuratStatus::DITERBITKAN, $disetujui->status);
        $this->assertNotNull($disetujui->nomor_surat);
        $this->assertNotNull($disetujui->file_pdf);
        Storage::disk('public')->assertExists($disetujui->file_pdf);

        $pdfBytes = Storage::disk('public')->get($disetujui->file_pdf);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);

        // QR token ter-create & verifikasi publik menghasilkan SAH
        $verifikasi = SuratVerifikasi::where('surat_id', $disetujui->id)->firstOrFail();
        $this->get(route('verifikasi.show', ['token' => $verifikasi->token]))
            ->assertOk()
            ->assertSee('SAH')
            ->assertSee($disetujui->nomor_surat);

        // Verifikasi PDF juga memuat teks surat
        $tmpPdf = tempnam(sys_get_temp_dir(), 'kades_pdf_');
        file_put_contents($tmpPdf, $pdfBytes);
        $text = app(PdfTemplateImporterService::class)->extractTextFromFile($tmpPdf);
        @unlink($tmpPdf);
        $this->assertStringContainsString($disetujui->nomor_surat, $text);

        // Notifikasi warga terkirim & ActivityLog tercatat
        $this->assertTrue(Notifikasi::where('user_id', $disetujui->user_id)->where('judul', 'Surat Resmi Telah Diterbitkan')->exists());
        $this->assertTrue(Activity::where('log_name', 'kades_surat')->where('subject_id', $disetujui->id)->exists());
    }

    public function test_kades_surat_revisi_mode_tabs_and_download_guard(): void
    {
        $menunggu = Surat::where('status', SuratStatus::MENUNGGU_KADES->value)->firstOrFail();

        // Negative path: unduh sebelum file PDF diterbitkan gagal 404
        $this->actingAs($this->kades)
            ->get(route('kades.surat.download', $menunggu))
            ->assertNotFound();

        // Negative path: catatan revisi terlalu pendek
        $this->actingAs($this->kades)
            ->post(route('kades.surat.reject', $menunggu), ['catatan_kades' => 'Pendek'])
            ->assertSessionHasErrors('catatan_kades');

        // Mode revisi mengembalikan status ke DRAFT
        $this->actingAs($this->kades)
            ->post(route('kades.surat.reject', $menunggu), [
                'catatan_kades' => 'Mohon lengkapi alamat usaha lengkap sesuai domisili RT setempat.',
                'mode' => 'revisi',
            ])
            ->assertRedirect(route('kades.surat.show', $menunggu));

        $this->assertSame(SuratStatus::DRAFT, $menunggu->fresh()->status);

        // Tabs index bekerja
        $this->actingAs($this->kades)->get(route('kades.surat.index', ['tab' => 'diterbitkan']))->assertOk();
        $this->actingAs($this->kades)->get(route('kades.surat.index', ['tab' => 'disetujui']))->assertOk();

        // Unduh surat diterbitkan dari seeder berhasil
        $terbit = Surat::where('status', SuratStatus::DITERBITKAN->value)->firstOrFail();
        $this->actingAs($this->kades)
            ->get(route('kades.surat.download', $terbit))
            ->assertOk();
    }

    public function test_kades_cannot_approve_or_terbitkan_surat_in_invalid_status(): void
    {
        $terbit = Surat::where('status', SuratStatus::DITERBITKAN->value)->firstOrFail();

        $this->actingAs($this->kades)
            ->post(route('kades.surat.approve', $terbit))
            ->assertSessionHas('error');

        $this->actingAs($this->kades)
            ->post(route('kades.surat.terbitkan', $terbit))
            ->assertSessionHas('error');
    }
}
