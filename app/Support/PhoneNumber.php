<?php

namespace App\Support;

/**
 * Normalisasi nomor telepon ke format internasional E.164 (+kodeNegaraNomor).
 */
class PhoneNumber
{
    public const DEFAULT_ISO = 'ID';

    /**
     * Ubah input pengguna (lokal maupun internasional) menjadi format "+<dial><nomor>".
     * Mengembalikan string kosong bila nomor tidak memuat digit yang cukup.
     */
    public static function normalize(?string $number, ?string $iso = null): string
    {
        $raw = trim((string) $number);
        if ($raw === '') {
            return '';
        }

        $country = Countries::find($iso ?? self::DEFAULT_ISO) ?? Countries::find(self::DEFAULT_ISO);
        $dial = (string) $country['dial'];

        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if ($digits === '') {
            return '';
        }

        if ($hasPlus) {
            // Nomor sudah lengkap dengan kode negara: pertahankan apa adanya.
            if (strlen($digits) < 7 || strlen($digits) > 15) {
                return '';
            }

            return '+'.$digits;
        }

        // Nomor lokal Indonesia lazim diawali "0"; kode negara tidak boleh dobel.
        $digits = ltrim($digits, '0');
        if (str_starts_with($digits, $dial) && strlen($digits) - strlen($dial) >= 6) {
            $digits = substr($digits, strlen($dial));
        }

        if (strlen($digits) < 4 || strlen($digits) > 15) {
            return '';
        }

        return '+'.$dial.$digits;
    }

    /**
     * Pisahkan nomor tersimpan menjadi negara + nomor nasional untuk ditampilkan pada form.
     *
     * @return array{iso: string, dial: string, national: string, full: string}
     */
    public static function split(?string $stored): array
    {
        $raw = trim((string) $stored);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        $countries = Countries::all();

        if ($digits !== '') {
            // Cocokkan kode dial terpanjang agar +62 tidak tertukar dengan +6.
            $matches = array_values(array_filter(
                $countries,
                static fn (array $country): bool => str_starts_with($digits, $country['dial'])
            ));
            usort($matches, static fn (array $a, array $b): int => strlen($b['dial']) <=> strlen($a['dial']));

            if (count($matches) > 0) {
                $country = $matches[0];
                $national = substr($digits, strlen($country['dial']));

                return [
                    'iso' => $country['iso'],
                    'dial' => $country['dial'],
                    'national' => $national,
                    'full' => '+'.$country['dial'].$national,
                ];
            }
        }

        $default = Countries::find(self::DEFAULT_ISO);

        return [
            'iso' => $default['iso'],
            'dial' => $default['dial'],
            'national' => $digits,
            'full' => $digits !== '' ? '+'.$default['dial'].$digits : '',
        ];
    }
}
