<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FasilitasDesa extends Model
{
    protected $table = 'fasilitas_desa';

    protected $fillable = [
        'nama',
        'kategori',
        'deskripsi',
        'foto',
        'latitude',
        'longitude',
        'alamat',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kategori' => 'umum',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
