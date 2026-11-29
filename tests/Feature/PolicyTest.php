<?php

namespace Tests\Feature;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Livewire\Admin\UserTable;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Wilayah $rt1;

    private Wilayah $rt2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $this->rt1 = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
        $this->rt2 = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 02', 'kode' => 'RT-02']);
    }

    public function test_ketua_rt_cannot_access_laporan_surat_or_warga_outside_own_rt(): void
    {
        $rtUser = User::factory()->create(['rt_id' => $this->rt1->id]);
        $rtUser->assignRole(RoleName::KETUA_RT->value);

        $kades = User::factory()->create();
        $kades->assignRole(RoleName::KEPALA_DESA->value);

        $wargaUser = User::factory()->create();
        $wargaUser->assignRole(RoleName::MASYARAKAT->value);

        $kategori = KategoriLaporan::create(['nama' => 'Drainase', 'slug' => 'drainase']);
        $jenis = JenisSurat::create(['nama' => 'SKU', 'slug' => 'sku']);

        $laporanRt1 = Laporan::create([
            'nomor_laporan' => 'LAP-RT1',
            'user_id' => $wargaUser->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $this->rt1->id,
            'judul' => 'Laporan RT 1',
            'deskripsi' => 'Detail',
            'latitude' => -7.15,
            'longitude' => 110.14,
            'status' => LaporanStatus::BARU->value,
        ]);

        $laporanRt2 = Laporan::create([
            'nomor_laporan' => 'LAP-RT2',
            'user_id' => $wargaUser->id,
            'kategori_id' => $kategori->id,
            'rt_id' => $this->rt2->id,
            'judul' => 'Laporan RT 2',
            'deskripsi' => 'Detail',
            'latitude' => -7.16,
            'longitude' => 110.15,
            'status' => LaporanStatus::BARU->value,
        ]);

        $suratRt1 = Surat::create([
            'user_id' => $wargaUser->id,
            'jenis_surat_id' => $jenis->id,
            'rt_id' => $this->rt1->id,
            'status' => SuratStatus::DIAJUKAN->value,
        ]);

        $suratRt2 = Surat::create([
            'user_id' => $wargaUser->id,
            'jenis_surat_id' => $jenis->id,
            'rt_id' => $this->rt2->id,
            'status' => SuratStatus::DIAJUKAN->value,
        ]);

        $wargaRt2 = Warga::create([
            'rt_id' => $this->rt2->id,
            'nik' => '3301010101019112',
            'nama_lengkap' => 'Warga RT 2',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
        ]);

        // Ketua RT hanya boleh melihat/verifikasi wilayah RT miliknya
        $this->assertTrue(Gate::forUser($rtUser)->allows('view', $laporanRt1));
        $this->assertTrue(Gate::forUser($rtUser)->allows('verify', $laporanRt1));
        $this->assertTrue(Gate::forUser($rtUser)->denies('view', $laporanRt2));
        $this->assertTrue(Gate::forUser($rtUser)->denies('verify', $laporanRt2));

        $this->assertTrue(Gate::forUser($rtUser)->allows('view', $suratRt1));
        $this->assertTrue(Gate::forUser($rtUser)->denies('view', $suratRt2));

        $this->assertTrue(Gate::forUser($rtUser)->denies('view', $wargaRt2));
        $this->assertTrue(Gate::forUser($rtUser)->denies('viewFullNik', $wargaRt2));

        // Kades boleh viewFullNik dan lihat laporan lintas RT, Admin tidak bisa delete diri sendiri
        $this->assertTrue(Gate::forUser($kades)->allows('viewFullNik', $wargaRt2));
        $this->assertTrue(Gate::forUser($kades)->allows('view', $laporanRt2));
        $this->assertTrue(Gate::forUser($this->admin)->denies('delete', $this->admin));
    }

    public function test_ketua_rt_role_requires_rt_id_in_user_form_and_livewire(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Ketua Tanpa RT',
                'email' => 'tanpart@sigap.test',
                'password' => 'password123',
                'role' => RoleName::KETUA_RT->value,
                'rt_id' => '',
            ])
            ->assertSessionHasErrors('rt_id');

        Livewire::actingAs($this->admin)
            ->test(UserTable::class)
            ->call('openCreateModal')
            ->set('name', 'Ketua RT Livewire')
            ->set('email', 'krt.lw@sigap.test')
            ->set('role', RoleName::KETUA_RT->value)
            ->set('rt_id', '')
            ->set('password', 'password123')
            ->call('save')
            ->assertHasErrors('rt_id');
    }
}
