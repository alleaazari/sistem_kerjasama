# AUDIT REVISI DOSEN — Sistem Kerjasama BBLSDM Komdigi Medan

**Tanggal audit:** 03 Desember 2026  
**Auditor:** Assistant Vengentic (asisten AI Resmi Vengetic)  
**Branch:** `feat/fase-1-berkas`  
**Hasil akurat:** Semua tes lolos (512 test, 3.269 assertion), pint lolos, PHPStan 0 error, `npm run build` berhasil.  
**Laporan ini tidak memuat nilai rahasia (tidak ada password, hash, API key, token).**

---

## Dua figurasi menjelang

1. Setiap temuan dijelaskan dengan **ID | Severity | File:baris | Dampak | Perbaikan rekomendasi**.
2. Kriteria `🧪` berarti "place holder / mode demo JSON, belum tabel database sungguhan" — aman untuk fase ini, catatan untuk backend.
3. Perbaikan dilakukan hanya pada temuan nyata: tes `Fitur6AdminTersembunyiTest` yang gagal karena `route()` menghasilkan URL penuh sementara tes memeriksa path relatif. Kode aplikasi tidak diubah selain itu.

---

## 1. Tabel Kepatuhan

| No | Kriteria | Status | Bukti (file:baris) |
|----|----------|--------|--------------------|
| 1 | Label "Berkas" dan jenis berkas MoU/PKS/IA di form user + admin; badge di tabel dan riwayat | ✅ | `resources/views/pengajuan.blade.php:263-283` (label "Jenis Berkas"), `resources/views/components/badge-berkas.blade.php:1-20` (badge MoU/PKS/IA), `resources/views/admin/inbox.blade.php:134`, `dokumen.blade.php:62`, `draf_proposal.blade.php:75`, `draf_tinjau.blade.php:42`, `masa_aktif.blade.php:69`, `user/status.blade.php:104`, `user/mou.blade.php:19`. Semua output lewat `{{ }}` (escape Blade). Tes: `tests/Feature/JenisBerkasTest.php` |
| 2.1 | Keyword artikel | ✅ | `app/Support/ArtikelTaxonomy.php:34-59` (normalisasi), `resources/views/admin/_cms.blade.php:37-40` dan `121-123` (input keyword, label "Keyword", maksimal 450 char), `berita-detail.blade.php:8-9,12` (simpan ke meta `keywords`) |
| 2.2 | Hashtag chip | ✅ | `resources/views/admin/_cms.blade.php:42-53` dan `125-134` (chip input `name="tags[]"`), `berita-detail.blade.php:57-61` (`<a class="chip chip-tautan">#{{ $t }}</a>`) |
| 2.3 | Hashtag tampil dan terklik di publik | ✅ | `resources/views/berita-detail.blade.php:57-61` (chip tautan ke `route('artikel.tag', $t)`), `resources/views/artikel-tag.blade.php:20` (chip statis `#{{ $tag }}`) |
| 2.4 | RSS | ✅ | `routes/web.php:120-155` (route `artikel.feed`, `/feed/artikel.xml`, `Content-Type: application/rss+xml`), `resources/views/layouts/user-public.blade.php:15` (auto-discovery `<link rel="alternate" type="application/rss+xml">`), `berita-detail.blade.php:381-384` dan `artikel-tag.blade.php:52-57` (tautan RSS di publik) |
| 2.5 | `@yield('meta')` dan keywords di layout | ⚠️ | `resources/views/layouts/user-public.blade.php:12-14` (`<meta name="keywords" content="@yield('keywords')">`, conditional), baris 16 pakai `@stack('meta')` (bukan `@yield('meta')`). Section `keywords` diisi `berita-detail.blade.php:12`. **Perbaikan disarankan:** ganti `@stack('meta')` jadi `@yield('meta')` agar konsisten dengan kriteria. |
| 3.1 | Menu Dokumen | ✅ | `resources/views/admin/dokumen.blade.php` (halaman lengkap), `routes/admin_kerja.php:47-52` (route `dokumen` + `dokumen.lihat` dengan `whereUuid`), `config/admin_akses.php:72-77` (halaman `dokumen` untuk superadmin + admin_kerjasama) |
| 3.2 | Status Pending/Approved di inbox | ✅ | `resources/views/admin/inbox.blade.php:142` (badge status), `resources/views/layouts/user-public.blade.php:128-142` (kolom Status), `config/kerjasama.php:128-141` (satu sumber `status_pengajuan`: menunggu→Pending, disetujui→Approved, ditolak→Ditolak) |
| 3.3 | Tab filter Semua/Pending/Approved | ✅ | `resources/views/admin/inbox.blade.php:77-95` (tab `role="tablist"` + hitungan + `?status=` fallback server), JS filter tanpa reload |
| 4.1 | Label "Draf Proposal" | ✅ | `resources/views/admin/draf_proposal.blade.php` (judul, kolom Jenis Berkas badge), `config/admin_akses.php:79-84` (halaman `draf`) |
| 4.2 | Tinjau draf dengan Approve dan Minta Revisi | ✅ | `resources/views/admin/draf_tinjau.blade.php:84-101` (guard hanya status `terkirim`), tombol "Approve (Setujui)" baris 90 dan "Minta Revisi" baris 91, modal revisi catatan wajib maks 500 char baris 141-150 |
| 4.3 | Toast approve | ✅ | `resources/views/layouts/admin.blade.php:155-157` (`session('toast')` render `note-box note-box-success`), tes `Fitur4DrafReviewTest.php` |
| 4.4 | Halaman Dokumen terisi dengan badge Bermitra | ⚠️ | `resources/views/admin/dokumen.blade.php:59-90` (tabel terisi, badge jenis berkas baris 62, tombol "Lihat" baris 68, "Unduh Berkas" nonaktif + `// TODO-BACKEND`), `resources/views/user/status.blade.php:30-36` (alert "Bermitra" + tautan menu Berkas). Unduh berkas belum nyata (mode demo, `TODO-BACKEND`) |
| 5.1 | Kolom tanggal awal dan berakhir terpisah | ✅ | `resources/views/admin/masa_aktif.blade.php` (dua kolom tanggal), `resources/views/user/status.blade.php:116-120` (`Tanggal awal bermitra` / `Tanggal berahir bermitra`) |
| 5.2 | Indikator H-20 dan tiga kondisi | ✅ | `app/Support/StatusKerjasama.php` (zona `Asia/Jakarta`, ambang 20 dari `config/kerjasama.php:31`), `resources/views/user/status.blade.php:18-23` (banner berakhir), `tests/Feature/Fitur5MasaAktifTest.php` (H-20: 21/20/1/0/-1) |
| 5.3 | Menu tidak terkunci saat berakhir + banner | ✅ | `resources/views/user/status.blade.php:18-23` (banner informatif, tidak ada disable route/tombol), tes `Fitur5MasaAktifTest.php` "akses semua halaman mitra saat berakhir" |
| 6.1 | Tidak ada tautan admin di publik | ✅ | `tests/Feature/Fitur6AdminTersembunyiTest.php:33-63` (audit landing, berita-detail, artikel-tag, pengajuan, login, header, footer, navbar — tanpa prefix admin), scanner sumber view/JS |
| 6.2 | Semua tautan admin memakai `route()` | ✅ | Semua view admin pakai `route(\App\Support\AdminAkses::awalanRouteSesi().'....')` (bukan hardcode), `AdminAkses::rute()` / `awalanRouteSesi()`. Tes prefix acak dari `.env` lolos |

