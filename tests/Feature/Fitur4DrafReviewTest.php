<?php

/*
|--------------------------------------------------------------------------
| Fitur 4 — Tinjau Draf Proposal: setujui, revisi, dan halaman Dokumen
|--------------------------------------------------------------------------
| Yang diuji: persetujuan draf membuat entri Dokumen, tolak pemrosesan ganda,
| revisi membutuhkan catatan dan muncul di sisi mitra, batasan peran,
| output aman dari XSS, dan catatan aktivitas.
|
| Penyimpanan mode demo: storage/app/draf_mou_mitra.json,
| storage/app/dokumen_mitra.json, storage/app/log_aktivitas.json.
|
| Setiap test membersihkan berkas demo di beforeEach sehingga hasil tidak
| terpengaruh oleh sisa data dari test sebelumnya (atau run pest sebelumnya).
*/

use App\Support\AdminAkses;
use App\Support\DokumenMitra;
use App\Support\LogAktivitas;
use App\Support\Mou\DrafMouMitra;
use Illuminate\Support\Facades\File;

function sesiAdminFitur4(string $role = 'superadmin'): array
{
    return ['admin_auth' => ['name' => 'Uji Fitur 4', 'role' => $role]];
}

function simpanDraf(array $rows): void
{
    $path = DrafMouMitra::path();
    $dir = dirname($path);
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    File::put($path, json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function drafTerkirim(string $id, string $instansi = 'Universitas Uji', string $judul = 'Judul Uji', string $pemilik = 'user1'): array
{
    return [
        'id' => $id,
        'pemilik' => $pemilik,
        'instansi' => $instansi,
        'jenis_berkas' => 'PKS',
        'kode_bidang' => 'GTA',
        'kode_template' => 'nota_kesepakatan_pemda',
        'judul' => $judul,
        'status' => 'terkirim',
        'tanggal_dikirim' => '2026-10-01',
        'disetujui_pada' => null,
        'catatan_revisi' => '',
        'ditinjau_oleh' => '',
        'dibuat_pada' => '2026-10-01 08:00:00',
        'diperbarui_pada' => '2026-10-01 08:00:00',
        'versi' => 1,
        'riwayat' => [
            ['versi' => 1, 'pada' => '2026-10-01 08:00:00', 'status' => 'terkirim', 'aksi' => 'Dikirim ke admin'],
        ],
        'blok' => [
            ['tipe' => 'sampul', 'paragraf' => ['PEMERINTAH DAERAH', 'TENTANG', $judul]],
            ['tipe' => 'pasal', 'nomor' => 1, 'judul' => 'Maksud dan Tujuan', 'ayat' => ['Pasal pertama uji.'], 'catatan' => ''],
        ],
    ];
}

beforeEach(function () {
    @unlink(DrafMouMitra::path());
    @unlink(DokumenMitra::path());
    @unlink(LogAktivitas::path());
});

afterAll(function () {
    @unlink(DrafMouMitra::path());
    @unlink(DokumenMitra::path());
    @unlink(LogAktivitas::path());
});

// ---------------------------------------------------------------- akses peran

test('halaman draf proposal dan tinjau dibuka superadmin dan admin_kerjasama', function (string $role) {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);

    $this->withSession(sesiAdminFitur4($role))
        ->get(route(AdminAkses::nama($role).'.draf_proposal'))
        ->assertOk()
        ->assertSee('Draf Proposal')
        ->assertSee('Tinjau');

    $this->withSession(sesiAdminFitur4($role))
        ->get(route(AdminAkses::nama($role).'.draf_proposal.tinjau', '11111111-1111-4111-8111-111111111111'))
        ->assertOk()
        ->assertSee('Tinjau Draf Proposal')
        ->assertSee('Setujui')
        ->assertSee('Minta Revisi');
})->with(['superadmin', 'admin_kerjasama']);

test('draf yang belum dikirim (status draf) dan draf tidak dikenal dijawab 404 di tinjau', function (string $role) {
    simpanDraf([array_merge(drafTerkirim('11111111-1111-4111-8111-111111111111'), ['status' => 'draf'])]);

    $this->withSession(sesiAdminFitur4($role))
        ->get(route(AdminAkses::nama($role).'.draf_proposal.tinjau', '11111111-1111-4111-8111-111111111111'))
        ->assertNotFound();

    $this->withSession(sesiAdminFitur4($role))
        ->get(route(AdminAkses::nama($role).'.draf_proposal.tinjau', '99999999-9999-4999-8999-999999999999'))
        ->assertNotFound();
})->with(['superadmin', 'admin_kerjasama']);

test('peran yang tidak berhak menerima 404 pada setujui, revisi, dan tinjau (termasuk lintas prefix)', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);
    $uuid = '11111111-1111-4111-8111-111111111111';

    foreach ([sesiAdminFitur4('admin_konten'), sesiAdminFitur4('developer')] as $sesi) {
        $this->withSession($sesi)
            ->post(route('superadmin.draf_proposal.setujui', $uuid))
            ->assertNotFound();
        $this->withSession($sesi)
            ->post(route('kerjasama.draf_proposal.revisi', $uuid), ['catatan' => 'Perbaiki pasal 1.'])
            ->assertNotFound();
        $this->withSession($sesi)
            ->get(route('superadmin.draf_proposal.tinjau', $uuid))
            ->assertNotFound();
    }

    // Admin Kerja Sama tidak boleh mengakses route superadmin dan sebaliknya.
    $this->withSession(sesiAdminFitur4('admin_kerjasama'))
        ->post(route('superadmin.draf_proposal.setujui', $uuid))
        ->assertNotFound();
    $this->withSession(sesiAdminFitur4('superadmin'))
        ->post(route('kerjasama.draf_proposal.setujui', $uuid))
        ->assertNotFound();
});

