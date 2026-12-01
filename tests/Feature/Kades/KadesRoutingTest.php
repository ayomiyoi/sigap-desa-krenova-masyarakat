<?php

namespace Tests\Feature\Kades;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class KadesRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_kades_routes_require_authenticated_kepala_desa_role(): void
    {
        $this->get(route('kades.dashboard'))->assertRedirect(route('login'));

        $warga = User::factory()->create(['is_active' => true]);
        $warga->assignRole(RoleName::MASYARAKAT->value);
        $this->actingAs($warga)->get(route('kades.dashboard'))->assertForbidden();

        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $this->actingAs($admin)->get(route('kades.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));

        $kades = User::factory()->create(['is_active' => true]);
        $kades->assignRole(RoleName::KEPALA_DESA->value);
        $this->actingAs($kades)->get(route('dashboard'))->assertRedirect(route('kades.dashboard'));
        $this->actingAs($kades)->get(route('kades.dashboard'))->assertOk();
    }

    public function test_rt_dashboard_route_remains_unregistered_and_masyarakat_dashboard_is_registered(): void
    {
        $this->assertTrue(Route::has('masyarakat.dashboard'));
        $this->assertFalse(Route::has('rt.dashboard'));
        $this->assertTrue(Route::has('kades.dashboard'));
        $this->assertTrue(Route::has('kades.laporan.approve'));
        $this->assertTrue(Route::has('kades.surat.terbitkan'));
    }

    public function test_inactive_kades_cannot_login_and_ketua_rt_is_forbidden_on_kades_pages(): void
    {
        $inactiveKades = User::factory()->create([
            'email' => 'kades.off@sigap.test',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);
        $inactiveKades->assignRole(RoleName::KEPALA_DESA->value);

        $this->post('/login', [
            'email' => 'kades.off@sigap.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $ketuaRt = User::factory()->create(['is_active' => true]);
        $ketuaRt->assignRole(RoleName::KETUA_RT->value);

        $this->actingAs($ketuaRt)->get(route('kades.laporan.index'))->assertForbidden();
        $this->actingAs($ketuaRt)->get(route('kades.surat.index'))->assertForbidden();
        $this->actingAs($ketuaRt)->get(route('kades.profil.edit'))->assertForbidden();
    }
}
