<?php

namespace App\Support\Mou;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Penyimpanan draf MoU milik mitra (mode demo: satu berkas JSON).
 *
 * Satu draf = satu dokumen MoU yang dibuat mitra dari template bidangnya.
 * Draf menyimpan: data form yang diisi, isi tiap bagian yang disunting mitra,
 * status (draf|terkirim|perlu_revisi|disetujui), catatan revisi admin, dan
 * riwayat versi sederhana. Status dan catatan dibaca panel admin serta area
 * mitra; satu draf = satu sumber kebenaran (tidak ada salinan terpisah).
 *
 * Kepemilikan: setiap operasi WAJIB mengirim username pemilik dari session;
 * draf milik mitra lain tidak pernah dikembalikan.
 *
 * TODO-BACKEND: ganti dengan model Eloquent `draf_mou` (UUID route key,
 * kepemilikan lewat Policy) + tabel `draf_mou_versi`. Kontrak method tetap.
 */
final class DrafMouMitra
{
    public const STATUS_DRAF = 'draf';

    public const STATUS_TERKIRIM = 'terkirim';

    /** Admin meminta perbaikan; mitra boleh menyunting lalu mengirim ulang. */
    public const STATUS_PERLU_REVISI = 'perlu_revisi';

    /** Draf final; tidak dapat disunting atau ditinjau ulang. */
    public const STATUS_DISETUJUI = 'disetujui';

    /** Label status yang tampil di panel admin dan area mitra. */
    public const LABEL = [
        self::STATUS_DRAF => 'Draf',
        self::STATUS_TERKIRIM => 'Terkirim',
        self::STATUS_PERLU_REVISI => 'Perlu Revisi',
        self::STATUS_DISETUJUI => 'Disetujui',
    ];

    /** Status yang sudah dikirim mitra dan tampil di panel admin. */
    public const DIKIRIM = [
        self::STATUS_TERKIRIM,
        self::STATUS_PERLU_REVISI,
        self::STATUS_DISETUJUI,
    ];

    /** Jumlah baris per halaman di panel admin. */
    public const PER_HALAMAN = 10;

    /** Batas panjang satu nilai bagian yang disunting mitra. */
    public const MAKS_BAGIAN = 5000;

    /** Batas panjang catatan revisi dari admin. */
    public const MAKS_CATATAN = 500;

    /** Maksimum versi riwayat yang disimpan per draf. */
    public const MAKS_VERSI = 20;

    public static function path(): string
    {
        return storage_path('app/draf_mou_mitra.json');
    }

    public static function labelStatus(mixed $status): string
    {
        return self::LABEL[(string) $status] ?? self::LABEL[self::STATUS_DRAF];
    }

    /**
     * Seluruh draf (semua pemilik). Hanya untuk pemakaian internal.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function semua(): array
    {
        $file = self::path();

        if (! is_file($file)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($file), true);

        if (! is_array($data)) {
            return [];
        }

        return array_values(array_filter($data, 'is_array'));
    }

    /**
     * Draf milik satu pemilik.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function untukPemilik(string $username): array
    {
        $username = self::normalisasiPemilik($username);

        return array_values(array_filter(
            self::semua(),
            static fn (array $d) => self::normalisasiPemilik((string) ($d['pemilik'] ?? '')) === $username,
        ));
    }

    /**
     * Draf satu pemilik menurut id UUID. Null bila tidak ada ATAU bukan milik
     * pemilik tersebut (anti-BOLA: mitra lain selalu 404).
     *
     * @return array<string, mixed>|null
     */
    public static function milik(string $username, string $id): ?array
    {
        foreach (self::untukPemilik($username) as $draf) {
            if (($draf['id'] ?? null) === $id) {
                return $draf;
            }
        }

        return null;
    }

    /**
     * Satu draf menurut UUID tanpa batas pemilik. Hanya untuk panel admin;
     * area mitra WAJIB memakai `milik()` agar draf mitra lain tidak terbaca.
     *
     * @return array<string, mixed>|null
     */
    public static function cari(string $id): ?array
    {
        foreach (self::semua() as $draf) {
            if (($draf['id'] ?? null) === $id) {
                return $draf;
            }
        }

        return null;
    }

    /**
     * Draf yang sudah dikirim mitra, terbaru lebih dulu. Draf yang belum
     * dikirim (`draf`) tidak pernah tampil di panel admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pengajuan(): array
    {
        $rows = array_values(array_filter(
            self::semua(),
            static fn (array $d): bool => in_array((string) ($d['status'] ?? ''), self::DIKIRIM, true),
        ));

        usort($rows, static fn (array $a, array $b): int => strcmp(
            self::tanggalKirim($b),
            self::tanggalKirim($a),
        ));

        return $rows;
    }

    /**
     * Saring draf kiriman menurut nama mitra, judul, atau username pemilik.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cariKata(string $kata): array
    {
        $kata = mb_strtolower(trim($kata));

        if ($kata === '') {
            return self::pengajuan();
        }

        return array_values(array_filter(self::pengajuan(), static function (array $draf) use ($kata): bool {
            $bahan = mb_strtolower(implode(' ', [
                (string) ($draf['instansi'] ?? ''),
                (string) ($draf['judul'] ?? ''),
                (string) ($draf['pemilik'] ?? ''),
            ]));

            return str_contains($bahan, $kata);
        }));
    }

    /**
     * Satu halaman hasil saring.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{data: array<int, array<string, mixed>>, total: int, halaman: int, halaman_akhir: int}
     */
    public static function halaman(array $rows, int $halaman, int $perHalaman = self::PER_HALAMAN): array
    {
        $total = count($rows);
        $halamanAkhir = max(1, (int) ceil($total / $perHalaman));
        $halaman = min(max(1, $halaman), $halamanAkhir);

        return [
            'data' => array_slice($rows, ($halaman - 1) * $perHalaman, $perHalaman),
            'total' => $total,
            'halaman' => $halaman,
            'halaman_akhir' => $halamanAkhir,
        ];
    }

