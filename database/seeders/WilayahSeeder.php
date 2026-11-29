<?php

namespace Database\Seeders;

use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        $desa = Wilayah::query()->firstOrCreate(
            ['kode' => 'DS-CONTOH'],
            ['tipe' => 'desa', 'nama' => 'Desa Contoh']
        );

        $dusun = Wilayah::query()->firstOrCreate(
            ['kode' => 'DSN-01'],
            ['parent_id' => $desa->id, 'tipe' => 'dusun', 'nama' => 'Dusun Krajan']
        );

        $rw = Wilayah::query()->firstOrCreate(
            ['kode' => 'RW-01'],
            ['parent_id' => $dusun->id, 'tipe' => 'rw', 'nama' => 'RW 01']
        );

        Wilayah::query()->firstOrCreate(
            ['kode' => 'RT-01'],
            [
                'parent_id' => $rw->id,
                'tipe' => 'rt',
                'nama' => 'RT 01',
                'geojson' => [
                    'type' => 'Polygon',
                    'coordinates' => [[[110.138, -7.149], [110.141, -7.149], [110.141, -7.152], [110.138, -7.152], [110.138, -7.149]]],
                ],
            ]
        );

        Wilayah::query()->firstOrCreate(
            ['kode' => 'RT-02'],
            [
                'parent_id' => $rw->id,
                'tipe' => 'rt',
                'nama' => 'RT 02',
                'geojson' => [
                    'type' => 'Polygon',
                    'coordinates' => [[[110.141, -7.149], [110.144, -7.149], [110.144, -7.152], [110.141, -7.152], [110.141, -7.149]]],
                ],
            ]
        );
    }
}
