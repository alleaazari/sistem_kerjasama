@extends('layouts.admin')
@section('title', 'Inbox Pengajuan')

@section('content')

@php
    // Server yang memutuskan (route dijaga middleware); ini hanya menyesuaikan
    // tampilan agar peran tanpa hak tidak melihat tombol yang pasti ditolak.
    $peranAktif = \App\Support\AdminAkses::peranSesi();
    $bolehSetujui = \App\Support\AdminAkses::boleh((string) $peranAktif, 'inbox.approve');
    $bolehTolak = \App\Support\AdminAkses::boleh((string) $peranAktif, 'inbox.reject');
    $awalan = \App\Support\AdminAkses::awalanRouteSesi();

    // Label & urutan tab dari satu sumber: config('kerjasama.status_pengajuan').
    $labelTab = [\App\Support\StatusPengajuan::SEMUA => 'Semua']
        + array_map(static fn (array $item): string => $item['label'], \App\Support\StatusPengajuan::daftar());

    // Buang parameter kosong tanpa membuang nilai "0" yang sah.
    $tautan = static fn (array $parameter): array => array_filter(
        $parameter,
        static fn ($nilai): bool => $nilai !== null && $nilai !== ''
    );
@endphp

{{-- Notifikasi hasil tindakan --}}
@if(session('reject_done'))
<div class="alert-box alert-box-danger">
    <div class="alert-box-head">
        <h2 class="alert-box-title">Pengajuan dari {{ session('instansi') }} Ditolak</h2>
        <p class="alert-box-text">Alasan: <em>{{ session('alasan') }}</em></p>
        <p class="alert-box-meta">
            Email pemberitahuan diproses ke <b>{{ session('email_sent') }}</b> &middot;
            WhatsApp diproses ke <b>{{ session('wa_sent') }}</b>
        </p>
    </div>
    <div class="alert-box-actions">
        @if(session('wa_url'))
        <a href="{{ session('wa_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn2">Buka Chat WhatsApp</a>
        @endif
        @if(session('surat_preview'))
        <button type="button" class="btn btn2" onclick="bukaModalSurat()">Lihat Salinan Surat</button>
        @endif
    </div>
