<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\MasyarakatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasyarakatPetaLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $otherWarga;

    private KategoriLaporan $katJalan;

    private KategoriLaporan $katLampu;

    private Wilayah $rt01;

    private Wilayah $rt02;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasyarakatTestSeeder::class);

        $this->warga = User::where('email', 'warga.demo@sigap.test')->firstOrFail();

        $this->otherWarga = User::factory()->create([
            'name' => 'Rahasia Pelapor Lain',
            'email' => 'rahasia.pelapor@sigap.test',
            'no_hp' => '089999888777',
            'is_active' => true,
        ]);
        $this->otherWarga->assignRole(RoleName::MASYARAKAT->value);

        $this->katJalan = KategoriLaporan::where('slug', 'jalan-rusak')->firstOrFail();
        $this->katLampu = KategoriLaporan::firstOrCreate(
            ['slug' => 'penerangan-jalan'],
            ['nama' => 'Penerangan Jalan', 'ikon' => 'lightbulb', 'aktif' => true],
        );

        $this->rt01 = Wilayah::where('kode', 'RT-01')->firstOrFail();
        $this->rt02 = Wilayah::where('kode', 'RT-02')->firstOrFail();
    }

    public function test_peta_index_and_data_respect_scope_filters_and_privacy_rules(): void
    {
        // Laporan publik orang lain (status DALAM_PROSES -> tampil di scope publik)
        Laporan::create([
            'nomor_laporan' => 'LAP-PUB-001',
            'user_id' => $this->otherWarga->id,
            'kategori_id' => $this->katLampu->id,
            'rt_id' => $this->rt02->id,
            'judul' => 'Tiang Lampu Mati RT 02',
            'deskripsi' => 'Lampu jalan padam.',
            'latitude' => -7.1522,
            'longitude' => 110.1422,
            'alamat_lokasi' => 'Jl. Anggrek RT 02',
            'status' => LaporanStatus::DALAM_PROSES->value,
        ]);

        // Laporan baru milik warga sendiri (hanya tampil di scope=saya, tidak di publik)
        // Catatan: MasyarakatTestSeeder sudah membuat LAP-MS-001 milik warga dengan status BARU
        $this->actingAs($this->warga)
            ->get(route('masyarakat.peta.index'))
            ->assertOk()
            ->assertSee('Peta Laporan')
            ->assertSee('Semua Laporan Publik')
            ->assertSee('Laporan Saya')
            ->assertDontSee('Rahasia Pelapor Lain')
            ->assertDontSee('089999888777');

        // JSON scope=publik menampilkan LAP-PUB-001 tanpa data sensitif pelapor
        $publikJson = $this->actingAs($this->warga)
            ->getJson(route('masyarakat.peta.data', ['scope' => 'publik']))
            ->assertOk();

        $publikData = $publikJson->json('data');
        $this->assertCount(1, $publikData);
        $this->assertSame('LAP-PUB-001', $publikData[0]['nomor_laporan']);
        $this->assertSame('#2563EB', $publikData[0]['warna']);
        $this->assertArrayNotHasKey('user_id', $publikData[0]);
        $publikJson->assertDontSee('Rahasia Pelapor Lain');
        $publikJson->assertDontSee('089999888777');

        // JSON scope=saya hanya menampilkan laporan milik warga (LAP-MS-001)
        $sayaJson = $this->actingAs($this->warga)
            ->getJson(route('masyarakat.peta.data', ['scope' => 'saya']))
            ->assertOk();

        $sayaData = $sayaJson->json('data');
        $this->assertCount(1, $sayaData);
        $this->assertSame('LAP-MS-001', $sayaData[0]['nomor_laporan']);

        // Filter kategori / status / RT pada scope=publik
        $filteredJson = $this->actingAs($this->warga)
            ->getJson(route('masyarakat.peta.data', [
                'scope' => 'publik',
                'kategori_id' => $this->katJalan->id,
                'rt_id' => $this->rt02->id,
            ]))
            ->assertOk();

        $this->assertCount(0, $filteredJson->json('data'));
    }

    public function test_non_masyarakat_and_guest_cannot_access_masyarakat_peta(): void
    {
        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $this->get(route('masyarakat.peta.index'))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('masyarakat.peta.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('masyarakat.peta.data'))->assertForbidden();
    }
}
