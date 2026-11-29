<?php

namespace App\Exports;

use App\Models\Warga;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class WargaExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        protected bool $includeFullNik = false,
        protected ?int $rtId = null,
        protected ?string $status = null,
    ) {}

    public function query(): Builder
    {
        return Warga::query()
            ->with(['rt', 'keluarga'])
            ->when($this->rtId !== null, fn (Builder $q) => $q->where('rt_id', $this->rtId))
            ->when(filled($this->status), fn (Builder $q) => $q->where('status_kependudukan', $this->status))
            ->orderBy('nama_lengkap');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'ID',
            'NIK',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Tanggal Lahir',
            'Tempat Lahir',
            'Agama',
            'Pekerjaan',
            'Status Keluarga',
            'Status Kependudukan',
            'RT',
            'Alamat',
            'No. HP',
        ];
    }

    /**
     * @param  Warga  $warga
     * @return array<int, mixed>
     */
    public function map($warga): array
    {
        $nikDisplay = $this->includeFullNik
            ? "'".(string) $warga->nik
            : $warga->masked_nik;

        return [
            $warga->id,
            $nikDisplay,
            $this->sanitizeFormula($warga->nama_lengkap),
            $warga->jenis_kelamin,
            $warga->tanggal_lahir?->format('Y-m-d'),
            $this->sanitizeFormula($warga->tempat_lahir),
            $this->sanitizeFormula($warga->agama),
            $this->sanitizeFormula($warga->pekerjaan),
            $warga->status_keluarga,
            $warga->status_kependudukan,
            $this->sanitizeFormula($warga->rt?->nama),
            $this->sanitizeFormula($warga->alamat),
            $this->sanitizeFormula($warga->no_hp),
        ];
    }

    /**
     * Netralisir karakter awal rumus spreadsheet (=, +, -, @) demi mencegah Excel Formula Injection.
     */
    private function sanitizeFormula(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/^[=+\-@]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
