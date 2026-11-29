<?php

namespace Tests\Feature;

use App\Livewire\Admin\WilayahTable;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WilayahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_wilayah_validates_polygon_geojson_and_blocks_deleting_parent_with_child(): void
    {
        $rw = Wilayah::create([
            'tipe' => 'rw',
            'nama' => 'RW 01',
            'kode' => 'RW-01',
        ]);

        Wilayah::create([
            'parent_id' => $rw->id,
            'tipe' => 'rt',
            'nama' => 'RT 01',
            'kode' => 'RT-01',
        ]);

        // Negative path: delete parent dengan child ditolak via Livewire
        Livewire::actingAs($this->admin)
            ->test(WilayahTable::class)
            ->call('confirmDelete', $rw->id)
            ->call('deleteConfirmed')
            ->assertDispatched('sigap-toast', type: 'error');

        $this->assertDatabaseHas('wilayah', ['id' => $rw->id]);

        // Negative path: GeoJSON bukan Polygon/MultiPolygon ditolak
        Livewire::actingAs($this->admin)
            ->test(WilayahTable::class)
            ->call('openCreateModal')
            ->set('tipe', 'rt')
            ->set('nama', 'RT Invalid')
            ->set('geojson', json_encode(['type' => 'Point', 'coordinates' => [110.1, -7.1]]))
            ->call('save')
            ->assertHasErrors('geojson');

        // Happy path: simpan Feature berisi MultiPolygon
        $multiPolygon = json_encode([
            'type' => 'Feature',
            'geometry' => [
                'type' => 'MultiPolygon',
                'coordinates' => [[[[110.1, -7.1], [110.2, -7.1], [110.2, -7.2], [110.1, -7.1]]]],
            ],
        ]);

        Livewire::actingAs($this->admin)
            ->test(WilayahTable::class)
            ->call('openCreateModal')
            ->set('tipe', 'rt')
            ->set('nama', 'RT Valid MultiPolygon')
            ->set('kode', 'RT-099')
            ->set('geojson', $multiPolygon)
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $saved = Wilayah::where('kode', 'RT-099')->firstOrFail();
        $this->assertSame('MultiPolygon', $saved->geojson['type']);
    }
}
