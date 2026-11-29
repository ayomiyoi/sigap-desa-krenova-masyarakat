<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use Illuminate\Database\Seeder;

class JenisSuratSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Surat Keterangan Domisili',
                'slug' => 'surat-keterangan-domisili',
                'kode_klasifikasi' => '470',
                'deskripsi' => 'Keterangan tempat tinggal resmi warga di wilayah desa.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi Kartu Keluarga'],
                'template_isi' => 'Bahwa [[warga_nama]] benar berdomisili tetap di wilayah desa kami dan memerlukan surat ini untuk [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Tempat / Tanggal Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_ttl]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Lama Tinggal</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:lama_tinggal]]</td></tr><tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Orang tersebut di atas benar berdomisili di wilayah desa kami dan surat ini dibuat untuk dipergunakan sebagaimana mestinya.</p>',
                'form_fields' => [
                    [
                        'key' => 'lama_tinggal',
                        'label' => 'Lama Tinggal',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: 5 Tahun / Sejak Lahir',
                    ],
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan / Tujuan Surat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Pengurusan Rekening Bank / Administrasi Sekolah',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Usaha',
                'slug' => 'surat-keterangan-usaha',
                'kode_klasifikasi' => '517',
                'deskripsi' => 'Keterangan kepemilikan usaha/UMKM warga untuk perbankan atau perizinan.',
                'persyaratan' => ['Fotokopi KTP', 'Surat Pengantar RT'],
                'template_isi' => 'Bahwa [[warga_nama]] benar memiliki usaha [[isian:nama_usaha]] bergerak di bidang [[isian:bidang_usaha]] untuk keperluan [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa warga kami:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Nama Usaha</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[isian:nama_usaha]]</strong></td></tr><tr><td class="sigap-kv-label">Bidang Usaha</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:bidang_usaha]]</td></tr><tr><td class="sigap-kv-label">Alamat Usaha</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:alamat_usaha]]</td></tr><tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Demikian surat keterangan usaha ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>',
                'form_fields' => [
                    [
                        'key' => 'nama_usaha',
                        'label' => 'Nama Usaha',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Warung Sembako Barokah',
                    ],
                    [
                        'key' => 'bidang_usaha',
                        'label' => 'Bidang / Jenis Usaha',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Perdagangan Sembako / Kuliner / Pertanian',
                    ],
                    [
                        'key' => 'alamat_usaha',
                        'label' => 'Alamat Lokasi Usaha',
                        'type' => 'textarea',
                        'required' => true,
                        'placeholder' => 'Tuliskan alamat lengkap tempat usaha',
                    ],
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan / Tujuan Surat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Pengajuan KUR BRI / Izin Usaha Mikro',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Pengantar SKCK',
                'slug' => 'surat-pengantar-skck',
                'kode_klasifikasi' => '331',
                'deskripsi' => 'Pengantar pengurusan Surat Keterangan Catatan Kepolisian.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi KK', 'Pas Foto 4x6'],
                'template_isi' => 'Menerangkan bahwa [[warga_nama]] berkelakuan baik di lingkungan masyarakat dan mengajukan surat untuk [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan bahwa:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Tempat / Tanggal Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_ttl]]</td></tr><tr><td class="sigap-kv-label">Pekerjaan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_pekerjaan]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Keperluan SKCK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Berdasarkan catatan kami, warga tersebut berkelakuan baik dan tidak pernah tersangkut perkara hukum. Surat pengantar ini diberikan untuk keperluan pengurusan SKCK.</p>',
                'form_fields' => [
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan Pengurusan SKCK',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Melamar Pekerjaan / Pendaftaran CPNS',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
        ];

        foreach ($items as $item) {
            $existing = JenisSurat::query()->where('slug', $item['slug'])->first();

            if (! $existing) {
                JenisSurat::query()->create($item);

                continue;
            }

            if (blank($existing->template_html)) {
                $existing->update([
                    'template_html' => $item['template_html'],
                    'form_fields' => $item['form_fields'],
                    'template_settings' => $item['template_settings'],
                ]);
            }
        }
    }
}
