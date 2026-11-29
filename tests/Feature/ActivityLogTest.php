<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_model_changes_and_nik_access_are_logged_without_leaking_sensitive_values(): void
    {
        $rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);

        $warga = Warga::create([
            'rt_id' => $rt->id,
            'nik' => '3301010101019991',
            'nama_lengkap' => 'Kartini Desa',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1991-04-21',
        ]);

        // Pastikan perubahan model tercatat tanpa menyimpan plaintext NIK di attribute_changes
        $wargaActivity = Activity::query()
            ->where('log_name', 'warga')
            ->where('subject_id', $warga->id)
            ->first();

        $this->assertNotNull($wargaActivity);
        $encoded = json_encode($wargaActivity->attribute_changes);
        $this->assertStringNotContainsString('3301010101019991', (string) $encoded);

        // Buka detail warga -> catat log akses NIK lengkap
        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.warga.show', $warga))
            ->assertOk();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'akses_nik',
            'causer_id' => $this->admin->id,
            'subject_id' => $warga->id,
        ]);

        // Halaman log & akses pribadi tampil dan memuat catatan
        $this->actingAs($this->admin)
            ->get(route('admin.log.index'))
            ->assertOk()
            ->assertSee('Melihat NIK lengkap');

        $this->actingAs($this->admin)
            ->get(route('admin.log.akses-pribadi'))
            ->assertOk()
            ->assertSee('Melihat NIK lengkap');
    }

    public function test_non_admin_cannot_access_activity_logs(): void
    {
        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)->get(route('admin.log.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.log.akses-pribadi'))->assertForbidden();
    }
}