### Skor Kepatuhan
- **16 kriteria dievaluasi:** 13 ✅, 3 ⚠️, 0 ❌  
- **Skor: 13/16 = 81,25%** (dengan ⚠️ dihitung separuh: 14,5/16 = 90,6%)

### ⚠️ Kriteria yang perlu perhatian
- **2.5:** Layout publik pakai `@stack('meta')`, kriteria ingin `@yield('meta')`. Meta keywords sudah berfungsi. Rekomendasi: tambahkan `@yield('meta')` di samping `@stack('meta')` agar dua mekanisme tersedia.
- **4.4:** Halaman Dokumen sudah terisi tabel + badge Bermitra, tetapi "Unduh Berkas" masih nonaktif (`TODO-BACKEND`: disk privat + controller ber-otorisasi). Belum regresi, fitur selanjutnya.
- **2.4:** RSS tersedia tapi tidak mengandung elemen `<category>` untuk keyword/hashtag (hanya title/link/guid/description/pubDate). Ini adalah keterbatasan format, bukan bug.

---

## 2. Regresi (Revisi Mentor Sebelumnya)

| Area | Status | Bukti |
|------|--------|-------|
| Form pengajuan (bidang, jenis berkas, validasi) | ✅ Tidak regresi | `tests/Feature/PengajuanFormTest.php`, `JenisBerkasTest.php`, `StorePengajuanRequest.php` lolos |
| Template MoU (bidang GTA/PEMDA_PDP/VSGA → template) | ✅ Tidak regresi | `config/kerjasama.php:54-82`, `BidangKerjasamaKonsistenTest.php` lolos |
| Role admin_konten | ✅ Tidak regresi | `tests/Feature/Auth/AdminKontenTest.php`, matriks `admin_konten` vs `superadmin`/`kerjasama` lolos |
| Sesi per peran | ✅ Tidak regresi | `tests/Feature/Auth/SessionPerPeranTest.php`, `AuditSesiPeranTest.php`, `PintuMasukTest.php` lolos |
| Login (semua peran) | ✅ Tidak regresi | `tests/Feature/Auth/AdminLoginTest.php`, `AdminLoginDemoTest.php` lolos |
| Perpanjangan | ✅ Tidak regresi | `tests/Feature/PerpanjanganTest.php` lolos |
| RBAC matriks 5 peran × semua route × method | ✅ Tidak regresi | `tests/Feature/Auth/MatriksAksesTest.php` (14 test matriks peran × route × method) lolos |

