<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\MasyarakatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasyarakatLaporanSayaTest extends TestCase
{
    use RefreshDatabase;

    public function test_masyarakat_can_view_their_own_laporan_list(): void
    {
        $this->seed(MasyarakatTestSeeder::class);

        $masyarakat = User::where('email', 'warga.demo@sigap.test')->firstOrFail();

        $this->actingAs($masyarakat)
            ->get(route('masyarakat.laporan-saya.index'))
            ->assertOk();
    }

    public function test_submitted_laporan_appears_in_masyarakat_laporan_saya_list(): void
    {
        $this->seed(MasyarakatTestSeeder::class);

        $masyarakat = User::where('email', 'warga.demo@sigap.test')->firstOrFail();

        $this->actingAs($masyarakat)->post(route('masyarakat.laporan.store'), [
            'judul' => 'Sumur air tidak memadai',
            'deskripsi' => 'Air bersih menipis.',
            'kategori_id' => 1,
            'rt_id' => 1,
            'latitude' => -7.15,
            'longitude' => 110.14,
            'foto' => [UploadedFile::fake()->image('bukti.jpg')],
        ]);

        $this->actingAs($masyarakat)
            ->get(route('masyarakat.laporan-saya.index'))
            ->assertOk()
            ->assertSee('Sumur air tidak memadai');
    }

    public function test_masyarakat_cannot_view_another_users_laporan(): void
    {
        $this->seed(MasyarakatTestSeeder::class);

        $owner = User::where('email', 'warga.demo@sigap.test')->firstOrFail();
        $other = User::factory()->create(['is_active' => true]);
        $other->assignRole(RoleName::MASYARAKAT->value);

        $laporan = Laporan::where('nomor_laporan', 'LAP-MS-001')->firstOrFail();

        $this->actingAs($other)->get(route('masyarakat.laporan-saya.show', $laporan))->assertForbidden();
    }
}
