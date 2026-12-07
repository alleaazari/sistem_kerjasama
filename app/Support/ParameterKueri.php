<?php

namespace App\Support;

/**
 * Pembacaan parameter kueri (query string) yang aman untuk ditampilkan atau
 * dipakai menyaring data.
 *
 * Query string berasal dari klien dan bisa berbentuk array (`?q[]=x`). Cast
 * `(string)` pada array memicu peringatan PHP yang oleh Laravel diubah menjadi
 * ErrorException -> halaman 500. Semua pembacaan teks kueri lewat kelas ini
 * supaya bentuk asing diabaikan menjadi string kosong, bukan error.
 */
final class ParameterKueri
{
    /** Panjang maksimum kata kunci pencarian (karakter). */
    public const MAKS_KATA = 100;

    /**
     * Nilai teks yang sudah dirapikan; hanya string yang diterima.
     *
     * @param  mixed  $nilai  hasil Request::query()
     */
    public static function teks(mixed $nilai, int $maks = self::MAKS_KATA): string
    {
        if (! is_string($nilai)) {
            return '';
        }

        return mb_substr(trim($nilai), 0, max(0, $maks));
    }
}
