@extends('layouts.admin')
@section('title', 'Pratinjau Dokumen')

@push('styles')
    <x-asset path="assets/user/css/mou-dokumen.css" />
@endpush

@section('content')
<div class="panel">
    <div class="panel-head">
        <div class="panel-head-row">
            <div>
                <h2 class="panel-title">Pratinjau Dokumen</h2>
                <p class="panel-sub">Dokumen kerja sama yang sudah disetujui. Gunakan Cetak / Simpan PDF untuk mencetak.</p>
            </div>
            <a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.dokumen') }}"
               class="btn btn2">&larr; Kembali ke Arsip Dokumen</a>
        </div>
    </div>

    @if ($dokumen === null)
        <div class="panel-body">
            <div class="cell-empty">
                <p>Dokumen tidak memiliki berkas pratinjau (data arsip lama tanpa referensi draf).</p>
            </div>
        </div>
    @else
        <div class="panel-body">
            <div class="mou-cetak-bilah" style="position: sticky; top: 0; z-index: 10; background: #fff; border-bottom: 1px solid #d7dbe0; padding: 12px 0; margin-bottom: 16px;">
                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                    <button type="button" class="btn btn2 btn-s" onclick="window.print()">Cetak / Simpan PDF</button>
                </div>
            </div>

            <div class="mou-cetak-bungkus" style="padding: 24px; max-width: 900px; margin-inline: auto;">
                <h1 style="font-family: var(--font-heading); font-size: var(--text-2xl); font-weight: var(--weight-bold); margin: 0 0 8px; text-align: center;">{{ $dokumen['judul'] ?: 'Dokumen Kerja Sama' }}</h1>
                <p style="text-align: center; color: var(--text-muted); font-size: var(--text-sm); margin: 0 0 16px;">
                    Dokumen resmi hasil persetujuan admin &bull; cetak dari browser
                </p>
                @include('user.partials.mou-dokumen', ['dokumen' => $dokumen])
            </div>
        </div>
    @endif
</div>

<style>
    @media print {
        .admin-sidebar, .admin-topbar, .admin-main-wrap header, .komdigi-footer,
        .mou-cetak-bilah, .skip-link { display: none !important; }
        body { background: #fff; }
        .panel { box-shadow: none; border: 0; }
        .mou-dokumen { border: 0; border-radius: 0; padding: 0; max-width: none; }
    }
</style>

@push('scripts')
    <script>
        // Sembunyikan bilah cetak saat mencetak (ditangani CSS @media print juga).
        window.matchMedia('print').addEventListener('change', function () {});
    </script>
@endpush
@endsection
