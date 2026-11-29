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
        .biodata-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 18px;
        }
        .biodata-table td {
            padding: 2.5px 4px;
            vertical-align: top;
            font-size: 11pt;
        }
        .biodata-label {
            width: 165px;
        }
        .biodata-sep {
            width: 14px;
        }
        .isi-surat {
            text-align: justify;
            margin: 12px 0 22px 0;
        }
        .ttd-wrap {
            width: 100%;
            margin-top: 24px;
            border-collapse: collapse;
        }
        .ttd-spacer {
            width: 52%;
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

    <div class="judul-wrap">
        <p class="judul-surat">{{ $jenis?->nama ?? 'SURAT KETERANGAN' }}</p>
        <p class="nomor-surat">Nomor: {{ $nomorTampil }}</p>
    </div>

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
            <td><strong>{{ $warga?->nama_lengkap ?? $user?->name ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="biodata-label">NIK</td>
            <td class="biodata-sep">:</td>
            <td>{{ $warga?->nik ?? '-' }}</td>
        </tr>
        <tr>
            <td class="biodata-label">Tempat / Tanggal Lahir</td>
            <td class="biodata-sep">:</td>
            <td>
                {{ $warga?->tempat_lahir ?? '-' }},
                {{ $warga?->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}
            </td>
        </tr>
        <tr>
            <td class="biodata-label">Jenis Kelamin</td>
            <td class="biodata-sep">:</td>
            <td>{{ $warga?->jenis_kelamin === 'P' ? 'Perempuan' : ($warga?->jenis_kelamin === 'L' ? 'Laki-laki' : '-') }}</td>
        </tr>
        <tr>
            <td class="biodata-label">Agama / Pekerjaan</td>
            <td class="biodata-sep">:</td>
            <td>{{ $warga?->agama ?? '-' }} / {{ $warga?->pekerjaan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="biodata-label">Alamat / Wilayah RT</td>
            <td class="biodata-sep">:</td>
            <td>{{ $warga?->alamat ?? '-' }} ({{ $rt?->nama ?? '-' }})</td>
        </tr>
    </table>

    <div class="isi-surat">
        {!! $resolvedBodyHtml !!}
    </div>

    @if (! empty($surat->data_isian) && is_array($surat->data_isian))
        <table class="biodata-table">
            @foreach ($surat->data_isian as $key => $val)
                <tr>
                    <td class="biodata-label">{{ ucwords(str_replace('_', ' ', (string) $key)) }}</td>
                    <td class="biodata-sep">:</td>
                    <td>{{ is_scalar($val) ? (string) $val : '-' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <p class="pembuka">
        Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.
    </p>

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

    <div class="footer-note">
        Dokumen resmi {{ $identitas['nama_desa'] ?? 'SIGAP' }}
        @if (! empty($identitas['email_desa'])) · {{ $identitas['email_desa'] }} @endif
        @if (! empty($identitas['telepon_desa'])) · Telp. {{ $identitas['telepon_desa'] }} @endif
    </div>
</body>
</html>
