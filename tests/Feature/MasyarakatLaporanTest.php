<?php

namespace Tests\Feature;

use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\MasyarakatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasyarakatLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_masyarakat_can_submit_laporan_with_requirements(): void
    {
        $this->seed(MasyarakatTestSeeder::class);

        $masyarakat = User::where('email', 'warga.demo@sigap.test')->firstOrFail();
        $kategori = KategoriLaporan::where('slug', 'jalan-rusak')->firstOrFail();
        $rt = Wilayah::where('kode', 'RT-01')->firstOrFail();

        $response = $this->actingAs($masyarakat)->post(route('masyarakat.laporan.store'), [
            'judul' => 'Jalan rusak dekat RT 01',
            'deskripsi' => 'Bagian jalan rusak dan berlubang.',
            'kategori_id' => $kategori->id,
            'rt_id' => $rt->id,
            'latitude' => -7.150975,
            'longitude' => 110.140259,
            'alamat_lokasi' => 'Jl. Merdeka No. 12',
            'foto' => [UploadedFile::fake()->image('bukti.jpg')],
        ]);

        $response->assertRedirect(route('masyarakat.dashboard'));
        $this->assertDatabaseHas('laporan', [
            'user_id' => $masyarakat->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $rt->id,
            'status' => 'baru',
        ]);
        $this->assertNotNull(Laporan::query()->where('user_id', $masyarakat->id)->first()?->nomor_laporan);
    }

    public function test_laporan_submission_requires_photo_and_other_required_fields(): void
    {
        $this->seed(MasyarakatTestSeeder::class);

        $masyarakat = User::where('email', 'warga.demo@sigap.test')->firstOrFail();

        $laporanCountBefore = Laporan::count();
        $response = $this->actingAs($masyarakat)->post(route('masyarakat.laporan.store'), [
            'judul' => '',
            'deskripsi' => '',
            'kategori_id' => 999,
            'rt_id' => 999,
            'latitude' => 999,
            'longitude' => 999,
        ]);

        $response->assertSessionHasErrors(['judul', 'deskripsi', 'kategori_id', 'rt_id', 'latitude', 'longitude', 'foto']);
        $this->assertSame($laporanCountBefore, Laporan::count());
    }

    public function test_non_masyarakat_cannot_submit_laporan(): void
    {
        $this->seed(MasyarakatTestSeeder::class);

        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $this->actingAs($admin)->post(route('masyarakat.laporan.store'), [])->assertForbidden();
    }
}
