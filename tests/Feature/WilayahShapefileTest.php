<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class WilayahShapefileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_admin_can_access_dedicated_fullpage_wilayah_studio_create_and_edit(): void
    {
        $existingRw = Wilayah::create([
            'tipe' => 'rw',
            'nama' => 'RW 01',
            'kode' => 'RW-01',
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[[110.14, -7.15], [110.142, -7.15], [110.142, -7.152], [110.14, -7.15]]],
            ],
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.wilayah.create'))
            ->assertOk()
            ->assertSee('Studio Peta Wilayah')
            ->assertSee('Zoom ke GPS Saya')
            ->assertSee('Titik Wilayah Sendiri')
            ->assertSee('Muat Template Batas RT')
            ->assertSee('wilayah-studio-map');

        $this->actingAs($this->admin)
            ->get(route('admin.wilayah.edit', $existingRw))
            ->assertOk()
            ->assertSee('Mode Ubah Batas')
            ->assertSee('RW 01')
            ->assertSee('RW-01');

        $kades = User::factory()->create();
        $kades->assignRole(RoleName::KEPALA_DESA->value);

        $this->actingAs($kades)
            ->get(route('admin.wilayah.create'))
            ->assertForbidden();
    }

    public function test_admin_can_fetch_official_rt_rw_boundary_template_centered_at_gps(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.wilayah.template-resmi', [
                'lat' => -7.2500,
                'lng' => 110.4200,
            ]));

        $response->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonCount(8, 'features')
            ->assertJsonPath('features.0.properties._sigap.suggested_nama', 'RW 01')
            ->assertJsonPath('features.2.properties._sigap.suggested_tipe', 'rt');

        $ring = $response->json('features.0.geometry.coordinates.0');
        $this->assertGreaterThan(-7.26, $ring[0][1]);
        $this->assertLessThan(-7.24, $ring[0][1]);
        $this->assertGreaterThan(110.41, $ring[0][0]);
        $this->assertLessThan(110.43, $ring[0][0]);
    }

    public function test_admin_can_upload_binary_zip_shapefile_with_dbf_and_save_clicked_polygon(): void
    {
        $zipPath = $this->createSampleShapefileZip([
            [
                'ring' => [[110.141, -7.151], [110.143, -7.151], [110.143, -7.153], [110.141, -7.153], [110.141, -7.151]],
                'WADMRT' => '07',
                'WADMRW' => '02',
                'NAMOBJ' => 'RT 07 RW 02',
            ],
            [
                'ring' => [[110.143, -7.151], [110.145, -7.151], [110.145, -7.153], [110.143, -7.153], [110.143, -7.151]],
                'WADMRT' => '08',
                'WADMRW' => '02',
                'NAMOBJ' => 'RT 08 RW 02',
            ],
        ]);

        try {
            $upload = new UploadedFile($zipPath, 'batas_rt_rw_terbaru.zip', 'application/zip', null, true);

            $res = $this->actingAs($this->admin)
                ->post(route('admin.wilayah.parse-shapefile'), ['file' => $upload], [
                    'Accept' => 'application/json',
                ]);

            $res->assertOk()
                ->assertJsonPath('type', 'FeatureCollection')
                ->assertJsonCount(2, 'features')
                ->assertJsonPath('features.0.properties._sigap.suggested_nama', 'RT 07 / RW 02')
                ->assertJsonPath('features.0.properties._sigap.suggested_kode', 'RT-07')
                ->assertJsonPath('features.0.properties._sigap.suggested_tipe', 'rt')
                ->assertJsonPath('features.0.geometry.type', 'Polygon');

            $selectedGeometry = json_encode($res->json('features.0.geometry'));

            $this->actingAs($this->admin)
                ->post(route('admin.wilayah.store'), [
                    'tipe' => 'rt',
                    'nama' => 'RT 07 Kampung Baru',
                    'kode' => 'RT-07',
                    'geojson' => $selectedGeometry,
                ])
                ->assertRedirect(route('admin.wilayah.index'));

            $saved = Wilayah::where('kode', 'RT-07')->firstOrFail();
            $this->assertSame('RT 07 Kampung Baru', $saved->nama);
            $this->assertSame('Polygon', $saved->geojson['type']);
        } finally {
            @unlink($zipPath);
        }
    }

    public function test_shapefile_upload_rejects_corrupted_or_non_polygon_files(): void
    {
        $invalidGeoJson = UploadedFile::fake()->createWithContent(
            'titik.geojson',
            json_encode(['type' => 'Point', 'coordinates' => [110.1, -7.1]])
        );

        $this->actingAs($this->admin)
            ->post(route('admin.wilayah.parse-shapefile'), ['file' => $invalidGeoJson], [
                'Accept' => 'application/json',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $unsupported = UploadedFile::fake()->createWithContent('catatan.txt', 'bukan shapefile');

        $this->actingAs($this->admin)
            ->post(route('admin.wilayah.parse-shapefile'), ['file' => $unsupported], [
                'Accept' => 'application/json',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    /**
     * Bangun arsip ZIP berisi .shp (Polygon type 5) + .dbf (atribut RT/RW) murni di PHP untuk pengujian end-to-end.
     *
     * @param  list<array{ring: list<list<float>>, WADMRT: string, WADMRW: string, NAMOBJ: string}>  $items
     */
    private function createSampleShapefileZip(array $items): string
    {
        $recordsBin = '';
        $minX = 999.0;
        $minY = 999.0;
        $maxX = -999.0;
        $maxY = -999.0;

        foreach ($items as $idx => $item) {
            $ring = $item['ring'];
            $numPoints = count($ring);
            $rMinX = 999.0;
            $rMinY = 999.0;
            $rMaxX = -999.0;
            $rMaxY = -999.0;

            $ptsBin = '';
            foreach ($ring as [$x, $y]) {
                $rMinX = min($rMinX, $x);
                $rMinY = min($rMinY, $y);
                $rMaxX = max($rMaxX, $x);
                $rMaxY = max($rMaxY, $y);
                $ptsBin .= pack('d2', $x, $y);
            }

            $minX = min($minX, $rMinX);
            $minY = min($minY, $rMinY);
            $maxX = max($maxX, $rMaxX);
            $maxY = max($maxY, $rMaxY);

            $content = pack('V', 5)
                .pack('d4', $rMinX, $rMinY, $rMaxX, $rMaxY)
                .pack('VV', 1, $numPoints)
                .pack('V', 0)
                .$ptsBin;

            $contentWords = (int) (strlen($content) / 2);
            $recordsBin .= pack('NN', $idx + 1, $contentWords).$content;
        }

        $totalWords = (int) ((100 + strlen($recordsBin)) / 2);
        $shpHeader = pack('N', 9994)
            .str_repeat("\0", 20)
            .pack('N', $totalWords)
            .pack('VV', 1000, 5)
            .pack('d4', $minX, $minY, $maxX, $maxY)
            .str_repeat("\0", 32);
        $shpBytes = $shpHeader.$recordsBin;

        // dBASE III header + 3 fields (WADMRT[8], WADMRW[8], NAMOBJ[24])
        $fieldDefs = [
            ['WADMRT', 8],
            ['WADMRW', 8],
            ['NAMOBJ', 24],
        ];
        $recordLen = 1 + 8 + 8 + 24;
        $headerLen = 32 + (count($fieldDefs) * 32) + 1;

        $dbfHeader = pack('C4Vvv', 0x03, 26, 11, 29, count($items), $headerLen, $recordLen)
            .str_repeat("\0", 20);
        foreach ($fieldDefs as [$name, $len]) {
            $dbfHeader .= str_pad($name, 11, "\0")
                .'C'
                .str_repeat("\0", 4)
                .pack('CC', $len, 0)
                .str_repeat("\0", 14);
        }
        $dbfHeader .= chr(0x0D);

        $dbfRows = '';
        foreach ($items as $item) {
            $dbfRows .= ' '
                .str_pad($item['WADMRT'], 8, ' ')
                .str_pad($item['WADMRW'], 8, ' ')
                .str_pad($item['NAMOBJ'], 24, ' ');
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'sigap_shp_').'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('batas_rt_rw.shp', $shpBytes);
        $zip->addFromString('batas_rt_rw.dbf', $dbfHeader.$dbfRows);
        $zip->close();

        return $zipPath;
    }
}
