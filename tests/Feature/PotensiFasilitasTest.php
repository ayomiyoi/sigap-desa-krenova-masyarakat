<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Livewire\Admin\FasilitasTable;
use App\Livewire\Admin\PotensiTable;
use App\Models\FasilitasDesa;
use App\Models\PotensiDesa;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\PotensiSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PotensiFasilitasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PotensiSeeder::class, FasilitasSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_potensi_and_fasilitas_crud_and_public_pages_display_real_data(): void
    {
        $this->assertSame(3, PotensiDesa::count());
        $this->assertSame(5, FasilitasDesa::count());

        Livewire::actingAs($this->admin)
            ->test(PotensiTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Kopi Krenova Lokal')
            ->set('tipe', 'umkm')
            ->set('latitude', '-7.1522')
            ->set('longitude', '110.1411')
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        Livewire::actingAs($this->admin)
            ->test(FasilitasTable::class)
            ->call('openCreateModal')
            ->set('nama', 'Perpustakaan Desa')
            ->set('kategori', 'pendidikan')
            ->set('latitude', '-7.1501')
            ->set('longitude', '110.1401')
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $this->get(route('publik.potensi'))
            ->assertOk()
            ->assertSee('Kopi Krenova Lokal')
            ->assertSee('Perpustakaan Desa')
            ->assertSee('Embong Wisata Puncak Hijau')
            ->assertSee('Balai Desa Contoh');

        $this->get(route('publik.peta'))
            ->assertOk()
            ->assertSee('Kopi Krenova Lokal')
            ->assertSee('Perpustakaan Desa');
    }

    public function test_non_admin_cannot_access_potensi_or_fasilitas_admin_pages(): void
    {
        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)->get(route('admin.potensi.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.fasilitas.index'))->assertForbidden();
    }
}
