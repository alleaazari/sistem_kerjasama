<?php

namespace App\Support;

/**
 * Status pengajuan kerja sama untuk Inbox Pengajuan.
 *
 * Satu sumber label & warna: config('kerjasama.status_pengajuan'). Kelas ini
 * dipakai controller (validasi ?status=), view (tab + badge), dan test.
 *
 * Nilai tersimpan tetap bahasa Indonesia (Menunggu/Disetujui/Ditolak); label
 * tampilan yang diterjemahkan (Pending/Approved/Ditolak) tidak pernah ikut
 * ditulis ke penyimpanan.
 *
 * TODO-BACKEND: saat pengajuan pindah ke tabel DB, kolom status sebaiknya
 * memakai enum kunci di bawah, bukan teks bebas.
 */
final class StatusPengajuan
{
    /** Kunci filter untuk "tanpa saringan status". */
    public const SEMUA = 'semua';

    /**
     * Peta status ternormalisasi: kunci => label + warna.
     *
     * @return array<string, array{label: string, warna: string}>
     */
    public static function daftar(): array
    {
        $mentah = config('kerjasama.status_pengajuan', []);
        $mentah = is_array($mentah) ? $mentah : [];

        $hasil = [];

        foreach ($mentah as $kunci => $item) {
            $item = is_array($item) ? $item : ['label' => (string) $item];
            $kunci = mb_strtolower(trim((string) ($item['kunci'] ?? $kunci)));

            if ($kunci === '' || $kunci === self::SEMUA) {
                continue;
            }

            $warna = (string) ($item['warna'] ?? '');

            $hasil[$kunci] = [
                'label' => (string) ($item['label'] ?? $kunci),
                'warna' => in_array($warna, ['success', 'warning', 'danger', 'info'], true) ? $warna : '',
            ];
        }

        return $hasil;
    }

    /**
     * Kunci status dari nilai tersimpan; string kosong bila tidak dikenal.
     */
    public static function kunci(mixed $status): string
    {
        if (! is_string($status) && ! is_int($status)) {
            return '';
        }

        $kunci = mb_strtolower(trim((string) $status));

        return array_key_exists($kunci, self::daftar()) ? $kunci : '';
    }

    /**
     * Nilai ?status= yang diterima. Nilai asing/berbentuk array diabaikan
     * menjadi "semua" — tidak pernah diteruskan ke kueri atau HTML mentah.
     */
    public static function filter(mixed $nilai): string
    {
        if (! is_string($nilai)) {
            return self::SEMUA;
        }

        $kunci = mb_strtolower(trim($nilai));

        return $kunci === self::SEMUA || array_key_exists($kunci, self::daftar())
            ? $kunci
            : self::SEMUA;
    }

    /** Label badge; status tak dikenal memakai teks aslinya agar data lama tetap terbaca. */
    public static function label(mixed $status): string
    {
        $kunci = self::kunci($status);

        if ($kunci !== '') {
            return self::daftar()[$kunci]['label'];
        }

        if (is_string($status) && trim($status) !== '') {
            return trim($status);
        }

        return '-';
    }

    /** Kelas badge siap pakai (mis. "badge badge-warning"). */
    public static function kelas(mixed $status): string
    {
        $kunci = self::kunci($status);
        $warna = $kunci === '' ? '' : self::daftar()[$kunci]['warna'];

        return $warna === '' ? 'badge' : 'badge badge-'.$warna;
    }

    /**
     * Jumlah baris per status untuk label tab.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, int> kunci status + "semua"
     */
    public static function hitung(array $rows): array
    {
        $hasil = [self::SEMUA => count($rows)];

        foreach (array_keys(self::daftar()) as $kunci) {
            $hasil[$kunci] = 0;
        }

        foreach ($rows as $row) {
            $kunci = self::kunci($row['status'] ?? null);

            if ($kunci !== '') {
                $hasil[$kunci]++;
            }
        }

        return $hasil;
    }
}
