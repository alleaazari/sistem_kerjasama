<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Arsip dokumen kerja sama mitra (mode demo).
 *
 * Halaman Dokumen menampilkan arsip berkas kerja sama yang sudah disetujui.
 * Baris dibuat otomatis saat admin menyetujui draf (lihat
 * AdminMitraController::setujui); data contoh lama tetap ditampilkan agar
 * arsip yang sudah ada tidak hilang.
 *
 * TODO-BACKEND: ganti dengan model + tabel `dokumen` (kolom: uuid, mitra_id,
 * instansi, jenis_berkas, tanggal_disetujui, draf_id, berkas_path,
 * berkas_nama_asli, status). Berkas wajib disimpan di disk privat dan diunduh
 * lewat controller ber-otorisasi (Policy), bukan URL langsung.
 */
final class DokumenMitra
{
    /** Jumlah baris per halaman. */
    public const PER_HALAMAN = 10;

    /** Label status baris dokumen yang sudah menjadi dasar kerja sama. */
    public const STATUS_BERMITRA = 'Bermitra';

    public static function path(): string
    {
        return storage_path('app/dokumen_mitra.json');
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        if (! is_file(self::path())) {
            $seed = self::seed();
            self::simpan($seed);

            return $seed;
        }

        $data = json_decode((string) file_get_contents(self::path()), true);

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /**
     * Satu baris dokumen menurut UUID. Null bila tidak ada.
     *
     * @return array<string, mixed>|null
     */
    public static function cariUuid(string $uuid): ?array
    {
        foreach (self::all() as $row) {
            if (($row['uuid'] ?? null) === $uuid) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Catat dokumen baru hasil persetujuan draf. UUID selalu dibuat server
     * (tidak pernah dari klien) dan referensi draf disimpan untuk pratinjau.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function tambah(array $row): array
    {
        $baris = $row;
        $baris['uuid'] = (string) Str::uuid();
        $baris['instansi'] = Str::limit(trim(strip_tags((string) ($baris['instansi'] ?? ''))), 255, '');
        $jenis = $baris['jenis_berkas'] ?? null;
        $baris['jenis_berkas'] = is_string($jenis) && $jenis !== '' ? $jenis : null;
        $tanggal = $baris['tanggal_disetujui'] ?? null;
        $baris['tanggal_disetujui'] = is_string($tanggal) && $tanggal !== '' ? $tanggal : null;
        $drafId = $baris['draf_id'] ?? null;
        $baris['draf_id'] = is_string($drafId) && $drafId !== '' ? $drafId : null;

        $rows = self::all();
        $rows[] = $baris;
        self::simpan($rows);

        return $baris;
    }

    /** True bila draf ini sudah pernah dicatat sebagai dokumen. */
    public static function sudahAdaDraf(string $drafId): bool
    {
        foreach (self::all() as $row) {
            if (($row['draf_id'] ?? null) === $drafId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Saring menurut nama mitra (dan jenis berkas) tanpa membedakan huruf besar.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cariKata(string $kata): array
    {
        $kata = mb_strtolower(trim($kata));

        if ($kata === '') {
            return self::all();
        }

        return array_values(array_filter(
            self::all(),
            function (array $row) use ($kata): bool {
                $bahan = mb_strtolower(implode(' ', [
                    (string) ($row['instansi'] ?? ''),
                    JenisBerkas::label($row['jenis_berkas'] ?? null),
                ]));

                return str_contains($bahan, $kata);
            }
        ));
    }

    /**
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
     * Baris + tanggal & status siap tampil. Tanggal rusak/kosong tidak
     * menggagalkan halaman; ditampilkan sebagai "Belum tersedia".
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function denganStatus(array $row): array
    {
        $tanggal = $row['tanggal_disetujui'] ?? null;
        $tampil = 'Belum tersedia';

        if (is_string($tanggal) && trim($tanggal) !== '') {
            try {
                $tampil = CarbonImmutable::parse($tanggal)->translatedFormat('d F Y');
            } catch (\Throwable) {
                $tampil = 'Belum tersedia';
            }
        }

        return $row + [
            'tanggal_tampil' => $tampil,
            'status_label' => self::STATUS_BERMITRA,
        ];
    }

    /**
     * Data contoh: tiga jenis berkas, satu baris tanpa jenis (data lama) agar
     * badge "-" ikut teruji.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function seed(): array
    {
        return [
            [
                'uuid' => (string) Str::uuid(),
                'instansi' => 'Pemerintah Provinsi Jawa Barat',
                'jenis_berkas' => 'MoU',
                'tanggal_disetujui' => '2026-03-12',
            ],
            [
                'uuid' => (string) Str::uuid(),
                'instansi' => 'Universitas Indonesia',
                'jenis_berkas' => 'PKS',
                'tanggal_disetujui' => '2026-05-04',
            ],
            [
                'uuid' => (string) Str::uuid(),
                'instansi' => 'PT Telekomunikasi Nusantara',
                'jenis_berkas' => 'IA',
                'tanggal_disetujui' => '2026-08-21',
            ],
            [
                'uuid' => (string) Str::uuid(),
                'instansi' => 'Mitra Arsip Lama',
                'jenis_berkas' => null,
                'tanggal_disetujui' => null,
            ],
        ];
    }

    /** @param array<int, array<string, mixed>> $rows */
    private static function simpan(array $rows): void
    {
        $dir = dirname(self::path());
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents(
            self::path(),
            json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
