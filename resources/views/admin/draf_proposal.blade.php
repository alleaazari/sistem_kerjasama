@extends('layouts.admin')
@section('title', 'Draf Proposal')

@section('content')
<div class="panel">
    <div class="panel-head">
        <div class="panel-head-row">
            <div>
                <h2 class="panel-title">Draf Proposal</h2>
                <p class="panel-sub">Draf usulan kemitraan yang sudah dikirim mitra dan siap ditinjau admin.</p>
            </div>
        </div>
    </div>

    {{-- Pencarian --}}
    <div class="panel-body">
        <form method="GET" action="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal') }}" class="panel-toolbar" role="search">
            <div class="row">
                <label for="q">Cari nama mitra atau judul</label>
                <input type="text" id="q" name="q" value="{{ $kata }}" maxlength="100"
                       placeholder="Contoh: Universitas Indonesia" autocomplete="off">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-s">Cari</button>
                @if ($kata !== '')
                    <a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal') }}" class="btn btn2 btn-s">Hapus pencarian</a>
                @endif
            </div>
        </form>
    </div>

@php
    /** Kelas badge untuk status draf. */
    $statusKelas = static fn (string $status): string => match ($status) {
        'disetujui' => 'badge-success',
        'perlu_revisi' => 'badge-danger',
        default => 'badge-warning',
    };
@endphp

    <div class="table-scroll">
        <table class="data-table" id="table-draf">
            <caption class="sr-only">Daftar draf proposal kemitraan dari mitra yang siap ditinjau</caption>
            <thead>
                <tr>
                    <th scope="col">Nama Mitra</th>
                    <th scope="col">Jenis Berkas</th>
                    <th scope="col">Judul</th>
                    <th scope="col">Tanggal Dibuat/Dikirim</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                {{-- Kerangka muat: tampil saat berpindah halaman/mencari. --}}
                <tr class="baris-skeleton" hidden aria-hidden="true">
                    <td><span class="skeleton skeleton-wide"></span></td>
                    <td><span class="skeleton skeleton-wide"></span></td>
                    <td><span class="skeleton skeleton-wide"></span></td>
                    <td><span class="skeleton"></span></td>
                    <td><span class="skeleton"></span></td>
                    <td><span class="skeleton"></span></td>
                </tr>
                <tr class="baris-error" hidden>
                    <td colspan="6" class="cell-empty" role="alert">
                        <span class="teks-error">Daftar draf proposal gagal dimuat.</span>
                        <br><button type="button" class="btn btn2 btn-s" data-ulang>Muat ulang</button>
                    </td>
                </tr>
                @forelse ($rows as $r)
                <tr>
                    <td>
                        <b class="cell-strong">{{ $r['instansi'] ?? ($r['pemilik'] ?? '-') }}</b>
                    </td>
                    <td><x-badge-berkas :kode="$r['jenis_berkas'] ?? null" /></td>
                    <td class="cell-muted">{{ $r['judul'] ?: '-' }}</td>
                    <td class="cell-muted">
                        {{ \Illuminate\Support\Carbon::parse($r['tanggal_dikirim'] ?? $r['dibuat_pada'])->translatedFormat('d M Y') }}
                    </td>
                    <td>
                        <span class="badge {{ $statusKelas($r['status'] ?? '') }}">
                            {{ \App\Support\Mou\DrafMouMitra::labelStatus($r['status'] ?? '') }}
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal.tinjau', $r['id']) }}"
                               class="btn btn2 btn-s">Tinjau</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="cell-empty">
                        @if ($kata !== '')
                            Tidak ada draf proposal yang cocok dengan pencarian &ldquo;{{ $kata }}&rdquo;.
                            <br><a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal') }}">Tampilkan semua draf</a>
                        @else
                            Belum ada draf proposal yang dikirim mitra. Draf akan muncul di sini setelah mitra mengirimkannya.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($halamanAkhir > 1)
    <div class="panel-body">
        <nav class="pagination-nav" aria-label="Navigasi halaman draf proposal">
            <p class="cell-muted" role="status">
                Menampilkan halaman {{ $halaman }} dari {{ $halamanAkhir }} &middot; {{ $total }} draf
            </p>
            <div class="table-actions">
                @if ($halaman > 1)
                    <a class="btn btn2 btn-s" rel="prev"
                       href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal', array_filter(['q' => $kata, 'page' => $halaman - 1])) }}">Sebelumnya</a>
                @endif
                @if ($halaman < $halamanAkhir)
                    <a class="btn btn2 btn-s" rel="next"
                       href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal', array_filter(['q' => $kata, 'page' => $halaman + 1])) }}">Berikutnya</a>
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
