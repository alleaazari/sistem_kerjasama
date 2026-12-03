@extends('layouts.admin')
@section('title', 'Tinjau Draf Proposal')

@push('styles')
    <x-asset path="assets/user/css/mou-dokumen.css" />
@endpush

@section('content')
<div class="panel">
    <div class="panel-head">
        <div class="panel-head-row">
            <div>
                <h2 class="panel-title">Tinjau Draf Proposal</h2>
                <p class="panel-sub">Pratinjau dokumen resmi dan keputusan atas draf dari mitra.</p>
            </div>
            <a href="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal') }}"
               class="btn btn2">&larr; Kembali ke Daftar Draf</a>
        </div>
    </div>

    {{-- Mitra & data draf (ringkas, semua di-escape oleh Blade) --}}
    @php
        /** Kelas badge untuk status draf. Didefinisikan di sini agar tersedia sebelum pemakaian di bawah. */
        $statusKelas = static fn (string $status): string => match ($status) {
            'disetujui' => 'badge-success',
            'perlu_revisi' => 'badge-danger',
            default => 'badge-warning',
        };
    @endphp
    <div class="panel-body">
        <div class="detail-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); margin-bottom: var(--space-4);">
            <div>
                <dt class="meta-label">Nama Mitra</dt>
                <dd class="meta-nilai">{{ $draf['instansi'] ?? ($draf['pemilik'] ?? '-') }}</dd>
            </div>
            <div>
                <dt class="meta-label">Judul</dt>
                <dd class="meta-nilai">{{ $draf['judul'] ?: '-' }}</dd>
            </div>
            <div>
                <dt class="meta-label">Jenis Berkas</dt>
                <dd class="meta-nilai"><x-badge-berkas :kode="$draf['jenis_berkas'] ?? null" /></dd>
            </div>
            <div>
                <dt class="meta-label">Bidang</dt>
                <dd class="meta-nilai">{{ \App\Support\BidangKerjasama::label($draf['kode_bidang'] ?? null) ?: '-' }}</dd>
            </div>
            <div>
                <dt class="meta-label">Tanggal Dikirim</dt>
                <dd class="meta-nilai">{{ \Illuminate\Support\Carbon::parse($draf['tanggal_dikirim'] ?? $draf['dibuat_pada'])->translatedFormat('d F Y') }}</dd>
            </div>
            <div>
                <dt class="meta-label">Status</dt>
                <dd class="meta-nilai">
                    <span class="badge {{ $statusKelas($draf['status'] ?? '') }}">
                        {{ \App\Support\Mou\DrafMouMitra::labelStatus($draf['status'] ?? '') }}
                    </span>
                </dd>
            </div>
        </div>

        {{-- Catatan revisi dari admin (jika ada) --}}
        @if ((string) ($draf['catatan_revisi'] ?? '') !== '')
            <div class="note-box" style="margin-bottom: var(--space-4);">
                <p><b>Catatan revisi admin:</b> {{ $draf['catatan_revisi'] }}</p>
                <p class="field-help" style="margin:0;">Disediakan pada {{ $draf['diperbarui_pada'] ?? '-' }}
                    @if ((string) ($draf['ditinjau_oleh'] ?? '') !== '')
                        oleh {{ $draf['ditinjau_oleh'] }}
                    @endif
                .
                </p>
            </div>
        @endif

        {{-- Pratinjau dokumen resmi (render via existing renderer, escaped) --}}
        <section class="mitra-card" aria-labelledby="judul-pratinjau-draf" style="margin-bottom: var(--space-4);">
            <div class="mou-aksi-cetak">
                <h3 class="mitra-card-title" id="judul-pratinjau-draf">Isi Dokumen</h3>
            </div>
            @include('user.partials.mou-dokumen', ['dokumen' => $dokumen])
        </section>

        {{-- Aksi keputusan: hanya draf yang berstatus Terkirim --}}
        @if ((string) ($draf['status'] ?? '') === \App\Support\Mou\DrafMouMitra::STATUS_TERKIRIM)
            <div class="note-box" style="margin-bottom: var(--space-3);">
                <p>Pilih keputusan atas draf ini. Draf yang sudah disetujui atau ditolak tidak dapat diproses ulang.</p>
            </div>

            <div class="table-actions" style="justify-content: flex-start; gap: var(--space-3);">
                <button type="button" class="btn" onclick="bukaSetujui()" aria-controls="modal-setujui">Approve (Setujui)</button>
                <button type="button" class="btn btn2" onclick="bukaRevisi()" aria-controls="modal-revisi">Minta Revisi</button>
            </div>
        @elseif ((string) ($draf['status'] ?? '') === \App\Support\Mou\DrafMouMitra::STATUS_DISETUJUI)
            <div class="note-box note-box-success">
                <p>Draf ini sudah <b>disetujui</b> dan masuk ke menu Dokumen. Tidak dapat diproses ulang.</p>
            </div>
        @else
            <div class="note-box note-box-warning">
                <p>Draf ini menunggu revisi dari mitra. Catatan revisi telah disampaikan; mitra dapat memperbaiki dan mengirim ulang.</p>
            </div>
        @endif
    </div>
