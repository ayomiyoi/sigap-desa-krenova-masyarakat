<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PotensiDesa extends Model
{
    protected $table = 'potensi_desa';

    protected $fillable = [
        'nama',
        'tipe',
        'deskripsi',
        'foto',
        'latitude',
        'longitude',
        'kontak',
        'aktif',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tipe' => 'wisata',
        'aktif' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