</div>
@elseif(session('ok'))
<div class="note-box note-box-success" role="status">{{ session('ok') }}</div>
@endif

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Daftar Pengajuan Kerja Sama</h2>
        <p class="panel-sub">Tinjau data instansi, lalu setujui atau tolak pengajuan.</p>
    </div>

    {{-- Pencarian: tetap di server agar hasil & hitungan tab selalu akurat. --}}
    <div class="panel-body">
        <form method="GET" action="{{ route($awalan.'.inbox') }}" class="panel-toolbar" role="search" id="form-cari-inbox">
            {{-- Nilai diperbarui skrip saat tab diganti, agar pencarian membawa
                 filter yang sedang terlihat (bukan status dari muat halaman). --}}
            <input type="hidden" name="status" value="{{ $statusAktif !== \App\Support\StatusPengajuan::SEMUA ? $statusAktif : '' }}">
            <div class="row">
                <label for="q">Cari instansi, organisasi, PIC, atau email</label>
                <input type="text" id="q" name="q" value="{{ $kata }}" maxlength="100"
                       placeholder="Contoh: Universitas Indonesia" autocomplete="off">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-s">Cari</button>
                @if ($kata !== '')
                    <a href="{{ route($awalan.'.inbox', $statusAktif !== \App\Support\StatusPengajuan::SEMUA ? ['status' => $statusAktif] : []) }}" class="btn btn2 btn-s" data-hapus-cari>Hapus pencarian</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tab filter status. Tanpa JavaScript: tautan ?status= disaring server. --}}
    <div class="panel-body status-tabs-body">
        <div class="status-tabs" role="tablist" aria-label="Filter status pengajuan" data-status-tabs>
            @foreach ($labelTab as $kunci => $label)
                @php
                    $aktif = $statusAktif === $kunci;
                @endphp
                <a href="{{ route($awalan.'.inbox', $tautan(['q' => $kata, 'status' => $kunci === \App\Support\StatusPengajuan::SEMUA ? '' : $kunci])) }}"
                   id="tab-{{ $kunci }}"
                   class="status-tab {{ $aktif ? 'on' : '' }}"
                   role="tab"
                   aria-selected="{{ $aktif ? 'true' : 'false' }}"
                   aria-controls="panel-inbox"
                   tabindex="{{ $aktif ? '0' : '-1' }}"
                   data-status="{{ $kunci }}">
                    {{ $label }}
                    <span class="status-tab-count">{{ $hitung[$kunci] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="table-scroll" id="panel-inbox" role="tabpanel" tabindex="0"
         aria-labelledby="tab-{{ $statusAktif }}">
        <table class="data-table" id="table-inbox"
               data-per-halaman="{{ \App\Support\PengajuanMasuk::PER_HALAMAN }}"
               data-halaman="{{ $halaman }}"
               data-status-aktif="{{ $statusAktif }}">
            <caption class="sr-only">Daftar pengajuan kerja sama yang masuk</caption>
            <thead>
                <tr>
                    <th scope="col">Instansi</th>
                    <th scope="col">Organisasi</th>
                    <th scope="col">PIC</th>
                    <th scope="col">Kontak</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                {{-- Baris kosong dipakai server (tanpa JS) dan diatur ulang oleh skrip. --}}
                <tr data-kosong @if ($total > 0) hidden @endif>
                    <td colspan="6" class="cell-empty">
                        @if ($kata !== '')
                            Tidak ada pengajuan yang cocok dengan pencarian &ldquo;{{ $kata }}&rdquo; pada filter ini.
                        @else
                            Belum ada pengajuan yang masuk pada filter ini.
                        @endif
                    </td>
                </tr>
                @foreach ($pengajuan as $row)
                @php
                    $kunciStatus = \App\Support\StatusPengajuan::kunci($row['status'] ?? null);
                    $idBaris = (string) ($row['id'] ?? '');
                    $tampil = in_array($idBaris, $idTampil, true);
                @endphp
                <tr id="row-inbox-{{ $row['id'] }}"
                    data-status="{{ $kunciStatus }}"
                    @if (! $tampil) hidden @endif>
                    <td><b class="cell-strong">{{ $row['instansi'] }}</b> <x-badge-berkas :kode="$row['jenis_berkas'] ?? null" /></td>
                    <td class="cell-muted">{{ $row['organisasi'] }}</td>
                    <td class="cell-muted">{{ $row['pic'] }}</td>
                    <td class="cell-muted">
                        <div>{{ $row['email'] }}</div>
                        <div class="cell-faint">{{ $row['telp'] }}</div>
                    </td>
                    <td>
                        <span class="{{ \App\Support\StatusPengajuan::kelas($row['status'] ?? null) }}">{{ \App\Support\StatusPengajuan::label($row['status'] ?? null) }}</span>
                    </td>
                    <td>
                        <button type="button" class="btn btn-s"
                                data-row-id="{{ $row['id'] ?? '' }}"
                                data-row-instansi="{{ $row['instansi'] ?? '' }}"
                                data-row-organisasi="{{ $row['organisasi'] ?? '' }}"
                                data-row-pic="{{ $row['pic'] ?? '' }}"
                                data-row-email="{{ $row['email'] ?? '' }}"
                                data-row-telp="{{ $row['telp'] ?? '' }}"
                                data-row-metode-pelatihan="{{ $row['metode_pelatihan'] ?? '-' }}"
                                data-row-pembiayaan="{{ $row['pembiayaan'] ?? '' }}"
                                data-row-bidang="{{ $row['bidang'] ?? '' }}"
                                data-row-jenis-instansi="{{ $row['jenis_instansi'] ?? '' }}"
                                data-row-kota="{{ $row['kota'] ?? '' }}"
                                data-row-provinsi="{{ $row['provinsi'] ?? '' }}"
                                data-row-alamat="{{ $row['alamat'] ?? '' }}"
                                data-row-status="{{ $row['status'] ?? '' }}"
                                data-row-tanggal="{{ $row['tanggal'] ?? '' }}"
                                data-row-feedback="{{ $row['feedback'] ?? '' }}"
                                onclick="bukaModalFromData(this)">Review</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="panel-body" data-nav-halaman @if ($halamanAkhir <= 1) hidden @endif>
        <nav class="pagination-nav" aria-label="Navigasi halaman inbox">
            <p class="cell-muted" role="status" data-info-halaman>
                Menampilkan halaman {{ $halaman }} dari {{ $halamanAkhir }} &middot; {{ $total }} pengajuan
            </p>
            <div class="table-actions">
                <a class="btn btn2 btn-s" rel="prev" data-arah="prev"
                   href="{{ route($awalan.'.inbox', $tautan(['q' => $kata, 'status' => $statusAktif === \App\Support\StatusPengajuan::SEMUA ? '' : $statusAktif, 'page' => $halaman - 1])) }}"
                   @if ($halaman <= 1) hidden @endif>Sebelumnya</a>
                <a class="btn btn2 btn-s" rel="next" data-arah="next"
                   href="{{ route($awalan.'.inbox', $tautan(['q' => $kata, 'status' => $statusAktif === \App\Support\StatusPengajuan::SEMUA ? '' : $statusAktif, 'page' => $halaman + 1])) }}"
                   @if ($halaman >= $halamanAkhir) hidden @endif>Berikutnya</a>
            </div>
        </nav>
    </div>
</div>

{{-- MODAL DETAIL & AKSI --}}
<div id="ov" class="lightbox" onclick="if(event.target===this) modalClose()">
<div class="lightbox-content modal-review">

    <div class="modal-head">
        <h2 class="modal-head-title">Detail Pengajuan Kemitraan</h2>
        <button type="button" onclick="modalClose()" class="modal-close" aria-label="Tutup dialog">&times;</button>
    </div>

    <div class="modal-body">
        <dl class="detail-grid">
            <div><dt>Instansi</dt><dd id="d-instansi"></dd></div>
            <div><dt>Organisasi</dt><dd id="d-organisasi"></dd></div>
            <div><dt>PIC</dt><dd id="d-pic"></dd></div>
            <div><dt>Email PIC</dt><dd id="d-email"></dd></div>
            <div><dt>No. WhatsApp</dt><dd id="d-telp"></dd></div>
        </dl>

        {{-- Pilih Aksi --}}
        <div id="m-pilih">
            @if ($bolehSetujui || $bolehTolak)
            <div class="note-box">
                <p><b>Alur tindakan:</b></p>
                <ul>
                    @if ($bolehTolak)
                    <li><b>Tolak:</b> sistem menyiapkan surat pemberitahuan resmi ke email PIC dan pesan ke WhatsApp PIC.</li>
                    @endif
                    @if ($bolehSetujui)
                    <li><b>Setujui:</b> status berubah menjadi Disetujui. Kredensial akun mitra dikirim terpisah oleh Admin.</li>
                    @endif
                </ul>
            </div>
            <div class="modal-actions">
                @if ($bolehTolak)
                    <button type="button" class="btn btn2" onclick="modalShow('reject')">Tolak Pengajuan</button>
                @endif
                @if ($bolehSetujui)
                    <button type="button" class="btn" onclick="modalShow('approve')">Setujui Pengajuan</button>
                @endif
            </div>
            @else
            <div class="note-box">
                <p>
                    Keputusan atas pengajuan (setujui/tolak) hanya dapat dilakukan oleh
                    <b>Super Administrator</b>. Anda dapat memeriksa kelengkapan data di sini.
                </p>
            </div>
            @endif

            <div class="modal-actions">
                <button type="button" class="btn btn2" onclick="modalClose()">Tutup</button>
            </div>
        </div>

        {{-- Form REJECT --}}
        @if ($bolehTolak)
        <div id="m-reject" hidden>
            <form id="f-reject" method="POST" action="">
                @csrf
                <div class="row">
                    <label for="reject-feedback">Alasan penolakan <span aria-hidden="true">*</span></label>
                    <p class="field-help field-help-top">Alasan ini dimuat pada surat pemberitahuan resmi.</p>
                    <div class="chip-row">
                        <button type="button" class="btn btn2 btn-s" onclick="isiAlasan('Kuota kemitraan untuk pilar program ini pada tahun anggaran berjalan telah terpenuhi.')">Kuota penuh</button>
                        <button type="button" class="btn btn2 btn-s" onclick="isiAlasan('Dokumen proposal usulan belum memenuhi standar kelengkapan administrasi dan legalitas yang dipersyaratkan.')">Berkas belum lengkap</button>
                        <button type="button" class="btn btn2 btn-s" onclick="isiAlasan('Fokus program yang diajukan belum selaras dengan skala prioritas transformasi digital nasional tahun ini.')">Belum sesuai prioritas</button>
                    </div>
                    <textarea id="reject-feedback" name="feedback" rows="3" required minlength="5" maxlength="1000" placeholder="Tuliskan alasan penolakan di sini"></textarea>
                </div>

                <div class="note-box note-box-danger">
                    <p><b>Pemberitahuan akan diproses ke:</b></p>
                    <ul>
                        <li>Email: <span id="r-email"></span></li>
                        <li>WhatsApp: <span id="r-telp"></span></li>
                    </ul>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn2" onclick="modalShow('pilih')">Kembali</button>
                    <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
                </div>
            </form>
        </div>
        @endif

        {{-- Form APPROVE --}}
        @if ($bolehSetujui)
        <div id="m-approve" hidden>
            <form id="f-approve" method="POST" action="">
                @csrf
                <div class="note-box note-box-success">
                    <p>Setujui pengajuan dari <b><span id="confirm-instansi"></span></b>?</p>
                    <ul>
                        <li>Status pengajuan berubah menjadi <b>Disetujui</b>.</li>
                        <li>Kredensial akun dikirim terpisah ke <b><span id="confirm-email"></span></b>.</li>
                    </ul>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn2" onclick="modalShow('pilih')">Kembali</button>
                    <button type="submit" class="btn btn-success">Konfirmasi Persetujuan</button>
                </div>
            </form>
        </div>
        @endif
    </div>

</div>
</div>

{{-- MODAL PREVIEW SALINAN SURAT --}}
@if(session('surat_preview'))
<div id="modal-surat" class="lightbox" onclick="if(event.target===this) tutupModalSurat()">
    <div class="lightbox-content modal-review">
        <div class="modal-head">
            <h2 class="modal-head-title">Salinan Surat Pemberitahuan</h2>
            <button type="button" onclick="tutupModalSurat()" class="modal-close" aria-label="Tutup dialog">&times;</button>
        </div>
        <div class="modal-body">
            <pre class="mail-preview">{{ session('surat_preview') }}</pre>
            <div class="modal-actions">
                <button type="button" class="btn" onclick="tutupModalSurat()">Tutup Pratinjau</button>
            </div>
        </div>
    </div>
</div>
@endif

<script>
var currentItem = null;

function bukaModalSurat() {
    var el = document.getElementById('modal-surat');
    if (el) el.classList.add('active');
}

function tutupModalSurat() {
    var el = document.getElementById('modal-surat');
    if (el) el.classList.remove('active');
}

function bukaModalFromData(btn) {
    currentItem = {
        id: btn.dataset.rowId,
        instansi: btn.dataset.rowInstansi,
        organisasi: btn.dataset.rowOrganisasi,
        pic: btn.dataset.rowPic,
        email: btn.dataset.rowEmail,
        telp: btn.dataset.rowTelp,
        metode_pelatihan: btn.dataset.rowMetodePelatihan,
        pembiayaan: btn.dataset.rowPembiayaan,
        bidang: btn.dataset.rowBidang,
        jenis_instansi: btn.dataset.rowJenisInstansi,
        kota: btn.dataset.rowKota,
        provinsi: btn.dataset.rowProvinsi,
        alamat: btn.dataset.rowAlamat,
        status: btn.dataset.rowStatus,
        tanggal: btn.dataset.rowTanggal,
        feedback: btn.dataset.rowFeedback,
    };

    ['instansi','organisasi','pic','email','telp'].forEach(function(k) {
        var el = document.getElementById('d-' + k);
        if (el) el.textContent = currentItem[k] || '-';
    });

    // Elemen di bawah hanya ada bila peran berhak; guard agar peran lain aman.
    var isi = function (id, teks) {
        var el = document.getElementById(id);
        if (el) el.textContent = teks;
    };
    isi('confirm-instansi', currentItem.instansi || '-');
    isi('confirm-email', currentItem.email || '-');
    isi('r-email', currentItem.email || '-');
    isi('r-telp', currentItem.telp || '-');

    var approveForm = document.getElementById('f-approve');
    var rejectForm = document.getElementById('f-reject');

    @if ($bolehSetujui)
    if (approveForm) {
        approveForm.action = "{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.inbox.approve', ['id' => '__ID__']) }}".replace('__ID__', currentItem.id);
    }
    @endif

    @if ($bolehTolak)
    if (rejectForm) {
        rejectForm.action = "{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.inbox.reject', ['id' => '__ID__']) }}".replace('__ID__', currentItem.id);
    }
    @endif

    modalShow('pilih');
    document.getElementById('ov').classList.add('active');
}

function isiAlasan(teks) {
    var el = document.getElementById('reject-feedback');
    if (el) el.value = teks;
}

function modalShow(m) {
    ['pilih', 'reject', 'approve'].forEach(function (kunci) {
        var el = document.getElementById('m-' + kunci);
        if (el) el.hidden = (m !== kunci);
    });
}

function modalClose() {
    document.getElementById('ov').classList.remove('active');
}

// ---- Filter status Inbox: sisi klien, tanpa reload -------------------------
// Tanpa JavaScript, tab tetap bekerja sebagai tautan ?status= yang disaring
// server dan paginasi server. Dengan JavaScript, semua baris hasil pencarian
// (sudah ada di DOM) disaring & dipaginasi ulang di sini.
(function () {
    var tabel = document.getElementById('table-inbox');
    var tabList = document.querySelector('[data-status-tabs]');
    var panel = document.getElementById('panel-inbox');
    if (!tabel || !tabList) return;

    var tabs = Array.prototype.slice.call(tabList.querySelectorAll('[role="tab"]'));
    var rows = Array.prototype.slice.call(tabel.querySelectorAll('tbody tr[data-status]'));
    var kosong = tabel.querySelector('[data-kosong]');
    var nav = document.querySelector('[data-nav-halaman]');
    var info = nav ? nav.querySelector('[data-info-halaman]') : null;
    var prev = nav ? nav.querySelector('[data-arah="prev"]') : null;
    var next = nav ? nav.querySelector('[data-arah="next"]') : null;
    var perHalaman = parseInt(tabel.getAttribute('data-per-halaman'), 10) || 10;
    var status = tabel.getAttribute('data-status-aktif') || 'semua';
    var halaman = parseInt(tabel.getAttribute('data-halaman'), 10) || 1;

    function cocok() {
        return rows.filter(function (r) {
            return status === 'semua' || r.getAttribute('data-status') === status;
        });
    }

    function alamat(h) {
        var params = new URLSearchParams(window.location.search);
        if (status === 'semua') {
            params.delete('status');
        } else {
            params.set('status', status);
        }
        if (h > 1) {
            params.set('page', String(h));
        } else {
            params.delete('page');
        }
        var q = params.toString();
        return window.location.pathname + (q ? '?' + q : '');
    }

    function gambar() {
        var daftar = cocok();
        var akhir = Math.max(1, Math.ceil(daftar.length / perHalaman));
        halaman = Math.min(Math.max(1, halaman), akhir);
        var mulai = (halaman - 1) * perHalaman;

        rows.forEach(function (r) { r.hidden = true; });
        daftar.slice(mulai, mulai + perHalaman).forEach(function (r) { r.hidden = false; });

        if (kosong) kosong.hidden = daftar.length !== 0;

        // Samakan parameter URL dengan tampilan (tanpa reload) supaya muat ulang
        // dan tombol kembali mempertahankan tab & halaman yang sedang dilihat.
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', alamat(halaman));
        }

        // Tautan "Hapus pencarian" tetap membawa tab yang sedang aktif.
        var hapusCari = document.querySelector('[data-hapus-cari]');
        if (hapusCari) {
            var parameterReset = new URLSearchParams();
            if (status !== 'semua') parameterReset.set('status', status);
            var kueriReset = parameterReset.toString();
            hapusCari.setAttribute('href', window.location.pathname + (kueriReset ? '?' + kueriReset : ''));
        }

        if (nav) {
            nav.hidden = akhir <= 1;
            if (info) {
                info.textContent = 'Menampilkan halaman ' + halaman + ' dari ' + akhir
                    + ' \u00b7 ' + daftar.length + ' pengajuan';
            }
            if (prev) {
                prev.hidden = halaman <= 1;
                prev.setAttribute('href', alamat(halaman - 1));
            }
            if (next) {
                next.hidden = halaman >= akhir;
                next.setAttribute('href', alamat(halaman + 1));
            }
        }
    }

    function pilih(kunci) {
        status = kunci;
        halaman = 1;
        tabs.forEach(function (t) {
            var aktif = t.getAttribute('data-status') === kunci;
            t.classList.toggle('on', aktif);
            t.setAttribute('aria-selected', aktif ? 'true' : 'false');
            t.tabIndex = aktif ? 0 : -1;
        });
        if (panel) panel.setAttribute('aria-labelledby', 'tab-' + kunci);

        // Form pencarian harus mengirim tab yang terlihat, bukan status lama.
        var inputStatus = document.querySelector('#form-cari-inbox input[name="status"]');
        if (inputStatus) inputStatus.value = kunci === 'semua' ? '' : kunci;

        gambar();
    }

    tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            pilih(tab.getAttribute('data-status'));
        });

        tab.addEventListener('keydown', function (e) {
            var tujuan = null;
            if (e.key === 'ArrowRight') tujuan = (i + 1) % tabs.length;
            else if (e.key === 'ArrowLeft') tujuan = (i - 1 + tabs.length) % tabs.length;
            else if (e.key === 'Home') tujuan = 0;
            else if (e.key === 'End') tujuan = tabs.length - 1;
            if (tujuan === null) return;
            e.preventDefault();
            tabs[tujuan].focus();
            pilih(tabs[tujuan].getAttribute('data-status'));
        });
    });

    if (prev) prev.addEventListener('click', function (e) { e.preventDefault(); halaman -= 1; gambar(); });
    if (next) next.addEventListener('click', function (e) { e.preventDefault(); halaman += 1; gambar(); });

    gambar();
})();
</script>

@endsection