</div>

{{-- MODAL SETUJUI (konfirmasi lokal, tanpa CDN) --}}
<div id="ov-setujui" class="lightbox" onclick="if(event.target===this) tutupSetujui()">
    <div class="lightbox-content modal-review" style="max-width: 520px !important;">
        <div class="modal-head">
            <h2 class="modal-head-title">Konfirmasi Setujui Draf</h2>
            <button type="button" onclick="tutupSetujui()" class="modal-close" aria-label="Tutup dialog">&times;</button>
        </div>
        <div class="modal-body">
            <form id="f-setujui" method="POST"
                  action="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal.setujui', $draf['id']) }}">
                @csrf
                <div class="note-box note-box-success">
                    <p>Yakin menyetujui draf dari <b>{{ $draf['instansi'] ?? ($draf['pemilik'] ?? '-') }}</b>?</p>
                    <ul style="margin: var(--space-2) 0 0; padding-left: var(--space-5);">
                        <li>Status draf berubah menjadi <b>Disetujui</b>.</li>
                        <li>Berkas masuk ke menu <b>Dokumen</b>.</li>
                        <li>Status mitra berubah menjadi <b>Bermitra</b>.</li>
                    </ul>
                </div>
                <div class="modal-actions" style="justify-content: flex-end;">
                    <button type="button" class="btn btn2" onclick="tutupSetujui()">Batal</button>
                    <button type="submit" class="btn btn-success">Yakin, Setujui</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL REVISI (catatan wajib, maksimal 500 karakter) --}}
<div id="ov-revisi" class="lightbox" onclick="if(event.target===this) tutupRevisi()">
    <div class="lightbox-content modal-review" style="max-width: 660px !important;">
        <div class="modal-head">
            <h2 class="modal-head-title">Minta Revisi Draf</h2>
            <button type="button" onclick="tutupRevisi()" class="modal-close" aria-label="Tutup dialog">&times;</button>
        </div>
        <div class="modal-body">
            <form id="f-revisi" method="POST"
                  action="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.draf_proposal.revisi', $draf['id']) }}">
                @csrf
                <div class="row">
                    <label for="catatan-revisi">Catatan revisi <span aria-hidden="true">*</span></label>
                    <p class="field-help">Berikan catatan yang akan disampaikan kepada mitra soal bagian yang harus diperbaiki. Maksimal 500 karakter.</p>
                    <textarea id="catatan-revisi" name="catatan" rows="4" required
                              maxlength="{{ \App\Support\Mou\DrafMouMitra::MAKS_CATATAN }}"
                              placeholder="Contoh: Perbaiki klausul ruang lingkup dan tambahkan tanggal penandatanganan."></textarea>
                    <span id="hitung-revisi" class="field-help" data-maks="{{ \App\Support\Mou\DrafMouMitra::MAKS_CATATAN }}">0 / {{ \App\Support\Mou\DrafMouMitra::MAKS_CATATAN }} karakter</span>
                    @error('catatan')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
                <div class="modal-actions" style="justify-content: flex-end;">
                    <button type="button" class="btn btn2" onclick="tutupRevisi()">Batal</button>
                    <button type="submit" class="btn btn-danger">Kirim Revisi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    var ovSetujui = document.getElementById('ov-setujui');
    var ovRevisi = document.getElementById('ov-revisi');

    function bukaSetujui() { if (ovSetujui) ovSetujui.classList.add('active'); }
    function tutupSetujui() { if (ovSetujui) ovSetujui.classList.remove('active'); }

    function bukaRevisi() { if (ovRevisi) ovRevisi.classList.add('active'); }
    function tutupRevisi() { if (ovRevisi) ovRevisi.classList.remove('active'); }

    // Tutup modal saat menekan Escape.
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupSetujui();
            tutupRevisi();
        }
    });

    // Hitung karakter catatan revisi.
    (function () {
        var area = document.getElementById('catatan-revisi');
        var hitung = document.getElementById('hitung-revisi');
        var maks = parseInt(hitung.dataset.maks || '0', 10);
        if (!area || !hitung) return;
        area.addEventListener('input', function () {
            var sisa = maks - area.value.length;
            hitung.textContent = area.value.length + ' / ' + maks + ' karakter';
            hitung.style.color = sisa < 0 ? '#b91c1c' : '';
        });
    })();
</script>

@endsection
