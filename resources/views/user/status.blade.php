@extends('layouts.user')
@section('title', 'Status dan Masa Aktif')

@php
    $kondisi = $status['kondisi'];
    $berakhir = $kondisi === \App\Support\StatusKerjasama::BERAKHIR;
    $perluPerpanjang = in_array($kondisi, ['segera', 'berakhir'], true);
    $statusPerpanjangan = $perpanjangan['status'] ?? null;
    $menunggu = $statusPerpanjangan === \App\Support\PermohonanPerpanjangan::MENUNGGU;
    $ditolak = $statusPerpanjangan === \App\Support\PermohonanPerpanjangan::DITOLAK;
    $disetujui = $statusPerpanjangan === \App\Support\PermohonanPerpanjangan::DISETUJUI;
    $ambang = \App\Support\StatusKerjasama::ambangHari();
@endphp

@section('content')
    {{-- Masa aktif berakhir TIDAK mengunci fitur. Banner hanya mengingatkan dan
         menawarkan jalur kembali lewat Draf Proposal baru. --}}
    @if ($berakhir)
        <div class="mitra-alert mitra-alert-warning mitra-banner" role="status" data-anim="naik" data-kelompok="kepala">
            <p>Masa aktif kemitraan Anda telah berakhir. Anda tetap dapat mengakses seluruh fitur, atau ajukan Draf Proposal baru untuk kembali bermitra.</p>
            <a class="mitra-btn mitra-btn-secondary" href="{{ route('mitra.mou.buat') }}">Ajukan Draf Proposal</a>
        </div>
    @endif

    <p class="mitra-lead" data-anim="naik" data-kelompok="kepala">
        Ringkasan masa berlaku kerja sama instansi Anda beserta pengajuan perpanjangan.
    </p>

    {{-- Status kemitraan: Bermitra setelah draf disetujui admin; catatan revisi bila perlu diperbaiki. --}}
    @if ($bermitra)
        <div class="mitra-alert mitra-alert-success" role="status" data-anim="naik" data-kelompok="kepala">
            <span>
                Status kemitraan instansi Anda: <strong>Bermitra</strong>. Draf kerja sama telah
                disetujui admin dan berkas masuk ke menu <a href="{{ route('mitra.mou') }}">Berkas</a>.
            </span>
        </div>
    @elseif ($perluRevisi)
        <div class="mitra-alert mitra-alert-warning" role="alert" data-anim="naik" data-kelompok="kepala">
            <span>
                Draf kerja sama Anda <strong>perlu revisi</strong>. Silakan perbaiki sesuai catatan admin di bawah,
                lalu kirim ulang melalui menu <a href="{{ route('mitra.mou') }}">Berkas</a>.
            </span>
        </div>
        @if ((string) ($drafTerakhir['catatan_revisi'] ?? '') !== '')
            <div class="mitra-alert mitra-alert-info" role="alert" data-anim="naik" data-kelompok="kepala">
                <p><b>Catatan revisi admin:</b> {{ $drafTerakhir['catatan_revisi'] }}</p>
                <p class="field-help" style="margin:0;">
                    Dicatat pada {{ \Illuminate\Support\Carbon::parse($drafTerakhir['diperbarui_pada'] ?? null)->translatedFormat('d F Y H:i') ?? $drafTerakhir['diperbarui_pada'] ?? '-' }}
                    @if ((string) ($drafTerakhir['ditinjau_oleh'] ?? '') !== '')
                        oleh {{ $drafTerakhir['ditinjau_oleh'] }}
                    @endif
                .
                </p>
            </div>
        @endif
    @endif

    {{-- Pengumuman: hanya pada kondisi Segera Berakhir / Berakhir. --}}
    {{-- Hasil keputusan admin atas permohonan perpanjangan. --}}
    @if ($menunggu)
        <div class="mitra-alert mitra-alert-warning" role="status" data-anim="naik" data-kelompok="kepala">
            <span>
                Permohonan perpanjangan {{ $perpanjangan['durasi'] }} tahun yang Anda ajukan pada
                <strong>{{ \App\Support\StatusKerjasama::parseTanggal($perpanjangan['diajukan_pada'])?->translatedFormat('d F Y') ?? $perpanjangan['diajukan_pada'] }}</strong>
                sedang menunggu peninjauan admin.
            </span>
        </div>
    @endif

    @if ($disetujui)
        <div class="mitra-alert mitra-alert-success" role="status" data-anim="naik" data-kelompok="kepala">
            <span>
                Permohonan perpanjangan Anda <strong>disetujui</strong>. Masa aktif baru:
                <strong>{{ \App\Support\StatusKerjasama::parseTanggal($perpanjangan['mulai_baru'])?->translatedFormat('d F Y') }}</strong>
                s/d
                <strong>{{ \App\Support\StatusKerjasama::parseTanggal($perpanjangan['selesai_baru'])?->translatedFormat('d F Y') }}</strong>.
            </span>
        </div>
    @elseif ($ditolak)
        <div class="mitra-alert mitra-alert-danger" role="alert" data-anim="naik" data-kelompok="kepala">
            <span>
                Permohonan perpanjangan Anda <strong>ditolak</strong> admin. Alasan:
                <em>{{ $perpanjangan['alasan'] }}</em>. Silakan ajukan kembali dengan perbaikan.
                <a href="#form-perpanjangan" data-buka-perpanjangan>Ajukan perpanjangan</a>
            </span>
        </div>
    @endif

    @if ($kondisi === 'segera')
        <div class="mitra-alert mitra-alert-warning" role="status" data-anim="naik" data-kelompok="kepala">
            <span>
                Masa berlaku kerja sama instansi Anda berakhir pada <strong>{{ $status['selesai']->translatedFormat('d F Y') }}</strong>
                ({{ $status['keterangan'] }}). Ajukan perpanjangan sebelum tanggal tersebut.
                <a href="#form-perpanjangan" data-buka-perpanjangan>Ajukan perpanjangan</a>
            </span>
        </div>
    @endif

    <section class="mitra-card status-panel" data-kondisi="{{ $kondisi }}" aria-labelledby="judul-status"
             data-anim="naik" data-kelompok="status">
        <div class="status-panel-top">
            <div>
                <p class="status-eyebrow" id="judul-status">Status Kemitraan Komdigi</p>
                <h2 class="status-instansi">{{ $mitra['instansi'] }} <x-badge-berkas :kode="$jenisBerkas ?? null" /></h2>
                <p class="status-bidang">
                    <span class="status-bidang-kode">Bidang: {{ $bidang['kode'] !== '' ? $bidang['kode'] : '-' }}</span>
                    <span class="status-bidang-label">{{ $bidang['label'] !== '' ? $bidang['label'] : '-' }}</span>
                    @if (!empty($bidang['jenis_dokumen']))
                    <span class="status-bidang-jenis">Jenis dokumen: {{ $bidang['jenis_dokumen'] }}</span>
                    @endif
                </p>
            </div>
            <span class="status-badge">{{ $status['label'] }}</span>
        </div>

        <div class="status-meta">
            <span>Tanggal awal bermitra: <b>{{ $status['mulai']?->translatedFormat('d F Y') ?? '—' }}</b></span>
            <span>Tanggal berakhir bermitra: <b>{{ $status['selesai']?->translatedFormat('d F Y') ?? '—' }}</b></span>
            <span class="status-remain">{{ $status['keterangan'] }}</span>
        </div>

        <p class="status-foot-note">
            Status ditetapkan dari sisa hari sampai tanggal berakhir. Sisa {{ $ambang }} hari atau kurang
            ditandai “Akan Berakhir”; tanggal yang sudah lewat ditandai “Masa Aktif Berakhir”.
        </p>

        <div class="status-foot">
            <p class="status-foot-note">
                Periode kerja sama dihitung per tanggal sesuai zona waktu aplikasi. Data tanggal berasal dari pengajuan yang disetujui.
            </p>

            @if ($menunggu)
                <button type="button" class="mitra-btn mitra-btn-secondary" disabled
                        aria-describedby="ket-perpanjangan">
                    Menunggu Keputusan Admin
                </button>
            @elseif ($perluPerpanjang || $ditolak)
                <button type="button" class="mitra-btn mitra-btn-primary" data-buka-perpanjangan>
                    Perpanjang Masa Aktif
                </button>
            @else
                <button type="button" class="mitra-btn mitra-btn-secondary" data-buka-perpanjangan>
                    Perpanjang Masa Aktif
                </button>
            @endif
        </div>

        @if ($menunggu)
            <p class="status-foot-note" id="ket-perpanjangan">
                Permohonan perpanjangan {{ $perpanjangan['durasi'] }} tahun diajukan pada {{ \App\Support\StatusKerjasama::parseTanggal($perpanjangan['diajukan_pada'])?->translatedFormat('d F Y') ?? $perpanjangan['diajukan_pada'] }} dan sedang menunggu peninjauan admin.
            </p>
        @endif
    </section>

    <section class="mitra-card" aria-labelledby="judul-ringkas" data-anim="naik" data-kelompok="ringkas">
        <h2 class="mitra-card-title" id="judul-ringkas">Ringkasan Kemitraan</h2>
        <dl class="summary-grid">
            <div class="summary-item">
                <dt>Nama instansi</dt>
                <dd>{{ $mitra['instansi'] }}</dd>
            </div>
            <div class="summary-item">
                <dt>Unit organisasi</dt>
                <dd>{{ $mitra['organisasi'] }}</dd>
            </div>
            <div class="summary-item">
                <dt>Bidang kerja sama</dt>
                <dd>{{ $bidang['label'] !== '' ? $bidang['label'] : '-' }}</dd>
            </div>
            <div class="summary-item">
                <dt>Penanggung jawab (PIC)</dt>
                <dd>{{ $mitra['pic'] }}</dd>
            </div>
            <div class="summary-item">
                <dt>Email resmi</dt>
                <dd>{{ $mitra['email'] }}</dd>
            </div>
            <div class="summary-item">
                <dt>Telepon / WhatsApp</dt>
                <dd>{{ $mitra['telp'] }}</dd>
            </div>
            <div class="summary-item">
                <dt>Alamat instansi</dt>
                <dd>{{ $mitra['alamat'] }}</dd>
            </div>
        </dl>
    </section>

    {{-- Modal perpanjangan. Form memakai POST + CSRF ke route mitra.status.perpanjang. --}}
    <div class="mitra-modal" id="form-perpanjangan" role="dialog" aria-modal="true"
         aria-labelledby="judul-perpanjangan" hidden>
        <div class="mitra-modal-box">
            <div class="mitra-modal-head">
                <h2 class="mitra-modal-title" id="judul-perpanjangan">Ajukan Perpanjangan Masa Aktif</h2>
                <button type="button" class="mitra-modal-close" data-tutup-perpanjangan
                        aria-label="Tutup dialog perpanjangan">&times;</button>
            </div>

            <form method="POST" action="{{ route('mitra.status.perpanjang') }}" data-form-perpanjangan>
                @csrf

                <fieldset class="radiogroup">
                    <legend>Durasi perpanjangan</legend>
                    <label class="radio-row" for="durasi-1">
                        <input type="radio" id="durasi-1" name="durasi" value="1" checked required>
                        <span>1 tahun</span>
                    </label>
                    <label class="radio-row" for="durasi-2">
                        <input type="radio" id="durasi-2" name="durasi" value="2">
                        <span>2 tahun</span>
                    </label>
                    <label class="radio-row" for="durasi-3">
                        <input type="radio" id="durasi-3" name="durasi" value="3">
                        <span>3 tahun</span>
                    </label>
                </fieldset>

                <div class="field">
                    <label for="catatan">Catatan (opsional)</label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="1000"
                              aria-describedby="bantuan-catatan">{{ old('catatan') }}</textarea>
                    <span class="field-help" id="bantuan-catatan">Dasar atau pertimbangan perpanjangan, maksimal 1000 karakter.</span>
                    @error('catatan')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="mitra-btn mitra-btn-primary" data-submit>Kirim Permohonan</button>
                    <button type="button" class="mitra-btn mitra-btn-secondary" data-tutup-perpanjangan>Batalkan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('assets/user/js/mitra-status.js') }}" defer></script>
@endpush
