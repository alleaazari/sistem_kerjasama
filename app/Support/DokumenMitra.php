<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Arsip dokumen kerja sama mitra (mode demo).
 *
 * Halaman Dokumen baru menampilkan rangka tabel; berkas fisik dan aksi
 * unduh/pratinjau dikerjakan pada fitur berikutnya. Data contoh disimpan di
 * storage/app/dokumen_mitra.json dengan pola yang sama seperti masa aktif.
 *
 * TODO-BACKEND: ganti dengan model + tabel `dokumen` (kolom: uuid, mitra_id,
 * instansi, jenis_berkas, tanggal_disetujui, berkas_path, berkas_nama_asli,
 * status). Berkas wajib disimpan di disk privat dan diunduh lewat controller
 * ber-otorisasi (Policy), bukan URL langsung.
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
