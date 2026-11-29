<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\FasilitasDesa;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Pengaturan;
use App\Models\PotensiDesa;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limiting_blocks_after_five_attempts(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => 'salah@sigap.test',
                'password' => 'salah123',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'salah@sigap.test',
            'password' => 'salah123',
        ])->assertStatus(429);
    }

    public function test_password_reset_routes_work_for_registered_user(): void
    {
        $user = User::factory()->create(['email' => 'warga.reset@sigap.test']);

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => 'warga.reset@sigap.test'])
            ->assertSessionHas('success');

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect(route('login'))->assertSessionHas('success');
    }

    public function test_google_id_is_unique_at_database_level(): void
    {
        User::factory()->create(['google_id' => 'unique-google-123']);

        $this->expectException(QueryException::class);
        User::factory()->create(['google_id' => 'unique-google-123']);
    }

    public function test_database_seeder_populates_complete_krenova_master_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Pengaturan::count());
        $this->assertGreaterThan(0, Wilayah::rt()->count());
        $this->assertGreaterThan(0, KategoriLaporan::count());
        $this->assertGreaterThan(0, JenisSurat::count());
        $this->assertGreaterThan(0, Berita::count());
        $this->assertSame(3, PotensiDesa::count());
        $this->assertSame(5, FasilitasDesa::count());
    }
}
