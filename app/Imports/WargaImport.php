<?php

namespace App\Imports;

use App\Models\Keluarga;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\HeadingRowImport;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class WargaImport implements SkipsOnError, SkipsOnFailure, ToModel, WithChunkReading, WithHeadingRow, WithValidation
{
    use SkipsErrors;
    use SkipsFailures;

    public const REQUIRED_HEADERS = [
        'nik',
        'nama_lengkap',
        'jenis_kelamin',
        'tanggal_lahir',
        'rt',
        'nama_keluarga',
    ];

    private int $importedCount = 0;

    /** @var array<string, int|null> */
    private array $rtCache = [];

    /** @var array<string, int> */
    private array $keluargaCache = [];

    /** @var array<string, bool> */
    private array $seenNikHashes = [];

    /**
     * Validasi header wajib pada sheet pertama file Excel sebelum impor dijalankan.
     */
    public static function assertRequiredHeaders(UploadedFile|string $file): void
    {
        $headings = (new HeadingRowImport)->toArray($file);
        $firstRow = $headings[0][0] ?? [];
        $normalized = array_map(static fn ($col): string => strtolower(trim((string) $col)), $firstRow);

        $missing = array_values(array_diff(self::REQUIRED_HEADERS, $normalized));
        if (! empty($missing)) {
            throw ValidationException::withMessages([
                'file' => 'Header Excel tidak lengkap. Kolom wajib yang kurang: '.implode(', ', $missing).'.',
            ]);
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }

    /**
     * Normalisasi tipe sel Excel sebelum validasi dijalankan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForValidation(array $data, int $index): array
    {
        $data['nik'] = isset($data['nik']) ? trim((string) $data['nik']) : null;
        $data['jenis_kelamin'] = isset($data['jenis_kelamin']) ? strtoupper(trim((string) $data['jenis_kelamin'])) : null;
        $data['rt'] = isset($data['rt']) ? trim((string) $data['rt']) : null;
        $data['nama_keluarga'] = isset($data['nama_keluarga']) ? trim((string) $data['nama_keluarga']) : null;

        if (isset($data['tanggal_lahir']) && is_numeric($data['tanggal_lahir'])) {
            try {
                $data['tanggal_lahir'] = ExcelDate::excelToDateTimeObject((float) $data['tanggal_lahir'])->format('Y-m-d');
            } catch (Throwable) {
                // Biarkan aturan date menangkap tanggal invalid
            }
        }

        return $data;
    }

    /**
     * Aturan validasi per baris impor warga.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail): void {
                    $hash = hash('sha256', (string) $value);
                    if (isset($this->seenNikHashes[$hash]) || Warga::query()->where('nik_hash', $hash)->exists()) {
                        $fail('NIK sudah terdaftar atau duplikat di file impor.');

                        return;
                    }
                    $this->seenNikHashes[$hash] = true;
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tanggal_lahir' => ['required', 'date'],
            'rt' => [
                'required',
                function (string $attribute, mixed $value, callable $fail): void {
                    if ($this->resolveRtId((string) $value) === null) {
                        $fail("Wilayah RT '{$value}' tidak ditemukan.");
                    }
                },
            ],
            'nama_keluarga' => ['required', 'string', 'max:100'],
        ];
    }

    public function model(array $row): ?Warga
    {
        $rtId = $this->resolveRtId((string) ($row['rt'] ?? ''));
        $keluargaId = $this->resolveOrCreateKeluarga(
            (string) ($row['nama_keluarga'] ?? ''),
            $rtId,
            isset($row['no_kk']) ? trim((string) $row['no_kk']) : null,
            isset($row['alamat']) ? trim((string) $row['alamat']) : null,
        );

        $this->importedCount++;

        return new Warga([
            'keluarga_id' => $keluargaId,
            'rt_id' => $rtId,
            'nik' => (string) $row['nik'],
            'nama_lengkap' => trim((string) $row['nama_lengkap']),
            'jenis_kelamin' => (string) $row['jenis_kelamin'],
            'tanggal_lahir' => (string) $row['tanggal_lahir'],
            'tempat_lahir' => isset($row['tempat_lahir']) && $row['tempat_lahir'] !== '' ? trim((string) $row['tempat_lahir']) : null,
            'agama' => isset($row['agama']) && $row['agama'] !== '' ? trim((string) $row['agama']) : null,
            'pekerjaan' => isset($row['pekerjaan']) && $row['pekerjaan'] !== '' ? trim((string) $row['pekerjaan']) : null,
            'status_keluarga' => in_array($row['status_keluarga'] ?? '', ['kepala_keluarga', 'istri', 'anak', 'lainnya'], true)
                ? (string) $row['status_keluarga']
                : 'kepala_keluarga',
            'status_kependudukan' => 'aktif',
            'alamat' => isset($row['alamat']) && $row['alamat'] !== '' ? trim((string) $row['alamat']) : null,
            'no_hp' => isset($row['no_hp']) && $row['no_hp'] !== '' ? trim((string) $row['no_hp']) : null,
        ]);
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    /**
     * Gabungkan kegagalan validasi dan exception per baris untuk pelaporan Admin.
     *
     * @return array<int, string>
     */
    public function getRowErrors(): array
    {
        $messages = [];

        foreach ($this->failures() as $failure) {
            $msg = sprintf('Baris %d (%s): %s', $failure->row(), $failure->attribute(), implode(', ', $failure->errors()));
            $messages[] = $msg;
        }

        foreach ($this->errors() as $error) {
            $messages[] = $error->getMessage();
        }

        if (! empty($messages)) {
            Log::warning('Impor Excel warga memiliki baris gagal validasi', [
                'error_count' => count($messages),
                'errors' => array_slice($messages, 0, 20),
            ]);
        }

        return $messages;
    }

    private function resolveRtId(string $rtLabel): ?int
    {
        $key = strtolower(trim($rtLabel));
        if ($key === '') {
            return null;
        }

        if (array_key_exists($key, $this->rtCache)) {
            return $this->rtCache[$key];
        }

        $rt = Wilayah::rt()
            ->where(function ($query) use ($rtLabel): void {
                $trimmed = trim($rtLabel);
                $query->where('nama', $trimmed)->orWhere('kode', $trimmed);
            })
            ->first();

        return $this->rtCache[$key] = $rt?->id;
    }

    private function resolveOrCreateKeluarga(string $namaKeluarga, ?int $rtId, ?string $noKkInput, ?string $alamat): ?int
    {
        $cleanNoKk = $noKkInput && preg_match('/^\d{16}$/', $noKkInput) ? $noKkInput : null;

        if ($cleanNoKk === null && preg_match('/^\d{16}$/', $namaKeluarga)) {
            $cleanNoKk = $namaKeluarga;
        }

        if ($cleanNoKk !== null) {
            $hash = hash('sha256', $cleanNoKk);
            if (isset($this->keluargaCache[$hash])) {
                return $this->keluargaCache[$hash];
            }

            $keluarga = Keluarga::query()->firstOrCreate(
                ['no_kk_hash' => $hash],
                [
                    'no_kk' => $cleanNoKk,
                    'rt_id' => $rtId,
                    'alamat' => $alamat,
                ]
            );

            return $this->keluargaCache[$hash] = $keluarga->id;
        }

        $cacheKey = strtolower(($rtId ?? '0').'|'.trim($namaKeluarga));
        if (isset($this->keluargaCache[$cacheKey])) {
            return $this->keluargaCache[$cacheKey];
        }

        // Buat nomor KK sintetis deterministik 16 digit jika Excel hanya menyertakan label nama keluarga
        $numericSuffix = substr(preg_replace('/\D/', '', md5($cacheKey)) ?: '00000000000000', 0, 14);
        $syntheticNoKk = '99'.str_pad($numericSuffix, 14, '0');
        $hash = hash('sha256', $syntheticNoKk);

        $keluarga = Keluarga::query()->firstOrCreate(
            ['no_kk_hash' => $hash],
            [
                'no_kk' => $syntheticNoKk,
                'rt_id' => $rtId,
                'alamat' => $alamat ?: $namaKeluarga,
            ]
        );

        return $this->keluargaCache[$cacheKey] = $keluarga->id;
    }
}
