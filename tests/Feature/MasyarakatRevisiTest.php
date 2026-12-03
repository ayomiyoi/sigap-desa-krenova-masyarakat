<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\MasyarakatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasyarakatRevisiTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private Wilayah $rt;

    private KategoriLaporan $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasyarakatTestSeeder::class);

        $this->warga = User::where('email', 'warga.demo@sigap.test')->firstOrFail();
        $this->rt = Wilayah::where('kode', 'RT-01')->firstOrFail();
        $this->kategori = KategoriLaporan::where('slug', 'jalan-rusak')->firstOrFail();
    }

    public function test_nomor_telepon_disimpan_dalam_format_internasional(): void
    {
        $this->actingAs($this->warga)
            ->put(route('masyarakat.profil.update'), [
                'name' => $this->warga->name,
                'email' => $this->warga->email,
                'no_hp' => '081234567890',
                'nik' => '3301010101010001',
                'nama_lengkap' => 'Budi Santoso',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1992-05-12',
                'status_keluarga' => 'kepala_keluarga',
            ])
            ->assertRedirect(route('masyarakat.profil.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('+6281234567890', $this->warga->fresh()->no_hp);

        $this->actingAs($this->warga)
            ->put(route('masyarakat.profil.update'), [
                'name' => $this->warga->name,
                'email' => $this->warga->email,
                'no_hp' => '123',
                'nik' => '3301010101010001',
                'nama_lengkap' => 'Budi Santoso',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1992-05-12',
                'status_keluarga' => 'kepala_keluarga',
            ])
            ->assertSessionHasErrors('no_hp');
    }

    public function test_nik_lookup_only_returns_own_or_family_data(): void
    {
        $own = Warga::create([
            'user_id' => $this->warga->id,
            'rt_id' => $this->rt->id,
            'nik' => '3301010101010001',
            'nama_lengkap' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1992-05-12',
            'alamat' => 'Jl. Melati No. 5',
        ]);

        $otherUser = User::factory()->create(['name' => 'Orang Lain', 'is_active' => true]);
        $otherUser->assignRole(RoleName::MASYARAKAT->value);
        Warga::create([
            'user_id' => $otherUser->id,
            'rt_id' => $this->rt->id,
            'nik' => '3301010101019999',
            'nama_lengkap' => 'Nama Rahasia',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1990-01-01',
            'alamat' => 'Alamat rahasia',
        ]);

        $this->actingAs($this->warga)
            ->postJson(route('masyarakat.nik.lookup'), ['nik' => '3301010101010001'])
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('data.nama', 'Budi Santoso')
            ->assertJsonPath('data.rt_id', $this->rt->id)
            ->assertJsonMissing(['nik' => '3301010101010001']);

        $this->actingAs($this->warga)
            ->postJson(route('masyarakat.nik.lookup'), ['nik' => '3301010101019999'])
            ->assertOk()
            ->assertJsonPath('found', false)
            ->assertJsonMissing(['nama' => 'Nama Rahasia']);
    }

    public function test_marker_hijau_hilang_dari_peta_setelah_48_jam_tanpa_menghapus_laporan(): void
    {
        $laporan = Laporan::create([
            'nomor_laporan' => 'LAP-48J-001',
            'user_id' => $this->warga->id,
            'kategori_id' => $this->kategori->id,
            'rt_id' => $this->rt->id,
            'judul' => 'Laporan Terverifikasi',
            'deskripsi' => 'Sudah diverifikasi RT.',
            'latitude' => -7.1502,
            'longitude' => 110.1394,
            'status' => LaporanStatus::DIVERIFIKASI_RT->value,
        ]);

        $this->actingAs($this->warga)
            ->getJson(route('masyarakat.peta.data', ['scope' => 'publik']))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $laporan->forceFill(['created_at' => now()->subHours(49)])->saveQuietly();

        $this->actingAs($this->warga)
            ->getJson(route('masyarakat.peta.data', ['scope' => 'publik']))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('laporan', ['id' => $laporan->id]);
    }

    public function test_tanda_tangan_pemohon_wajib_dan_tersimpan_bila_template_memerlukannya(): void
    {
        Storage::fake('local');

        $jenis = JenisSurat::create([
            'nama' => 'Surat Dengan Tanda Tangan',
            'slug' => 'surat-dengan-tanda-tangan',
            'kode_klasifikasi' => '470',
            'persyaratan' => [],
            'template_isi' => 'Menerangkan bahwa [[warga_nama]] memerlukan surat ini.',
            'form_fields' => [
                ['key' => 'keperluan', 'label' => 'Keperluan', 'type' => 'text', 'required' => true],
            ],
            'template_settings' => [
                'use_ttd_pemohon' => true,
                'use_ttd_kades' => true,
            ],
            'aktif' => true,
        ]);

        $payload = [
            'rt_id' => $this->rt->id,
            'pemohon' => [
                'nama' => 'Budi Santoso',
                'nik' => '3301010101010001',
                'alamat' => 'Jl. Melati No. 5',
            ],
            'isian' => ['keperluan' => 'Administrasi'],
        ];

        $this->actingAs($this->warga)
            ->post(route('masyarakat.surat.store', $jenis), $payload)
            ->assertSessionHasErrors('ttd_pemohon');

        $this->assertDatabaseCount('surat', 0);

        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=';

        $this->actingAs($this->warga)
            ->post(route('masyarakat.surat.store', $jenis), $payload + ['ttd_pemohon' => $png])
            ->assertSessionHasNoErrors();

        $surat = Surat::latest('id')->firstOrFail();
        $path = $surat->data_isian['_ttd_pemohon']['path'] ?? null;

        $this->assertIsString($path);
        Storage::disk('local')->assertExists($path);
    }
}