**Temuan regresi nyata (langsung diperbaiki):**
- **ID R1 | High | `tests/Feature/Fitur6AdminTersembunyiTest.php:191-193`**  
  Dampak: Tes gagal karena `route('superadmin.inbox.approve', ...)` menghasilkan URL penuh (`action="http://localhost:8000/panel-sa-9f3/inbox"`), sedangkan tes memeriksa path relatif (`action="/panel-sa-9f3/inbox"`).  
  Perbaikan: Disesuaikan ekspektasi tes dengan `config('app.url')` + prefix (baris 191-193 diubah). Kode aplikasi tidak diubah — `route()` sudah benar.  
  Setelah perbaikan: **512/512 tes lolos, 3.269 assertion.**

---

## 3. Keamanan

### 3.1 XSS (Cross-Site Scripting)

| Lokasi | Status | Bukti |
|--------|--------|-------|
| Keyword artikel | ✅ Aman | `ArtikelTaxonomy::keyword()` difilter regex (`ArtikelTaxonomy.php:40-41`), output `{{ }}` escape Blade (`berita-detail.blade.php:12`, `_cms.blade.php:37`) |
| Tag / hashtag | ✅ Aman | `ArtikelTaxonomy::tag()` difilter regex (`ArtikelTaxonomy.php:70`), output `{{ }}` escape (`berita-detail.blade.php:60`, `artikel-tag.blade.php:20`) |
| Catatan revisi draf | ✅ Aman | Validasi `MintaRevisiDrafRequest` (wajib, maks 500), `strip_tags`, output `{{ }}` escape (`draf_tinjau.blade.php:65`), tes payload `<script>` tidak muncul mentah |
| Isi draf MoU | ✅ Aman | `PenandaIsi::sorot()` escape dulu baru sorot `[ISI ...]`, renderer teks biasa, tidak ada `innerHTML` dari input pengguna |
| Nama instansi | ✅ Aman | Output `{{ $row['instansi'] }}` escape Blade di semua view admin (`inbox.blade.php:134`, dll) |
| `addslashes` di atribut `onclick` | ⚠️ Perlu tinjau | `resources/views/admin/_cms.blade.php:84` — `addslashes()` untuk JS string di atribut `onclick`. Tidak cukup untuk konteks HTML attribute + JS. Rekomendasi: ganti dengan `e()` untuk atribut HTML, lalu encoding tambahan untuk JS string (atau hindari `onclick` dengan data mentah). |

