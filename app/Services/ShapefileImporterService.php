<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use ZipArchive;

class ShapefileImporterService
{
    private const MAX_UNCOMPRESSED_BYTES = 25 * 1024 * 1024;

    private const MAX_FEATURES = 500;

    /**
     * Parsing berkas batas wilayah (.zip Shapefile, .shp/.dbf, atau .geojson/.json) menjadi GeoJSON FeatureCollection WGS84.
     *
     * @return array{
     *     type: string,
     *     features: list<array<string, mixed>>,
     *     meta: array{source_name: string, total_features: int, truncated: bool, crs: string}
     * }
     */
    public function parseUpload(UploadedFile $file, ?UploadedFile $dbfFile = null, ?UploadedFile $prjFile = null): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $sourceName = $file->getClientOriginalName() ?: 'batas-wilayah';

        if (! in_array($ext, ['zip', 'geojson', 'json', 'shp'], true)) {
            throw new InvalidArgumentException('Format berkas tidak didukung. Unggah berkas .zip (Shapefile), .shp, atau .geojson/.json.');
        }

        if (in_array($ext, ['geojson', 'json'], true)) {
            $rawJson = (string) file_get_contents($file->getRealPath());

            return $this->normalizeGeoJsonString($rawJson, $sourceName);
        }

        if ($ext === 'shp') {
            $shpBytes = (string) file_get_contents($file->getRealPath());
            $dbfBytes = $dbfFile ? (string) file_get_contents($dbfFile->getRealPath()) : null;
            $prjText = $prjFile ? (string) file_get_contents($prjFile->getRealPath()) : null;

            return $this->parseShapefileBinaries($shpBytes, $dbfBytes, $prjText, $sourceName);
        }

