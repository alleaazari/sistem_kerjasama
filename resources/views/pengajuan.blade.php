@extends('layouts.user-public')
@section('title', 'Pengajuan Kerja Sama')

@section('content')
@php
    // Setelah pengajuan terkirim, seluruh langkah dianggap lengkap: penanda
    // langkah dirender sebagai centang (class .done) sejak server, bukan nomor.
    $pengajuanSelesai = session('ok') !== null;
    $kelasSelesai = $pengajuanSelesai ? ' done' : '';
    $labelSelesai = $pengajuanSelesai ? ' (lengkap)' : '';
@endphp
<div class="pjn-hero reveal">
    <div class="pjn-hero-badge">Portal Resmi Komdigi</div>
    <h2 class="pjn-hero-title">Formulir Pengajuan Kerja Sama</h2>
    <p class="pjn-hero-sub">Isi data instansi Anda dengan lengkap. Jika disetujui, username dan password login akan dikirimkan ke email PIC yang terdaftar.</p>
    <div class="pjn-steps" id="pjn-steps">
        <button type="button" class="pjn-step active{{ $kelasSelesai }}" id="step-ind-1" data-target="pjn-step-1" aria-label="Langkah 1: Data Instansi{{ $labelSelesai }}" aria-current="step">
            <span class="pjn-step-num">1</span>
            <span class="pjn-step-label">Data Instansi</span>
        </button>
        <div class="pjn-step-line{{ $kelasSelesai }}" id="step-line-1"></div>
        <button type="button" class="pjn-step{{ $kelasSelesai }}" id="step-ind-2" data-target="pjn-step-2" aria-label="Langkah 2: Kontak PIC{{ $labelSelesai }}">
            <span class="pjn-step-num">2</span>
            <span class="pjn-step-label">Kontak PIC</span>
        </button>
        <div class="pjn-step-line{{ $kelasSelesai }}" id="step-line-2"></div>
        <button type="button" class="pjn-step{{ $kelasSelesai }}" id="step-ind-3" data-target="pjn-step-3" aria-label="Langkah 3: Tujuan dan Pembiayaan{{ $labelSelesai }}">
            <span class="pjn-step-num">3</span>
            <span class="pjn-step-label">Tujuan &amp; Pembiayaan</span>
        </button>
    </div>
</div>

@if (session('ok'))
<div class="pjn-success-banner reveal">
    <div class="pjn-success-icon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="12" fill="#16a34a"/><path d="M7 12.5l3.5 3.5 6-7" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <div>
        <div style="font-weight:700;color:#15803d;margin-bottom:2px;">Pengajuan Berhasil Dikirim!</div>
        <div style="font-size:13px;color:#166534;">{{ session('ok') }}</div>
    </div>
</div>
@endif

@if ($errors->any())
<div class="pjn-error-banner reveal">
    <div style="font-weight:700;color:#dc2626;margin-bottom:6px;">Data belum lengkap, mohon periksa kembali:</div>
    <ul style="margin:0;padding-left:18px;">
        @foreach ($errors->all() as $e)
        <li style="font-size:13px;color:#7f1d1d;">{{ $e }}</li>
        @endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('pengajuan.store') }}" enctype="multipart/form-data" id="pjn-form" class="reveal" novalidate>
    @csrf

    {{-- STEP 1: DATA INSTANSI --}}
    <div class="pjn-card" id="pjn-step-1">
        <div class="pjn-card-head">
            <div class="pjn-card-head-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M3 21h18M3 7v14M21 7v14M6 11h2m-2 4h2m8-4h2m-2 4h2M9 21V11a3 3 0 016 0v10" stroke="#0b3a6b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div>
                <div class="pjn-card-title">Data Instansi / Perguruan Tinggi</div>
                <div class="pjn-card-sub">Informasi lembaga yang mengajukan kerja sama</div>
            </div>
            <span class="pjn-card-badge">Langkah 1 dari 3</span>
        </div>
        <div class="pjn-card-body">

            {{-- PDDIKTI SEARCH --}}
            <div class="pjn-field">
    <label class="pjn-label" for="pddikti-input">
        Nama Perguruan Tinggi / Instansi
        <span class="pjn-required">*</span>
    </label>
    <div class="pjn-search-wrap" id="pddikti-wrap" style="position: relative;">
        <div class="pjn-search-icon" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); display: flex; align-items: center; pointer-events: none; z-index: 2;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="#64748b" stroke-width="2"/><path d="m21 21-4.35-4.35" stroke="#64748b" stroke-width="2" stroke-linecap="round"/></svg>
        </div>
        <input
            type="text"
            id="pddikti-input"
            name="instansi"
            value="{{ old('instansi') }}"
            placeholder="Ketik nama perguruan tinggi atau instansi..."
            autocomplete="off"
            required
            class="pjn-input pjn-input-search"
            style="padding-left: 42px !important; padding-right: 40px !important;"
            oninput="pddiktiSearch(this.value)"
            onfocus="if(this.value.length>=2) pddiktiSearch(this.value)"
        >
        <div class="pjn-search-spinner" id="pddikti-spinner" style="display:none; position: absolute; right: 14px; top: 50%; transform: translateY(-50%); z-index: 2;">
            <div class="spinner-ring"></div>
        </div>
    </div>
    <div class="pjn-dropdown" id="pddikti-dropdown" style="display:none;"></div>
    <div id="pddikti-selected-info" class="pjn-selected-info" style="display:none;"></div>
    <input type="hidden" id="pddikti-id" name="pddikti_id" value="">
    <p class="pjn-hint">Pencarian terhubung langsung ke API PDDIKTI Kemdikbud secara real-time. Jika instansi tidak ada di PDDIKTI (seperti dinas daerah), Anda bisa mengetikkan nama lengkap secara manual.</p>
