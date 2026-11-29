<?php

namespace Tests\Feature\Kades;

use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadesProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_kades_can_update_profile_password_and_upload_or_remove_ttd(): void
    {
        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);

        $kades = User::where('email', 'kades@sigap.test')->firstOrFail();

        $this->actingAs($kades)
            ->get(route('kades.profil.edit'))
            ->assertOk()
            ->assertSee('Spesimen Tanda Tangan Digital');

        $ttd = UploadedFile::fake()->image('ttd-baru.png', 260, 110);

        $this->actingAs($kades)
            ->put(route('kades.profil.update'), [
                'name' => 'H. Ahmad Subandi, S.Sos',
                'email' => 'kades@sigap.test',
                'no_hp' => '081111222333',
                'password' => 'rahasia2026',
                'password_confirmation' => 'rahasia2026',
                'ttd' => $ttd,
            ])
            ->assertRedirect(route('kades.profil.edit'))
            ->assertSessionHas('success');

        $kades->refresh();
        $this->assertSame('H. Ahmad Subandi, S.Sos', $kades->name);
        $this->assertTrue(Hash::check('rahasia2026', $kades->password));
        $this->assertStringStartsWith('ttd/', (string) $kades->ttd_path);
        Storage::disk('public')->assertExists($kades->ttd_path);

        // Hapus TTD
        $oldTtd = $kades->ttd_path;
        $this->actingAs($kades)
            ->put(route('kades.profil.update'), [
                'name' => $kades->name,
                'email' => $kades->email,
                'hapus_ttd' => 1,
            ])
            ->assertRedirect(route('kades.profil.edit'));

        $this->assertNull($kades->fresh()->ttd_path);
        Storage::disk('public')->assertMissing($oldTtd);
    }

    public function test_kades_profil_rejects_mismatched_password_and_invalid_ttd_file(): void
    {
        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $kades = User::where('email', 'kades@sigap.test')->firstOrFail();

        $this->actingAs($kades)
            ->put(route('kades.profil.update'), [
                'name' => $kades->name,
                'email' => $kades->email,
                'password' => 'password123',
                'password_confirmation' => 'berbeda999',
                'ttd' => UploadedFile::fake()->create('bukan-gambar.pdf', 50, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['password', 'ttd']);
    }
}
