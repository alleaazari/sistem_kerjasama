<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Penyimpanan pengajuan kerja sama (mode demo: satu berkas JSON).
 *
 * Sebelumnya fungsi global di routes/admin.php; dipindahkan ke sini supaya
 * kedua prefix peran (superadmin & admin-kerja-sama) memakai satu
 * implementasi yang sama, dan logika penyimpanan tidak tinggal di route.
 *
 * TODO-BACKEND: ganti dengan model Eloquent + tabel `pengajuan` (UUID sebagai
 * route key). Kontrak method dipertahankan agar pemanggil tidak berubah.
 */
final class PengajuanMasuk
{
    /** Jumlah baris per halaman di Inbox Pengajuan. */
    public const PER_HALAMAN = 10;

    /** Data contoh saat berkas belum ada. */
    public const CONTOH = [
        ['id' => 1, 'instansi' => 'Pemerintah Provinsi Jawa Barat', 'organisasi' => 'Dinas Komunikasi dan Informatika', 'pic' => 'Rina Wulandari', 'email' => 'rina@jabarprov.go.id', 'telp' => '0812-3456-7890', 'status' => 'Menunggu', 'bidang' => 'VSGA'],
        ['id' => 2, 'instansi' => 'Universitas Indonesia', 'organisasi' => 'Direktorat Kerja Sama & Riset', 'pic' => 'Dr. Bagas Pratama', 'email' => 'bagas@ui.ac.id', 'telp' => '0813-1111-2222', 'status' => 'Disetujui', 'bidang' => 'GTA'],
        ['id' => 3, 'instansi' => 'PT Telekomunikasi Nusantara', 'organisasi' => 'Divisi Hubungan Pemerintah', 'pic' => 'Maya Sari', 'email' => 'maya@telenusa.co.id', 'telp' => '0857-9999-0000', 'status' => 'Ditolak', 'bidang' => 'VSGA'],
    ];

    public static function path(): string
    {
        return storage_path('app/storage_pengajuan.json');
    }

    /**
     * Daftar pengajuan tersimpan; berkas dibuat dari data contoh bila kosong.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $file = self::path();

        if (file_exists($file)) {
            $data = json_decode((string) file_get_contents($file), true);

            if (is_array($data) && $data !== []) {
                /** @var array<int, array<string, mixed>> $data */
                return $data;
            }
        }

        self::save(self::CONTOH);

        return self::CONTOH;
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     */
    public static function save(array $data): void
    {
        file_put_contents(
            self::path(),
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * Saring pengajuan menurut instansi, organisasi, PIC, atau email.
     * Pencarian tidak mengubah urutan data tersimpan.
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
                    (string) ($row['organisasi'] ?? ''),
                    (string) ($row['pic'] ?? ''),
                    (string) ($row['email'] ?? ''),
                ]));

                return str_contains($bahan, $kata);
            }
        ));
    }

    /**
     * Satu halaman hasil saring (fallback tanpa JavaScript).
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
     * Pengajuan milik satu akun mitra, dicocokkan dari email PIC (alamat
     * pengiriman kredensial). Pemanggil hanya boleh mengirim email dari
     * session, bukan dari parameter URL.
     *
     * @return array<string, mixed>|null
     */
    public static function untukEmail(string $email): ?array
    {
        $email = Str::lower(trim($email));

        if ($email === '') {
            return null;
        }

        foreach (self::all() as $baris) {
            if (Str::lower(trim((string) ($baris['email'] ?? ''))) === $email) {
                return $baris;
            }
        }

        return null;
    }

    /**
     * Cari satu pengajuan menurut id; null bila tidak ada.
     *
     * @return array<string, mixed>|null
     */
    public static function cari(int|string $id): ?array
    {
        foreach (self::all() as $baris) {
            if ((string) ($baris['id'] ?? '') === (string) $id) {
                return $baris;
            }
        }

        return null;
    }
}