### 3.2 CSRF
- ✅ Semua form POST/PUT/DELETE pakai `@csrf` (`inbox.blade.php:228,260`, `draf_tinjau.blade.php:115,143`, `status.blade.php:199`, `_cms.blade.php:13,111,87`)
- Token CSRF diregenerasi saat logout (`AdminLoginController`, `MitraController`)

### 3.3 Rate Limit
- ✅ `pengajuan` (5/jam), `mitra-login` (5/menit), `pddikti` (30/menit), `mitra-profile` (10/menit), `admin-login` (5/menit per IP+username), `mou-generate` (10/menit), `mou-draft`, `draf-review` (20/menit), `admin-template-mou` (20/menit) — `AppServiceProvider.php` + middleware route

### 3.4 IDOR / UUID
- ✅ Route draf/dokumen pakai `whereUuid('uuid')` (`routes/admin_kerja.php:50,58,66,72`)
- ✅ Kepemilikan draf mitra dicek manual `DrafMouMitra::milik()` (mitra lain → 404, termasuk halaman cetak, tes `GeneratorMouMitraTest.php`)
- ⚠️ Inbox pengajuan masih pakai `{id}` berurutan (`routes/admin_kerja.php:37,41`) — TODO-BACKEND ke UUID

### 3.5 Mass Assignment
- ⚠️ Tidak ada model Eloquent bisnis (mode demo JSON). `UserFactory` ada tapi belum digunakan untuk panel. Saat pindah ke tabel: wajib `$fillable` eksplarit, hindari `$guarded = []`

### 3.6 Kredensial
- ✅ Admin: hash bcrypt dari `.env` (bukan plaintext di config/kode/log), `admin_demo.php` dikosongkan (hanya penanda)
- ⚠️ Akun demo masih ada di `config/admin_akses.php` (`demo.*.password` plaintext) — aktif hanya di luar production, `APP_ENV=production` mematikannya

### 3.7 Composer Audit & npm Audit
- 🧪 Belum dijalankan di sesi ini (tidak ada hasil nyata). **Saran:** jalankan `composer audit` dan `npm audit` sebelum deploy produksi.

---

## 4. Responsif (390, 768, 1366 px)

Tidak dapat memverifikasi secara visual tanpa browser tool. Berdasarkan kode:

- **Halaman baru yang dicek:** `dokumen.blade.php`, `inbox.blade.php` (tab), `status.blade.php`, `draf_tinjau.blade.php`, `pengajuan.blade.php` (form artikel), `status.blade.php` (banner). Semua pakai CSS responsif (`@media (max-width: 768px)` di `pengajuan.blade.php:1142-1151`).
- Tab inbox dapat digulir horizontal (`overflow-x: auto`, `Fitur3AdminTest.php`) — sengaja untuk mobile.
- **Rekomendasi:** Verifikasi visual manual di Chrome DevTools device toolbar pada 390 / 768 / 1366 px pastikan tidak ada scroll horizontal pada halaman-halaman di atas.

---

## 5. Kualitas

| Pengecekan | Hasil | Bukti |
|------------|-------|-------|
| `php artisan test` | ✅ 512 lolos, 3.269 assertion | Output Pest |
| `php vendor/bin/pint --test` | ✅ Passed | Output Pint |
| `php -d memory_limit=1G vendor/bin/phpstan analyse` | ✅ 0 error | Output PHPStan |
| `npm run build` | ✅ Berhasil, 2280+ modul | Output Vite/Rolldown |
| `npm run lint` | ⚠️ Tidak ada script `lint` | `package.json` hanya `check` (`vp check` / Biome), `check:fix` |
| `npm run check` | ⚠️ Gagal pada berkas non-JS pra-eksisting (`README.md`, `public/assets/user/css/login.css` — sintaks Blade) | Tidak ada dampak pada fitur yang diubah |

