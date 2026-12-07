<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Perhitungan status masa aktif kerja sama.
 *
 * Fungsi murni: tidak menyentuh database, session, maupun request.
 * Semua perhitungan dilakukan per TANGGAL (bukan jam) memakai zona waktu
 * Asia/Jakarta, sehingga hasilnya stabil sepanjang hari dan sama untuk
 * halaman admin maupun area mitra.
 */
final class StatusKerjasama
{
    public const AKTIF = 'aktif';

    public const SEGERA = 'segera';

    public const BERAKHIR = 'berakhir';

    /** Zona waktu acuan perhitungan tanggal. */
    public const ZONA_WAKTU = 'Asia/Jakarta';

    /** Ambang "Akan Berakhir" dalam hari (0 sampai nilai ini, inklusif). */
    public static function ambangHari(): int
    {
        return (int) config('kerjasama.ambang_segera_berakhir_hari', 20);
    }

    /** Tanggal hari ini (awal hari) di zona waktu acuan. */
    public static function hariIni(?CarbonImmutable $acuan = null): CarbonImmutable
    {
        return ($acuan ?? CarbonImmutable::now(self::ZONA_WAKTU))
            ->setTimezone(self::ZONA_WAKTU)
            ->startOfDay();
    }

    /**
     * Label status untuk ditampilkan apa adanya (bukan hanya warna).
     * Sisa 0 hari memakai "Berakhir Hari Ini", bukan "0 Hari Lagi".
     */
    public static function label(string $kondisi, int $sisaHari): string
    {
        return match ($kondisi) {
            self::AKTIF => 'Aktif',
            self::SEGERA => $sisaHari <= 0
                ? 'Berakhir Hari Ini'
                : 'Akan Berakhir ('.$sisaHari.' Hari Lagi)',
            default => 'Masa Aktif Berakhir',
        };
    }

    /**
     * Membaca tanggal bebas dari string tampilan lama (mis. "12 Okt 2026")
     * maupun ISO ("2026-10-12"). Mengembalikan null bila tidak terbaca.
     */
    public static function parseTanggal(?string $nilai): ?CarbonImmutable
    {
        if ($nilai === null || trim($nilai) === '') {
            return null;
        }

        $nilai = trim($nilai);
        $zona = self::ZONA_WAKTU;

        foreach (['Y-m-d', 'd M Y', 'd F Y', 'd/m/Y'] as $format) {
            try {
                $hasil = CarbonImmutable::createFromFormat($format, $nilai, $zona);
            } catch (\Throwable) {
                $hasil = null;
            }

            if ($hasil instanceof CarbonImmutable) {
                return $hasil->startOfDay();
            }
        }

        try {
            return CarbonImmutable::parse($nilai, $zona)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Ringkasan masa aktif.
     *
     * @return array{
     *     kondisi: string,
     *     label: string,
     *     mulai: ?CarbonImmutable,
     *     selesai: ?CarbonImmutable,
     *     sisa_hari: int,
     *     total_hari: int,
     *     persen: int,
     *     keterangan: string
     * }
     */
    public static function hitung(?string $mulai, ?string $selesai, ?CarbonImmutable $hariIni = null): array
    {
        $hariIni = self::hariIni($hariIni);
        $awal = self::parseTanggal($mulai);
        $akhir = self::parseTanggal($selesai);

        // Data tanggal tidak lengkap: jangan menebak kondisi.
        if (! $awal || ! $akhir) {
            return [
                'kondisi' => self::AKTIF,
                'label' => 'Belum tersedia',
                'mulai' => $awal,
                'selesai' => $akhir,
                'sisa_hari' => 0,
                'total_hari' => 0,
                'persen' => 0,
                'keterangan' => 'Tanggal periode kerja sama belum tersedia.',
            ];
        }

        $totalHari = max(1, (int) $awal->diffInDays($akhir, false));
        $sisaHari = (int) $hariIni->diffInDays($akhir, false);
        $ambang = self::ambangHari();

        if ($sisaHari < 0) {
            $kondisi = self::BERAKHIR;
            $keterangan = 'Berakhir pada '.$akhir->translatedFormat('d M Y');
        } elseif ($sisaHari <= $ambang) {
            $kondisi = self::SEGERA;
            $keterangan = 'Berakhir pada '.$akhir->translatedFormat('d M Y');
        } else {
            $kondisi = self::AKTIF;
            $keterangan = $sisaHari.' hari tersisa';
        }

        $terpakai = max(0, (int) $awal->diffInDays($hariIni, false));
        $persen = (int) round(min(100, max(0, ($terpakai / $totalHari) * 100)));

        return [
            'kondisi' => $kondisi,
            'label' => self::label($kondisi, $sisaHari),
            'mulai' => $awal,
            'selesai' => $akhir,
            'sisa_hari' => $sisaHari,
            'total_hari' => $totalHari,
            'persen' => $persen,
            'keterangan' => $keterangan,
        ];
    }
}
