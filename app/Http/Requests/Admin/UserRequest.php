<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Aturan validasi pengguna yang dipakai bersama Controller & Livewire UserTable.
     *
     * @return array<string, mixed>
     */
    public static function baseRules(?int $ignoreId = null, bool $isUpdate = false): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($ignoreId)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'exists:roles,name'],
            'rt_id' => ['nullable', 'required_if:role,ketua_rt', 'exists:wilayah,id'],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $targetUser = $this->route('user');
        $ignoreId = is_object($targetUser) ? $targetUser->id : (is_numeric($targetUser) ? (int) $targetUser : null);
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return array_merge(self::baseRules($ignoreId, $isUpdate), [
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'hapus_ttd' => ['sometimes', 'boolean'],
        ]);
    }
}
