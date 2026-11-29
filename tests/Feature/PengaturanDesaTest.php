<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Pengaturan;
use App\Models\User;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanDesaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PengaturanSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_pengaturan_seeder_populates_defaults_and_helper_caches_values(): void
    {
        $this->assertSame('Desa Contoh', pengaturan('nama_desa'));
        $this->assertSame('DS-CONTOH', pengaturan('kode_desa'));
        $this->assertSame('-7.150975', pengaturan('koordinat_lat'));
        $this->assertSame('110.140259', pengaturan('koordinat_lng'));
        $this->assertSame('14', pengaturan('zoom_default'));
        $this->assertTrue(Cache::has(Pengaturan::CACHE_KEY));
    }

    public function test_admin_can_persist_identitas_map_coordinates_and_clear_cache(): void
    {
        // Pastikan cache terisi sebelum update
        $this->assertSame('Desa Contoh', pengaturan('nama_desa'));
        $this->assertTrue(Cache::has(Pengaturan::CACHE_KEY));

        $response = $this->actingAs($this->admin)->put(route('admin.pengaturan.update'), [
            'nama_desa' => 'Desa Maju Jaya',
            'kode_desa' => 'DS-MAJU',
            'kecamatan' => 'Kecamatan Sejahtera',
            'kabupaten' => 'Kabupaten Nusantara',
            'provinsi' => 'Jawa Tengah',
            'kode_pos' => '50123',
            'email_desa' => 'admin@majujaya.desa.id',
            'telepon_desa' => '0291999888',
            'alamat_kantor' => 'Jl. Raya Desa No. 10',
            'koordinat_lat' => '-7.250000',
            'koordinat_lng' => '110.250000',
            'zoom_default' => 15,
        ]);

        $response->assertRedirect(route('admin.pengaturan.edit'));
        $response->assertSessionHas('success');

        $this->assertFalse(Cache::has(Pengaturan::CACHE_KEY));
        $this->assertSame('Desa Maju Jaya', pengaturan('nama_desa'));
        $this->assertSame('DS-MAJU', pengaturan('kode_desa'));
        $this->assertSame('-7.250000', pengaturan('koordinat_lat'));
        $this->assertSame('15', pengaturan('zoom_default'));
        $this->assertDatabaseHas('pengaturan', [
            'key' => 'nama_desa',
            'value' => 'Desa Maju Jaya',
        ]);
    }

    public function test_admin_can_upload_logo_and_kop_and_replaces_old_files_and_shows_in_sidebar(): void
    {
        Storage::fake('public');

        // Saat logo null, sidebar menampilkan fallback SVG monogram S
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('viewBox="0 0 40 40"', false);

        $logo1 = UploadedFile::fake()->image('logo-awal.png', 200, 200);
        $kop1 = UploadedFile::fake()->image('kop-awal.png', 800, 200);

        $this->actingAs($this->admin)->put(route('admin.pengaturan.update'), [
            'nama_desa' => 'Desa Logo',
            'logo' => $logo1,
            'kop_surat' => $kop1,
        ])->assertRedirect(route('admin.pengaturan.edit'));

        $storedLogo1 = pengaturan('logo');
        $storedKop1 = pengaturan('kop_surat');

        $this->assertNotNull($storedLogo1);
        $this->assertNotNull($storedKop1);
        $this->assertStringStartsWith('pengaturan/logo-', $storedLogo1);
        $this->assertStringStartsWith('pengaturan/kop_surat-', $storedKop1);
        Storage::disk('public')->assertExists($storedLogo1);
        Storage::disk('public')->assertExists($storedKop1);

        // Sidebar harus menampilkan file logo yang diunggah
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($storedLogo1, false);

        // Upload ulang mengganti dan menghapus file lama
        $logo2 = UploadedFile::fake()->image('logo-baru.png', 200, 200);
        $this->actingAs($this->admin)->put(route('admin.pengaturan.update'), [
            'nama_desa' => 'Desa Logo',
            'logo' => $logo2,
        ])->assertRedirect(route('admin.pengaturan.edit'));

        $storedLogo2 = pengaturan('logo');
        $this->assertNotSame($storedLogo1, $storedLogo2);
        Storage::disk('public')->assertMissing($storedLogo1);
        Storage::disk('public')->assertExists($storedLogo2);
    }

    public function test_invalid_file_mime_and_non_admin_are_rejected(): void
    {
        Storage::fake('public');

        $badFile = UploadedFile::fake()->create('script.pdf', 100, 'application/pdf');

        $this->actingAs($this->admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_desa' => 'Desa Contoh',
                'logo' => $badFile,
            ])
            ->assertSessionHasErrors('logo');

        $this->assertNull(pengaturan('logo'));

        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)
            ->put(route('admin.pengaturan.update'), ['nama_desa' => 'Hack'])
            ->assertForbidden();
    }
}
