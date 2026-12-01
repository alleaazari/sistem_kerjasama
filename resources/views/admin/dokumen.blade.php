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
                @forelse ($rows as $r)
                <tr>
                    <td><b class="cell-strong">{{ $r['instansi'] ?? '-' }}</b></td>
                    <td><x-badge-berkas :kode="$r['jenis_berkas'] ?? null" /></td>
                    <td class="cell-muted">{{ $r['tanggal_tampil'] }}</td>
                    <td><span class="badge badge-success">{{ $r['status_label'] }}</span></td>
                    <td>
                        <div class="table-actions">
                            {{-- Fitur 4: tombol diaktifkan saat berkas tersimpan di disk privat. --}}
                            <button type="button" class="btn btn2 btn-s" disabled
                                    title="Menunggu fitur 4: berkas belum dapat diunduh">Unduh Berkas</button>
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
@endsection
