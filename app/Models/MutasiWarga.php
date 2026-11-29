<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiWarga extends Model
{
    protected $table = 'mutasi_warga';

    protected $fillable = [
        'warga_id',
        'tipe',
        'tanggal',
        'keterangan',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $mutasi): void {
            $status = match ($mutasi->tipe) {
                'wafat' => 'wafat',
                'pindah_keluar' => 'pindah',
                default => 'aktif',
            };

            $mutasi->warga()?->update(['status_kependudukan' => $status]);
        });
    }

    public function warga(): BelongsTo
    {
        return $this->belongsTo(Warga::class, 'warga_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
