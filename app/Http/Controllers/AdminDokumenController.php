<?php

namespace App\Http\Controllers;

use App\Support\DokumenMitra;
use App\Support\ParameterKueri;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Dokumen: arsip berkas kerja sama mitra.
 *
 * Satu controller melayani prefix Superadmin & Admin Kerja Sama; siapa yang
 * boleh membuka ditentukan middleware `admin.only` dari peta izin, bukan
 * percabangan peran di sini. Halaman ini baru rangka tabel — unggah, unduh,
 * dan pratinjau berkas dikerjakan pada fitur berikutnya.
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
}
