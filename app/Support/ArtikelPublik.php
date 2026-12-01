<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Daftar artikel yang boleh tampil di publik: landing, halaman detail, daftar
 * per tag, dan feed RSS. Satu tempat untuk aturan "artikel terbit", sehingga
 * tidak ada jalur publik yang lupa menyaring draf.
 *
 * Sumber data: LandingCms (storage/app/landing_cms.json), fallback ke
 * config('landing_cms.artikel'). TODO-BACKEND: ganti ke tabel artikel dengan
 * kolom status terbit.
 */
final class ArtikelPublik
{
    /** Nilai status yang berarti "belum boleh tampil". */
    private const STATUS_TIDAK_TERBIT = ['draf', 'draft', 'arsip', 'nonaktif', 'unpublished', 'private', 'privat'];

    /**
     * Artikel yang boleh tampil, urut seperti di CMS.
     *
     * @return list<array<string, mixed>>
     */
    public static function semua(): array
    {
        $daftar = app(LandingCms::class)->all()['artikel'] ?? [];

        if (empty($daftar)) {
            $daftar = config('landing_cms.artikel', []);
        }

        $hasil = [];

        foreach ((array) $daftar as $baris) {
            if (! is_array($baris) || trim((string) ($baris['judul'] ?? '')) === '') {
                continue;
            }

            if (! self::terbit($baris)) {
                continue;
            }

            $hasil[] = $baris;
        }

        return $hasil;
    }

    /**
     * Cari satu artikel publik berdasarkan slug judulnya.
     *
     * @return array<string, mixed>|null
     */
    public static function cariSlug(string $slug): ?array
    {
        foreach (self::semua() as $baris) {
            if (Str::slug((string) ($baris['judul'] ?? '')) === $slug) {
                return $baris;
            }
        }

        return null;
    }

    /**
     * Artikel dianggap terbit kecuali ditandai sebaliknya. Data lama tanpa
     * kolom status tetap tampil (tidak dianggap draf).
     *
     * @param  array<string, mixed>  $baris
     */
    public static function terbit(array $baris): bool
    {
        $status = $baris['status'] ?? null;

        if (is_string($status) && in_array(mb_strtolower(trim($status)), self::STATUS_TIDAK_TERBIT, true)) {
            return false;
        }

        foreach (['terbit', 'published', 'is_published'] as $kunci) {
            if (array_key_exists($kunci, $baris) && ! $baris[$kunci]) {
                return false;
            }
        }

        return true;
    }
}
