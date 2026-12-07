<?php

namespace App\Support;

/**
 * Normalisasi keyword & hashtag artikel. Satu sumber batas nilai yang dipakai
 * form admin, penyimpanan (LandingCms), halaman artikel publik, dan filter tag.
 *
 * Aturan:
 *  - keyword: dipisah koma, huruf kecil, tanpa duplikat, maks 10 item, tiap
 *    item maks 40 karakter, hanya huruf/angka/spasi/tanda hubung.
 *  - tag: tanpa "#", hanya huruf/angka/underscore (spasi dibuang), maks 10
 *    item, tiap item maks 30 karakter, tanpa duplikat (tidak peka huruf).
 *
 * Nilai yang tidak lolos aturan DIBUANG, tidak menggagalkan seluruh artikel:
 * data lama tanpa keyword/tag, atau chip yang tersisa setelah batas, tampil
 * apa adanya sebagai daftar kosong.
 */
final class ArtikelTaxonomy
{
    public const MAKS_KEYWORD = 10;

    public const PANJANG_KEYWORD = 40;

    public const MAKS_TAG = 10;

    public const PANJANG_TAG = 30;

    /**
     * Terima string (dipisah koma, fallback tanpa JS) atau array (tags[]).
     *
     * @return list<string>
     */
    public static function keyword(mixed $masukan): array
    {
        $daftar = self::pecah($masukan);
        $hasil = [];

        foreach ($daftar as $satu) {
            $bersih = preg_replace('/[^\p{L}\p{N} \-]+/u', ' ', $satu) ?? '';
            $bersih = trim((string) preg_replace('/\s+/u', ' ', $bersih));

            if ($bersih === '' || mb_strlen($bersih) > self::PANJANG_KEYWORD) {
                continue;
            }

            $kunci = mb_strtolower($bersih);

            if (! isset($hasil[$kunci])) {
                $hasil[$kunci] = $kunci;
            }

            if (count($hasil) >= self::MAKS_KEYWORD) {
                break;
            }
        }

        return array_values($hasil);
    }

    /**
     * @return list<string>
     */
    public static function tag(mixed $masukan): array
    {
        $hasil = [];

        foreach (self::pecah($masukan) as $satu) {
            // "spasi dibuang", simbol asing dibuang.
            $bersih = preg_replace('/[^\p{L}\p{N}_]+/u', '', $satu) ?? '';

            if ($bersih === '' || mb_strlen($bersih) > self::PANJANG_TAG) {
                continue;
            }

            $kunci = mb_strtolower($bersih);

            if (! isset($hasil[$kunci])) {
                $hasil[$kunci] = $bersih;
            }

            if (count($hasil) >= self::MAKS_TAG) {
                break;
            }
        }

        return array_values($hasil);
    }

    /**
     * Tag tersimpan untuk satu artikel; data lama/rusak jadi daftar kosong.
     *
     * @return list<string>
     */
    public static function tagTersimpan(mixed $tersimpan): array
    {
        return is_array($tersimpan) || is_string($tersimpan) ? self::tag($tersimpan) : [];
    }

    /**
     * Keyword tersimpan untuk satu artikel; data lama/rusak jadi daftar kosong.
     *
     * @return list<string>
     */
    public static function keywordTersimpan(mixed $tersimpan): array
    {
        return is_array($tersimpan) || is_string($tersimpan) ? self::keyword($tersimpan) : [];
    }

    /** Apakah artikel punya tag ini (dibandingkan tanpa peka huruf). */
    public static function memuatTag(mixed $tersimpan, string $tag): bool
    {
        $cari = mb_strtolower(trim($tag));

        if ($cari === '') {
            return false;
        }

        return in_array($cari, array_map('mb_strtolower', self::tagTersimpan($tersimpan)), true);
    }

    /**
     * Pecah masukan menjadi potongan mentah (belum difilter).
     *
     * @return list<string>
     */
    private static function pecah(mixed $masukan): array
    {
        if (is_string($masukan)) {
            $masukan = explode(',', $masukan);
        }

        if (! is_array($masukan)) {
            return [];
        }

        $hasil = [];

        foreach ($masukan as $satu) {
            if (! is_string($satu)) {
                continue;
            }

            foreach (explode(',', $satu) as $potong) {
                $potong = trim($potong);

                if ($potong !== '') {
                    $hasil[] = $potong;
                }
            }
        }

        return $hasil;
    }
}
