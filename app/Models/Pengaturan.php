<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Throwable;

class Pengaturan extends Model
{
    use LogsActivity;

    public const CACHE_KEY = 'pengaturan.*';

    protected $table = 'pengaturan';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pengaturan')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            Cache::forget(self::CACHE_KEY);
        });

        static::deleted(static function (): void {
            Cache::forget(self::CACHE_KEY);
        });
    }

    /**
     * Ambil seluruh pasangan key => value ter-cache dari tabel pengaturan.
     *
     * @return array<string, mixed>
     */
    public static function getAllCached(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, static function (): array {
                return static::query()
                    ->get()
                    ->mapWithKeys(static function (self $item): array {
                        $value = $item->type === 'json' && is_string($item->value)
                            ? json_decode($item->value, true)
                            : $item->value;

                        return [$item->key => $value];
                    })
                    ->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Ambil satu nilai pengaturan berdasarkan key dengan fallback aman.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::getAllCached();

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        if ($default !== null) {
            return $default;
        }

        return config("sigap.identitas.{$key}");
    }

    /**
     * Simpan atau perbarui satu entri pengaturan dan hapus cache-nya.
     */
    public static function setValue(string $key, mixed $value, string $type = 'text', string $group = 'identitas'): self
    {
        $storedValue = $type === 'json' && is_array($value)
            ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : ($value !== null ? (string) $value : null);

        $record = static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'type' => $type,
                'group' => $group,
            ]
        );

        Cache::forget(self::CACHE_KEY);

        return $record;
    }
}
