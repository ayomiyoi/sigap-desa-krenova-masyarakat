<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class WargaTemplateExport implements FromArray, WithHeadings
{
    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'nik',
            'nama_lengkap',
            'jenis_kelamin',
            'tanggal_lahir',
            'rt',
            'nama_keluarga',
            'tempat_lahir',
            'agama',
            'pekerjaan',
            'status_keluarga',
            'alamat',
            'no_hp',
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [
            [
                '3301010101010001',
                'Ahmad Contoh',
                'L',
                '1988-04-15',
                'RT 01',
                'Keluarga Ahmad Contoh',
                'Semarang',
                'Islam',
                'Petani',
                'kepala_keluarga',
                'Jl. Merdeka No. 1',
                '081234567890',
            ],
        ];
    }
}