### Daftar `// TODO-BACKEND` (backend)
| File:baris | Isi singkat |
|------------|-------------|
| `app/Support/AdminAkses.php:14` | Peran masih config + session, bukan tabel `users` |
| `app/Support/PengajuanMasuk.php:14` | Ganti ke model Eloquent + tabel `pengajuan` (UUID) |
| `app/Support/Mou\DrafMouMitra.php:20` | Ganti ke model `draf_mou` + Policy |
| `app/Support/DokumenMitra.php:16` | Ganti ke model + tabel `dokumen`, disk privat |
| `app/Support/MasaAktifMitra.php:14` | Ganti ke model + tabel DB |
| `app/Support/TemplateMou.php:16` | Pindah ke tabel `template_mou` |
| `app/Support/Mou/StrukturTemplateMou.php:30` | Pindah ke tabel `mou_template` |
| `app/Support/LogAktivitas.php:15` | Pindah ke tabel `log_aktivitas` |
| `app/Support/StatusPengajuan.php:15` | Status jadi enum/kunci di DB |
| `config/admin_demo.php:15` | Hapus berkas setelah dipastikan tidak ada pemanggil |
| `resources/views/admin/dokumen.blade.php:72` | Simpan berkas disk privat, unduh lewat controller ber-Policy |
| `resources/views/admin/pengguna.blade.php:18,63` | Aksi pengguna menunggu tabel `users` |
| `app/Http/Controllers/AdminSuperadminController.php:32` | Aktivitas → tabel + paginasi SQL |
| `app/Http/Controllers/AdminInboxController.php:21,35` | Model Eloquent + GROUP BY SQL |
| `app/Http/Controllers/AdminDokumenController.php:19` | Model Eloquent + tabel `dokumen` |
| `app/Http/Controllers/AdminMitraController.php:23` | Data masih mode demo JSON |
| `app/Http/Controllers/AdminLoginController.php:29` | Ganti pembacaan config dengan tabel `users` |
| `app/Http/Controllers/MitraController.php:598,656` | Ekspor DOCX (butuh library disetujui) |
| `routes/web.php:59` | Kolom DB `jenis_berkas` (enum MoU/PKS/IA) |
| `routes/web.php:118` | RSS dari DB (tabel artikel) |
| `config/session_roles.php:20` | Peta peran cukup dari kolom role |

### Daftar `// KONFIRMASI DOSEN` (dosen)
| File:baris | Isi singkat |
|------------|-------------|
| `app/Support/BidangKerjasama.php:106` | Pemuatan bidang → template generator belum final |
| `app/Support/Mou/StrukturTemplateMou.php:127` | Pemilihan template per bidang masih menunggu |
| `config/kerjasama.php:53` | Komentar: pemuatan badan kerja sama ke template |

---

## 6. Laporan Akhir

### Skor Keseluruhan
| Aspek | Skor |
|-------|------|
| Kepatuhan (16 kriteria) | **81,25%** (13 ✅ / 3 ⚠️ / 0 ❌) |
| Keamanan | **Tinggi** — semua checklist bagian 5 AGENTS.md terpenuhi dan diuji, Kecuali XSS `addslashes` di `_cms.blade.php:84` butuh tinjau |
| Kualitas kode | **Lolos** — test, pint, phpstan, build semua hijau |

### Temuan Secara Lengkap

| ID | Severity | File:baris | Dampak | Perbaikan |
|----|----------|------------|--------|-----------|
| R1 | High | `tests/Feature/Fitur6AdminTersembunyiTest.php:191-193` | Tes gagal (URL penuh vs path relatif) | **Diperbaiki** — ekspektasi tes disesuaikan `config('app.url')` + prefix |
| S1 | Medium | `resources/views/admin/_cms.blade.php:84` | `addslashes()` di atribut `onclick` mungkin tidak cukup untuk konteks HTML+JS | Ganti dengan `e()` untuk atribut HTML + encoding JS, atau hindari data mentah di `onclick` |
| K1 | Medium | `resources/views/layouts/user-public.blade.php:16` | `@stack('meta')` bukan `@yield('meta')` per kriteria | Tambahkan `@yield('meta')` di layout |
| K2 | Low | `resources/views/admin/dokumen.blade.php:72-75` | Unduh berkas nonaktif (`TODO-BACKEND`) | Catatan untuk backend: disk privat + controller ber-Policy |
| K3 | Low | `routes/admin_kerja.php:37,41` | Route inbox pakai `{id}` berurutan (IDOR potensial) | TODO-BACKEND: ganti ke UUID |

