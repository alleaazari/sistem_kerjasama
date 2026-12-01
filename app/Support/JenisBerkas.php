<?php

namespace App\Support;

/**
 * Jenis berkas kerja sama (MoU / PKS / IA). Satu sumber dari
 * config('kerjasama.jenis_berkas') untuk form pengajuan, validasi server,
 * badge tabel, dan halaman mitra.
 *
 * Data lama yang belum punya kolom jenis_berkas tidak dianggap salah: label()
 * mengembalikan string kosong dan badge menampilkan "-" (lihat komponen
 * badge-berkas).
 */
final class JenisBerkas
{
    /**
     * Seluruh jenis berkas sebagai map kode => item ternormalisasi.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function daftar(): array
    {
        $mentah = config('kerjasama.jenis_berkas', []);
        $mentah = is_array($mentah) ? $mentah : [];

        $hasil = [];

        foreach ($mentah as $kunci => $item) {
            $item = is_array($item) ? $item : ['label' => $item];
            $kode = (string) ($item['kode'] ?? $kunci);

            if ($kode === '') {
                continue;
            }

            $hasil[$kode] = [
                'kode' => $kode,
                'label' => (string) ($item['label'] ?? $kode),
                'warna' => (string) ($item['warna'] ?? ''),
                'deskripsi_singkat' => (string) ($item['deskripsi_singkat'] ?? ''),
            ];
        }

        return $hasil;
    }

    /** @return array<int, string> kode jenis berkas yang diterima server */
    public static function kode(): array
    {
        return array_keys(self::daftar());
    }

    /**
     * Item lengkap satu jenis berkas; null bila kode tidak dikenal.
     *
     * @return array<string, mixed>|null
     */
    public static function item(mixed $kode): ?array
    {
        if (! is_string($kode) && ! is_int($kode)) {
            return null;
        }

        return self::daftar()[(string) $kode] ?? null;
    }

    /** Label badge untuk kode tersimpan; string kosong bila tak dikenal. */
    public static function label(mixed $kode): string
    {
        return (string) (self::item($kode)['label'] ?? '');
    }

    /** Warna badge (biru|ungu|hijau); string kosong bila tak dikenal. */
    public static function warna(mixed $kode): string
    {
        return (string) (self::item($kode)['warna'] ?? '');
    }
}