        return $this->parseZipArchive($file->getRealPath(), $sourceName);
    }

    /**
     * Menghasilkan template FeatureCollection Batas Administrasi RT & RW terbaru berpusat pada koordinat desa/GPS.
     *
     * @return array<string, mixed>
     */
    public function officialRtRwTemplate(float $centerLat, float $centerLng, string $namaDesa = 'Desa Sigap'): array
    {
        $latSpan = 0.0014;
        $lngSpan = 0.0017;

        $rw1Ring = $this->rectangleRing($centerLng - 2.0 * $lngSpan, $centerLat - $latSpan, $centerLng, $centerLat + $latSpan);
        $rw2Ring = $this->rectangleRing($centerLng, $centerLat - $latSpan, $centerLng + 2.0 * $lngSpan, $centerLat + $latSpan);

        $blocks = [
            [
                'kode' => 'RW-01',
                'nama' => 'RW 01',
                'tipe' => 'rw',
                'ring' => $rw1Ring,
                'props' => [
                    'NAMOBJ' => 'RW 01',
                    'WADMKD' => $namaDesa,
                    'WADMRW' => '01',
                    'WADMRT' => null,
                    'KODE_WIL' => 'RW-01',
                    'SUMBER' => 'Template Batas Administrasi RT/RW Terbaru (SIGAP)',
                ],
            ],
            [
                'kode' => 'RW-02',
                'nama' => 'RW 02',
                'tipe' => 'rw',
                'ring' => $rw2Ring,
                'props' => [
                    'NAMOBJ' => 'RW 02',
                    'WADMKD' => $namaDesa,
                    'WADMRW' => '02',
                    'WADMRT' => null,
                    'KODE_WIL' => 'RW-02',
                    'SUMBER' => 'Template Batas Administrasi RT/RW Terbaru (SIGAP)',
                ],
            ],
        ];

        $rtConfigs = [
            ['RT 01', 'RT-01', '01', '01', -2, -1, -1, 0],
            ['RT 02', 'RT-02', '02', '01', -1, 0, -1, 0],
            ['RT 03', 'RT-03', '03', '01', -2, -1, 0, 1],
            ['RT 04', 'RT-04', '04', '01', -1, 0, 0, 1],
            ['RT 05', 'RT-05', '05', '02', 0, 1, -1, 1],
            ['RT 06', 'RT-06', '06', '02', 1, 2, -1, 1],
        ];

        foreach ($rtConfigs as [$nama, $kode, $rtNo, $rwNo, $xMinMul, $xMaxMul, $yMinMul, $yMaxMul]) {
            $blocks[] = [
                'kode' => $kode,
                'nama' => "{$nama} / RW {$rwNo}",
                'tipe' => 'rt',
                'ring' => $this->rectangleRing(
                    $centerLng + $xMinMul * $lngSpan,
                    $centerLat + $yMinMul * $latSpan,
                    $centerLng + $xMaxMul * $lngSpan,
                    $centerLat + $yMaxMul * $latSpan
                ),
                'props' => [
                    'NAMOBJ' => "{$nama} RW {$rwNo}",
                    'WADMKD' => $namaDesa,
                    'WADMRW' => $rwNo,
                    'WADMRT' => $rtNo,
                    'KODE_WIL' => $kode,
                    'SUMBER' => 'Template Batas Administrasi RT/RW Terbaru (SIGAP)',
                ],
            ];
        }

        $features = [];
        foreach ($blocks as $idx => $block) {
            $geometry = [
                'type' => 'Polygon',
                'coordinates' => [$block['ring']],
            ];

            $features[] = [
                'type' => 'Feature',
                'properties' => array_merge($block['props'], [
                    '_sigap' => [
                        'index' => $idx,
                        'suggested_nama' => $block['nama'],
                        'suggested_kode' => $block['kode'],
                        'suggested_tipe' => $block['tipe'],
                    ],
                ]),
                'geometry' => $geometry,
            ];
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'source_name' => 'Template Resmi Batas Administrasi RT & RW Terbaru',
                'total_features' => count($features),
                'truncated' => false,
                'crs' => 'EPSG:4326 (WGS84)',
            ],
        ];
    }

    /**
     * @return list<list<float>>
     */
    private function rectangleRing(float $minLng, float $minLat, float $maxLng, float $maxLat): array
    {
        $p1 = [round($minLng, 7), round($minLat, 7)];
        $p2 = [round($maxLng, 7), round($minLat, 7)];
        $p3 = [round($maxLng, 7), round($maxLat, 7)];
        $p4 = [round($minLng, 7), round($maxLat, 7)];

        return [$p1, $p2, $p3, $p4, $p1];
    }

    /**
     * @return array{
     *     type: string,
     *     features: list<array<string, mixed>>,
     *     meta: array{source_name: string, total_features: int, truncated: bool, crs: string}
     * }
     */
    private function parseZipArchive(string $zipPath, string $sourceName): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new InvalidArgumentException('Berkas ZIP Shapefile tidak dapat dibuka atau rusak.');
        }

        try {
            $shpIndex = null;
            $dbfIndex = null;
            $prjIndex = null;
            $geojsonIndex = null;
            $totalUncompressed = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $name = (string) ($stat['name'] ?? '');
                if (str_contains($name, '__MACOSX/') || str_ends_with($name, '/')) {
                    continue;
                }

                $totalUncompressed += (int) ($stat['size'] ?? 0);
                if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                    throw new InvalidArgumentException('Ukuran ekstrak Shapefile melebihi batas maksimal 25 MB.');
                }

                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if ($ext === 'shp' && $shpIndex === null) {
                    $shpIndex = $i;
                } elseif ($ext === 'dbf' && $dbfIndex === null) {
                    $dbfIndex = $i;
                } elseif ($ext === 'prj' && $prjIndex === null) {
                    $prjIndex = $i;
                } elseif (in_array($ext, ['geojson', 'json'], true) && $geojsonIndex === null) {
                    $geojsonIndex = $i;
                }
            }

            if ($shpIndex === null && $geojsonIndex !== null) {
                $rawJson = (string) $zip->getFromIndex($geojsonIndex);

                return $this->normalizeGeoJsonString($rawJson, $sourceName);
            }

            if ($shpIndex === null) {
                throw new InvalidArgumentException('Arsip ZIP tidak berisi berkas .shp (Shapefile) maupun .geojson.');
            }

            $shpBytes = (string) $zip->getFromIndex($shpIndex);
            $dbfBytes = $dbfIndex !== null ? (string) $zip->getFromIndex($dbfIndex) : null;
            $prjText = $prjIndex !== null ? (string) $zip->getFromIndex($prjIndex) : null;

            return $this->parseShapefileBinaries($shpBytes, $dbfBytes, $prjText, $sourceName);
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array{
     *     type: string,
     *     features: list<array<string, mixed>>,
     *     meta: array{source_name: string, total_features: int, truncated: bool, crs: string}
     * }
     */
    private function normalizeGeoJsonString(string $rawJson, string $sourceName): array
    {
        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Isi berkas GeoJSON/JSON tidak valid.');
        }

        $rawFeatures = match ($decoded['type'] ?? null) {
            'FeatureCollection' => is_array($decoded['features'] ?? null) ? $decoded['features'] : [],
            'Feature' => [$decoded],
            'Polygon', 'MultiPolygon' => [['type' => 'Feature', 'properties' => [], 'geometry' => $decoded]],
            default => [],
        };

        $features = [];
        $truncated = false;

        foreach ($rawFeatures as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $geometry = $feature['geometry'] ?? null;
            if (! is_array($geometry) || ! in_array($geometry['type'] ?? null, ['Polygon', 'MultiPolygon'], true)) {
                continue;
            }

            if (count($features) >= self::MAX_FEATURES) {
                $truncated = true;
                break;
            }

            $props = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $features[] = $this->decorateFeature($geometry, $props, count($features));
        }

        if ($features === []) {
            throw new InvalidArgumentException('Tidak ditemukan geometri bertipe Polygon atau MultiPolygon di berkas tersebut.');
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'source_name' => $sourceName,
                'total_features' => count($features),
                'truncated' => $truncated,
                'crs' => 'EPSG:4326 (WGS84)',
            ],
        ];
    }

    /**
     * Parsing binary ESRI Shapefile (.shp + opsional .dbf + opsional .prj).
     *
     * @return array{
     *     type: string,
     *     features: list<array<string, mixed>>,
     *     meta: array{source_name: string, total_features: int, truncated: bool, crs: string}
     * }
     */
    private function parseShapefileBinaries(string $shpBytes, ?string $dbfBytes, ?string $prjText, string $sourceName): array
    {
        if (strlen($shpBytes) < 100) {
            throw new InvalidArgumentException('Header berkas .shp tidak lengkap atau rusak.');
        }

        $headerInt = unpack('NfileCode', substr($shpBytes, 0, 4));
        if (($headerInt['fileCode'] ?? 0) !== 9994) {
            throw new InvalidArgumentException('Berkas .shp bukan format ESRI Shapefile yang valid (magic code salah).');
        }

        $headerInfo = unpack('Vversion/VshapeType/dxmin/dymin/dxmax/dymax', substr($shpBytes, 28, 40));
        $fileShapeType = (int) ($headerInfo['shapeType'] ?? 0);
        if (! in_array($fileShapeType, [0, 5, 15, 25], true)) {
            throw new InvalidArgumentException("Tipe Shapefile ({$fileShapeType}) bukan poligon batas wilayah (Polygon / PolygonZ / PolygonM).");
        }

        $crsSpec = $this->detectCrs($prjText, (float) $headerInfo['xmin'], (float) $headerInfo['ymin']);
        $dbfRows = $dbfBytes ? $this->parseDbfRecords($dbfBytes) : [];

        $offset = 100;
        $totalLen = strlen($shpBytes);
        $features = [];
        $recordIndex = 0;
        $truncated = false;

        while ($offset + 8 <= $totalLen) {
            $recHead = unpack('NrecNum/NcontentWords', substr($shpBytes, $offset, 8));
            $contentLen = ((int) ($recHead['contentWords'] ?? 0)) * 2;
            $offset += 8;

            if ($contentLen <= 0 || $offset + $contentLen > $totalLen) {
                break;
            }

            $recordData = substr($shpBytes, $offset, $contentLen);
            $offset += $contentLen;

            $props = $dbfRows[$recordIndex] ?? [];
            $recordIndex++;

            $recType = (int) (unpack('Vtype', substr($recordData, 0, 4))['type'] ?? 0);
            if ($recType === 0 || ! in_array($recType, [5, 15, 25], true) || strlen($recordData) < 44) {
                continue;
            }

            $polyMeta = unpack('VnumParts/VnumPoints', substr($recordData, 36, 8));
            $numParts = (int) ($polyMeta['numParts'] ?? 0);
            $numPoints = (int) ($polyMeta['numPoints'] ?? 0);

            $partsStart = 44;
            $pointsStart = $partsStart + ($numParts * 4);
            $pointsEnd = $pointsStart + ($numPoints * 16);

            if ($numParts < 1 || $numPoints < 3 || $pointsEnd > strlen($recordData)) {
                continue;
            }

            $parts = array_values(unpack("V{$numParts}", substr($recordData, $partsStart, $numParts * 4)) ?: []);
            $coordsRaw = unpack('d*', substr($recordData, $pointsStart, $numPoints * 16)) ?: [];
            $coordsList = array_values($coordsRaw);

            $rings = [];
            for ($p = 0; $p < $numParts; $p++) {
                $startIdx = $parts[$p];
                $endIdx = ($p + 1 < $numParts) ? $parts[$p + 1] : $numPoints;

                $ring = [];
                for ($pt = $startIdx; $pt < $endIdx; $pt++) {
                    $x = (float) ($coordsList[$pt * 2] ?? 0.0);
                    $y = (float) ($coordsList[$pt * 2 + 1] ?? 0.0);
                    [$lng, $lat] = $this->projectToWgs84($x, $y, $crsSpec);
                    $ring[] = [round($lng, 7), round($lat, 7)];
                }

                if (count($ring) >= 3) {
                    if ($ring[0] !== $ring[count($ring) - 1]) {
                        $ring[] = $ring[0];
                    }
                    $rings[] = $ring;
                }
            }

            if ($rings === []) {
                continue;
            }

            $geometry = $this->ringsToPolygonGeometry($rings);

            if (count($features) >= self::MAX_FEATURES) {
                $truncated = true;
                break;
            }

            $features[] = $this->decorateFeature($geometry, $props, count($features));
        }

        if ($features === []) {
            throw new InvalidArgumentException('Tidak ditemukan fitur poligon batas wilayah yang valid di berkas .shp.');
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'source_name' => $sourceName,
                'total_features' => count($features),
                'truncated' => $truncated,
                'crs' => $crsSpec['label'],
            ],
        ];
    }

    /**
     * Mengubah daftar ring Shapefile menjadi GeoJSON Polygon / MultiPolygon.
     *
     * @param  list<list<list<float>>>  $rings
     * @return array<string, mixed>
     */
    private function ringsToPolygonGeometry(array $rings): array
    {
        if (count($rings) === 1) {
            return [
                'type' => 'Polygon',
                'coordinates' => [$rings[0]],
            ];
        }

        $polygons = [];
        $currentPolygon = null;

        foreach ($rings as $ring) {
            // Menurut spesifikasi ESRI Shapefile: outer ring berarah searah jarum jam (signedArea > 0 pada shoelace CW).
            $isClockwise = $this->signedShoelaceClockwise($ring) >= 0;

            if ($isClockwise || $currentPolygon === null) {
                if ($currentPolygon !== null) {
                    $polygons[] = $currentPolygon;
                }
                $currentPolygon = [$ring];
            } else {
                $currentPolygon[] = $ring;
            }
        }

        if ($currentPolygon !== null) {
            $polygons[] = $currentPolygon;
        }

        if (count($polygons) === 1) {
            return [
                'type' => 'Polygon',
                'coordinates' => $polygons[0],
            ];
        }

        return [
            'type' => 'MultiPolygon',
            'coordinates' => $polygons,
        ];
    }

    /**
     * @param  list<list<float>>  $ring
     */
    private function signedShoelaceClockwise(array $ring): float
    {
        $area = 0.0;
        $count = count($ring);
        for ($i = 0; $i < $count - 1; $i++) {
            $area += ($ring[$i + 1][0] - $ring[$i][0]) * ($ring[$i + 1][1] + $ring[$i][1]);
        }

        return $area;
    }

    /**
     * Parsing tabel atribut dBASE III/IV (.dbf) untuk memberi label otomatis per poligon.
     *
     * @return list<array<string, string|null>>
     */
    private function parseDbfRecords(string $dbfBytes): array
    {
        if (strlen($dbfBytes) < 32) {
            return [];
        }

        $head = unpack('VnumRecords/vheaderLen/vrecordLen', substr($dbfBytes, 4, 8));
        $numRecords = (int) ($head['numRecords'] ?? 0);
        $headerLen = (int) ($head['headerLen'] ?? 0);
        $recordLen = (int) ($head['recordLen'] ?? 0);

        if ($numRecords <= 0 || $headerLen < 33 || $recordLen <= 1 || $headerLen > strlen($dbfBytes)) {
            return [];
        }

        $fields = [];
        $pos = 32;
        while ($pos + 32 <= $headerLen - 1) {
            if (ord($dbfBytes[$pos]) === 0x0D) {
                break;
            }

            $rawName = substr($dbfBytes, $pos, 11);
            $name = rtrim(explode("\0", $rawName)[0]);
            $length = ord($dbfBytes[$pos + 16]);

            if ($name !== '' && $length > 0) {
                $fields[] = ['name' => $name, 'length' => $length];
            }
            $pos += 32;
        }

        if ($fields === []) {
            return [];
        }

        $rows = [];
        $offset = $headerLen;
        $totalLen = strlen($dbfBytes);

        for ($r = 0; $r < $numRecords && $offset + $recordLen <= $totalLen; $r++) {
            $rowRaw = substr($dbfBytes, $offset, $recordLen);
            $offset += $recordLen;

            $cursor = 1; // Byte 0 = deletion flag
            $row = [];
            foreach ($fields as $field) {
                $val = trim(substr($rowRaw, $cursor, $field['length']));
                $cursor += $field['length'];
                $row[$field['name']] = $val === ''
                    ? null
                    : mb_convert_encoding($val, 'UTF-8', 'UTF-8, ISO-8859-1');
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $geometry
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private function decorateFeature(array $geometry, array $props, int $index): array
    {
        $suggested = $this->inferWilayahSuggestion($props, $index);

        $props['_sigap'] = [
            'index' => $index,
            'suggested_nama' => $suggested['nama'],
            'suggested_kode' => $suggested['kode'],
            'suggested_tipe' => $suggested['tipe'],
        ];

        return [
            'type' => 'Feature',
            'properties' => $props,
            'geometry' => $geometry,
        ];
    }

    /**
     * Inferensi nama, kode, dan tingkat (rt/rw/dusun/desa) dari skema kolom Shapefile Indonesia/BIG/ATR-BPN.
     *
     * @param  array<string, mixed>  $props
     * @return array{nama: string, kode: string|null, tipe: string}
     */
    private function inferWilayahSuggestion(array $props, int $index): array
    {
        $upper = [];
        foreach ($props as $k => $v) {
            if (is_scalar($v) && trim((string) $v) !== '') {
                $upper[strtoupper((string) $k)] = trim((string) $v);
            }
        }

        $rtVal = $upper['WADMRT'] ?? $upper['RT'] ?? $upper['NO_RT'] ?? $upper['KD_RT'] ?? null;
        $rwVal = $upper['WADMRW'] ?? $upper['RW'] ?? $upper['NO_RW'] ?? $upper['KD_RW'] ?? null;
        $dusunVal = $upper['DUSUN'] ?? $upper['WADMDUSUN'] ?? $upper['LINGKUNGAN'] ?? null;
        $desaVal = $upper['WADMKD'] ?? $upper['DESA'] ?? $upper['KELURAHAN'] ?? null;
        $rawName = $upper['NAMOBJ'] ?? $upper['NAMA'] ?? $upper['NAME'] ?? $upper['LABEL'] ?? $upper['WILAYAH'] ?? null;
        $rawKode = $upper['KODE_WIL'] ?? $upper['KODE'] ?? $upper['CODE'] ?? $upper['ID_WIL'] ?? null;

        $tipe = 'rt';
        $nama = $rawName ?? 'Wilayah '.($index + 1);

        if ($rtVal !== null) {
            $tipe = 'rt';
            $rtLabel = preg_match('/^rt/i', $rtVal) ? $rtVal : 'RT '.str_pad($rtVal, 2, '0', STR_PAD_LEFT);
            $nama = $rwVal !== null && ! preg_match('/rw/i', $rtLabel)
                ? "{$rtLabel} / RW ".str_pad($rwVal, 2, '0', STR_PAD_LEFT)
                : $rtLabel;
            $rawKode ??= 'RT-'.str_pad(preg_replace('/\D+/', '', $rtVal) ?: (string) ($index + 1), 2, '0', STR_PAD_LEFT);
        } elseif ($rwVal !== null) {
            $tipe = 'rw';
            $nama = preg_match('/^rw/i', $rwVal) ? $rwVal : 'RW '.str_pad($rwVal, 2, '0', STR_PAD_LEFT);
            $rawKode ??= 'RW-'.str_pad(preg_replace('/\D+/', '', $rwVal) ?: (string) ($index + 1), 2, '0', STR_PAD_LEFT);
        } elseif ($dusunVal !== null) {
            $tipe = 'dusun';
            $nama = $dusunVal;
        } elseif ($rawName !== null) {
            if (preg_match('/\bRT\b/i', $rawName)) {
                $tipe = 'rt';
            } elseif (preg_match('/\bRW\b/i', $rawName)) {
                $tipe = 'rw';
            } elseif (preg_match('/\bdusun\b/i', $rawName)) {
                $tipe = 'dusun';
            } elseif ($desaVal !== null && strcasecmp($rawName, $desaVal) === 0) {
                $tipe = 'desa';
            }
        } elseif ($desaVal !== null) {
            $tipe = 'desa';
            $nama = $desaVal;
        }

        return [
            'nama' => $nama,
            'kode' => $rawKode,
            'tipe' => $tipe,
        ];
    }

    /**
     * Deteksi sistem koordinat (.prj WKT atau heuristik rentang koordinat).
     *
     * @return array{mode: string, label: string, zone?: int, south?: bool}
     */
    private function detectCrs(?string $prjText, float $sampleX, float $sampleY): array
    {
        if (abs($sampleX) <= 180.0 && abs($sampleY) <= 90.0) {
            return ['mode' => 'wgs84', 'label' => 'EPSG:4326 (WGS84)'];
        }

        $wkt = strtoupper((string) $prjText);

        if (str_contains($wkt, 'MERCATOR') || str_contains($wkt, '3857')) {
            return ['mode' => 'mercator', 'label' => 'EPSG:3857 (Web Mercator -> WGS84)'];
        }

        if (preg_match('/UTM[_\s]*ZONE[_\s]*(\d{1,2})([NS])?/i', $wkt, $m)) {
            $zone = (int) $m[1];
            $south = strtoupper($m[2] ?? '') === 'S' || str_contains($wkt, 'SOUTHERN') || $sampleY > 1000000;

            return [
                'mode' => 'utm',
                'zone' => $zone,
                'south' => $south,
                'label' => "UTM Zone {$zone}".($south ? 'S' : 'N').' (-> WGS84)',
            ];
        }

        if (abs($sampleX) > 200000 && abs($sampleX) <= 20037509 && abs($sampleY) > 1000000) {
            return ['mode' => 'mercator', 'label' => 'EPSG:3857 (Auto -> WGS84)'];
        }

        return ['mode' => 'wgs84', 'label' => 'EPSG:4326 (Default)'];
    }

    /**
     * @param  array{mode: string, label: string, zone?: int, south?: bool}  $crs
     * @return array{0: float, 1: float} [lng, lat]
     */
    private function projectToWgs84(float $x, float $y, array $crs): array
    {
        if ($crs['mode'] === 'mercator') {
            $lng = ($x / 20037508.342789244) * 180.0;
            $latRad = ($y / 20037508.342789244) * M_PI;
            $lat = (180.0 / M_PI) * (2.0 * atan(exp($latRad)) - M_PI_2);

            return [$lng, $lat];
        }

        if ($crs['mode'] === 'utm') {
            return $this->utmToWgs84($x, $y, (int) ($crs['zone'] ?? 49), (bool) ($crs['south'] ?? true));
        }

        return [$x, $y];
    }

    /**
     * Konversi UTM (WGS84 Ellipsoid) ke koordinat geografis [lng, lat].
     *
     * @return array{0: float, 1: float}
     */
    private function utmToWgs84(float $easting, float $northing, int $zone, bool $southernHemisphere): array
    {
        $a = 6378137.0;
        $eccSquared = 0.00669438;
        $k0 = 0.9996;

        $x = $easting - 500000.0;
        $y = $southernHemisphere ? ($northing - 10000000.0) : $northing;

        $eccPrimeSquared = $eccSquared / (1.0 - $eccSquared);
        $M = $y / $k0;
        $mu = $M / ($a * (1.0 - $eccSquared / 4.0 - 3.0 * pow($eccSquared, 2) / 64.0 - 5.0 * pow($eccSquared, 3) / 256.0));

        $e1 = (1.0 - sqrt(1.0 - $eccSquared)) / (1.0 + sqrt(1.0 - $eccSquared));
        $phi1Rad = $mu
            + (3.0 * $e1 / 2.0 - 27.0 * pow($e1, 3) / 32.0) * sin(2.0 * $mu)
            + (21.0 * pow($e1, 2) / 16.0 - 55.0 * pow($e1, 4) / 32.0) * sin(4.0 * $mu)
            + (151.0 * pow($e1, 3) / 96.0) * sin(6.0 * $mu);

        $n1 = $a / sqrt(1.0 - $eccSquared * pow(sin($phi1Rad), 2));
        $t1 = pow(tan($phi1Rad), 2);
        $c1 = $eccPrimeSquared * pow(cos($phi1Rad), 2);
        $r1 = $a * (1.0 - $eccSquared) / pow(1.0 - $eccSquared * pow(sin($phi1Rad), 2), 1.5);
        $d = $x / ($n1 * $k0);

        $latRad = $phi1Rad - ($n1 * tan($phi1Rad) / $r1) * (
            pow($d, 2) / 2.0
            - (5.0 + 3.0 * $t1 + 10.0 * $c1 - 4.0 * pow($c1, 2) - 9.0 * $eccPrimeSquared) * pow($d, 4) / 24.0
            + (61.0 + 90.0 * $t1 + 298.0 * $c1 + 45.0 * pow($t1, 2) - 252.0 * $eccPrimeSquared - 3.0 * pow($c1, 2)) * pow($d, 6) / 720.0
        );

        $lngOrigin = ($zone - 1) * 6 - 180 + 3;
        $lngRad = (
            $d
            - (1.0 + 2.0 * $t1 + $c1) * pow($d, 3) / 6.0
            + (5.0 - 2.0 * $c1 + 28.0 * $t1 - 3.0 * pow($c1, 2) + 8.0 * $eccPrimeSquared + 24.0 * pow($t1, 2)) * pow($d, 5) / 120.0
        ) / cos($phi1Rad);

        return [$lngOrigin + rad2deg($lngRad), rad2deg($latRad)];
    }
}
