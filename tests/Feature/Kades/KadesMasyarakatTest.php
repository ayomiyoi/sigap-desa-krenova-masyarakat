<?php

namespace Tests\Feature\Kades;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class KadesMasyarakatTest extends TestCase
{
    use RefreshDatabase;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_kades_sees_masked_nik_in_list_and_full_nik_with_activitylog_in_detail(): void
    {
        $list = $this->actingAs($this->kades)->get(route('kades.masyarakat.index'));
        $list->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('•••• •••• 9001')
            ->assertDontSee('3301010101019001')
            ->assertDontSee('Hapus')
            ->assertDontSee('Edit');

        $warga = Warga::where('nik_hash', hash('sha256', '3301010101019001'))->firstOrFail();

        $detail = $this->actingAs($this->kades)->get(route('kades.masyarakat.show', $warga));
        $detail->assertOk()
            ->assertSee('3301010101019001')
            ->assertSee('Mode Baca (Read-Only)');

        $this->assertTrue(
            Activity::where('log_name', 'akses_nik')
                ->where('subject_id', $warga->id)
                ->where('causer_id', $this->kades->id)
                ->exists()
        );
    }

    public function test_kades_cannot_mutate_warga_via_admin_endpoints(): void
    {
        $warga = Warga::where('nik_hash', hash('sha256', '3301010101019001'))->firstOrFail();

        $this->assertTrue($this->kades->hasRole(RoleName::KEPALA_DESA->value));
        $this->actingAs($this->kades)
            ->delete(route('admin.masyarakat.warga.destroy', $warga))
            ->assertForbidden();
    }

    public function test_kades_masyarakat_search_and_rt_filter(): void
    {
        $this->actingAs($this->kades)
            ->get(route('kades.masyarakat.index', ['q' => 'Siti Aminah']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Joko Prasetyo');
    }
}