</div>

            <div class="pjn-grid-2">
                <div class="pjn-field">
                    <label class="pjn-label" for="jenis_instansi">Jenis Instansi <span class="pjn-required">*</span></label>
                    <select id="jenis_instansi" name="jenis_instansi" class="pjn-input" required>
                        <option value="">-- Pilih Jenis --</option>
                        <option value="perguruan_tinggi" {{ old('jenis_instansi')=='perguruan_tinggi'?'selected':'' }}>Perguruan Tinggi</option>
                        <option value="pemerintah_daerah" {{ old('jenis_instansi')=='pemerintah_daerah'?'selected':'' }}>Pemerintah Daerah</option>
                        <option value="kementerian" {{ old('jenis_instansi')=='kementerian'?'selected':'' }}>Kementerian / Lembaga</option>
                        <option value="bumn" {{ old('jenis_instansi')=='bumn'?'selected':'' }}>BUMN / BUMD</option>
                        <option value="swasta" {{ old('jenis_instansi')=='swasta'?'selected':'' }}>Perusahaan Swasta</option>
                        <option value="lsm" {{ old('jenis_instansi')=='lsm'?'selected':'' }}>LSM / NGO</option>
                        <option value="lainnya" {{ old('jenis_instansi')=='lainnya'?'selected':'' }}>Lainnya</option>
                    </select>
                </div>
                <div class="pjn-field">
                    <label class="pjn-label" for="organisasi">Unit Kerja / Divisi / Fakultas <span class="pjn-required">*</span></label>
                    {{-- Dropdown bertingkat: terisi setelah instansi dipilih. --}}
                    <div class="pjn-unit-wrap">
                        <select id="organisasi" name="organisasi" class="pjn-input" required
                                data-terpilih="{{ (string) old('organisasi', '') }}" disabled
                                aria-describedby="organisasi-hint">
                            <option value="">-- Pilih Instansi Terlebih Dahulu --</option>
                        </select>
                        <span class="pjn-search-spinner pjn-unit-spinner" id="organisasi-spinner" style="display:none;" aria-hidden="true">
                            <span class="spinner-ring"></span>
                        </span>
                    </div>
                    <input type="text" id="organisasi-custom" name="organisasi_custom"
                           value="{{ old('organisasi_custom') }}" placeholder="Ketik nama fakultas / biro / divisi"
                           class="pjn-input pjn-unit-custom" maxlength="255" hidden autocomplete="off">
                    <p class="pjn-hint" id="organisasi-hint">Pilih instansi dulu; daftar unit kerja akan dimuat otomatis.</p>
                    <button type="button" class="pjn-link-btn" id="organisasi-kembali" hidden>Pilih dari daftar</button>
                </div>
            </div>

            @php
                // Sumber tunggal: resources/data/wilayah.json (App\Support\Wilayah).
                $wilayah = \App\Support\Wilayah::peta();
                $provinsiTerpilih = (string) old('provinsi', '');
                if (! isset($wilayah[$provinsiTerpilih])) {
                    $provinsiTerpilih = '';
                }
            @endphp
            <div class="pjn-grid-2">
                <div class="pjn-field">
                    <label class="pjn-label" for="provinsi">Provinsi <span class="pjn-required">*</span></label>
                    <select id="provinsi" name="provinsi" class="pjn-input" required
                            aria-describedby="provinsi-hint" autocomplete="address-level1">
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach ($wilayah as $namaProvinsi => $daftarKota)
                        <option value="{{ $namaProvinsi }}" {{ $provinsiTerpilih === $namaProvinsi ? 'selected' : '' }}>{{ $namaProvinsi }}</option>
                        @endforeach
                    </select>
                    <p class="pjn-hint" id="provinsi-hint">Ketik untuk mencari nama provinsi.</p>
                </div>
                <div class="pjn-field">
                    <label class="pjn-label" for="kota">Kota / Kabupaten <span class="pjn-required">*</span></label>
                    <select id="kota" name="kota" class="pjn-input" required
                            data-terpilih="{{ (string) old('kota', '') }}"
                            @if ($provinsiTerpilih === '') disabled @endif
                            aria-describedby="kota-hint" autocomplete="address-level2">
                        <option value="">-- Pilih Kota / Kabupaten --</option>
                        @foreach (($wilayah[$provinsiTerpilih] ?? []) as $namaKota)
                        <option value="{{ $namaKota }}" {{ old('kota') === $namaKota ? 'selected' : '' }}>{{ $namaKota }}</option>
                        @endforeach
                    </select>
                    <p class="pjn-hint" id="kota-hint">Pilih provinsi dulu, lalu pilih kota/kabupaten.</p>
                </div>
            </div>
            <p class="sr-only" id="wilayah-status" role="status" aria-live="polite"></p>

            <div class="pjn-field">
                <label class="pjn-label" for="alamat">Alamat Lengkap Instansi <span class="pjn-required">*</span></label>
                <textarea id="alamat" name="alamat" rows="2" placeholder="Jl. ..." class="pjn-input" required>{{ old('alamat') }}</textarea>
            </div>

        </div>
    </div>

    {{-- STEP 2: KONTAK PIC --}}
    <div class="pjn-card reveal" id="pjn-step-2">
        <div class="pjn-card-head">
            <div class="pjn-card-head-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" stroke="#0b3a6b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div>
                <div class="pjn-card-title">Data Penanggung Jawab (PIC)</div>
                <div class="pjn-card-sub">Person In Charge yang bertanggung jawab atas pengajuan ini</div>
            </div>
            <span class="pjn-card-badge">Langkah 2 dari 3</span>
        </div>
        <div class="pjn-card-body">
            <div class="pjn-grid-2">
                <div class="pjn-field">
                    <label class="pjn-label" for="pic">Nama Lengkap PIC <span class="pjn-required">*</span></label>
                    <input type="text" id="pic" name="pic" value="{{ old('pic') }}" placeholder="cth. Dr. Budi Santoso, M.Kom." class="pjn-input" maxlength="100" required>
                    @error('pic')<p class="pjn-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="pjn-field">
                    <label class="pjn-label" for="jabatan_pic">Jabatan PIC</label>
                    <input type="text" id="jabatan_pic" name="jabatan_pic" value="{{ old('jabatan_pic') }}" placeholder="cth. Wakil Rektor IV, Kepala Biro" class="pjn-input" maxlength="100">
                    @error('jabatan_pic')<p class="pjn-field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="pjn-grid-2">
                <div class="pjn-field">
                    <label class="pjn-label" for="email">Email Official / Resmi PIC <span class="pjn-required">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="pic@instansi.ac.id" class="pjn-input" maxlength="255" required>
                    <p class="pjn-hint">Domain yang diterima: Gmail, Yahoo, atau email kampus (.ac.id). Username &amp; password login akan dikirim ke email ini jika disetujui.</p>
                    @error('email')<p class="pjn-field-error">{{ $message }}</p>@enderror
                </div>
                <div class="pjn-field">
                    <label class="pjn-label" for="telp">No. Telepon / WhatsApp PIC <span class="pjn-required">*</span></label>
                    <input type="tel" id="telp" name="telp" value="{{ old('telp') }}" placeholder="081234567890" class="pjn-input" inputmode="numeric" maxlength="15" autocomplete="tel" required>
                    <p class="pjn-hint">Hanya angka, 9 sampai 15 digit. Contoh: 081234567890.</p>
                    @error('telp')<p class="pjn-field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- STEP 3: TUJUAN & DOKUMEN --}}
    <div class="pjn-card reveal" id="pjn-step-3">
        <div class="pjn-card-head">
            <div class="pjn-card-head-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M16 13H8M16 17H8M10 9H8" stroke="#0b3a6b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <div>
                <div class="pjn-card-title">Tujuan & Detail Kerja Sama</div>
                <div class="pjn-card-sub">Deskripsikan tujuan, metode, dan rencana pembiayaan kerja sama</div>
            </div>
            <span class="pjn-card-badge">Langkah 3 dari 3</span>
        </div>
        <div class="pjn-card-body">

            <div class="pjn-field">
                <span class="pjn-label" id="bidang-label">Bidang Kerja Sama yang Diminati <span class="pjn-required">*</span></span>
                <p class="pjn-hint">Pilih satu kategori sesuai instansi Anda. Jenis dokumen dibuat otomatis mengikuti pilihan.</p>
                <div class="pjn-bidang-group" role="radiogroup" aria-labelledby="bidang-label" aria-required="true">
                    @foreach (\App\Support\BidangKerjasama::aktif() as $kode => $item)
                    <label class="pjn-bidang-card" for="bidang-{{ $kode }}">
                        <input type="radio" id="bidang-{{ $kode }}" name="bidang" value="{{ $kode }}" {{ old('bidang') === $kode ? 'checked' : '' }} class="pjn-bidang-radio" required>
                        <span class="pjn-bidang-mark" aria-hidden="true"></span>
                        <span class="pjn-bidang-body">
                            <span class="pjn-bidang-head">
                                <span class="pjn-bidang-name">{{ $item['label'] }}</span>
                                @if ($item['jenis_dokumen'] !== '')
                                <span class="pjn-bidang-badge">{{ $item['jenis_dokumen'] }}</span>
                                @endif
                            </span>
                            @if ($item['deskripsi_singkat'] !== '')
                            <span class="pjn-bidang-desc">{{ $item['deskripsi_singkat'] }}</span>
                            @endif
                            @if ($item['sasaran_mitra'] !== '')
                            <span class="pjn-bidang-target">Sasaran: {{ $item['sasaran_mitra'] }}</span>
                            @endif
                        </span>
                    </label>
                    @endforeach
                </div>
                @error('bidang')<p class="pjn-field-error">{{ $message }}</p>@enderror
            </div>

            <div class="pjn-field">
                <span class="pjn-label" id="jenis-berkas-label">Jenis Berkas <span class="pjn-required">*</span></span>
                <p class="pjn-hint">Pilih satu jenis dokumen kerja sama yang akan disiapkan.</p>
                <div class="pjn-bidang-group pjn-jenisberkas-group" role="radiogroup" aria-labelledby="jenis-berkas-label" aria-required="true">
                    @foreach (\App\Support\JenisBerkas::daftar() as $kode => $item)
                    <label class="pjn-bidang-card" for="jenis-berkas-{{ $kode }}">
                        <input type="radio" id="jenis-berkas-{{ $kode }}" name="jenis_berkas" value="{{ $kode }}" {{ old('jenis_berkas') === $kode ? 'checked' : '' }} class="pjn-bidang-radio" required>
                        <span class="pjn-bidang-mark" aria-hidden="true"></span>
                        <span class="pjn-bidang-body">
                            <span class="pjn-bidang-head">
                                <span class="pjn-bidang-name">{{ $item['label'] }}</span>
                            </span>
                            @if ($item['deskripsi_singkat'] !== '')
                            <span class="pjn-bidang-desc">{{ $item['deskripsi_singkat'] }}</span>
                            @endif
                        </span>
                    </label>
                    @endforeach
                </div>
                @error('jenis_berkas')<p class="pjn-field-error">{{ $message }}</p>@enderror
            </div>

            <div class="pjn-field">
                <label class="pjn-label" for="metode_pelatihan">Metode Pelatihan <span class="pjn-required">*</span></label>
                <select id="metode_pelatihan" name="metode_pelatihan" class="pjn-input" required>
                    <option value="">-- Pilih Metode --</option>
                    <option value="offline" {{ old('metode_pelatihan')=='offline'?'selected':'' }}>Tatap Muka / Offline</option>
                    <option value="online" {{ old('metode_pelatihan')=='online'?'selected':'' }}>Daring / Online</option>
                    <option value="hybrid" {{ old('metode_pelatihan')=='hybrid'?'selected':'' }}>Hybrid / Blended</option>
                    <option value="workshop" {{ old('metode_pelatihan')=='workshop'?'selected':'' }}>Workshop</option>
                    <option value="magang" {{ old('metode_pelatihan')=='magang'?'selected':'' }}>Magang / Praktik</option>
                    <option value="seminar" {{ old('metode_pelatihan')=='seminar'?'selected':'' }}>Seminar / Webinar</option>
                </select>
            </div>

            <div class="pjn-field">
                <label class="pjn-label" for="pembiayaan">Pembiayaan <span class="pjn-required">*</span></label>
                <div class="pjn-pembiayaan-group">
                    <label class="pjn-checkbox-label pjn-pembiayaan-item">
                        <input type="radio" name="pembiayaan" value="apbd" {{ old('pembiayaan')=='apbd'?'checked':'' }} class="pjn-checkbox" required>
                        <span class="pjn-checkbox-custom"></span>
                        <span>APBD</span>
                    </label>
                    <label class="pjn-checkbox-label pjn-pembiayaan-item">
                        <input type="radio" name="pembiayaan" value="apbn" {{ old('pembiayaan')=='apbn'?'checked':'' }} class="pjn-checkbox" required>
                        <span class="pjn-checkbox-custom"></span>
                        <span>APBN</span>
                    </label>
                    <label class="pjn-checkbox-label pjn-pembiayaan-item">
                        <input type="radio" name="pembiayaan" value="cost_sharing" {{ old('pembiayaan')=='cost_sharing'?'checked':'' }} class="pjn-checkbox" required>
                        <span class="pjn-checkbox-custom"></span>
                        <span>Cost Sharing</span>
                    </label>
                    <span class="pjn-info-trigger" tabindex="0" title="Penjelasan Skema Pembiayaan">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <span class="pjn-tooltip-box">
                            <span class="pjn-tooltip-header">Penjelasan Skema Pembiayaan</span>
                            <ul class="pjn-tooltip-list">
                                <li>
                                    <strong>1. APBD (Anggaran Daerah)</strong>
                                    <span>Seluruh pembiayaan kegiatan bersumber dari APBD Pemerintah Daerah Mitra.</span>
                                </li>
                                <li>
                                    <strong>2. APBN (Anggaran Negara)</strong>
                                    <span>Pembiayaan ditanggung oleh APBN Kementerian Komunikasi dan Digital (Komdigi).</span>
                                </li>
                                <li>
                                    <strong>3. Cost Sharing (Berbagi Biaya)</strong>
                                    <span>Pembiayaan ditanggung bersama secara proporsional antara Komdigi dan Mitra (misal: Komdigi menyediakan narasumber, Mitra menyediakan tempat & konsumsi).</span>
                                </li>
                            </ul>
                        </span>
                    </span>
                </div>
                <p class="pjn-hint">Arahkan kursor atau klik ikon <b>(?)</b> di samping tombol Cost Sharing untuk melihat penjelasan lengkap APBD, APBN, dan Cost Sharing.</p>
            </div>

        </div>
    </div>

    {{-- SUBMIT AREA --}}
    <div class="pjn-submit-area reveal">
        <div class="pjn-submit-info">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="#1d4ed8" stroke-width="2"/><path d="M12 8v4M12 16h.01" stroke="#1d4ed8" stroke-width="2" stroke-linecap="round"/></svg>
            <span>Data yang Anda kirim akan diverifikasi oleh tim Komdigi. Proses verifikasi memerlukan 3-7 hari kerja.</span>
        </div>
        <div class="pjn-submit-btns">
            <a href="{{ route('landing') }}" class="btn pjn-btn-back">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M19 12H5M5 12l7 7M5 12l7-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Kembali ke Beranda
            </a>
            <button type="submit" class="btn pjn-btn-submit" id="btn-submit">
                <span id="btn-text">Kirim Pengajuan Kerja Sama</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>
</form>

