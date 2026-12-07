<?php

namespace App\Http\Controllers;

use App\Http\Requests\MintaRevisiDrafRequest;
use App\Support\AdminAkses;
use App\Support\DokumenMitra;
use App\Support\LogAktivitas;
use App\Support\MasaAktifMitra;
use App\Support\Mou\DrafMouMitra;
use App\Support\ParameterKueri;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel admin: tinjau draf proposal mitra dan masa aktif mitra.
 *
 * Draf bersumber dari App\Support\Mou\DrafMouMitra — sumber yang sama dengan
 * yang dipakai mitra. Admin hanya melihat draf yang sudah dikirim mitra.
 * Persetujuan membuat baris Dokumen baru; permintaan revisi menyimpan catatan
 * untuk dibaca mitra. Data masih mode demo (JSON), lihat TODO-BACKEND.
 */
class AdminMitraController extends Controller
{
    /** Halaman draf proposal: saring, urut terbaru, per halaman. */
    public function draf(Request $request): View
    {
        $kata = ParameterKueri::teks($request->query('q'));
        $halaman = (int) $request->query('page', 1);

        $hasil = DrafMouMitra::halaman(DrafMouMitra::cariKata($kata), $halaman);

        return view('admin.draf_proposal', [
            'rows' => $hasil['data'],
            'total' => $hasil['total'],
            'halaman' => $hasil['halaman'],
            'halamanAkhir' => $hasil['halaman_akhir'],
            'kata' => $kata,
        ]);
    }

    /**
     * Halaman tinjau satu draf: pratinjau dokumen resmi + aksi keputusan.
     * Hanya draf yang sudah dikirim (terkirim/perlu revisi/disetujui) yang
     * dapat dibuka; draf pribadi mitra yang belum dikirim dijawab 404.
     */
    public function tinjau(string $uuid): View
    {
        $draf = DrafMouMitra::cari($uuid);

        if ($draf === null || ! in_array((string) ($draf['status'] ?? ''), DrafMouMitra::DIKIRIM, true)) {
            abort(404);
        }

        return view('admin.draf_tinjau', [
            'draf' => $draf,
            'dokumen' => [
                'kode' => (string) ($draf['kode_template'] ?? ''),
                'nama' => '',
                'status' => 'final',
                'judul' => (string) ($draf['judul'] ?? ''),
                'blok' => (array) ($draf['blok'] ?? []),
            ],
        ]);
    }

    /** Setujui draf, catat ke Dokumen, lalu kembali ke daftar draf. */
    public function setujui(string $uuid): RedirectResponse
    {
        abort_if(DrafMouMitra::cari($uuid) === null, 404);

        $hasil = DrafMouMitra::setujui($uuid, AdminAkses::namaSesi());

        if ($hasil === null) {
            return redirect()
                ->route(AdminAkses::awalanRouteSesi().'.draf_proposal')
                ->with('error', 'Draf ini sudah diproses dan tidak dapat disetujui lagi.');
        }

        if (! DokumenMitra::sudahAdaDraf($uuid)) {
            DokumenMitra::tambah([
                'instansi' => (string) ($hasil['instansi'] ?? ''),
                'jenis_berkas' => (string) ($hasil['jenis_berkas'] ?? ''),
                'tanggal_disetujui' => CarbonImmutable::now(config('app.timezone', 'UTC'))->toDateString(),
                'draf_id' => $uuid,
                'pemilik' => (string) ($hasil['pemilik'] ?? ''),
                'judul' => (string) ($hasil['judul'] ?? ''),
            ]);
        }

        LogAktivitas::catat('draf_proposal.setujui', $uuid);

        return redirect()
            ->route(AdminAkses::awalanRouteSesi().'.draf_proposal')
            ->with('toast', 'Draf disetujui! Berkas masuk ke menu Dokumen dan status mitra berubah menjadi Bermitra.');
    }

    /** Minta revisi draf dengan catatan wajib; catatan dibaca mitra. */
    public function mintaRevisi(MintaRevisiDrafRequest $request, string $uuid): RedirectResponse
    {
        abort_if(DrafMouMitra::cari($uuid) === null, 404);

        $hasil = DrafMouMitra::mintaRevisi(
            $uuid,
            (string) $request->validated('catatan'),
            AdminAkses::namaSesi(),
        );

        if ($hasil === null) {
            return back()->with('error', 'Draf ini sudah diproses atau catatan revisi tidak valid.');
        }

        LogAktivitas::catat('draf_proposal.revisi', $uuid);

        return redirect()
            ->route(AdminAkses::awalanRouteSesi().'.draf_proposal')
            ->with('toast', 'Catatan revisi dikirim. Mitra dapat memperbaiki draf dan mengirim ulang.');
    }

    /** Halaman masa aktif mitra. */
    public function masaAktif(Request $request): View
    {
        $kata = ParameterKueri::teks($request->query('q'));
        $halaman = (int) $request->query('page', 1);

        $hasil = MasaAktifMitra::halaman(MasaAktifMitra::cariKata($kata), $halaman);

        return view('admin.masa_aktif', [
            'rows' => array_map([MasaAktifMitra::class, 'denganStatus'], $hasil['data']),
            'total' => $hasil['total'],
            'halaman' => $hasil['halaman'],
            'halamanAkhir' => $hasil['halaman_akhir'],
            'kata' => $kata,
        ]);
    }

    /** Perbarui periode masa aktif satu mitra (UUID dikirim lewat form). */
    public function aturMasaAktif(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'uuid' => ['required', 'uuid'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_berakhir' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ], [
            'uuid.required' => 'Data masa aktif yang akan diubah tidak dikenali.',
            'uuid.uuid' => 'Penanda masa aktif tidak valid.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai tidak valid.',
            'tanggal_berakhir.required' => 'Tanggal berakhir wajib diisi.',
            'tanggal_berakhir.date_format' => 'Format tanggal berakhir tidak valid.',
            'tanggal_berakhir.after_or_equal' => 'Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.',
            'alasan.max' => 'Alasan perubahan maksimal 255 karakter.',
        ]);

        $hasil = MasaAktifMitra::perbarui(
            (string) $validated['uuid'],
            (string) $validated['tanggal_mulai'],
            (string) $validated['tanggal_berakhir'],
            (string) ($validated['alasan'] ?? '')
        );

        if ($hasil === null) {
            return back()->with('error', 'Data masa aktif tidak ditemukan. Mungkin sudah dihapus.');
        }

        LogAktivitas::catat('masa_aktif.atur', (string) $hasil['uuid']);

        $format = fn (string $tgl) => CarbonImmutable::parse($tgl, config('app.timezone', 'UTC'))
            ->translatedFormat('d F Y');

        return back()->with('ok', "Masa aktif {$hasil['instansi']} diperbarui: "
            .$format($hasil['tanggal_mulai']).' s/d '.$format($hasil['tanggal_berakhir']).'.');
    }
}
