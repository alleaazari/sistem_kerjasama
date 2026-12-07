@extends('layouts.admin')
@section('title', 'Dokumen Kerja Sama')

@section('content')
<div class="panel">
    <div class="panel-head">
        <div class="panel-head-row">
            <div>
                <h2 class="panel-title">Dokumen Kerja Sama</h2>
                <p class="panel-sub">Arsip berkas kerja sama mitra yang sudah disetujui.</p>
            </div>
        </div>
    </div>

    {{-- Pencarian --}}
    <div class="panel-body">
        <form method="GET" action="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.dokumen') }}" class="panel-toolbar" role="search">
            <div class="row">
                <label for="q">Cari nama mitra</label>
                <input type="text" id="q" name="q" value="{{ $kata }}" maxlength="100"
                       placeholder="Contoh: Universitas Indonesia" autocomplete="off">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-s">Cari</button>
                @if ($kata !== '')
                    <a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.dokumen') }}" class="btn btn2 btn-s">Hapus pencarian</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-scroll">
        <table class="data-table" id="table-dokumen">
            <caption class="sr-only">Daftar dokumen kerja sama mitra yang sudah disetujui</caption>
            <thead>
                <tr>
                    <th scope="col">Nama Mitra</th>
                    <th scope="col">Jenis Berkas</th>
                    <th scope="col">Tanggal Disetujui</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                {{-- Kerangka muat: tampil saat berpindah halaman/mencari. --}}
                <tr class="baris-skeleton" hidden aria-hidden="true">
                    <td><span class="skeleton skeleton-wide"></span></td>
                    <td><span class="skeleton skeleton-wide"></span></td>
                    <td><span class="skeleton"></span></td>
                    <td><span class="skeleton"></span></td>
                    <td><span class="skeleton"></span></td>
                </tr>
                <tr class="baris-error" hidden>
                    <td colspan="5" class="cell-empty" role="alert">
                        <span class="teks-error">Daftar dokumen gagal dimuat.</span>
                        <br><button type="button" class="btn btn2 btn-s" data-ulang>Muat ulang</button>
                    </td>
                </tr>
                @forelse ($rows as $r)
                <tr>
                    <td><b class="cell-strong">{{ $r['instansi'] ?? '-' }}</b></td>
                    <td><x-badge-berkas :kode="$r['jenis_berkas'] ?? null" /></td>
                    <td class="cell-muted">{{ $r['tanggal_tampil'] }}</td>
                    <td><span class="badge badge-success">{{ $r['status_label'] }}</span></td>
                    <td>
                        <div class="table-actions">
                            {{-- Lihat: pratinjau dokumen disetujui dengan CSS cetak. --}}
                            <a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.dokumen.lihat', $r['uuid']) }}"
                               class="btn btn2 btn-s">Lihat</a>

                            {{-- Unduh: diaktifkan saat berkas tersimpan di disk privat (fitur selanjutnya). --}}
                            {{-- TODO-BACKEND: simpan berkas di disk privat, unduh lewat controller ber-otorisasi. --}}
                            <button type="button" class="btn btn2 btn-s" disabled
                                    title="Menunggu backend: berkas belum dapat diunduh"
                                    aria-disabled="true">Unduh Berkas</button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="cell-empty">
                        @if ($kata !== '')
                            Tidak ada dokumen yang cocok dengan pencarian &ldquo;{{ $kata }}&rdquo;.
                            <br><a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.dokumen') }}">Tampilkan semua dokumen</a>
                        @else
                            Belum ada dokumen kerja sama yang disetujui.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($halamanAkhir > 1)
    <div class="panel-body">
        <nav class="pagination-nav" aria-label="Navigasi halaman dokumen">
            <p class="cell-muted" role="status">
                Menampilkan halaman {{ $halaman }} dari {{ $halamanAkhir }} &middot; {{ $total }} dokumen
            </p>
            <div class="table-actions">
                @if ($halaman > 1)
                    <a class="btn btn2 btn-s" rel="prev"
                       href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.dokumen', array_filter(['q' => $kata, 'page' => $halaman - 1])) }}">Sebelumnya</a>
                @endif
                @if ($halaman < $halamanAkhir)
                    <a class="btn btn2 btn-s" rel="next"
                       href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.dokumen', array_filter(['q' => $kata, 'page' => $halaman + 1])) }}">Berikutnya</a>
                @endif
            </div>
        </nav>
    </div>
    @endif
</div>

<script>
// Keadaan muat: kerangka saat halaman ditinggal lewat pencarian/paginasi,
// dipulihkan bila halaman kembali dari cache peramban.
(function () {
    var kerangka = document.querySelector('.baris-skeleton');
    var galat = document.querySelector('.baris-error');
    var isi = document.querySelectorAll('tbody tr:not(.baris-skeleton):not(.baris-error)');

    function tampilkanKerangka() {
        if (!kerangka) return;
        if (galat) galat.hidden = true;
        isi.forEach(function (tr) { tr.hidden = true; });
        kerangka.hidden = false;
        kerangka.setAttribute('aria-hidden', 'false');
    }

    function sembunyikanKerangka() {
        if (!kerangka) return;
        kerangka.hidden = true;
        kerangka.setAttribute('aria-hidden', 'true');
        isi.forEach(function (tr) { tr.hidden = false; });
    }

    document.querySelectorAll('form[role="search"], .pagination-nav a').forEach(function (el) {
        el.addEventListener('submit', tampilkanKerangka);
        el.addEventListener('click', tampilkanKerangka);
    });

    window.addEventListener('pageshow', sembunyikanKerangka);

    var ulang = document.querySelector('[data-ulang]');
    if (ulang) {
        ulang.addEventListener('click', function () { window.location.reload(); });
    }
})();
</script>
@endsection