<style>
/* ========== PENGAJUAN PAGE STYLES ========== */
.pjn-hero {
    background: linear-gradient(135deg, #0b3a6b 0%, #1d4ed8 100%);
    border-radius: 14px;
    padding: 40px 36px 30px;
    margin: 90px 0 20px;
    color: #fff;
    position: relative;
    overflow: hidden;
}
.pjn-hero::before {
    content: '';
    position: absolute;
    top: -40px; right: -40px;
    width: 200px; height: 200px;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
}
.pjn-hero::after {
    content: '';
    position: absolute;
    bottom: -60px; left: -30px;
    width: 280px; height: 280px;
    background: rgba(255,255,255,0.04);
    border-radius: 50%;
}
.pjn-hero-badge {
    display: inline-block;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.3);
    color: #bfdbfe;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 20px;
    margin-bottom: 12px;
}
.pjn-hero-title {
    font-size: 28px;
    font-weight: 700;
    color: #fff;
    margin-bottom: 8px;
    position: relative;
    z-index: 1;
}
.pjn-hero-sub {
    font-size: 14px;
    color: #bfdbfe;
    max-width: 580px;
    margin-bottom: 28px;
    position: relative;
    z-index: 1;
}
.pjn-steps {
    display: flex;
    align-items: center;
    gap: 0;
    position: relative;
    z-index: 1;
}
.pjn-step {
    display: flex;
    align-items: center;
    gap: 8px;
    opacity: 0.55;
    transition: opacity 0.3s;
    background: none;
    border: none;
    padding: 0;
    margin: 0;
    font-family: inherit;
    color: inherit;
    cursor: pointer;
    text-align: left;
}
.pjn-step:hover { opacity: 0.85; }
.pjn-step.active { opacity: 1; }
.pjn-step:focus-visible {
    outline: 2px solid #fff;
    outline-offset: 4px;
    border-radius: 6px;
}
.pjn-step.done .pjn-step-num {
    background: rgba(255,255,255,0.9);
    color: transparent;
    border-color: rgba(255,255,255,0.9);
    font-size: 0;
}
.pjn-step.done .pjn-step-num::after {
    content: '';
    width: 9px; height: 5px;
    border-left: 2px solid #15803d;
    border-bottom: 2px solid #15803d;
    transform: rotate(-45deg) translate(1px, -1px);
    animation: pjnCheckIn 0.2s ease;
}
@keyframes pjnCheckIn {
    from { opacity: 0; transform: rotate(-45deg) translate(1px, -1px) scale(0.6); }
    to   { opacity: 1; transform: rotate(-45deg) translate(1px, -1px) scale(1); }
}
@media (prefers-reduced-motion: reduce) {
    .pjn-step.done .pjn-step-num::after { animation: none; }
}
/* Langkah yang sedang dilihat tetap menonjol walau sudah lengkap */
.pjn-step.active.done .pjn-step-num {
    background: #FDFCF9;
    border-color: #fff;
    box-shadow: 0 0 0 3px rgba(255,255,255,0.25);
}
.pjn-step-line.done { background: rgba(255,255,255,0.7); }
.pjn-step-num {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    border: 2px solid rgba(255,255,255,0.4);
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 700; color: #fff;
    transition: all 0.3s;
}
.pjn-step.active .pjn-step-num {
    background: #FDFCF9;
    color: #0b3a6b;
    border-color: #fff;
}
.pjn-step-label { font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.9); }
.pjn-step-line {
    flex: 1;
    height: 2px;
    background: rgba(255,255,255,0.2);
    margin: 0 14px;
    min-width: 40px;
}

/* SUCCESS / ERROR BANNERS */
.pjn-success-banner {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    background: #f0fdf4;
    border: 1px solid #86efac;
    border-left: 5px solid #16a34a;
    border-radius: 10px;
    padding: 16px 20px;
    margin-bottom: 18px;
}
.pjn-success-icon { flex-shrink: 0; margin-top: 2px; }
.pjn-error-banner {
    background: #fef2f2;
    border: 1px solid #fca5a5;
    border-left: 5px solid #dc2626;
    border-radius: 10px;
    padding: 16px 20px;
    margin-bottom: 18px;
}

/* REAL-TIME VALIDATION & FIELD ERROR HIGHLIGHT */
.pjn-input.is-invalid, 
select.pjn-input.is-invalid, 
textarea.pjn-input.is-invalid {
    border-color: #ef4444 !important;
    background-color: #fff1f2 !important;
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.22) !important;
    animation: fieldShake 0.35s ease;
}

.pjn-group-invalid {
    border: 1.5px dashed #ef4444 !important;
    background-color: #fff1f2 !important;
    border-radius: 8px;
    padding: 10px 14px;
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15) !important;
    animation: fieldShake 0.35s ease;
}

.pjn-field-error {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #dc2626;
    margin-top: 6px;
    animation: fadeInDown 0.25s ease;
}

