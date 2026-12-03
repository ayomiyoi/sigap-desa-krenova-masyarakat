<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisSurat extends Model
{
    protected $table = 'jenis_surat';

    protected $fillable = [
        'nama',
        'slug',
        'kode_klasifikasi',
        'deskripsi',
        'persyaratan',
        'template_isi',
        'template_html',
        'form_fields',
        'template_settings',
        'source_pdf_path',
        'aktif',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'aktif' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'persyaratan' => 'array',
            'form_fields' => 'array',
            'template_settings' => 'array',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Kembalikan skema field form dinamis efektif untuk pengajuan surat ini.
     *
     * @return array<int, array<string, mixed>>
     */
    public function effectiveFormFields(): array
    {
        if (is_array($this->form_fields) && count($this->form_fields) > 0) {
            return array_values(array_filter(array_map(static function ($field): ?array {
                if (! is_array($field) || blank($field['label'] ?? null) || blank($field['key'] ?? null)) {
                    return null;
                }

                return [
                    'key' => (string) $field['key'],
                    'label' => (string) $field['label'],
                    'type' => in_array($field['type'] ?? 'text', ['text', 'textarea', 'number', 'date'], true)
                        ? (string) $field['type']
                        : 'text',
                    'required' => (bool) ($field['required'] ?? true),
                    'placeholder' => (string) ($field['placeholder'] ?? ''),
                ];
            }, $this->form_fields)));
        }

        return [
            [
                'key' => 'keperluan',
                'label' => 'Keperluan / Tujuan Surat',
                'type' => 'text',
                'required' => true,
                'placeholder' => 'Contoh: Persyaratan administrasi perbankan / sekolah',
            ],
            [
                'key' => 'keterangan',
                'label' => 'Keterangan Tambahan',
                'type' => 'textarea',
                'required' => false,
                'placeholder' => 'Informasi tambahan bila diperlukan (opsional)',
            ],
        ];
    }

    /**
     * Pengaturan tata letak dokumen DomPDF dengan nilai bawaan aman.
     *
     * @return array{
     *     use_kop_desa: bool,
     *     use_header_judul: bool,
     *     use_biodata_table: bool,
     *     use_ttd_kades: bool,
     *     use_ttd_pemohon: bool,
     *     paper_size: string
     * }
     */
    public function effectiveTemplateSettings(): array
    {
        $raw = is_array($this->template_settings) ? $this->template_settings : [];
        $paperSize = (string) ($raw['paper_size'] ?? 'a4');

        return [
            'use_kop_desa' => array_key_exists('use_kop_desa', $raw) ? (bool) $raw['use_kop_desa'] : true,
            'use_header_judul' => array_key_exists('use_header_judul', $raw) ? (bool) $raw['use_header_judul'] : true,
            'use_biodata_table' => array_key_exists('use_biodata_table', $raw)
                ? (bool) $raw['use_biodata_table']
                : blank($this->template_html),
            'use_ttd_kades' => array_key_exists('use_ttd_kades', $raw) ? (bool) $raw['use_ttd_kades'] : true,
            // FR-14 — tanda tangan pemohon hanya diminta bila template surat memerlukannya.
            'use_ttd_pemohon' => array_key_exists('use_ttd_pemohon', $raw) ? (bool) $raw['use_ttd_pemohon'] : false,
            'paper_size' => in_array($paperSize, ['a4', 'f4', 'letter'], true) ? $paperSize : 'a4',
        ];
    }

    /**
     * Daftar chip token visual standar untuk Editor DomPDF (tanpa sintaks kode).
     *
     * @return array<string, array{token: string, label: string}>
     */
    public static function availableVisualTokens(): array
    {
        return [
            'warga_nama' => ['token' => '[[warga_nama]]', 'label' => 'Nama Warga'],
            'warga_nik' => ['token' => '[[warga_nik]]', 'label' => 'NIK'],
            'warga_ttl' => ['token' => '[[warga_ttl]]', 'label' => 'Tempat & Tgl Lahir'],
            'warga_jk' => ['token' => '[[warga_jk]]', 'label' => 'Jenis Kelamin'],
            'warga_agama' => ['token' => '[[warga_agama]]', 'label' => 'Agama'],
            'warga_pekerjaan' => ['token' => '[[warga_pekerjaan]]', 'label' => 'Pekerjaan'],
            'warga_alamat' => ['token' => '[[warga_alamat]]', 'label' => 'Alamat'],
            'warga_rt' => ['token' => '[[warga_rt]]', 'label' => 'Wilayah RT'],
            'nomor_surat' => ['token' => '[[nomor_surat]]', 'label' => 'Nomor Surat'],
            'tanggal_surat' => ['token' => '[[tanggal_surat]]', 'label' => 'Tanggal Surat'],
            'nama_desa' => ['token' => '[[nama_desa]]', 'label' => 'Nama Desa'],
            'nama_kades' => ['token' => '[[nama_kades]]', 'label' => 'Nama Kepala Desa'],
        ];
    }

    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class, 'jenis_surat_id');
    }
}