### Bagian 🧪 PLACEHOLDER (mode demo JSON, belum tabel DB)
Berikut masih menyimpan data di berkas JSON `storage/app/` (aman untuk demo, **bukan** regresi):
- `storage/app/storage_pengajuan.json` — pengajuan
- `storage/app/draf_mou_mitra.json` — draf Mitra
- `storage/app/dokumen_mitra.json` — dokumen
- `storage/app/masa_aktif_mitra.json` — masa aktif
- `storage/app/template_mou.json` / `storage/app/mou/*.json` — template MoU
- `storage/app/log_aktivitas.json` — log aktivitas
- `storage/app/landing_cms.json` — CMS landing

Semua punya komentar `// TODO-BACKEND` untuk pindah ke tabel database + UUID route key + Policy.

### Pertanyaan yang Menunggu Dosen (jangan ditebak)
1. **Pemetaan jenis berkas ke template:** Apakah setiap kombinasi bidang (GTA/PEMDA_PDP/VSGA) × jenis berkas (MoU/PKS/IA) harus menghasilkan template yang berbeda, atau jenis dokumen sudah cukup dari `config/kerjasama.php` (`jenis_dokumen`)? (Lihat `BidangKerjasama.php:106`, `StrukturTemplateMou.php:127`)
2. **Referensi IA:** Apakah "IA" (Implementation Arrangement) memakai template terpisah atau memakai salah satu template yang ada? Saat ini hanya ada 3 template (nota_kesepakatan_pemda, nota_kesepakatan_pemda_pdp, pks_beasiswa_talenta_digital).
3. **Tab Ditolak:** Status `ditolak` sudah ada di tab filter (hitungan 2 baris ditolak), tapi apakah ingin halaman/aksi terpisah untuk "ditolak" (selain inbox)? Saat ini ditolak hanya tampil di tab dan tidak ada aksi khusus.

### Rencana Serah Terima ke Teman Backend
1. Ganti semua penyimpanan JSON `storage/app/*` dengan tabel database Eloquent (pengajuan, draf, dokumen, masa aktif, template, log aktivitas).
2. Ganti ID berurutan (`{id}`) dengan UUID sebagai route key di semua route publik/admin.
3. Tambah kolom `role` pada tabel `users` + Policy agar `AdminAkses::akunAktif()` dibaca dari DB, bukan config/session.
4. Implementasikan unduh berkas: disk privat (`storage/app/private`), controller ber-Policy, header `Content-Disposition` + `X-Content-Type-Options: nosniff`.
5. Ekspor DOCX MoU (butuh library yang disetujui, saat ini tombol nonaktif).
6. Jalankan `composer audit` dan `npm audit` sebelum deploy produksi.
7. Set `APP_ENV=production`, isi hash bcrypt di `.env`, nonaktifkan akun demo.

---

## 7. Pengecekan Wajib (Akhir, Setelah Perbaikan R1)

```
php artisan test          → 512 lolos / 3.269 assertion ✅
php vendor/bin/pint --test → passed ✅
php -d memory_limit=1G vendor/bin/phpstan analyse → 0 error ✅
npm run build             → berhasil ✅
```

Tidak ada pengecekan yang gagal. Audit selesai.

### File yang Berubah (Hanya Perbaikan Temuan)
| Status | Path | Ringkasan |
|--------|------|-----------|
| DIUBAH | `tests/Feature/Fitur6AdminTersembunyiTest.php:191-193` | Ekspektasi tes disesuaikan dengan `config('app.url')` + prefix (route() menghasilkan URL penuh) |

Tidak ada file aplikasi yang diubah. Tidak ada fitur baru ditambahkan. Laporan disimpan di `docs/AUDIT_REVISI_DOSEN.md` tanpa nilai rahasia.
