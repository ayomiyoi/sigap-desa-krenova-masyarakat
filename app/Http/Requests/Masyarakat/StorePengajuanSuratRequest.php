<?php

namespace App\Http\Requests\Masyarakat;

use App\Enums\RoleName;
use App\Models\JenisSurat;
use App\Services\PengajuanSuratMasyarakatService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePengajuanSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        $jenisSurat = $this->route('jenisSurat');

        return $jenisSurat instanceof JenisSurat
            && $jenisSurat->aktif
            && ($this->user()?->hasRole(RoleName::MASYARAKAT->value) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var JenisSurat $jenisSurat */
        $jenisSurat = $this->route('jenisSurat');
        $config = app(PengajuanSuratMasyarakatService::class)->buildValidationConfig($jenisSurat);

        return $config['rules'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var JenisSurat $jenisSurat */
        $jenisSurat = $this->route('jenisSurat');
        $config = app(PengajuanSuratMasyarakatService::class)->buildValidationConfig($jenisSurat);

        return $config['messages'];
    }
}
