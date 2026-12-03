<?php

/*
|--------------------------------------------------------------------------
| Panel admin: Draf Proposal & Masa Aktif Mitra (dua halaman terpisah)
|--------------------------------------------------------------------------
| Kedua halaman dipakai bersama Superadmin dan Admin Kerja Sama, sehingga
| diuji lewat prefix masing-masing: /superadmin/* dan /admin-kerjasama/*.
|
| Penyimpanan mode demo: storage/app/draf_mou_mitra.json dan
| storage/app/masa_aktif_mitra.json.
*/

use App\Support\AdminAkses;
use App\Support\MasaAktifMitra;
use App\Support\Mou\DrafMouMitra;
use Carbon\CarbonImmutable;

/** Sesi admin untuk peran tertentu. */
function sesiAdmin(string $role = 'superadmin'): array
{
    return ['admin_auth' => ['name' => 'Uji', 'role' => $role]];
}

/** Prefix URL peran, mis. 'superadmin' atau 'admin-kerjasama'. */
function awalan(string $role): string
{
    return '/'.AdminAkses::path($role);
}

beforeEach(function () {
    @unlink(DrafMouMitra::path());
    @unlink(MasaAktifMitra::path());
});

afterAll(function () {
    @unlink(DrafMouMitra::path());
    @unlink(MasaAktifMitra::path());
});

// ---------------------------------------------------------------- akses peran

test('halaman draf proposal dapat dibuka superadmin dan admin_kerjasama', function (string $role) {
    $this->withSession(sesiAdmin($role))
        ->get(route(AdminAkses::nama($role).'.draf_proposal'))
        ->assertOk()
        ->assertSee('Draf Proposal');
})->with(['superadmin', 'admin_kerjasama']);

test('halaman masa aktif dapat dibuka superadmin dan admin_kerjasama', function (string $role) {
    $this->withSession(sesiAdmin($role))
        ->get(route(AdminAkses::nama($role).'.masa_aktif'))
        ->assertOk()
        ->assertSee('Masa Aktif Mitra');
})->with(['superadmin', 'admin_kerjasama']);

test('role developer ditolak 404 dari kedua halaman', function (string $nama) {
    $this->withSession(sesiAdmin('developer'))
        ->get(route('superadmin.'.$nama))
        ->assertNotFound();
})->with(['draf_proposal', 'masa_aktif']);

test('mitra tanpa sesi admin diarahkan ke login prefix, bukan diberi akses', function (string $role, string $nama) {
    $this->withSession(['mitra_data' => ['username' => 'user1']])
        ->get(route(AdminAkses::nama($role).'.'.$nama))
        ->assertRedirect(route(AdminAkses::nama($role).'.login'));
})->with([
    ['superadmin', 'draf_proposal'],
    ['admin_kerjasama', 'draf_proposal'],
    ['superadmin', 'masa_aktif'],
    ['admin_kerjasama', 'masa_aktif'],
]);

test('pengajuan perubahan masa aktif ditolak untuk role developer', function () {
    $row = MasaAktifMitra::all()[0];

    $this->withSession(sesiAdmin('developer'))
        ->put(route('superadmin.masa_aktif.atur'), [
            'uuid' => $row['uuid'],
            'tanggal_mulai' => '2030-01-01',
            'tanggal_berakhir' => '2031-01-01',
        ])
        ->assertNotFound();

    expect(MasaAktifMitra::cari($row['uuid'])['tanggal_berakhir'])->not->toBe('2031-01-01');
});

// ---------------------------------------------------------------- draf proposal

