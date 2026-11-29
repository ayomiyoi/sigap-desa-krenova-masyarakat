<?php

namespace App\Http\Requests\Admin;

use App\Models\Wilayah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WilayahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public static function baseRules(?int $ignoreId = null): array
    {
        return [
            'tipe' => ['required', 'in:desa,dusun,rw,rt'],
            'nama' => ['required', 'string', 'max:100'],
            'parent_id' => array_filter([
                'nullable',
                'exists:wilayah,id',
                $ignoreId !== null ? Rule::notIn([$ignoreId]) : null,
            ]),
            'kode' => ['nullable', 'string', 'max:32', Rule::unique('wilayah', 'kode')->ignore($ignoreId)],
            'geojson' => [
                'nullable',
                'json',
                function (string $attribute, mixed $value, callable $fail): void {
                    if (filled($value) && Wilayah::extractValidPolygonGeometry((string) $value) === null) {
                        $fail('GeoJSON harus bertipe Polygon atau MultiPolygon dengan koordinat valid.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('wilayah');
        $ignoreId = is_object($target) ? $target->id : (is_numeric($target) ? (int) $target : null);

        return self::baseRules($ignoreId);
    }
}
