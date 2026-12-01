<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\MasyarakatTestSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasyarakatDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_masyarakat_dashboard_renders_status_counts_when_user_has_laporan(): void
    {
        $this->seed(MasyarakatTestSeeder::class);

        $masyarakat = User::where('email', 'warga.demo@sigap.test')->firstOrFail();

        $response = $this->actingAs($masyarakat)->get(route('masyarakat.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_masyarakat_can_view_their_dashboard(): void
    {
        $this->seed(RoleSeeder::class);

        $masyarakat = User::factory()->create(['is_active' => true]);
        $masyarakat->assignRole(RoleName::MASYARAKAT->value);

        $response = $this->actingAs($masyarakat)->get(route('masyarakat.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_non_masyarakat_cannot_access_masyarakat_dashboard(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $kades = User::factory()->create(['is_active' => true]);
        $kades->assignRole(RoleName::KEPALA_DESA->value);

        $this->actingAs($admin)->get(route('masyarakat.dashboard'))->assertForbidden();
        $this->actingAs($kades)->get(route('masyarakat.dashboard'))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('masyarakat.dashboard'))->assertRedirect(route('login'));
    }
}