function simpanDrafUji(array $rows): void
{
    $dir = dirname(DrafMouMitra::path());
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    file_put_contents(DrafMouMitra::path(), json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

test('tabel draf proposal memuat kolom yang diminta saja', function () {
    simpanDrafUji([
        [
            'id' => '11111111-1111-4111-8111-111111111111',
            'pemilik' => 'user1',
            'instansi' => 'Universitas Indonesia',
            'jenis_berkas' => 'PKS',
            'judul' => 'Magang DTS & Riset',
            'status' => 'terkirim',
            'tanggal_dikirim' => '2026-10-01',
            'dibuat_pada' => '2026-10-01',
            'blok' => [],
        ],
    ]);

    $html = $this->withSession(sesiAdmin())->get(route('superadmin.draf_proposal'))->assertOk()->getContent();

    // Periksa isi tabel saja, bukan seluruh halaman (sidebar memuat menu lain).
    preg_match('#<table class="data-table".*?</table>#s', $html, $tabel);
    expect($tabel[0] ?? '')->not->toBe('');

    expect($tabel[0])->toContain('Nama Mitra')
        ->toContain('Jenis Berkas')
        ->toContain('Judul')
        ->toContain('Tanggal Dibuat/Dikirim')
        ->toContain('Status')
        ->toContain('Tinjau')
        ->toContain('Universitas Indonesia')
        ->toContain('Terkirim')
        ->not->toContain('Unduh Draf')
        ->not->toContain('AI')
        ->not->toContain('Masa Aktif')
        ->not->toContain('Atur Masa Aktif');
});

test('halaman draf proposal tidak memuat istilah AI', function () {
    $this->withSession(sesiAdmin())->get(route('superadmin.draf_proposal'))
        ->assertOk()
        ->assertDontSee('AI')
        ->assertDontSee('Draf Proposal AI')
        ->assertDontSee('Generator Draf Proposal');
});

test('pencarian draf menyaring berdasarkan nama mitra atau judul', function () {
    simpanDrafUji([
        [
            'id' => '11111111-1111-4111-8111-111111111111',
            'pemilik' => 'user1',
            'instansi' => 'Universitas Indonesia',
            'jenis_berkas' => 'PKS',
            'judul' => 'Magang DTS & Riset AI',
            'status' => 'terkirim',
            'tanggal_dikirim' => '2026-10-01',
            'dibuat_pada' => '2026-10-01',
            'blok' => [],
        ],
        [
            'id' => '22222222-2222-4222-8222-222222222222',
            'pemilik' => 'user2',
            'instansi' => 'Pemerintah Provinsi Jawa Barat',
            'jenis_berkas' => 'MoU',
            'judul' => 'Literasi Digital',
            'status' => 'terkirim',
            'tanggal_dikirim' => '2026-10-02',
            'dibuat_pada' => '2026-10-02',
            'blok' => [],
        ],
    ]);

    $this->withSession(sesiAdmin())
        ->get(route('superadmin.draf_proposal', ['q' => 'Universitas']))
        ->assertOk()
        ->assertSee('Universitas Indonesia')
        ->assertSee('Magang DTS & Riset AI')
        ->assertDontSee('Pemerintah Provinsi Jawa Barat');
});

test('pencarian tanpa hasil menampilkan keadaan kosong yang jelas', function () {
    simpanDrafUji([]);

    $this->withSession(sesiAdmin())
        ->get(route('superadmin.draf_proposal', ['q' => 'tidak-ada-yang-cocok']))
        ->assertOk()
        ->assertSee('Tidak ada draf proposal yang cocok');
});

test('nomor halaman di luar jangkauan dijepit ke halaman terakhir', function () {
    $hasil = DrafMouMitra::halaman(DrafMouMitra::pengajuan(), 99);

    expect($hasil['halaman'])->toBe($hasil['halaman_akhir']);
});

// ---------------------------------------------------------------- masa aktif

test('tabel masa aktif tidak memuat judul kemitraan dan tanggal pembuatan', function () {
    $html = $this->withSession(sesiAdmin())->get(route('superadmin.masa_aktif'))->assertOk()->getContent();

    preg_match('#<table class="data-table".*?</table>#s', $html, $tabel);
    expect($tabel[0] ?? '')->not->toBe('');

    expect($tabel[0])->toContain('Nama Instansi Mitra')
        ->toContain('Tanggal Awal Bermitra')
        ->toContain('Tanggal Berakhir Bermitra')
        ->toContain('Status Masa Aktif')
        ->toContain('Atur Masa Aktif')
        ->not->toContain('Jangka Waktu Masa Aktif')
        ->not->toContain('Judul Kemitraan')
        ->not->toContain('Tanggal Pembuatan')
        ->not->toContain('Unduh Draf');
});

test('status dihitung dari tanggal berakhir, bukan string tersimpan', function () {
    $hariIni = CarbonImmutable::now(config('app.timezone', 'UTC'))->startOfDay();

    $aktif = MasaAktifMitra::denganStatus([
        'instansi' => 'Uji Aktif',
        'tanggal_mulai' => $hariIni->toDateString(),
        'tanggal_berakhir' => $hariIni->addDays(300)->toDateString(),
    ]);
    $lewat = MasaAktifMitra::denganStatus([
        'instansi' => 'Uji Lewat',
        'tanggal_mulai' => $hariIni->subYears(2)->toDateString(),
        'tanggal_berakhir' => $hariIni->subDays(5)->toDateString(),
    ]);

    expect($aktif['status']['label'])->toBe('Aktif')
        ->and($lewat['status']['label'])->toBe('Masa Aktif Berakhir');
});

test('admin memperbarui masa aktif dari data tersimpan, bukan dari klien', function () {
    $row = MasaAktifMitra::all()[0];

    $this->withSession(sesiAdmin())
        ->put(route('superadmin.masa_aktif.atur'), [
            'uuid' => $row['uuid'],
            'tanggal_mulai' => '2027-01-01',
            'tanggal_berakhir' => '2029-01-01',
            'alasan' => 'Perpanjangan dua tahun',
        ])
        ->assertSessionHasNoErrors();

    $tersimpan = MasaAktifMitra::cari($row['uuid']);
    expect($tersimpan['tanggal_mulai'])->toBe('2027-01-01')
        ->and($tersimpan['tanggal_berakhir'])->toBe('2029-01-01')
        ->and($tersimpan['alasan'])->toBe('Perpanjangan dua tahun')
        ->and($tersimpan['instansi'])->toBe($row['instansi']);
});

test('tanggal berakhir lebih awal dari tanggal mulai ditolak validasi', function () {
    $row = MasaAktifMitra::all()[0];

    $this->withSession(sesiAdmin())
        ->put(route('superadmin.masa_aktif.atur'), [
            'uuid' => $row['uuid'],
            'tanggal_mulai' => '2029-01-01',
            'tanggal_berakhir' => '2028-01-01',
        ])
        ->assertSessionHasErrors('tanggal_berakhir');

    expect(MasaAktifMitra::cari($row['uuid'])['tanggal_berakhir'])
        ->toBe($row['tanggal_berakhir']);
});

test('alasan perubahan dibatasi 255 karakter', function () {
    $row = MasaAktifMitra::all()[0];

    $this->withSession(sesiAdmin())
        ->put(route('superadmin.masa_aktif.atur'), [
            'uuid' => $row['uuid'],
            'tanggal_mulai' => '2027-01-01',
            'tanggal_berakhir' => '2028-01-01',
            'alasan' => str_repeat('a', 256),
        ])
        ->assertSessionHasErrors('alasan');
});

test('UUID yang tidak terdaftar tidak mengubah apa pun', function () {
    $sebelum = MasaAktifMitra::all();

    $this->withSession(sesiAdmin())
        ->put(route('superadmin.masa_aktif.atur'), [
            'uuid' => '3f1c2b7e-0000-4000-8000-000000000000',
            'tanggal_mulai' => '2030-01-01',
            'tanggal_berakhir' => '2031-01-01',
        ])
        ->assertSessionHas('error');

    expect(MasaAktifMitra::all())->toBe($sebelum);
});

test('pencarian masa aktif menyaring berdasarkan nama instansi', function () {
    $this->withSession(sesiAdmin())
        ->get(route('superadmin.masa_aktif', ['q' => 'Universitas']))
        ->assertOk()
        ->assertSee('Universitas Indonesia')
        ->assertDontSee('Pemerintah Provinsi Jawa Barat');
});

test('label status di halaman admin memakai istilah Aktif, Akan Berakhir, Masa Aktif Berakhir', function () {
    $hariIni = CarbonImmutable::now(config('app.timezone', 'UTC'))->startOfDay();

    // Satu baris untuk tiap kondisi, ditulis langsung ke penyimpanan.
    file_put_contents(MasaAktifMitra::path(), json_encode([
        ['uuid' => '11111111-1111-4111-8111-111111111111', 'instansi' => 'Mitra Aktif', 'tanggal_mulai' => $hariIni->subMonth()->toDateString(), 'tanggal_berakhir' => $hariIni->addDays(300)->toDateString(), 'alasan' => ''],
        ['uuid' => '22222222-2222-4222-8222-222222222222', 'instansi' => 'Mitra Segera', 'tanggal_mulai' => $hariIni->subMonth()->toDateString(), 'tanggal_berakhir' => $hariIni->addDays(10)->toDateString(), 'alasan' => ''],
        ['uuid' => '33333333-3333-4333-8333-333333333333', 'instansi' => 'Mitra Lewat', 'tanggal_mulai' => $hariIni->subYear()->toDateString(), 'tanggal_berakhir' => $hariIni->subDays(10)->toDateString(), 'alasan' => ''],
    ]));

    $this->withSession(sesiAdmin())->get(route('superadmin.masa_aktif'))
        ->assertOk()
        ->assertSee('Mitra Aktif')
        ->assertSee('Akan Berakhir (10 Hari Lagi)')
        ->assertSee('Masa Aktif Berakhir');
});

test('jangka waktu ditampilkan dalam format dd MMM yyyy', function () {
    $html = $this->withSession(sesiAdmin())->get(route('superadmin.masa_aktif'))->assertOk()->getContent();

    // Format lama memakai nama bulan penuh; format baru memakai singkatan.
    expect($html)->not->toContain('Oktober 2026')
        ->not->toContain('November 2026');
});

test('kedua halaman menyediakan kerangka muat dan keadaan galat', function (string $nama) {
    $html = $this->withSession(sesiAdmin())->get(route('superadmin.'.$nama))->assertOk()->getContent();

    expect($html)->toContain('baris-skeleton')
        ->toContain('baris-error')
        ->toContain('data-ulang');
})->with(['draf_proposal', 'masa_aktif']);
