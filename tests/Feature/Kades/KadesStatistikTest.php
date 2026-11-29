<?php

namespace Tests\Feature\Kades;

use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadesStatistikTest extends TestCase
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

    public function test_kades_statistik_displays_real_data_period_filter_and_csv_export(): void
    {
        $response = $this->actingAs($this->kades)
            ->get(route('kades.statistik.index', ['periode' => 7]));

        $response->assertOk()
            ->assertSee('Statistik Laporan')
            ->assertSee('Statistik Kependudukan')
            ->assertSee('Statistik Surat')
            ->assertViewHas('laporanTotal', 5)
            ->assertViewHas('totalPenduduk', 3)
            ->assertViewHas('suratTotal', 3)
            ->assertViewHas('periode', 7);

        $csv = $this->actingAs($this->kades)
            ->get(route('kades.statistik.export', ['periode' => 30]));

        $csv->assertOk();
        $this->assertStringContainsString('Wilayah RT', $csv->streamedContent());
        $this->assertStringContainsString('RT 01', $csv->streamedContent());
    }

    public function test_kades_statistik_normalizes_invalid_periode_to_30_days(): void
    {
        $this->actingAs($this->kades)
            ->get(route('kades.statistik.index', ['periode' => 999]))
            ->assertOk()
            ->assertViewHas('periode', 30)
            ->assertSee('Laki-laki')
            ->assertSee('Perempuan');
    }
}