.pjn-toast-alert {
    position: fixed;
    bottom: 24px;
    right: 24px;
    background: #991b1b;
    color: #ffffff;
    padding: 14px 20px;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 600;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    z-index: 99999;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideUpToast 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes fieldShake {
    0%, 100% { transform: translateX(0); }
    20%, 60% { transform: translateX(-5px); }
    40%, 80% { transform: translateX(5px); }
}

@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideUpToast {
    from { opacity: 0; transform: translateY(40px); }
    to { opacity: 1; transform: translateY(0); }
}

/* CARDS */
.pjn-card {
    background: #FDFCF9;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    margin-bottom: 18px;
    box-shadow: 0 2px 10px rgba(11,58,107,0.05);
    overflow: hidden;
    transition: box-shadow 0.3s ease;
    scroll-margin-top: 110px;
}
.pjn-card:hover {
    box-shadow: 0 6px 24px rgba(11,58,107,0.09);
}
.pjn-card-head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 22px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.pjn-card-head-icon {
    width: 40px; height: 40px;
    background: #eff6ff;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.pjn-card-title { font-size: 15px; font-weight: 700; color: #0b3a6b; }
.pjn-card-sub { font-size: 12px; color: #64748b; margin-top: 1px; }
.pjn-card-badge {
    margin-left: auto;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 12px;
    border-radius: 20px;
    border: 1px solid #bfdbfe;
    white-space: nowrap;
}
.pjn-card-body { padding: 22px; }

/* FORM FIELDS */
.pjn-field { margin-bottom: 18px; }
.pjn-field:last-child { margin-bottom: 0; }
.pjn-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 6px;
}
.pjn-required { color: #ef4444; margin-left: 2px; }
.pjn-muted { color: #94a3b8; font-weight: 400; font-size: 12px; }
.pjn-hint { font-size: 11px; color: #94a3b8; margin-top: 5px; margin-bottom: 0; }

.pjn-input {
    width: 100%;
    padding: 11px 14px;
    border: 1.5px solid #cbd5e1;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    color: #1e293b;
    background: #FDFCF9;
    transition: border-color 0.2s, box-shadow 0.2s;
    outline: none;
}
.pjn-input:focus {
    border-color: #1d4ed8;
    box-shadow: 0 0 0 3px rgba(29,78,216,0.12);
}
.pjn-input:disabled {
    background: #f1f5f9;
    color: #64748b;
    cursor: not-allowed;
}
select.pjn-input {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%2364748b' stroke-width='1.8' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 38px;
}
.pjn-input::placeholder { color: #94a3b8; }
textarea.pjn-input { resize: vertical; min-height: 90px; }

/* GRID */
.pjn-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

/* PDDIKTI SEARCH */
.pjn-search-wrap {
    position: relative;
}
.pjn-search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
    z-index: 1;
    display: flex;
    line-height: 0;
}
/* Padding kiri cukup agar teks tidak menindih ikon kaca pembesar. */
.pjn-input-search { padding-left: 42px; padding-right: 40px; }
.pjn-search-spinner {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
}
.spinner-ring {
    width: 16px; height: 16px;
    border: 2px solid #e2e8f0;
    border-top-color: #1d4ed8;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Dropdown unit kerja (bertingkat) */
.pjn-unit-wrap { position: relative; }
.pjn-unit-spinner { right: 34px; }
.pjn-unit-custom { margin-top: 8px; }
.pjn-link-btn {
    margin-top: 6px;
    padding: 0;
    background: none;
    border: none;
    color: #1d4ed8;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: underline;
}
.pjn-link-btn:hover { color: #0b3a6b; }

.pjn-dropdown {
    position: absolute;
    width: 100%;
    max-height: 280px;
    overflow-y: auto;
    background: #FDFCF9;
    border: 1.5px solid #bfdbfe;
    border-top: none;
    border-radius: 0 0 10px 10px;
    box-shadow: 0 10px 30px rgba(11,58,107,0.12);
    z-index: 5000;
    margin-top: -2px;
}
.pjn-dropdown-item {
    padding: 11px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
.pjn-dropdown-item:last-child { border-bottom: none; }
.pjn-dropdown-item:hover, .pjn-dropdown-item.focused { background: #eff6ff; }
.pjn-dropdown-item-name {
    font-size: 13px;
    font-weight: 600;
    color: #0b3a6b;
}
.pjn-dropdown-item-meta {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
}
.pjn-dropdown-empty {
    padding: 16px;
    text-align: center;
    color: #94a3b8;
    font-size: 13px;
}
.pjn-dropdown-source {
    padding: 6px 12px;
    background: #f8fafc;
    font-size: 10px;
    color: #94a3b8;
    border-top: 1px solid #f1f5f9;
    text-align: right;
}

.pjn-selected-info {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 10px 14px;
    margin-top: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    color: #1e40af;
    font-weight: 600;
    animation: fadeInUp 0.3s ease;
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(6px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* INPUT WITH ICON */

/* CHECKBOXES */
.pjn-checkbox-group {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}
.pjn-checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    font-size: 13px;
    color: #1e293b;
    padding: 10px 14px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease, border-color 0.18s ease;
    position: relative;
}
.pjn-checkbox-label:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #0b3a6b;
    transform: translateY(-2px);
    box-shadow: 0 3px 8px rgba(11, 58, 107, 0.1);
}
.pjn-checkbox-label:active {
    transform: translateY(1px);
    box-shadow: none;
}
/* Input asli tetap ada di DOM agar bisa difokus keyboard (radio: panah kiri/kanan). */
.pjn-checkbox {
    position: absolute;
    width: 1px; height: 1px;
    opacity: 0;
}
.pjn-checkbox:focus-visible ~ .pjn-checkbox-custom {
    outline: 3px solid #1d4ed8;
    outline-offset: 2px;
}
.pjn-checkbox-custom {
    width: 18px; height: 18px;
    border: 2px solid #cbd5e1;
    border-radius: 4px;
    flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    transition: all 0.2s;
    background: #FDFCF9;
}
.pjn-checkbox:checked ~ .pjn-checkbox-custom {
    background: #1d4ed8;
    border-color: #1d4ed8;
}
.pjn-checkbox:checked ~ .pjn-checkbox-custom::after {
    content: '';
    width: 10px; height: 6px;
    border-left: 2px solid #fff;
    border-bottom: 2px solid #fff;
    transform: rotate(-45deg) translate(1px, -1px);
    display: block;
}
.pjn-checkbox-label:has(.pjn-checkbox:checked) {
    background: #eff6ff;
    border-color: #1d4ed8;
    color: #0b3a6b;
    font-weight: 600;
}

/* KARTU PILIHAN BIDANG (radio tunggal) */
.pjn-bidang-group {
    display: grid;
    grid-template-columns: 1fr;
    gap: 10px;
}
.pjn-bidang-card {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
    padding: 14px 16px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    position: relative;
    transition: background 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}
.pjn-bidang-card:hover {
    background: #eff6ff;
    border-color: #bfdbfe;
}
.pjn-bidang-radio {
    position: absolute;
    width: 1px; height: 1px;
    opacity: 0;
}
.pjn-bidang-radio:focus-visible ~ .pjn-bidang-mark {
    outline: 3px solid #1d4ed8;
    outline-offset: 2px;
}
.pjn-bidang-mark {
    width: 18px; height: 18px;
    margin-top: 2px;
    border: 2px solid #cbd5e1;
    border-radius: 50%;
    flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    background: #FDFCF9;
    transition: all 0.2s;
}
.pjn-bidang-radio:checked ~ .pjn-bidang-mark {
    border-color: #1d4ed8;
}
.pjn-bidang-radio:checked ~ .pjn-bidang-mark::after {
    content: '';
    width: 8px; height: 8px;
    border-radius: 50%;
    background: #1d4ed8;
}
.pjn-bidang-card:has(.pjn-bidang-radio:checked) {
    background: #eff6ff;
    border-color: #1d4ed8;
    box-shadow: 0 2px 6px rgba(11, 58, 107, 0.08);
}
.pjn-bidang-body {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}
.pjn-bidang-head {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.pjn-bidang-name {
    font-size: 14px;
    font-weight: 600;
    color: #0b3a6b;
}
.pjn-bidang-badge {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    color: #1d4ed8;
    background: #dbeafe;
    border-radius: 6px;
    padding: 2px 8px;
    white-space: nowrap;
}
.pjn-bidang-desc {
    font-size: 13px;
    line-height: 1.5;
    color: #475569;
}
.pjn-bidang-target {
    font-size: 12px;
    line-height: 1.5;
    color: #64748b;
    border-top: 1px dashed #e2e8f0;
    padding-top: 6px;
    margin-top: 2px;
}

/* PEMBIAYAAN INFO TOOLTIP */
.pjn-pembiayaan-group {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}
.pjn-pembiayaan-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    position: relative;
    padding: 10px 14px;
}
.pjn-info-trigger {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    color: #475569;
    background: #e2e8f0;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-left: 4px;
    flex-shrink: 0;
}
.pjn-info-trigger:hover, .pjn-info-trigger:focus {
    color: #1d4ed8;
    background: #dbeafe;
    outline: none;
}
.pjn-tooltip-box {
    position: absolute;
    bottom: calc(100% + 10px);
    right: 0;
    left: auto;
    transform: translateY(6px);
    width: 320px;
    padding: 14px 16px;
    background: #0f172a;
    color: #ffffff;
    font-size: 12px;
    font-weight: 400;
    line-height: 1.45;
    border-radius: 12px;
    box-shadow: 0 14px 35px -5px rgba(15, 23, 42, 0.45);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    z-index: 999;
}
.pjn-tooltip-box::after {
    content: '';
    position: absolute;
    top: 100%;
    right: 6px;
    border-width: 6px;
    border-style: solid;
    border-color: #0f172a transparent transparent transparent;
}
.pjn-tooltip-header {
    display: block;
    color: #60a5fa;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 10px;
    padding-bottom: 6px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
}
.pjn-tooltip-list {
    margin: 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.pjn-tooltip-list li {
    font-size: 11.5px;
    line-height: 1.4;
    color: #cbd5e1;
}
.pjn-tooltip-list li strong {
    display: block;
    color: #f8fafc;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 2px;
}
.pjn-info-trigger:hover .pjn-tooltip-box,
.pjn-info-trigger:focus .pjn-tooltip-box,
.pjn-info-trigger:focus-within .pjn-tooltip-box {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

/* SUBMIT AREA */
.pjn-submit-area {
    background: #FDFCF9;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 36px;
    box-shadow: 0 2px 10px rgba(11,58,107,0.05);
}
.pjn-submit-info {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-size: 12px;
    color: #1e40af;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 10px 14px;
    margin-bottom: 18px;
    line-height: 1.6;
}
.pjn-submit-info svg { flex-shrink: 0; margin-top: 1px; }
.pjn-submit-btns {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}
.pjn-btn-submit {
    background: linear-gradient(90deg, #0d3878 0%, #1653ce 100%);
    border: none;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 13px 32px;
    font-size: 15px;
    border-radius: 8px;
    font-weight: 700;
    transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
    box-shadow: 0 4px 14px rgba(22, 83, 206, 0.3);
    cursor: pointer;
}
.pjn-btn-submit:hover {
    background: linear-gradient(90deg, #092a5c 0%, #1245b0 100%);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(22, 83, 206, 0.42);
}
.pjn-btn-submit:active { transform: translateY(1px); box-shadow: 0 2px 6px rgba(22, 83, 206, 0.2); }

.pjn-btn-back {
    background: #FDFCF9;
    color: #0c3575;
    border: 1.5px solid #cbd5e1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 22px;
    font-size: 14px;
    border-radius: 8px;
    font-weight: 600;
    transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease, border-color 0.18s ease;
    text-decoration: none;
}
.pjn-btn-back:hover {
    background: #f1f5f9;
    border-color: #0c3575;
    color: #0c3575;
    text-decoration: none;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(11, 58, 107, 0.12);
}
.pjn-btn-back:active {
    transform: translateY(1px);
    box-shadow: none;
}

@media (max-width: 768px) {
    .pjn-hero { padding: 28px 20px 22px; }
    .pjn-hero-title { font-size: 20px; }
    .pjn-grid-2 { grid-template-columns: 1fr; }
    .pjn-checkbox-group { grid-template-columns: 1fr; }
    .pjn-card-head { flex-wrap: wrap; }
    .pjn-card-badge { margin-left: 0; }
    .pjn-submit-btns { flex-direction: column; }
    .pjn-step-label { display: none; }
}
</style>

<script>
/* =================== ATURAN PIC (sama dengan server) =================== */
var POLA_NAMA = /^[\p{L}\s.,'\u2019-]+$/u;
var POLA_TELEPON = /^[0-9]{9,15}$/;
var DOMAIN_EMAIL = @json(array_values((array) config('kerjasama.email_domains', [])));

// Domain cocok persis; entri berawalan titik dicocokkan sebagai akhiran domain.
// Dipakai hanya untuk pesan cepat — keputusan akhir tetap di server.
function domainEmailDiizinkan(alamat) {
    var domain = String(alamat).split('@').pop().toLowerCase();
    return DOMAIN_EMAIL.some(function (izin) {
        izin = String(izin).toLowerCase();
        return izin.charAt(0) === '.'
            ? domain !== izin.slice(1) && domain.slice(-izin.length) === izin
            : domain === izin;
    });
}

/* =================== PDDIKTI AUTOCOMPLETE =================== */

// Large curated local fallback dataset (all major PT in Indonesia)
var pddiktiLocalData = [
    {id:'001',nama:'Universitas Indonesia',kota:'Depok',provinsi:'Jawa Barat',jenis:'Universitas Negeri'},
    {id:'002',nama:'Institut Teknologi Bandung',kota:'Bandung',provinsi:'Jawa Barat',jenis:'Institut Negeri'},
    {id:'003',nama:'Universitas Gadjah Mada',kota:'Yogyakarta',provinsi:'DI Yogyakarta',jenis:'Universitas Negeri'},
    {id:'004',nama:'Institut Pertanian Bogor',kota:'Bogor',provinsi:'Jawa Barat',jenis:'Institut Negeri'},
    {id:'005',nama:'Universitas Diponegoro',kota:'Semarang',provinsi:'Jawa Tengah',jenis:'Universitas Negeri'},
    {id:'006',nama:'Universitas Brawijaya',kota:'Malang',provinsi:'Jawa Timur',jenis:'Universitas Negeri'},
    {id:'007',nama:'Universitas Airlangga',kota:'Surabaya',provinsi:'Jawa Timur',jenis:'Universitas Negeri'},
    {id:'008',nama:'Universitas Padjadjaran',kota:'Sumedang',provinsi:'Jawa Barat',jenis:'Universitas Negeri'},
    {id:'009',nama:'Universitas Hasanuddin',kota:'Makassar',provinsi:'Sulawesi Selatan',jenis:'Universitas Negeri'},
    {id:'010',nama:'Universitas Sumatera Utara',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Universitas Negeri'},
    {id:'011',nama:'Universitas Andalas',kota:'Padang',provinsi:'Sumatera Barat',jenis:'Universitas Negeri'},
    {id:'012',nama:'Universitas Sriwijaya',kota:'Palembang',provinsi:'Sumatera Selatan',jenis:'Universitas Negeri'},
    {id:'013',nama:'Universitas Riau',kota:'Pekanbaru',provinsi:'Riau',jenis:'Universitas Negeri'},
    {id:'014',nama:'Universitas Lampung',kota:'Bandar Lampung',provinsi:'Lampung',jenis:'Universitas Negeri'},
    {id:'015',nama:'Universitas Syiah Kuala',kota:'Banda Aceh',provinsi:'Aceh',jenis:'Universitas Negeri'},
    {id:'016',nama:'Institut Agama Islam Negeri Medan',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Institut Negeri'},
    {id:'017',nama:'Universitas Negeri Medan',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Universitas Negeri'},
    {id:'018',nama:'Politeknik Negeri Medan',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Politeknik Negeri'},
    {id:'019',nama:'Universitas HKBP Nommensen',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Universitas Swasta'},
    {id:'020',nama:'Universitas Muhammadiyah Sumatera Utara',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Universitas Swasta'},
    {id:'021',nama:'Universitas Prima Indonesia',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Universitas Swasta'},
    {id:'022',nama:'Universitas Medan Area',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Universitas Swasta'},
    {id:'023',nama:'Institut Teknologi Del',kota:'Laguboti',provinsi:'Sumatera Utara',jenis:'Institut Swasta'},
    {id:'024',nama:'Universitas Negeri Jakarta',kota:'Jakarta',provinsi:'DKI Jakarta',jenis:'Universitas Negeri'},
    {id:'025',nama:'Universitas Pendidikan Indonesia',kota:'Bandung',provinsi:'Jawa Barat',jenis:'Universitas Negeri'},
    {id:'026',nama:'Universitas Negeri Surabaya',kota:'Surabaya',provinsi:'Jawa Timur',jenis:'Universitas Negeri'},
    {id:'027',nama:'Universitas Negeri Yogyakarta',kota:'Yogyakarta',provinsi:'DI Yogyakarta',jenis:'Universitas Negeri'},
    {id:'028',nama:'Universitas Negeri Semarang',kota:'Semarang',provinsi:'Jawa Tengah',jenis:'Universitas Negeri'},
    {id:'029',nama:'Universitas Negeri Padang',kota:'Padang',provinsi:'Sumatera Barat',jenis:'Universitas Negeri'},
    {id:'030',nama:'Universitas Negeri Makassar',kota:'Makassar',provinsi:'Sulawesi Selatan',jenis:'Universitas Negeri'},
    {id:'031',nama:'Institut Teknologi Sepuluh Nopember',kota:'Surabaya',provinsi:'Jawa Timur',jenis:'Institut Negeri'},
    {id:'032',nama:'Institut Teknologi Medan',kota:'Medan',provinsi:'Sumatera Utara',jenis:'Institut Swasta'},
    {id:'033',nama:'Universitas Bina Nusantara',kota:'Jakarta',provinsi:'DKI Jakarta',jenis:'Universitas Swasta'},
    {id:'034',nama:'Universitas Pelita Harapan',kota:'Tangerang',provinsi:'Banten',jenis:'Universitas Swasta'},
    {id:'035',nama:'Universitas Atma Jaya Yogyakarta',kota:'Yogyakarta',provinsi:'DI Yogyakarta',jenis:'Universitas Swasta'},
    {id:'036',nama:'Universitas Muhammadiyah Yogyakarta',kota:'Yogyakarta',provinsi:'DI Yogyakarta',jenis:'Universitas Swasta'},
    {id:'037',nama:'Universitas Islam Indonesia',kota:'Yogyakarta',provinsi:'DI Yogyakarta',jenis:'Universitas Swasta'},
    {id:'038',nama:'Universitas Trisakti',kota:'Jakarta',provinsi:'DKI Jakarta',jenis:'Universitas Swasta'},
    {id:'039',nama:'Universitas Mercu Buana',kota:'Jakarta',provinsi:'DKI Jakarta',jenis:'Universitas Swasta'},
    {id:'040',nama:'Universitas Tarumanagara',kota:'Jakarta',provinsi:'DKI Jakarta',jenis:'Universitas Swasta'},
    {id:'041',nama:'Universitas Telkom',kota:'Bandung',provinsi:'Jawa Barat',jenis:'Universitas Swasta'},
    {id:'042',nama:'Universitas Maranatha',kota:'Bandung',provinsi:'Jawa Barat',jenis:'Universitas Swasta'},
    {id:'043',nama:'Universitas Parahyangan',kota:'Bandung',provinsi:'Jawa Barat',jenis:'Universitas Swasta'},
    {id:'044',nama:'Universitas Pasundan',kota:'Bandung',provinsi:'Jawa Barat',jenis:'Universitas Swasta'},
    {id:'045',nama:'Universitas Sanata Dharma',kota:'Yogyakarta',provinsi:'DI Yogyakarta',jenis:'Universitas Swasta'},
    {id:'046',nama:'Universitas Udayana',kota:'Denpasar',provinsi:'Bali',jenis:'Universitas Negeri'},
    {id:'047',nama:'Universitas Mataram',kota:'Mataram',provinsi:'Nusa Tenggara Barat',jenis:'Universitas Negeri'},
    {id:'048',nama:'Universitas Tanjungpura',kota:'Pontianak',provinsi:'Kalimantan Barat',jenis:'Universitas Negeri'},
    {id:'049',nama:'Universitas Lambung Mangkurat',kota:'Banjarmasin',provinsi:'Kalimantan Selatan',jenis:'Universitas Negeri'},
    {id:'050',nama:'Universitas Mulawarman',kota:'Samarinda',provinsi:'Kalimantan Timur',jenis:'Universitas Negeri'},
    {id:'051',nama:'Universitas Sam Ratulangi',kota:'Manado',provinsi:'Sulawesi Utara',jenis:'Universitas Negeri'},
    {id:'052',nama:'Universitas Pattimura',kota:'Ambon',provinsi:'Maluku',jenis:'Universitas Negeri'},
    {id:'053',nama:'Universitas Cenderawasih',kota:'Jayapura',provinsi:'Papua',jenis:'Universitas Negeri'},
    {id:'054',nama:'Universitas Tadulako',kota:'Palu',provinsi:'Sulawesi Tengah',jenis:'Universitas Negeri'},
    {id:'055',nama:'Universitas Haluoleo',kota:'Kendari',provinsi:'Sulawesi Tenggara',jenis:'Universitas Negeri'},
    {id:'056',nama:'Universitas Bangka Belitung',kota:'Pangkalpinang',provinsi:'Kepulauan Bangka Belitung',jenis:'Universitas Negeri'},
    {id:'057',nama:'Universitas Maritim Raja Ali Haji',kota:'Tanjungpinang',provinsi:'Kepulauan Riau',jenis:'Universitas Negeri'},
    {id:'058',nama:'Universitas Jambi',kota:'Jambi',provinsi:'Jambi',jenis:'Universitas Negeri'},
    {id:'059',nama:'Universitas Bengkulu',kota:'Bengkulu',provinsi:'Bengkulu',jenis:'Universitas Negeri'},
    {id:'060',nama:'Politeknik Negeri Jakarta',kota:'Depok',provinsi:'Jawa Barat',jenis:'Politeknik Negeri'},
    {id:'061',nama:'Politeknik Elektronika Negeri Surabaya',kota:'Surabaya',provinsi:'Jawa Timur',jenis:'Politeknik Negeri'},
    {id:'062',nama:'Universitas Islam Negeri Sunan Kalijaga',kota:'Yogyakarta',provinsi:'DI Yogyakarta',jenis:'Universitas Negeri'},
    {id:'063',nama:'Universitas Islam Negeri Syarif Hidayatullah',kota:'Tangerang Selatan',provinsi:'Banten',jenis:'Universitas Negeri'},
    {id:'064',nama:'Universitas Islam Negeri Sunan Ampel',kota:'Surabaya',provinsi:'Jawa Timur',jenis:'Universitas Negeri'},
    {id:'065',nama:'Universitas Islam Negeri Alauddin',kota:'Makassar',provinsi:'Sulawesi Selatan',jenis:'Universitas Negeri'},
    {id:'066',nama:'Institut Teknologi Sumatera',kota:'Lampung Selatan',provinsi:'Lampung',jenis:'Institut Negeri'},
    {id:'067',nama:'Institut Teknologi Kalimantan',kota:'Balikpapan',provinsi:'Kalimantan Timur',jenis:'Institut Negeri'},
    {id:'068',nama:'Sekolah Tinggi Akuntansi Negara',kota:'Tangerang Selatan',provinsi:'Banten',jenis:'Sekolah Tinggi Negeri'},
    {id:'069',nama:'Universitas Muhammadiyah Malang',kota:'Malang',provinsi:'Jawa Timur',jenis:'Universitas Swasta'},
    {id:'070',nama:'Universitas Muhammadiyah Jakarta',kota:'Jakarta',provinsi:'DKI Jakarta',jenis:'Universitas Swasta'},
    {id:'071',nama:'Universitas Muhammadiyah Makassar',kota:'Makassar',provinsi:'Sulawesi Selatan',jenis:'Universitas Swasta'},
    {id:'072',nama:'Universitas Dian Nuswantoro',kota:'Semarang',provinsi:'Jawa Tengah',jenis:'Universitas Swasta'},
    {id:'073',nama:'Universitas Soedirman',kota:'Purwokerto',provinsi:'Jawa Tengah',jenis:'Universitas Negeri'},
    {id:'074',nama:'Universitas Sebelas Maret',kota:'Surakarta',provinsi:'Jawa Tengah',jenis:'Universitas Negeri'},
    {id:'075',nama:'Universitas Jenderal Soedirman',kota:'Purwokerto',provinsi:'Jawa Tengah',jenis:'Universitas Negeri'},
];

var searchTimeout = null; // timeout handler for debounce
var currentQuery = '';

function pddiktiSearch(val) {
    var q = val.trim();
    currentQuery = q;
    clearTimeout(searchTimeout);

    var dropdown = document.getElementById('pddikti-dropdown');
    var spinner = document.getElementById('pddikti-spinner');
    var selectedInfo = document.getElementById('pddikti-selected-info');
    var hiddenId = document.getElementById('pddikti-id');

    // Clear selection if user types again
    if (selectedInfo.style.display !== 'none') {
        selectedInfo.style.display = 'none';
        hiddenId.value = '';
    }

    // Isian manual: tebak jenis instansi dari nama (tanpa menimpa pilihan
    // manual user yang sudah ada).
    isiJenisInstansi(tebakJenisInstansi(q), false);

    if (q.length < 2) {
        dropdown.style.display = 'none';
        return;
    }

    spinner.style.display = 'block';
    dropdown.style.display = 'none';

    searchTimeout = setTimeout(function() {
        // Try PDDIKTI API first, then fallback to local
        tryPddiktiApi(q, function(results) {
            spinner.style.display = 'none';
            if (currentQuery !== q) return;
            renderDropdown(results, q, 'sumber: PDDIKTI Kemdikbud');
        }, function() {
            // Fallback to local data
            spinner.style.display = 'none';
            if (currentQuery !== q) return;
            var results = searchLocal(q);
            renderDropdown(results, q, 'sumber: Data Lokal (PDDIKTI tidak tersedia)');
        });
    }, 150);
}

function tryPddiktiApi(q, onSuccess, onFail) {
    // Panggilan API eksternal hanya lewat proxy server (/api/pddikti).
    fetch('/api/pddikti?q=' + encodeURIComponent(q), { signal: AbortSignal.timeout(4000) })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.data && res.data.length > 0) {
                onSuccess(res.data);
            } else {
                onFail();
            }
        })
        .catch(function() {
            onFail();
        });
}

function searchLocal(q) {
    var lower = q.toLowerCase();
    return pddiktiLocalData.filter(function(d) {
        return d.nama.toLowerCase().indexOf(lower) !== -1 ||
               d.kota.toLowerCase().indexOf(lower) !== -1;
    }).slice(0, 12);
}

// Hasil pencarian disimpan sebagai data, bukan disisipkan ke atribut onclick,
// agar nama instansi dari API tidak bisa menjadi kode yang dieksekusi.
var pddiktiCurrentResults = [];

function renderDropdown(results, q, source) {
    var dropdown = document.getElementById('pddikti-dropdown');
    var html = '';
    pddiktiCurrentResults = [];

    if (results.length === 0) {
        html = '<div class="pjn-dropdown-empty">Tidak ditemukan. Silakan ketik nama instansi secara manual.</div>';
    } else {
        results.forEach(function(item) {
            var nameHighlighted = highlightMatch(item.nama, q);
            var meta = [item.jenis, item.kota, item.provinsi].filter(Boolean)
                .map(escHtml).join(' &bull; ');
            html += '<div class="pjn-dropdown-item" role="option" tabindex="-1" data-idx="' +
                pddiktiCurrentResults.length + '">' +
                '<div class="pjn-dropdown-item-name">' + nameHighlighted + '</div>' +
                '<div class="pjn-dropdown-item-meta">' + meta + '</div>' +
                '</div>';
            pddiktiCurrentResults.push(item);
        });
        html += '<div class="pjn-dropdown-source">' + escHtml(source) + '</div>';
    }
    dropdown.innerHTML = html;
    dropdown.style.display = 'block';
}

// Klik item dropdown: ambil data dari daftar hasil, bukan dari atribut onclick.
document.addEventListener('click', function(e) {
    var item = e.target.closest ? e.target.closest('.pjn-dropdown-item') : null;
    if (!item) return;
    var picked = pddiktiCurrentResults[parseInt(item.getAttribute('data-idx'), 10)];
    if (!picked) return;
    selectPT(picked.id || '', picked.nama || '', picked.kota || '', picked.provinsi || '', picked.jenis || '');
});

function highlightMatch(str, q) {
    var i = str.toLowerCase().indexOf(q.toLowerCase());
    if (i === -1) return escHtml(str);
    return escHtml(str.substring(0, i)) +
        '<mark style="background:#fef08a;color:#713f12;border-radius:2px;padding:0 1px;">' + escHtml(str.substring(i, i + q.length)) + '</mark>' +
        escHtml(str.substring(i + q.length));
}

// Peta opsi Jenis Instansi yang tersedia di <select id="jenis_instansi">.
// Nilai = value pada <option>; label dipakai hanya untuk dokumentasi.
var JENIS_INSTANSI = {
    perguruan_tinggi: 'perguruan_tinggi',
    pemerintah_daerah: 'pemerintah_daerah',
    kementerian: 'kementerian',
    bumn: 'bumn',
    swasta: 'swasta',
    lsm: 'lsm',
    lainnya: 'lainnya'
};

// Tebak jenis instansi dari nama. Hanya mengisi bila hasilnya jelas; selain itu
// mengembalikan string kosong agar dropdown dibiarkan apa adanya.
function tebakJenisInstansi(nama) {
    var n = String(nama || '').toLowerCase().trim();
    if (!n) return '';

    // Perguruan tinggi: awalan nama bentuk PT yang lazim.
    if (/\b(universitas|institut|politeknik|sekolah tinggi|akademi|poltekkes|poltek|uin|uinsu|iain|stikes|stmik)\b/.test(n)) {
        return JENIS_INSTANSI.perguruan_tinggi;
    }
    // Kementerian / lembaga pusat (dicek sebelum pemda karena "badan/lembaga"
    // juga dipakai unit pusat).
    if (/\b(kementerian|kemen\w*|lembaga|lpnk|bkn|bssn)\b/.test(n)) {
        return JENIS_INSTANSI.kementerian;
    }
    // Pemerintah daerah.
    if (/\b(dinas|pemerintah (daerah|provinsi|kabupaten|kota)|pemprov|pemkot|pemkab|pemda|bappeda|sekretariat daerah|setda|kecamatan|kelurahan)\b/.test(n)) {
        return JENIS_INSTANSI.pemerintah_daerah;
    }
    return '';
}

// Petakan teks jenis dari data PDDikti (mis. "Universitas Negeri",
// "Politeknik Swasta") ke nilai opsi <select>. Kosong bila tak dikenali.
function petakanJenisPddikti(teks) {
    var t = String(teks || '').toLowerCase();
    if (!t) return '';
    if (/(universitas|institut|politeknik|sekolah tinggi|akademi)/.test(t)) {
        return JENIS_INSTANSI.perguruan_tinggi;
    }
    return '';
}

// Isi jenis instansi otomatis. `paksa` = true menimpa pilihan yang ada
// (dipakai saat memilih kampus terverifikasi); `paksa` = false hanya mengisi
// bila dropdown masih kosong atau nilainya berasal dari deteksi otomatis
// (bukan pilihan manual user), agar pilihan manual tidak ditimpa.
function isiJenisInstansi(jenisData, paksa) {
    var select = document.getElementById('jenis_instansi');
    if (!select) return;

    var nilai = jenisData || '';
    if (!nilai) return;

    // Nilai dari data harus benar-benar ada sebagai opsi.
    var ada = Array.prototype.some.call(select.options, function (opt) {
        return opt.value === nilai;
    });
    if (!ada) return;

    // Tanpa paksa: jangan timpa pilihan manual user.
    if (!paksa && select.value && select.getAttribute('data-otomatis') !== '1') return;

    select.value = nilai;
    select.setAttribute('data-otomatis', '1');
    // Tandai bahwa change ini berasal dari kode, agar listener 'change' tidak
    // menganggapnya pilihan manual (yang akan menghapus flag otomatis).
    select.setAttribute('data-programatik', '1');
    select.dispatchEvent(new Event('change', { bubbles: true }));
    select.removeAttribute('data-programatik');
}

function selectPT(id, nama, kota, provinsi, jenis) {
    document.getElementById('pddikti-input').value = nama;
    document.getElementById('pddikti-id').value = id;
    document.getElementById('pddikti-dropdown').style.display = 'none';

    // Auto-fill provinsi & kota dari hasil PDDIKTI; dropdown ikut disinkronkan.
    sinkronWilayah(provinsi, kota);

    // Auto-fill jenis instansi: utamakan tebakan dari nama, lalu jatuh ke data
    // PDDikti bila tebakan tidak menghasilkan nilai. Selalu menimpa (paksa).
    var jenis = tebakJenisInstansi(nama);
    if (!jenis) jenis = petakanJenisPddikti(jenisData);
    isiJenisInstansi(jenis, true);

    var info = document.getElementById('pddikti-selected-info');
    info.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="#1d4ed8" stroke-width="2"/><path d="M9 12l2 2 4-4" stroke="#1d4ed8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Terverifikasi: <b>' + escHtml(nama) + '</b>' + (kota ? ' &mdash; ' + escHtml(kota) : '') + '</span>';
    info.style.display = 'flex';

    // Memilih PT dari PDDikti mengubah nilai secara programatik (tidak memicu
    // input/change), jadi daftar unit kerja harus dimuat eksplisit.
    muatUnitKerja();
}

function escHtml(s) {
    var d = document.createElement('div');
    d.textContent = s || '';
    return d.innerHTML;
}

// Close dropdown on outside click
document.addEventListener('click', function(e) {
    var wrap = document.getElementById('pddikti-wrap');
    var dd = document.getElementById('pddikti-dropdown');
    if (wrap && !wrap.contains(e.target)) {
        if (dd) dd.style.display = 'none';
    }
});

/* =================== FORM VALIDATION & AUTO-DRAFT =================== */
var DRAFT_STORAGE_KEY = 'kerjasama_mitra_draft_v1';

// Auto-save form inputs to localStorage
function saveDraft() {
    try {
        var form = document.getElementById('pjn-form');
        if (!form) return;
        var data = {};
        
        // Text, email, select, textarea
        var inputs = form.querySelectorAll('input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea');
        inputs.forEach(function(inp) {
            if (inp.name) data[inp.name] = inp.value;
        });

        // Bidang kerja sama (radio tunggal)
        var bidangTerpilih = form.querySelector('input[type="radio"][name="bidang"]:checked');
        if (bidangTerpilih) data['bidang'] = bidangTerpilih.value;

        // Radio
        var selectedRadio = form.querySelector('input[type="radio"][name="pembiayaan"]:checked');
        if (selectedRadio) data['pembiayaan'] = selectedRadio.value;

        localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(data));
    } catch (e) {
        console.warn('Draft save error:', e);
    }
}

// Restore draft from localStorage
function restoreDraft() {
    try {
        @if(session('ok'))
        localStorage.removeItem(DRAFT_STORAGE_KEY);
        return;
        @endif

        var saved = localStorage.getItem(DRAFT_STORAGE_KEY);
        if (!saved) return;
        var data = JSON.parse(saved);
        if (!data || typeof data !== 'object') return;

        var form = document.getElementById('pjn-form');
        if (!form) return;

        Object.keys(data).forEach(function(key) {
            if (key === 'bidang') {
                var rb = form.querySelector('input[type="radio"][name="bidang"][value="' + data[key] + '"]');
                if (rb) rb.checked = true;
            } else if (key === 'pembiayaan') {
                var rad = form.querySelector('input[type="radio"][name="pembiayaan"][value="' + data[key] + '"]');
                if (rad) rad.checked = true;
            } else if (key === 'organisasi') {
                // Dropdown unit dimuat async: simpan pilihan untuk dipulihkan
                // setelah daftar selesai dimuat (lihat pasangUnitKerjaBertingkat).
                var selOrg = document.getElementById('organisasi');
                if (selOrg && !selOrg.getAttribute('data-terpilih')) {
                    selOrg.setAttribute('data-terpilih', data[key]);
                }
            } else {
                var el = form.querySelector('[name="' + key + '"]');
                if (el && !el.value) {
                    el.value = data[key];
                }
            }
        });
    } catch (e) {
        console.warn('Draft restore error:', e);
    }
}

// Show field error message
function setFieldError(fieldEl, groupEl, msg) {
    if (fieldEl) fieldEl.classList.add('is-invalid');
    if (groupEl) groupEl.classList.add('pjn-group-invalid');

    var parent = groupEl
        ? (groupEl.closest('.pjn-field') || groupEl)
        : (fieldEl.closest('.pjn-field') || fieldEl.parentElement);
    if (!parent) return;

    var existingErr = parent.querySelector('.pjn-field-error');
    if (!existingErr) {
        var errDiv = document.createElement('div');
        errDiv.className = 'pjn-field-error';
        errDiv.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="#dc2626" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke="#dc2626" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="16" x2="12.01" y2="16" stroke="#dc2626" stroke-width="2" stroke-linecap="round"/></svg><span></span>';
        // Pesan selalu teks biasa, tidak pernah HTML.
        errDiv.querySelector('span').textContent = msg;
        parent.appendChild(errDiv);
    } else {
        var span = existingErr.querySelector('span');
        if (span) span.textContent = msg;
        else existingErr.textContent = msg;
    }
}

// Clear field error
function clearFieldError(fieldEl, groupEl) {
    if (fieldEl) fieldEl.classList.remove('is-invalid');
    if (groupEl) groupEl.classList.remove('pjn-group-invalid');

    var parent = groupEl
        ? (groupEl.closest('.pjn-field') || groupEl)
        : (fieldEl ? (fieldEl.closest('.pjn-field') || fieldEl.parentElement) : null);
    if (parent) {
        var existingErr = parent.querySelector('.pjn-field-error');
        if (existingErr) existingErr.remove();
    }
}

// Show floating toast alert
function showValidationToast(msg) {
    var existingToast = document.querySelector('.pjn-toast-alert');
    if (existingToast) existingToast.remove();

    var toast = document.createElement('div');
    toast.className = 'pjn-toast-alert';
    toast.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" style="flex-shrink:0;"><circle cx="12" cy="12" r="10" stroke="#fff" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke="#fff" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="16" x2="12.01" y2="16" stroke="#fff" stroke-width="2" stroke-linecap="round"/></svg><div>' + msg + '</div>';
    
    toast.onclick = function() { toast.remove(); };
    document.body.appendChild(toast);

    setTimeout(function() {
        if (toast.parentNode) {
            toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(20px)';
            setTimeout(function() { toast.remove(); }, 400);
        }
    }, 5500);
}

// Validate entire form
function validatePengajuanForm() {
    var form = document.getElementById('pjn-form');
    if (!form) return true;

    var errors = [];
    var firstErrorEl = null;

    // Helper to register error
    function reportErr(el, groupEl, msg) {
        setFieldError(el, groupEl, msg);
        errors.push({ el: el, groupEl: groupEl, msg: msg });
        if (!firstErrorEl) firstErrorEl = el || groupEl;
    }

    // 1. Instansi
    var instansi = document.getElementById('pddikti-input');
    if (!instansi || !instansi.value.trim()) {
        reportErr(instansi, null, 'Nama Perguruan Tinggi / Instansi wajib diisi');
    } else {
        clearFieldError(instansi, null);
    }

    // 2. Jenis Instansi
    var jenisInstansi = document.getElementById('jenis_instansi');
    if (!jenisInstansi || !jenisInstansi.value) {
        reportErr(jenisInstansi, null, 'Jenis Instansi wajib dipilih');
    } else {
        clearFieldError(jenisInstansi, null);
    }

    // 3. Organisasi / Fakultas — nilai final dari dropdown atau input manual.
    var unit = nilaiUnitKerja();
    if (unit.el && unit.el.hidden) {
        // Mode manual aktif tapi input masih tersembunyi: paksa tampil.
        unitModeManual(true);
    }
    if (!unit.el || !unit.nilai) {
        reportErr(unit.el, null, 'Unit Kerja / Divisi / Fakultas wajib diisi');
    } else if (unit.nilai.length > 255) {
        reportErr(unit.el, null, 'Unit Kerja / Divisi / Fakultas maksimal 255 karakter');
    } else {
        clearFieldError(unit.el, null);
    }

    // 4. Provinsi
    var prov = document.getElementById('provinsi');
    if (!prov || !prov.value) {
        reportErr(prov, null, 'Provinsi wajib dipilih');
    } else {
        clearFieldError(prov, null);
    }

    // 5. Kota / Kabupaten (bergantung pada provinsi terpilih)
    var kota = document.getElementById('kota');
    if (!kota || kota.disabled || !kota.value.trim()) {
        reportErr(kota, null, 'Kota / Kabupaten wajib dipilih setelah provinsi');
    } else {
        clearFieldError(kota, null);
    }

    // 6. Alamat
    var alamat = document.getElementById('alamat');
    if (!alamat || !alamat.value.trim()) {
        reportErr(alamat, null, 'Alamat lengkap instansi wajib diisi');
    } else {
        clearFieldError(alamat, null);
    }

    // 7. PIC
    var pic = document.getElementById('pic');
    var jabatan = document.getElementById('jabatan_pic');
    var picVal = pic ? pic.value.trim() : '';
    if (!picVal) {
        reportErr(pic, null, 'Nama lengkap PIC wajib diisi');
    } else if (picVal.length > 100) {
        reportErr(pic, null, 'Nama lengkap PIC maksimal 100 karakter');
    } else if (!POLA_NAMA.test(picVal)) {
        reportErr(pic, null, 'Nama lengkap PIC hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan strip');
    } else {
        clearFieldError(pic, null);
    }

    var jabVal = jabatan ? jabatan.value.trim() : '';
    if (jabVal.length > 100) {
        reportErr(jabatan, null, 'Jabatan PIC maksimal 100 karakter');
    } else if (jabVal && !POLA_NAMA.test(jabVal)) {
        reportErr(jabatan, null, 'Jabatan PIC hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan strip');
    } else {
        clearFieldError(jabatan, null);
    }

    // 8. Email PIC
    var email = document.getElementById('email');
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var emailVal = email ? email.value.trim() : '';
    if (!emailVal) {
        reportErr(email, null, 'Email resmi PIC wajib diisi');
    } else if (!emailRegex.test(emailVal)) {
        reportErr(email, null, 'Format email tidak valid (contoh: pic@instansi.ac.id)');
    } else if (!domainEmailDiizinkan(emailVal)) {
        reportErr(email, null, 'Domain email tidak diizinkan. Gunakan Gmail, Yahoo, atau email kampus (.ac.id)');
    } else {
        clearFieldError(email, null);
    }

    // 9. Telepon / WA
    var telp = document.getElementById('telp');
    var telpVal = telp ? telp.value.trim() : '';
    if (!telpVal) {
        reportErr(telp, null, 'Nomor telepon / WhatsApp PIC wajib diisi');
    } else if (!POLA_TELEPON.test(telpVal)) {
        reportErr(telp, null, 'Nomor telepon / WhatsApp PIC hanya boleh berisi angka, 9 sampai 15 digit');
    } else {
        clearFieldError(telp, null);
    }

    // 10. Bidang Kerja Sama (radio, wajib satu)
    var bidangDipilih = form.querySelector('input[type="radio"][name="bidang"]:checked');
    var bidangGroup = form.querySelector('.pjn-bidang-group');
    if (!bidangDipilih) {
        reportErr(null, bidangGroup, 'Pilih bidang kerja sama yang diminati');
    } else {
        clearFieldError(null, bidangGroup);
    }

    // 11. Metode Pelatihan
    var metode = document.getElementById('metode_pelatihan');
    if (!metode || !metode.value) {
        reportErr(metode, null, 'Metode pelatihan wajib dipilih');
    } else {
        clearFieldError(metode, null);
    }

    // 12. Pembiayaan (Radio)
    var pembiayaanSelected = form.querySelector('input[type="radio"][name="pembiayaan"]:checked');
    var pembiayaanGroup = form.querySelector('.pjn-pembiayaan-group');
    if (!pembiayaanSelected) {
        reportErr(null, pembiayaanGroup, 'Skema pembiayaan (APBD / APBN / Cost Sharing) wajib dipilih');
    } else {
        clearFieldError(null, pembiayaanGroup);
    }

    if (errors.length > 0) {
        // Scroll smoothly to first error element
        if (firstErrorEl) {
            var card = firstErrorEl.closest ? firstErrorEl.closest('.pjn-card') : null;
            var stepIdx = ['pjn-step-1', 'pjn-step-2', 'pjn-step-3'].indexOf(card ? card.id : '');
            if (stepIdx !== -1) pjnSetStep(stepIdx);

            firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (typeof firstErrorEl.focus === 'function') {
                setTimeout(function() { firstErrorEl.focus({ preventScroll: true }); }, 400);
            }
        }
        showValidationToast('Mohon lengkapi ' + errors.length + ' data yang bertanda merah sebelum mengirim pengajuan.');
        return false;
    }

    return true;
}

/* =================== STEP INDICATOR SYNC =================== */
var pjnCurrentStep = 0;

function pjnSetStep(idx) {
    pjnCurrentStep = idx;
    pjnUpdateSteps();
}

function pjnSetupSteps() {
    var cards = ['pjn-step-1', 'pjn-step-2', 'pjn-step-3']
        .map(function (id) { return document.getElementById(id); })
        .filter(Boolean);
    if (cards.length === 0) return;

    // Klik penanda: gulir ke bagian terkait
    document.querySelectorAll('.pjn-step[data-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-target'));
            if (!target) return;
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            var firstField = target.querySelector('input, select, textarea');
            if (firstField) setTimeout(function () { firstField.focus({ preventScroll: true }); }, 450);
        });
    });

    // Sinkron saat menggulir: bagian teratas di viewport jadi penanda aktif
    if (!('IntersectionObserver' in window)) return;
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            var idx = cards.indexOf(entry.target);
            if (idx !== -1) pjnSetStep(idx);
        });
    }, { rootMargin: '-110px 0px -55% 0px', threshold: 0 });
    cards.forEach(function (c) { observer.observe(c); });
}

/* =================== STATUS LANGKAH DARI ISIAN =================== */
// Satu langkah dianggap lengkap bila SEMUA field wajib di dalamnya terisi.
var PJN_STEP_RULES = [
    { card: 'pjn-step-1', fields: ['pddikti-input', 'jenis_instansi', 'organisasi', 'kota', 'provinsi', 'alamat'] },
    { card: 'pjn-step-2', fields: ['pic', 'email', 'telp'] },
    { card: 'pjn-step-3', fields: ['metode_pelatihan'], groups: ['.pjn-bidang-group', '.pjn-jenisberkas-group', '.pjn-pembiayaan-group'] }
];

// True bila halaman ini dirender setelah pengajuan berhasil dikirim.
var PJN_SELESAI = @json($pengajuanSelesai);

function pjnStepFilled(idx) {
    // Pengajuan sudah terkirim: semua langkah lengkap, penanda tetap centang.
    if (PJN_SELESAI) return true;

    var rule = PJN_STEP_RULES[idx];
    if (!rule) return false;

    var filled = rule.fields.every(function (id) {
        // Organisasi memakai nilai final (dropdown atau input manual).
        if (id === 'organisasi') return nilaiUnitKerja().nilai.length > 0;
        var el = document.getElementById(id);
        if (!el) return false;
        var val = String(el.value || '').trim();
        if (el.type === 'email') return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val) && domainEmailDiizinkan(val);
        if (id === 'telp') return POLA_TELEPON.test(val);
        return val.length > 0;
    });

    (rule.groups || []).forEach(function (sel) {
        var group = document.querySelector(sel);
        if (!group) return;
        var any = group.querySelectorAll('input:checked').length > 0;
        filled = filled && any;
    });

    return filled;
}

// Perbarui penanda: centang untuk langkah lengkap, nomor untuk yang belum/tergulir.
function pjnUpdateSteps() {
    var viewing = pjnCurrentStep;
    PJN_STEP_RULES.forEach(function (rule, i) {
        var el = document.getElementById(['step-ind-1', 'step-ind-2', 'step-ind-3'][i]);
        if (!el) return;
        var done = pjnStepFilled(i);
        el.classList.toggle('done', done);
        el.classList.toggle('active', i === viewing);
        el.setAttribute('aria-label', 'Langkah ' + (i + 1) + ': ' + el.querySelector('.pjn-step-label').textContent + (done ? ' (lengkap)' : ' (belum lengkap)'));
    });
    for (var l = 1; l <= 2; l++) {
        var line = document.getElementById('step-line-' + l);
        if (line) line.classList.toggle('done', pjnStepFilled(l - 1));
    }
}

/* =================== WILAYAH BERTINGKAT (PROVINSI → KOTA) =================== */
// Data ditanam di halaman dari resources/data/wilayah.json (App\Support\Wilayah),
// jadi tidak ada unduhan tambahan saat runtime.
var WILAYAH_DATA = @json($wilayah);
var WILAYAH_LABEL_KOSONG = '-- Pilih Kota / Kabupaten --';

function wilayahStatus(teks) {
    var s = document.getElementById('wilayah-status');
    if (s) s.textContent = teks;
}

function isiDropdownKota(namaProvinsi, pilihan) {
    var kota = document.getElementById('kota');
    if (!kota) return;

    var daftar = (namaProvinsi && WILAYAH_DATA[namaProvinsi]) ? WILAYAH_DATA[namaProvinsi] : [];

    while (kota.options.length > 0) kota.remove(0);

    var kosong = document.createElement('option');
    kosong.value = '';
    kosong.textContent = daftar.length > 0 ? WILAYAH_LABEL_KOSONG : '-- Provinsi belum dipilih --';
    kota.appendChild(kosong);

    daftar.forEach(function (nama) {
        var opt = document.createElement('option');
        opt.value = nama;
        opt.textContent = nama;
        kota.appendChild(opt);
    });

    kota.disabled = daftar.length === 0;
    kota.value = (pilihan && daftar.indexOf(pilihan) !== -1) ? pilihan : '';

    wilayahStatus(daftar.length > 0
        ? daftar.length + ' kota/kabupaten dimuat untuk ' + namaProvinsi + '.'
        : 'Pilih provinsi untuk memuat kota/kabupaten.');
}

function sinkronWilayah(provinsi, kota) {
    var prov = document.getElementById('provinsi');
    if (!prov) return;

    var cocok = '';
    Array.prototype.slice.call(prov.options).forEach(function (opt) {
        if (cocok) return;
        var nilai = opt.value.toLowerCase();
        var cari = String(provinsi || '').toLowerCase().trim();
        if (nilai && cari && (nilai === cari || nilai.indexOf(cari) !== -1 || cari.indexOf(nilai) !== -1)) {
            cocok = opt.value;
        }
    });

    // Hanya isi otomatis bila belum ada provinsi terpilih.
    if (!prov.value && cocok) prov.value = cocok;

    isiDropdownKota(prov.value, kota || '');
}

// Ketik-untuk-mencari pada <select> provinsi (native, tanpa pustaka).
function pasangCariProvinsi() {
    var prov = document.getElementById('provinsi');
    if (!prov) return;

    var buffer = '';
    var timer = null;

    prov.addEventListener('keydown', function (e) {
        if (e.key.length !== 1 && e.key !== 'Backspace') return;
        if (e.ctrlKey || e.metaKey || e.altKey) return;

        buffer = e.key === 'Backspace' ? '' : buffer + e.key.toLowerCase();
        if (buffer.length === 0 || buffer.length > 3) { buffer = ''; return; }
        if (e.key.length === 1) e.preventDefault();

        clearTimeout(timer);
        timer = setTimeout(function () { buffer = ''; }, 1200);

        var opsi = Array.prototype.slice.call(prov.options);
        if (buffer.length === 1) {
            var awal = opsi.findIndex(function (opt) {
                return opt.value && opt.value.toLowerCase().charAt(0) === buffer;
            });
            if (awal !== -1) {
                prov.selectedIndex = awal;
                prov.dispatchEvent(new Event('change', { bubbles: true }));
            }
            return;
        }

        var cocok = opsi.findIndex(function (opt) {
            return opt.value && opt.value.toLowerCase().indexOf(buffer) === 0;
        });
        if (cocok !== -1) {
            prov.selectedIndex = cocok;
            prov.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
}

function pasangWilayahBertingkat() {
    var prov = document.getElementById('provinsi');
    var kota = document.getElementById('kota');
    if (!prov || !kota) return;

    // Keadaan awal: hormati nilai old() setelah validasi gagal.
    isiDropdownKota(prov.value, kota.getAttribute('data-terpilih') || kota.value);
    pasangCariProvinsi();

    prov.addEventListener('change', function () {
        // Provinsi berubah: kota selalu direset agar tidak ada kombinasi palsu.
        isiDropdownKota(prov.value, '');
        if (kota.value) kota.value = '';
        pjnUpdateSteps();
    });

    kota.addEventListener('change', function () {
        if (kota.value) clearFieldError(kota, null);
        pjnUpdateSteps();
    });
}

/* =================== UNIT KERJA BERTINGKAT (INSTANSI → UNIT) =================== */
var UNIT_ISIAN_SENDIRI = '__custom__';
var UNIT_LABEL_KOSONG = '-- Pilih Instansi Terlebih Dahulu --';
var unitTimeout = null;
var unitSeq = 0;

function unitStatus(teks) {
    var hint = document.getElementById('organisasi-hint');
    if (hint) hint.textContent = teks;
}

// Mode manual: sembunyikan dropdown, tampilkan input teks + tombol kembali.
function unitModeManual(aktif) {
    var sel = document.getElementById('organisasi');
    var custom = document.getElementById('organisasi-custom');
    var kembali = document.getElementById('organisasi-kembali');
    if (!sel || !custom || !kembali) return;

    if (aktif) {
        sel.hidden = true;
        sel.required = false;
        custom.hidden = false;
        custom.required = true;
        kembali.hidden = false;
        custom.focus();
    } else {
        sel.hidden = false;
        sel.required = true;
        custom.hidden = true;
        custom.required = false;
        kembali.hidden = true;
    }
}

// Isi dropdown unit. `pilihan` = nilai yang ingin dipulihkan (old()/draft).
function isiDropdownUnit(daftar, pilihan) {
    var sel = document.getElementById('organisasi');
    if (!sel) return;

    while (sel.options.length > 0) sel.remove(0);

    var kosong = document.createElement('option');
    kosong.value = '';
    kosong.textContent = '-- Pilih Unit Kerja / Divisi / Fakultas --';
    sel.appendChild(kosong);

    (daftar || []).forEach(function (nama) {
        var opt = document.createElement('option');
        opt.value = nama;
        opt.textContent = nama;
        sel.appendChild(opt);
    });

    // Opsi "Isi sendiri" SELALU paling bawah.
    var custom = document.createElement('option');
    custom.value = UNIT_ISIAN_SENDIRI;
    custom.textContent = 'Isi sendiri…';
    sel.appendChild(custom);

    sel.disabled = false;

    if (pilihan && pilihan !== UNIT_ISIAN_SENDIRI && (daftar || []).indexOf(pilihan) !== -1) {
        sel.value = pilihan;
    } else if (pilihan === UNIT_ISIAN_SENDIRI) {
        sel.value = UNIT_ISIAN_SENDIRI;
        unitModeManual(true);
    } else {
        sel.value = '';
    }
}

// Kosongkan + nonaktifkan dropdown (instansi berubah/kosong).
function resetDropdownUnit() {
    var sel = document.getElementById('organisasi');
    if (!sel) return;

    while (sel.options.length > 0) sel.remove(0);
    var kosong = document.createElement('option');
    kosong.value = '';
    kosong.textContent = UNIT_LABEL_KOSONG;
    sel.appendChild(kosong);
    sel.disabled = true;
    sel.value = '';

    var custom = document.getElementById('organisasi-custom');
    if (custom) custom.value = '';
    unitModeManual(false);
}

// Muat daftar unit dari endpoint sesuai instansi terpilih/terketik.
function muatUnitKerja() {
    var instansi = document.getElementById('pddikti-input');
    var jenis = document.getElementById('jenis_instansi');
    var sel = document.getElementById('organisasi');
    var spinner = document.getElementById('organisasi-spinner');
    if (!instansi || !sel) return;

    var nama = (instansi.value || '').trim();
    var id = (document.getElementById('pddikti-id') || {}).value || '';
    var jenisVal = jenis ? jenis.value : '';

    clearTimeout(unitTimeout);

    // Setiap pemanggilan membatalkan respons lama yang belum tiba.
    var seq = ++unitSeq;

    if (nama.length < 2) {
        resetDropdownUnit();
        unitStatus('Pilih instansi dulu; daftar unit kerja akan dimuat otomatis.');
        return;
    }

    // Kosongkan nilai lama segera: ganti instansi = ganti daftar unit, dan
    // pilihan/isi manual lama tidak boleh tertinggal selama data dimuat.
    var nilaiLama = sel.getAttribute('data-terpilih') || '';
    sel.setAttribute('data-terpilih', '');
    var customAwal = document.getElementById('organisasi-custom');
    if (customAwal) customAwal.value = '';
    resetDropdownUnit();
    unitModeManual(false);

    if (spinner) spinner.style.display = 'flex';

    // Debounce singkat agar tidak memanggil API tiap ketikan huruf.
    unitTimeout = setTimeout(function () {
        var url = '/api/pddikti/unit-kerja?nama=' + encodeURIComponent(nama) +
            '&jenis=' + encodeURIComponent(jenisVal) +
            (id ? '&id=' + encodeURIComponent(id) : '');

        fetch(url, { signal: AbortSignal.timeout(5000) })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (seq !== unitSeq) return; // respons usang, abaikan
                if (spinner) spinner.style.display = 'none';

                var daftar = (res && res.data) ? res.data : [];
                if (res && res.nilai_isian_sendiri) UNIT_ISIAN_SENDIRI = res.nilai_isian_sendiri;

                isiDropdownUnit(daftar, nilaiLama);
                unitStatus(daftar.length + ' unit kerja dimuat. Pilih salah satu atau "Isi sendiri".');
                pjnUpdateSteps();
            })
            .catch(function () {
                if (seq !== unitSeq) return;
                if (spinner) spinner.style.display = 'none';
                // Endpoint gagal: kosongkan daftar tapi tetap tawarkan "Isi sendiri".
                isiDropdownUnit([], '');
                unitStatus('Daftar unit tidak tersedia. Pilih "Isi sendiri" untuk mengetik manual.');
            });
    }, 350);
}

function pasangUnitKerjaBertingkat() {
    var sel = document.getElementById('organisasi');
    var custom = document.getElementById('organisasi-custom');
    var kembali = document.getElementById('organisasi-kembali');
    var instansi = document.getElementById('pddikti-input');
    var jenis = document.getElementById('jenis_instansi');
    if (!sel || !instansi) return;

    // Keadaan awal: bila ada old()/draft untuk unit, muat daftar lalu pulihkan
    // (nilai dipulihkan dari atribut data-terpilih di dalam muatUnitKerja).
    if ((instansi.value || '').trim().length >= 2) {
        muatUnitKerja();
    } else {
        resetDropdownUnit();
    }

    // Ganti instansi (ketik atau pilih) → muat ulang daftar unit.
    instansi.addEventListener('change', muatUnitKerja);
    instansi.addEventListener('input', muatUnitKerja);
    if (jenis) jenis.addEventListener('change', muatUnitKerja);

    // Pilih opsi: "Isi sendiri" → mode manual; selain itu kembali ke dropdown.
    sel.addEventListener('change', function () {
        if (sel.value === UNIT_ISIAN_SENDIRI) {
            unitModeManual(true);
        } else {
            unitModeManual(false);
            if (sel.value) clearFieldError(sel, null);
        }
        pjnUpdateSteps();
    });

    // Tombol kembali ke daftar.
    if (kembali) {
        kembali.addEventListener('click', function () {
            sel.value = '';
            if (custom) custom.value = '';
            unitModeManual(false);
            sel.focus();
            pjnUpdateSteps();
        });
    }

    // Ketik manual → status langkah ikut berubah.
    if (custom) custom.addEventListener('input', function () {
        if (custom.value.trim()) clearFieldError(custom, null);
        pjnUpdateSteps();
    });
}

// Nilai unit kerja final untuk dikirim: teks dropdown, atau input manual.
function nilaiUnitKerja() {
    var sel = document.getElementById('organisasi');
    var custom = document.getElementById('organisasi-custom');
    if (!sel) return { el: null, nilai: '' };

    if (sel.value === UNIT_ISIAN_SENDIRI) {
        return { el: custom, nilai: custom ? (custom.value || '').trim() : '' };
    }
    return { el: sel, nilai: (sel.value || '').trim() };
}

// Real-time input error clearing & draft auto-save
document.addEventListener('DOMContentLoaded', function() {
    restoreDraft();
    pasangWilayahBertingkat();
    pasangUnitKerjaBertingkat();
    pjnSetupSteps();
    pjnUpdateSteps();

    var form = document.getElementById('pjn-form');
    if (!form) return;

    form.addEventListener('input', function(e) {
        var el = e.target;
        // Nomor telepon: buang semua karakter non-angka (mengetik maupun tempel).
        if (el && el.id === 'telp') {
            el.value = el.value.replace(/[^0-9]/g, '');
        }
        if (el && el.value && el.value.trim().length > 0) {
            clearFieldError(el, null);
        }
        pjnUpdateSteps();
        saveDraft();
    });

    form.addEventListener('change', function(e) {
        var el = e.target;
        if (el) {
            if (el.id === 'provinsi') {
                // Perubahan provinsi sudah ditangani pasangWilayahBertingkat().
            } else if (el.id === 'jenis_instansi') {
                // Pilihan manual user: jangan ditimpa deteksi otomatis nanti.
                // Abaikan change yang dipicu isiJenisInstansi (programatik).
                if (el.getAttribute('data-programatik') !== '1') {
                    el.setAttribute('data-otomatis', '0');
                }
                if (el.value) clearFieldError(el, null);
            } else if (el.type === 'radio' && el.name === 'bidang') {
                var bidangGroup = form.querySelector('.pjn-bidang-group');
                clearFieldError(null, bidangGroup);
            } else if (el.type === 'radio' && el.name === 'pembiayaan') {
                var pembiayaanGroup = form.querySelector('.pjn-pembiayaan-group');
                clearFieldError(null, pembiayaanGroup);
            } else if (el.value) {
                clearFieldError(el, null);
            }
        }
        pjnUpdateSteps();
        saveDraft();
    });

    // Form submit listener
    form.addEventListener('submit', function(e) {
        if (!validatePengajuanForm()) {
            e.preventDefault();
            return false;
        }

        // Kirim nilai final unit kerja lewat satu field `organisasi`:
        // pilihan dropdown, atau teks "Isi sendiri". Input manual dikosongkan
        // namanya agar tidak ikut terkirim ganda.
        var unit = nilaiUnitKerja();
        var sel = document.getElementById('organisasi');
        var custom = document.getElementById('organisasi-custom');
        if (sel && custom) {
            var opsi = document.createElement('option');
            opsi.value = unit.nilai;
            opsi.textContent = unit.nilai;
            opsi.selected = true;
            sel.appendChild(opsi);
            sel.disabled = false;
            sel.required = false;
            custom.setAttribute('name', '');
        }

        var btn = document.getElementById('btn-submit');
        var txt = document.getElementById('btn-text');
        if (btn) {
            btn.disabled = true;
            if (txt) txt.textContent = 'Mengirim Pengajuan...';
            btn.style.opacity = '0.85';
            btn.style.pointerEvents = 'none';
        }
    });
});
</script>
@endsection
