<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Warga extends Model
{
    use LogsActivity;

    protected $table = 'warga';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('warga')
            ->logFillable()
            ->logExcept(['nik', 'nik_hash'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'user_id',
        'keluarga_id',
        'rt_id',
        'nik',
        'nik_hash',
        'nama_lengkap',
        'jenis_kelamin',
        'tanggal_lahir',
        'tempat_lahir',
        'agama',
        'pekerjaan',
        'status_keluarga',
        'status_kependudukan',
        'alamat',
        'no_hp',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status_keluarga' => 'kepala_keluarga',
        'status_kependudukan' => 'aktif',
    ];

    protected $hidden = [
        'nik',
        'nik_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'tanggal_lahir' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Simpan hash SHA-256 NIK agar validasi keunikan dan pencarian tetap berjalan aman
        static::saving(function (self $warga): void {
            if ($warga->isDirty('nik') && filled($warga->nik)) {
                $warga->nik_hash = hash('sha256', (string) $warga->nik);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(Keluarga::class);
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'rt_id');
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiWarga::class, 'warga_id')->latest('tanggal');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_kependudukan', 'aktif');
    }

    public function getMaskedNikAttribute(): string
    {
        $nik = (string) ($this->nik ?? '');
        if ($nik === '') {
            return '•••• •••• ••••';
        }

        return '•••• •••• '.substr($nik, -4);
    }
}