test('mitra tidak dapat memicu setujui (bukan sesi admin)', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);

    $this->withSession(['mitra_data' => ['username' => 'user1']])
        ->post(route('superadmin.draf_proposal.setujui', '11111111-1111-4111-8111-111111111111'), ['catatan' => 'x'])
        ->assertRedirect(route('superadmin.login'));
});

// ---------------------------------------------------------------- setujui

test('setujui mengubah status draf, membuat entri Dokumen, dan mencatat aktivitas', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111', 'Universitas Indonesia', 'Magang DTS')]);

    $respons = $this->withSession(sesiAdminFitur4())
        ->post(route('superadmin.draf_proposal.setujui', '11111111-1111-4111-8111-111111111111'))
        ->assertRedirect(route('superadmin.draf_proposal'))
        ->assertSessionHas('toast');

    $draf = DrafMouMitra::cari('11111111-1111-4111-8111-111111111111');
    expect($draf['status'])->toBe('disetujui')
        ->and($draf['disetujui_pada'])->not->toBeNull()
        ->and($draf['ditinjau_oleh'])->toBe('Uji Fitur 4');

    // Entri Dokumen dibuat dengan referensi draf.
    expect(DokumenMitra::sudahAdaDraf('11111111-1111-4111-8111-111111111111'))->toBeTrue();
    $dokumen = null;
    foreach (DokumenMitra::all() as $baris) {
        if ((string) ($baris['draf_id'] ?? '') === '11111111-1111-4111-8111-111111111111') {
            $dokumen = $baris;
            break;
        }
    }
    expect($dokumen)->not->toBeNull();
    expect($dokumen['instansi'])->toBe('Universitas Indonesia');
    expect($dokumen['jenis_berkas'])->toBe('PKS');

    // Log aktivitas dicatat.
    $log = LogAktivitas::all();
    expect(count($log))->toBe(1);
    expect($log[0]['aksi'])->toBe('draf_proposal.setujui');
    expect($log[0]['target'])->toBe('11111111-1111-4111-8111-111111111111');
    expect($log[0]['peran'])->toBe('superadmin');
});

