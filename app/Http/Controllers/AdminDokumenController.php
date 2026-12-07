<?php

namespace App\Http\Controllers;

use App\Support\DokumenMitra;
use App\Support\Mou\DrafMouMitra;
use App\Support\ParameterKueri;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Dokumen: arsip berkas kerja sama mitra yang sudah disetujui.
 *
 * Satu controller melayani prefix Superadmin & Admin Kerja Sama; siapa yang
 * boleh membuka ditentukan middleware `admin.only` dari peta izin, bukan
 * percabangan peran di sini. Baris dokumen dibuat saat draf disetujui dan
 * menyimpan referensi ke draf untuk pratinjau resmi.
 *
 * TODO-BACKEND: ganti App\Support\DokumenMitra dengan model Eloquent + tabel
 * `dokumen`, dan paginasikan di SQL (bukan memuat semua baris ke memori).
 */
class AdminDokumenController extends Controller
{
    /** Daftar dokumen: saring nama mitra, urut tersimpan, per halaman. */
    public function indeks(Request $request): View
    {
        $kata = ParameterKueri::teks($request->query('q'));
        $halaman = (int) $request->query('page', 1);

        $hasil = DokumenMitra::halaman(DokumenMitra::cariKata($kata), $halaman);

        return view('admin.dokumen', [
            'rows' => array_map([DokumenMitra::class, 'denganStatus'], $hasil['data']),
            'total' => $hasil['total'],
            'halaman' => $hasil['halaman'],
            'halamanAkhir' => $hasil['halaman_akhir'],
            'kata' => $kata,
        ]);
    }

    /**
     * Pratinjau dokumen hasil persetujuan draf. Baris lama tanpa referensi
     * draf tetap dibuka dengan keterangan, bukan halaman error.
     */
    public function lihat(string $uuid): View
    {
        $baris = DokumenMitra::cariUuid($uuid);
        abort_if($baris === null, 404);

        $draf = null;
        $drafId = $baris['draf_id'] ?? null;

        if (is_string($drafId) && $drafId !== '') {
            $draf = DrafMouMitra::cari($drafId);
        }

        return view('admin.dokumen_lihat', [
            'baris' => DokumenMitra::denganStatus($baris),
            'dokumen' => $draf === null ? null : [
                'kode' => (string) ($draf['kode_template'] ?? ''),
                'nama' => '',
                'status' => 'final',
                'judul' => (string) ($draf['judul'] ?? ''),
                'blok' => (array) ($draf['blok'] ?? []),
            ],
        ]);
    }
}
