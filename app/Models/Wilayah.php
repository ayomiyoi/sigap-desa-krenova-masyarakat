<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Wilayah extends Model
{
    use LogsActivity;

    protected $table = 'wilayah';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('wilayah')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'parent_id',
        'tipe',
        'nama',
        'kode',
        'geojson',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'geojson' => 'array',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function warga(): HasMany
    {
        return $this->hasMany(Warga::class, 'rt_id');
    }

    public function keluarga(): HasMany
    {
        return $this->hasMany(Keluarga::class, 'rt_id');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'rt_id');
    }

    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class, 'rt_id');
    }

    public function scopeRt(Builder $query): Builder
    {
        return $query->where('tipe', 'rt');
    }

    /**
     * Cek apakah wilayah masih terhubung ke sub-wilayah atau data warga/layanan.
     */
    public function hasBlockingRelations(): bool
    {
        return $this->children()->exists()
            || $this->warga()->exists()
            || $this->keluarga()->exists()
            || $this->laporan()->exists()
            || $this->surat()->exists();
    }

    /**
     * Validasi & ekstrak geometri GeoJSON bertipe Polygon atau MultiPolygon.
     *
     * @return array<string, mixed>|null
     */
    public static function extractValidPolygonGeometry(?string $rawJson): ?array
    {
        if (blank($rawJson)) {
            return null;
        }

        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            return null;
        }

        if (($decoded['type'] ?? null) === 'Feature' && is_array($decoded['geometry'] ?? null)) {
            $decoded = $decoded['geometry'];
        } elseif (($decoded['type'] ?? null) === 'FeatureCollection' && is_array($decoded['features'][0]['geometry'] ?? null)) {
            $decoded = $decoded['features'][0]['geometry'];
        }

        $type = $decoded['type'] ?? null;
        $coordinates = $decoded['coordinates'] ?? null;

        if (! in_array($type, ['Polygon', 'MultiPolygon'], true) || ! is_array($coordinates) || empty($coordinates)) {
            return null;
        }

        return [
            'type' => $type,
            'coordinates' => $coordinates,
        ];
    }
}
