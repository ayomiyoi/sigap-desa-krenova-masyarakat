<?php

namespace App\Http\Requests\Masyarakat;

use App\Models\Surat;
use App\Services\PengajuanSuratMasyarakatService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePengajuanSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        $surat = $this->route('surat');

        return $surat instanceof Surat
            && ($this->user()?->can('update', $surat) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Surat $surat */
        $surat = $this->route('surat');
        $surat->loadMissing('jenis');
        $config = app(PengajuanSuratMasyarakatService::class)->buildValidationConfig($surat->jenis, $surat);

        return $config['rules'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var Surat $surat */
        $surat = $this->route('surat');
        $surat->loadMissing('jenis');
        $config = app(PengajuanSuratMasyarakatService::class)->buildValidationConfig($surat->jenis, $surat);

        return $config['messages'];
    }
}