    /**
     * Draf kiriman terakhir milik satu mitra, untuk kartu status di dashboard.
     *
     * @return array<string, mixed>|null
     */
    public static function statusTerakhirUntuk(string $username): ?array
    {
        $rows = array_values(array_filter(
            self::untukPemilik($username),
            static fn (array $d): bool => in_array((string) ($d['status'] ?? ''), self::DIKIRIM, true),
        ));

        usort($rows, static fn (array $a, array $b): int => strcmp(
            (string) ($b['diperbarui_pada'] ?? ''),
            (string) ($a['diperbarui_pada'] ?? ''),
        ));

        return $rows[0] ?? null;
    }

    /**
     * Buat draf baru dari data form + isi tiap bagian. Mengembalikan draf.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $blok
     * @param  array{instansi?: string, jenis_berkas?: string}  $meta  snapshot untuk panel admin
     * @return array<string, mixed>
     */
    public static function buat(
        string $username,
        string $kodeBidang,
        string $kodeTemplate,
        string $judul,
        array $data,
        array $blok,
        array $meta = [],
    ): array {
        $sekarang = self::sekarang();

        $draf = [
            'id' => (string) Str::uuid(),
            'pemilik' => self::normalisasiPemilik($username),
            'instansi' => self::teks($meta['instansi'] ?? '', 255),
            'jenis_berkas' => self::teks($meta['jenis_berkas'] ?? '', 16),
            'kode_bidang' => $kodeBidang,
            'kode_template' => $kodeTemplate,
            'judul' => Str::limit(trim($judul), 255, ''),
            'status' => self::STATUS_DRAF,
            'data' => $data,
            'blok' => $blok,
            'tanggal_dikirim' => null,
            'disetujui_pada' => null,
            'catatan_revisi' => '',
            'ditinjau_oleh' => '',
            'dibuat_pada' => $sekarang,
            'diperbarui_pada' => $sekarang,
            'versi' => 1,
            'riwayat' => [
                ['versi' => 1, 'pada' => $sekarang, 'status' => self::STATUS_DRAF, 'aksi' => 'Dibuat'],
            ],
        ];

        $semua = self::semua();
        $semua[] = $draf;
        self::tulis($semua);

        return $draf;
    }

    /**
     * Perbarui draf milik pemilik: ganti data/blok, naikkan versi, catat riwayat.
     *
     * @param  array<string, mixed>  $ubah  kunci yang diganti (data, blok, status, judul)
     * @return array<string, mixed>|null
     */
    public static function perbarui(string $username, string $id, array $ubah): ?array
    {
        $username = self::normalisasiPemilik($username);
        $semua = self::semua();
        $hasil = null;

        foreach ($semua as $i => $draf) {
            if (($draf['id'] ?? null) !== $id || self::normalisasiPemilik((string) ($draf['pemilik'] ?? '')) !== $username) {
                continue;
            }

            // Draf yang sudah disetujui bersifat final: mitra tidak boleh
            // menyunting atau mengirim ulang. Admin pun tidak dapat meninjau
            // ulang (lihat setujui()/mintaRevisi()).
            if (($draf['status'] ?? '') === self::STATUS_DISETUJUI) {
                return null;
            }

            $versi = max(1, (int) ($draf['versi'] ?? 1)) + 1;
            $sekarang = self::sekarang();

            $baru = array_merge($draf, $ubah, [
                'versi' => $versi,
                'diperbarui_pada' => $sekarang,
            ]);

            // Tanggal kirim diisi saat pertama kali (atau dikirim ulang
            // setelah revisi) berstatus terkirim.
            if (($baru['status'] ?? '') === self::STATUS_TERKIRIM
                && ($draf['status'] ?? '') !== self::STATUS_TERKIRIM) {
                $baru['tanggal_dikirim'] = $sekarang;
            }

            $riwayat = is_array($draf['riwayat'] ?? null) ? $draf['riwayat'] : [];
            $riwayat[] = [
                'versi' => $versi,
                'pada' => $sekarang,
                'status' => (string) ($baru['status'] ?? self::STATUS_DRAF),
                'aksi' => (string) ($ubah['aksi'] ?? 'Disimpan'),
            ];
            unset($ubah['aksi']);
            $baru['riwayat'] = array_slice($riwayat, -self::MAKS_VERSI);

            $semua[$i] = $baru;
            $hasil = $baru;
            break;
        }

        if ($hasil !== null) {
            self::tulis($semua);
        }

        return $hasil;
    }