test('setujui draf yang sudah diproses ditolak server (tidak ada duplikasi Dokumen)', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);

    // Pertama kali disetujui.
    $this->withSession(sesiAdminFitur4())
        ->post(route('superadmin.draf_proposal.setujui', '11111111-1111-4111-8111-111111111111'));

    // Kedua kali: tidak dapat diproses ulang.
    $respons = $this->withSession(sesiAdminFitur4())
        ->post(route('superadmin.draf_proposal.setujui', '11111111-1111-4111-8111-111111111111'))
        ->assertRedirect(route('superadmin.draf_proposal'))
        ->assertSessionHas('error');

    $draf = DrafMouMitra::cari('11111111-1111-4111-8111-111111111111');
    expect($draf['status'])->toBe('disetujui');

    // Tidak ada entri Dokumen duplikat.
    $drafIds = array_map(fn (array $r) => (string) ($r['draf_id'] ?? ''), DokumenMitra::all());
    expect(array_count_values($drafIds)['11111111-1111-4111-8111-111111111111'] ?? 0)->toBe(1);

    expect($respons->getSession()->get('error'))->toContain('sudah diproses');
});

// ---------------------------------------------------------------- revisi

test('revisi tanpa catatan ditolak validasi', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);

    $this->withSession(sesiAdminFitur4())
        ->post(route('superadmin.draf_proposal.revisi', '11111111-1111-4111-8111-111111111111'), [])
        ->assertSessionHasErrors('catatan');

    // Status tidak berubah dan tidak ada catatan.
    expect(DrafMouMitra::cari('11111111-1111-4111-8111-111111111111')['status'])->toBe('terkirim');
    expect(DrafMouMitra::cari('11111111-1111-4111-8111-111111111111')['catatan_revisi'])->toBe('');
});

test('revisi dengan catatan mengubah status menjadi Perlu Revisi dan menyimpan catatan', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);

    $this->withSession(sesiAdminFitur4('admin_kerjasama'))
        ->post(route('kerjasama.draf_proposal.revisi', '11111111-1111-4111-8111-111111111111'), [
            'catatan' => 'Perbaiki klausul ruang lingkup dan tambahkan tanggal penandatanganan.',
        ])
        ->assertRedirect(route('kerjasama.draf_proposal'))
        ->assertSessionHas('toast');

    $draf = DrafMouMitra::cari('11111111-1111-4111-8111-111111111111');
    expect($draf['status'])->toBe('perlu_revisi')
        ->and($draf['catatan_revisi'])->toBe('Perbaiki klausul ruang lingkup dan tambahkan tanggal penandatanganan.')
        ->and($draf['ditinjau_oleh'])->toBe('Uji Fitur 4');

    $log = LogAktivitas::all();
    expect(count($log))->toBe(1);
    expect($log[0]['aksi'])->toBe('draf_proposal.revisi');
});

test('catatan revisi melebihi 500 karakter ditolak', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);

    $this->withSession(sesiAdminFitur4())
        ->post(route('superadmin.draf_proposal.revisi', '11111111-1111-4111-8111-111111111111'), [
            'catatan' => str_repeat('x', 501),
        ])
        ->assertSessionHasErrors('catatan');

    expect(DrafMouMitra::cari('11111111-1111-4111-8111-111111111111')['status'])->toBe('terkirim');
});

test('payload <script> dalam catatan revisi disimpan sebagai teks, tidak dieksekusi', function () {
    simpanDraf([drafTerkirim('11111111-1111-4111-8111-111111111111')]);

    $this->withSession(sesiAdminFitur4())
        ->post(route('superadmin.draf_proposal.revisi', '11111111-1111-4111-8111-111111111111'), [
            'catatan' => '<script>alert("xss")</script> Perbaiki ini.',
        ])
        ->assertRedirect(route('superadmin.draf_proposal'));

    $draf = DrafMouMitra::cari('11111111-1111-4111-8111-111111111111');
    // Tag <script> dihapus, sisa teks disimpan.
    expect($draf['catatan_revisi'])->toBe('alert("xss") Perbaiki ini.');

    // Tampilan meng-escape, tidak ada tag <script> mentah (selain boilerplate
    // <script src=...> aset halaman) dan injected payload aman.
    $isiDiperlukan = 'alert(&quot;xss&quot;) Perbaiki ini.';
    $html = $this->withSession(sesiAdminFitur4())
        ->get(route('superadmin.draf_proposal.tinjau', '11111111-1111-4111-8111-111111111111'))
        ->assertOk()
        ->getContent();
    expect($html)->toContain($isiDiperlukan);
    // Payload mentah berasal dari input admin. Pastikan tidak muncul sebagai
    // elemen <script> executable dan tidak ada tanda <script>alert mentah.
    expect($html)->not->toContain('<script>alert');
    expect($html)->not->toContain('alert("xss")</script>');
});

