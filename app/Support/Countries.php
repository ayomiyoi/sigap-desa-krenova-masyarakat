<?php

namespace App\Support;

/**
 * Daftar negara untuk pemilih kode telepon internasional.
 *
 * Kode dial disimpan tanpa tanda "+"; bendera dirender dari kode ISO-3166 alpha-2.
 */
class Countries
{
    /**
     * @return array<int, array{iso: string, dial: string, name: string}>
     */
    public static function all(): array
    {
        return [
            ['iso' => 'ID', 'dial' => '62', 'name' => 'Indonesia'],
            ['iso' => 'AF', 'dial' => '93', 'name' => 'Afghanistan'],
            ['iso' => 'AL', 'dial' => '355', 'name' => 'Albania'],
            ['iso' => 'DZ', 'dial' => '213', 'name' => 'Aljazair'],
            ['iso' => 'AR', 'dial' => '54', 'name' => 'Argentina'],
            ['iso' => 'AU', 'dial' => '61', 'name' => 'Australia'],
            ['iso' => 'AT', 'dial' => '43', 'name' => 'Austria'],
            ['iso' => 'BD', 'dial' => '880', 'name' => 'Bangladesh'],
            ['iso' => 'BE', 'dial' => '32', 'name' => 'Belgia'],
            ['iso' => 'BN', 'dial' => '673', 'name' => 'Brunei Darussalam'],
            ['iso' => 'BR', 'dial' => '55', 'name' => 'Brasil'],
            ['iso' => 'BG', 'dial' => '359', 'name' => 'Bulgaria'],
            ['iso' => 'KH', 'dial' => '855', 'name' => 'Kamboja'],
            ['iso' => 'CM', 'dial' => '237', 'name' => 'Kamerun'],
            ['iso' => 'CA', 'dial' => '1', 'name' => 'Kanada'],
            ['iso' => 'CL', 'dial' => '56', 'name' => 'Chili'],
            ['iso' => 'CN', 'dial' => '86', 'name' => 'Tiongkok'],
            ['iso' => 'CO', 'dial' => '57', 'name' => 'Kolombia'],
            ['iso' => 'CR', 'dial' => '506', 'name' => 'Kosta Rika'],
            ['iso' => 'HR', 'dial' => '385', 'name' => 'Kroasia'],
            ['iso' => 'CU', 'dial' => '53', 'name' => 'Kuba'],
            ['iso' => 'CY', 'dial' => '357', 'name' => 'Siprus'],
            ['iso' => 'CZ', 'dial' => '420', 'name' => 'Ceko'],
            ['iso' => 'DK', 'dial' => '45', 'name' => 'Denmark'],
            ['iso' => 'EC', 'dial' => '593', 'name' => 'Ekuador'],
            ['iso' => 'EG', 'dial' => '20', 'name' => 'Mesir'],
            ['iso' => 'EE', 'dial' => '372', 'name' => 'Estonia'],
            ['iso' => 'ET', 'dial' => '251', 'name' => 'Etiopia'],
            ['iso' => 'FJ', 'dial' => '679', 'name' => 'Fiji'],
            ['iso' => 'FI', 'dial' => '358', 'name' => 'Finlandia'],
            ['iso' => 'FR', 'dial' => '33', 'name' => 'Prancis'],
            ['iso' => 'GE', 'dial' => '995', 'name' => 'Georgia'],
            ['iso' => 'DE', 'dial' => '49', 'name' => 'Jerman'],
            ['iso' => 'GH', 'dial' => '233', 'name' => 'Ghana'],
            ['iso' => 'GR', 'dial' => '30', 'name' => 'Yunani'],
            ['iso' => 'HK', 'dial' => '852', 'name' => 'Hong Kong'],
            ['iso' => 'HU', 'dial' => '36', 'name' => 'Hungaria'],
            ['iso' => 'IS', 'dial' => '354', 'name' => 'Islandia'],
            ['iso' => 'IN', 'dial' => '91', 'name' => 'India'],
            ['iso' => 'IR', 'dial' => '98', 'name' => 'Iran'],
            ['iso' => 'IQ', 'dial' => '964', 'name' => 'Irak'],
            ['iso' => 'IE', 'dial' => '353', 'name' => 'Irlandia'],
            ['iso' => 'IL', 'dial' => '972', 'name' => 'Israel'],
            ['iso' => 'IT', 'dial' => '39', 'name' => 'Italia'],
            ['iso' => 'JM', 'dial' => '1', 'name' => 'Jamaika'],
            ['iso' => 'JP', 'dial' => '81', 'name' => 'Jepang'],
            ['iso' => 'JO', 'dial' => '962', 'name' => 'Yordania'],
            ['iso' => 'KZ', 'dial' => '7', 'name' => 'Kazakhstan'],
            ['iso' => 'KE', 'dial' => '254', 'name' => 'Kenya'],
            ['iso' => 'KW', 'dial' => '965', 'name' => 'Kuwait'],
            ['iso' => 'LA', 'dial' => '856', 'name' => 'Laos'],
            ['iso' => 'LV', 'dial' => '371', 'name' => 'Latvia'],
            ['iso' => 'LB', 'dial' => '961', 'name' => 'Lebanon'],
            ['iso' => 'LT', 'dial' => '370', 'name' => 'Lituania'],
            ['iso' => 'LU', 'dial' => '352', 'name' => 'Luksemburg'],
            ['iso' => 'MY', 'dial' => '60', 'name' => 'Malaysia'],
            ['iso' => 'MV', 'dial' => '960', 'name' => 'Maladewa'],
            ['iso' => 'MT', 'dial' => '356', 'name' => 'Malta'],
            ['iso' => 'MX', 'dial' => '52', 'name' => 'Meksiko'],
            ['iso' => 'MD', 'dial' => '373', 'name' => 'Moldova'],
            ['iso' => 'MN', 'dial' => '976', 'name' => 'Mongolia'],
            ['iso' => 'MA', 'dial' => '212', 'name' => 'Maroko'],
            ['iso' => 'MM', 'dial' => '95', 'name' => 'Myanmar'],
            ['iso' => 'NP', 'dial' => '977', 'name' => 'Nepal'],
            ['iso' => 'NL', 'dial' => '31', 'name' => 'Belanda'],
            ['iso' => 'NZ', 'dial' => '64', 'name' => 'Selandia Baru'],
            ['iso' => 'NG', 'dial' => '234', 'name' => 'Nigeria'],
            ['iso' => 'NO', 'dial' => '47', 'name' => 'Norwegia'],
            ['iso' => 'OM', 'dial' => '968', 'name' => 'Oman'],
            ['iso' => 'PK', 'dial' => '92', 'name' => 'Pakistan'],
            ['iso' => 'PS', 'dial' => '970', 'name' => 'Palestina'],
            ['iso' => 'PA', 'dial' => '507', 'name' => 'Panama'],
            ['iso' => 'PG', 'dial' => '675', 'name' => 'Papua Nugini'],
            ['iso' => 'PY', 'dial' => '595', 'name' => 'Paraguay'],
            ['iso' => 'PE', 'dial' => '51', 'name' => 'Peru'],
            ['iso' => 'PH', 'dial' => '63', 'name' => 'Filipina'],
            ['iso' => 'PL', 'dial' => '48', 'name' => 'Polandia'],
            ['iso' => 'PT', 'dial' => '351', 'name' => 'Portugal'],
            ['iso' => 'QA', 'dial' => '974', 'name' => 'Qatar'],
            ['iso' => 'RO', 'dial' => '40', 'name' => 'Rumania'],
            ['iso' => 'RU', 'dial' => '7', 'name' => 'Rusia'],
            ['iso' => 'SA', 'dial' => '966', 'name' => 'Arab Saudi'],
            ['iso' => 'RS', 'dial' => '381', 'name' => 'Serbia'],
            ['iso' => 'SG', 'dial' => '65', 'name' => 'Singapura'],
            ['iso' => 'SK', 'dial' => '421', 'name' => 'Slowakia'],
            ['iso' => 'SI', 'dial' => '386', 'name' => 'Slovenia'],
            ['iso' => 'ZA', 'dial' => '27', 'name' => 'Afrika Selatan'],
            ['iso' => 'KR', 'dial' => '82', 'name' => 'Korea Selatan'],
            ['iso' => 'ES', 'dial' => '34', 'name' => 'Spanyol'],
            ['iso' => 'LK', 'dial' => '94', 'name' => 'Sri Lanka'],
            ['iso' => 'SE', 'dial' => '46', 'name' => 'Swedia'],
            ['iso' => 'CH', 'dial' => '41', 'name' => 'Swiss'],
            ['iso' => 'TW', 'dial' => '886', 'name' => 'Taiwan'],
            ['iso' => 'TJ', 'dial' => '992', 'name' => 'Tajikistan'],
            ['iso' => 'TZ', 'dial' => '255', 'name' => 'Tanzania'],
            ['iso' => 'TH', 'dial' => '66', 'name' => 'Thailand'],
            ['iso' => 'TL', 'dial' => '670', 'name' => 'Timor Leste'],
            ['iso' => 'TN', 'dial' => '216', 'name' => 'Tunisia'],
            ['iso' => 'TR', 'dial' => '90', 'name' => 'Turki'],
            ['iso' => 'TM', 'dial' => '993', 'name' => 'Turkmenistan'],
            ['iso' => 'UG', 'dial' => '256', 'name' => 'Uganda'],
            ['iso' => 'UA', 'dial' => '380', 'name' => 'Ukraina'],
            ['iso' => 'AE', 'dial' => '971', 'name' => 'Uni Emirat Arab'],
            ['iso' => 'GB', 'dial' => '44', 'name' => 'Inggris Raya'],
            ['iso' => 'US', 'dial' => '1', 'name' => 'Amerika Serikat'],
            ['iso' => 'UY', 'dial' => '598', 'name' => 'Uruguay'],
            ['iso' => 'UZ', 'dial' => '998', 'name' => 'Uzbekistan'],
            ['iso' => 'VE', 'dial' => '58', 'name' => 'Venezuela'],
            ['iso' => 'VN', 'dial' => '84', 'name' => 'Vietnam'],
            ['iso' => 'YE', 'dial' => '967', 'name' => 'Yaman'],
            ['iso' => 'ZW', 'dial' => '263', 'name' => 'Zimbabwe'],
        ];
    }

    /**
     * @return array{iso: string, dial: string, name: string}|null
     */
    public static function find(string $iso): ?array
    {
        $iso = strtoupper($iso);

        foreach (self::all() as $country) {
            if ($country['iso'] === $iso) {
                return $country;
            }
        }

        return null;
    }

    /**
     * Bendera emoji dari kode ISO alpha-2 (tanpa dependensi eksternal).
     */
    public static function flag(string $iso): string
    {
        $iso = strtoupper($iso);

        if (strlen($iso) !== 2 || ! ctype_alpha($iso)) {
            return '🏳️';
        }

        return mb_chr(0x1F1E6 + (ord($iso[0]) - 65)).mb_chr(0x1F1E6 + (ord($iso[1]) - 65));
    }
}