    /** Hapus draf milik pemilik. True bila ada yang terhapus. */
    public static function hapus(string $username, string $id): bool
    {
        $username = self::normalisasiPemilik($username);
        $semua = self::semua();
        $sisa = [];
        $terhapus = false;

        foreach ($semua as $draf) {
            if (($draf['id'] ?? null) === $id && self::normalisasiPemilik((string) ($draf['pemilik'] ?? '')) === $username) {
                $terhapus = true;

                continue;
            }

            $sisa[] = $draf;
        }

        if ($terhapus) {
            self::tulis($sisa);
        }

        return $terhapus;
    }

    /**
     * Setujui draf yang berstatus `terkirim`. Null bila draf tidak ada atau
     * sudah diproses (mencegah persetujuan ganda).
     *
     * @return array<string, mixed>|null
     */
    public static function setujui(string $id, string $oleh = ''): ?array
    {
        return self::ubahStatusTinjau($id, self::STATUS_DISETUJUI, '', $oleh);
    }

    /**
     * Minta revisi draf yang berstatus `terkirim`. Catatan disimpan sebagai
     * teks biasa (tag dibuang) dan dibatasi MAKS_CATATAN karakter.
     *
     * @return array<string, mixed>|null
     */
    public static function mintaRevisi(string $id, string $catatan, string $oleh = ''): ?array
    {
        $catatan = self::bersihkanCatatan($catatan);

        if ($catatan === '') {
            return null;
        }

        return self::ubahStatusTinjau($id, self::STATUS_PERLU_REVISI, $catatan, $oleh);
    }

    /** Bersihkan satu nilai bagian yang disunting mitra (teks biasa). */
    public static function bersihkanBagian(mixed $nilai): string
    {
        return self::teks($nilai, self::MAKS_BAGIAN);
    }

    /** Bersihkan catatan revisi admin (teks biasa). */
    public static function bersihkanCatatan(mixed $nilai): string
    {
        return self::teks($nilai, self::MAKS_CATATAN);
    }

    /**
     * Ubah status hasil tinjauan admin. Hanya draf `terkirim` yang boleh
     * diproses, sehingga klik ganda / permintaan ulang tidak mengubah apa pun.
     *
     * @return array<string, mixed>|null
     */
    private static function ubahStatusTinjau(string $id, string $statusBaru, string $catatan, string $oleh): ?array
    {
        $semua = self::semua();

        foreach ($semua as $i => $draf) {
            if (($draf['id'] ?? null) !== $id || ($draf['status'] ?? '') !== self::STATUS_TERKIRIM) {
                continue;
            }

            $sekarang = self::sekarang();
            $versi = max(1, (int) ($draf['versi'] ?? 1)) + 1;

            $baru = array_merge($draf, [
                'status' => $statusBaru,
                'versi' => $versi,
                'catatan_revisi' => $catatan,
                'ditinjau_oleh' => self::teks($oleh, 120),
                'diperbarui_pada' => $sekarang,
            ]);

            if ($statusBaru === self::STATUS_DISETUJUI) {
                $baru['disetujui_pada'] = $sekarang;
            }

            $riwayat = is_array($draf['riwayat'] ?? null) ? $draf['riwayat'] : [];
            $riwayat[] = [
                'versi' => $versi,
                'pada' => $sekarang,
                'status' => $statusBaru,
                'aksi' => $statusBaru === self::STATUS_DISETUJUI ? 'Disetujui admin' : 'Diminta revisi',
            ];
            $baru['riwayat'] = array_slice($riwayat, -self::MAKS_VERSI);

            $semua[$i] = $baru;
            self::tulis($semua);

            return $baru;
        }

        return null;
    }

    /**
     * Tanggal yang ditampilkan di daftar draf (dikirim atau dibuat).
     *
     * @param  array{tanggal_dikirim?: string, dibuat_pada?: string}  $draf
     */
    private static function tanggalKirim(array $draf): string
    {
        return (string) ($draf['tanggal_dikirim'] ?? $draf['dibuat_pada'] ?? '');
    }

    /** Teks biasa: tag dibuang, karakter kontrol dibersihkan, panjang dibatasi. */
    private static function teks(mixed $nilai, int $maks): string
    {
        $teks = is_string($nilai) ? $nilai : '';
        $teks = strip_tags($teks);
        $teks = str_replace(["\r\n", "\r"], "\n", $teks);
        $teks = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $teks) ?? '';

        return Str::limit(trim($teks), $maks, '');
    }

    private static function normalisasiPemilik(string $username): string
    {
        return Str::lower(trim($username));
    }

    private static function sekarang(): string
    {
        return CarbonImmutable::now(config('app.timezone', 'UTC'))->toDateTimeString();
    }

    /** @param array<int, array<string, mixed>> $data */
    private static function tulis(array $data): void
    {
        $dir = dirname(self::path());

        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents(
            self::path(),
            json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX,
        );
    }
}