// ---------------------------------------------------------------- mitra melihat status dan revisi

test('mitra melihat Bermitra setelah disetujui', function () {
    simpanDraf([array_merge(drafTerkirim('11111111-1111-4111-8111-111111111111', 'Universitas Indonesia', 'Magang', 'user1'), ['status' => 'disetujui'])]);

    $mitraSesi = ['mitra_data' => [
        'username' => 'user1',
        'instansi' => 'Universitas Indonesia',
        'pic' => 'Rina',
        'email' => 'rina@contoh.test',
        'telp' => '0812',
        'alamat' => 'Bandung',
        'mulai' => '2026-01-01',
        'selesai' => '2027-01-01',
    ]];

    $this->withSession($mitraSesi)->get('/mitra')
        ->assertOk()
        ->assertSee('Bermitra')
        ->assertDontSee('perlu revisi');
});

test('mitra melihat catatan revisi saat status Perlu Revisi', function () {
    simpanDraf([array_merge(drafTerkirim('22222222-2222-4222-8222-222222222222', 'Universitas Indonesia', 'Magang', 'user1'), [
        'status' => 'perlu_revisi',
        'catatan_revisi' => 'Perbaiki pasal 1 dan pasal 2.',
        'ditinjau_oleh' => 'Admin Uji',
        'diperbarui_pada' => '2026-10-02 09:00:00',
    ])]);

    $mitraSesi = ['mitra_data' => [
        'username' => 'user1',
        'instansi' => 'Universitas Indonesia',
        'pic' => 'Rina',
        'email' => 'rina@contoh.test',
        'telp' => '0812',
        'alamat' => 'Bandung',
        'mulai' => '2026-01-01',
        'selesai' => '2027-01-01',
    ]];

    $html = $this->withSession($mitraSesi)->get('/mitra')->assertOk()->getContent();
    expect($html)->toContain('perlu revisi')
        ->toContain('Perbaiki pasal 1 dan pasal 2.')
        ->toContain('Admin Uji');
});

// ---------------------------------------------------------------- dokumen lihat

test('halaman dokumen.lihat menampilkan pratinjau disetujui dengan tombol cetak', function (string $role) {
    // Buat baris dokumen (UUID dibuat server oleh DokumenMitra::tambah), lalu
    // draf disetujui yang menjadi referensinya.
    $baris = DokumenMitra::tambah([
        'instansi' => 'Universitas Indonesia',
        'jenis_berkas' => 'PKS',
        'tanggal_disetujui' => '2026-10-01',
        'draf_id' => '11111111-1111-4111-8111-111111111111',
    ]);
    simpanDraf([array_merge(drafTerkirim('11111111-1111-4111-8111-111111111111', 'Universitas Indonesia', 'Magang'), ['status' => 'disetujui'])]);

    $this->withSession(sesiAdminFitur4($role))
        ->get(route(AdminAkses::nama($role).'.dokumen.lihat', (string) $baris['uuid']))
        ->assertOk()
        ->assertSee('Pratinjau Dokumen')
        ->assertSee('Magang')
        ->assertSee('Cetak / Simpan PDF');
})->with(['superadmin', 'admin_kerjasama']);

test('dokumen.lihat untuk baris tanpa referensi draf tetap bisa dibuka', function () {
    DokumenMitra::tambah([
        'instansi' => 'Mitra Arsip Lama',
        'jenis_berkas' => null,
        'tanggal_disetujui' => null,
        'draf_id' => null,
    ]);

    $this->withSession(sesiAdminFitur4())
        ->get(route('superadmin.dokumen.lihat', DokumenMitra::all()[0]['uuid']))
        ->assertOk()
        ->assertSee('Pratinjau Dokumen');
});

test('dokumen.lihat UUID tidak dikenal dijawab 404', function () {
    $this->withSession(sesiAdminFitur4())
        ->get(route('superadmin.dokumen.lihat', '99999999-9999-4999-8999-999999999999'))
        ->assertNotFound();
});
