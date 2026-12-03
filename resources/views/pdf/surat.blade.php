<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $jenis?->nama ?? 'Surat Keterangan' }} — {{ $nomorTampil }}</title>
    <style>
        @page {
            margin: 18mm 20mm 22mm 20mm;
        }
        body {
            font-family: "DejaVu Serif", Georgia, serif;
            font-size: 11.5pt;
            line-height: 1.5;
            color: #111827;
        }
        .kop-banner {
            width: 100%;
            max-height: 95px;
            object-fit: contain;
            margin-bottom: 6px;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo {
            width: 72px;
            vertical-align: middle;
        }
        .kop-logo img {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
        }
        .kop-instansi {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .kop-desa {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .kop-alamat {
            font-size: 9pt;
            color: #374151;
        }
        .kop-rule {
            border-top: 3px double #111827;
            margin: 8px 0 18px 0;
        }
        .judul-wrap {
            text-align: center;
            margin-bottom: 18px;
        }
        .judul-surat {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0;
        }
        .nomor-surat {
            font-size: 10.5pt;
            margin: 3px 0 0 0;
        }
        .pembuka {
            text-align: justify;
            margin-bottom: 12px;
        }
        .biodata-table,
        .sigap-kv-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 16px;
        }
        .biodata-table td,
        .sigap-kv-table td {
            padding: 2.5px 4px;
            vertical-align: top;
            font-size: 11pt;
        }
        .biodata-label,
        .sigap-kv-label {
            width: 165px;
        }
        .biodata-sep,
        .sigap-kv-sep {
            width: 14px;
        }
        .isi-surat {
            text-align: justify;
            margin: 12px 0 18px 0;
        }
        .isi-surat-html p {
            margin: 0 0 10px 0;
            text-align: justify;
        }
        .isi-surat-html ul,
        .isi-surat-html ol {
            margin: 6px 0 10px 22px;
            padding: 0;
        }
        .isi-surat-html li {
            margin-bottom: 4px;
        }
        .ttd-wrap {
            width: 100%;
            margin-top: 24px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .ttd-spacer {
            width: 52%;
            vertical-align: bottom;
        }
        .ttd-box {
            width: 48%;
            text-align: center;
            vertical-align: top;
        }
        .ttd-area {
            min-height: 76px;
            margin: 8px 0 4px 0;
        }
        .ttd-img {
            max-height: 68px;
            max-width: 170px;
        }
        .qr-img {
            width: 68px;
            height: 68px;
            margin-top: 6px;
        }
        .footer-note {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            border-top: 1px solid #d1d5db;
            padding-top: 5px;
            font-size: 8.5pt;
            color: #4b5563;
            text-align: center;
            font-family: "DejaVu Sans", sans-serif;
        }
    </style>
</head>
<body>
    @php
        $useKop = $templateSettings['use_kop_desa'] ?? true;
        $useHeaderJudul = $templateSettings['use_header_judul'] ?? true;
        $useBiodataTable = $templateSettings['use_biodata_table'] ?? true;
        $useTtdKades = $templateSettings['use_ttd_kades'] ?? true;
        $useTtdPemohon = ($templateSettings['use_ttd_pemohon'] ?? false) && filled($ttdPemohonBase64 ?? null);
    @endphp

    @if ($useKop)
        @if ($kopBase64)
            <img src="{{ $kopBase64 }}" alt="Kop Surat Resmi" class="kop-banner">
        @else
            <table class="kop-table">
                <tr>
                    @if ($logoBase64)
                        <td class="kop-logo">
                            <img src="{{ $logoBase64 }}" alt="Logo Desa">
                        </td>
                    @endif
                    <td class="kop-text">
                        @if (! empty($identitas['kabupaten']))
                            <div class="kop-instansi">Pemerintah {{ $identitas['kabupaten'] }}</div>
                        @endif
                        @if (! empty($identitas['kecamatan']))
                            <div class="kop-instansi">{{ $identitas['kecamatan'] }}</div>
                        @endif
                        <div class="kop-desa">Kantor Kepala {{ $identitas['nama_desa'] ?? 'Desa' }}</div>
                        <div class="kop-alamat">
                            {{ $identitas['alamat_kantor'] ?: 'Alamat Kantor Desa' }}
                            @if (! empty($identitas['kode_pos'])) · Kode Pos {{ $identitas['kode_pos'] }} @endif
                            @if (! empty($identitas['telepon_desa'])) · Telp. {{ $identitas['telepon_desa'] }} @endif
                            @if (! empty($identitas['email_desa'])) · Email: {{ $identitas['email_desa'] }} @endif
                        </div>
                    </td>
                </tr>
            </table>
        @endif

        <div class="kop-rule"></div>
    @endif

    @if ($useHeaderJudul)
        <div class="judul-wrap">
            <p class="judul-surat">{{ $jenis?->nama ?? 'SURAT KETERANGAN' }}</p>
            <p class="nomor-surat">Nomor: {{ $nomorTampil }}</p>
        </div>
    @endif

    @if ($useBiodataTable)
        <p class="pembuka">
            Yang bertanda tangan di bawah ini Kepala {{ $identitas['nama_desa'] ?? 'Desa' }}
            @if (! empty($identitas['kecamatan'])) {{ $identitas['kecamatan'] }} @endif
            @if (! empty($identitas['kabupaten'])) {{ $identitas['kabupaten'] }} @endif
            menerangkan dengan sebenarnya bahwa:
        </p>

        <table class="biodata-table">
            <tr>
                <td class="biodata-label">Nama Lengkap</td>
                <td class="biodata-sep">:</td>
                <td><strong>{{ $pemohon['nama'] ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="biodata-label">NIK</td>
                <td class="biodata-sep">:</td>
                <td>{{ $pemohon['nik'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="biodata-label">Tempat / Tanggal Lahir</td>
                <td class="biodata-sep">:</td>
                <td>{{ $pemohon['ttl'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="biodata-label">Jenis Kelamin</td>
                <td class="biodata-sep">:</td>
                <td>{{ $pemohon['jenis_kelamin'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="biodata-label">Agama / Pekerjaan</td>
                <td class="biodata-sep">:</td>
                <td>{{ $pemohon['agama'] ?? '-' }} / {{ $pemohon['pekerjaan'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="biodata-label">Alamat / Wilayah RT</td>
                <td class="biodata-sep">:</td>
                <td>{{ $pemohon['alamat'] ?? '-' }} ({{ $pemohon['rt'] ?? ($rt?->nama ?? '-') }})</td>
            </tr>
        </table>
    @endif

    <div class="{{ ($hasRichHtml ?? false) ? 'isi-surat-html' : 'isi-surat' }}">
        {!! $resolvedBodyHtml !!}
    </div>

    @if (! empty($extraIsian))
        <table class="biodata-table">
            @foreach ($extraIsian as $key => $val)
                <tr>
                    <td class="biodata-label">{{ $formFieldLabels[$key] ?? ucwords(str_replace('_', ' ', (string) $key)) }}</td>
                    <td class="biodata-sep">:</td>
                    <td>{{ is_scalar($val) ? (string) $val : '-' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if (! ($hasRichHtml ?? false))
        <p class="pembuka">
            Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.
        </p>
    @endif

    @if ($useTtdPemohon)
        {{-- Tanda tangan pemohon + Kepala Desa berdampingan agar tidak saling menutupi. --}}
        <table class="ttd-wrap">
            <tr>
                <td class="ttd-box" style="width: 50%;">
                    <div>Pemohon</div>
                    <div class="ttd-area">
                        <img src="{{ $ttdPemohonBase64 }}" alt="Tanda Tangan Pemohon" class="ttd-img">
                    </div>
                    <div>
                        <strong><u>{{ $pemohon['nama'] ?? '( ________________________ )' }}</u></strong>
                    </div>
                </td>
                <td class="ttd-box" style="width: 50%;">
                    @if ($useTtdKades)
                        <div>
                            {{ $identitas['nama_desa'] ?? 'Desa Contoh' }},
                            {{ ($surat->tanggal_terbit ?? now())->translatedFormat('d F Y') }}
                        </div>
                        <div>Kepala {{ $identitas['nama_desa'] ?? 'Desa' }}</div>
                        <div class="ttd-area">
                            @if (! empty($ttdBase64))
                                <img src="{{ $ttdBase64 }}" alt="Tanda Tangan Kepala Desa" class="ttd-img">
                            @endif
                        </div>
                        <div>
                            <strong><u>{{ $namaKades ?: '( ________________________ )' }}</u></strong>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        @if (! empty($qrSvgBase64))
            <div style="margin-top: 10px;">
                <img src="{{ $qrSvgBase64 }}" alt="QR Verifikasi" class="qr-img">
                <div style="font-size: 7.5pt; color: #4b5563; font-family: DejaVu Sans, sans-serif;">
                    Pindai QR untuk verifikasi keaslian dokumen
                </div>
            </div>
        @endif
    @elseif ($useTtdKades)
        <table class="ttd-wrap">
            <tr>
                <td class="ttd-spacer">
                    @if (! empty($qrSvgBase64))
                        <img src="{{ $qrSvgBase64 }}" alt="QR Verifikasi" class="qr-img">
                        <div style="font-size: 7.5pt; color: #4b5563; font-family: DejaVu Sans, sans-serif;">
                            Pindai QR untuk verifikasi keaslian dokumen
                        </div>
                    @endif
                </td>
                <td class="ttd-box">
                    <div>
                        {{ $identitas['nama_desa'] ?? 'Desa Contoh' }},
                        {{ ($surat->tanggal_terbit ?? now())->translatedFormat('d F Y') }}
                    </div>
                    <div>Kepala {{ $identitas['nama_desa'] ?? 'Desa' }}</div>
                    <div class="ttd-area">
                        @if (! empty($ttdBase64))
                            <img src="{{ $ttdBase64 }}" alt="Tanda Tangan Kepala Desa" class="ttd-img">
                        @endif
                    </div>
                    <div>
                        <strong><u>{{ $namaKades ?: '( ________________________ )' }}</u></strong>
                    </div>
                </td>
            </tr>
        </table>
    @endif

    <div class="footer-note">
        Dokumen resmi {{ $identitas['nama_desa'] ?? 'SIGAP' }}
        @if (! empty($identitas['email_desa'])) · {{ $identitas['email_desa'] }} @endif
        @if (! empty($identitas['telepon_desa'])) · Telp. {{ $identitas['telepon_desa'] }} @endif
    </div>
</body>
</html>
