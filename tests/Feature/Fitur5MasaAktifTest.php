<?php

/*
|--------------------------------------------------------------------------
| Fitur 5 — Masa Aktif Mitra
|--------------------------------------------------------------------------
| Menguji ambang H-20, label status bersama, pemisahan kolom tanggal di
| tabel admin, banner akses pasca-berakhir, dan akses fitur mitra yang
| tetap terbuka walau masa aktif sudah berakhir.
*/

use App\Support\MasaAktifMitra;
use App\Support\StatusKerjasama;
use Carbon\CarbonImmutable;

/** Bekukan waktu pada tanggal tertentu di zona waktu acuan. */
function aturWaktuUji(string $tanggal): void
{
    CarbonImmutable::setTestNow(
        CarbonImmutable::parse($tanggal, StatusKerjasama::ZONA_WAKTU)
    );
}

beforeEach(function () {
    aturWaktuUji('2026-06-01');
    @unlink(MasaAktifMitra::path());
});

afterEach(function () {
    CarbonImmutable::setTestNow();
    @unlink(MasaAktifMitra::path());
});

test('ambang H-20 dibaca dari config kerjasama', function () {
    expect(config('kerjasama.ambang_segera_berakhir_hari'))->toBe(20)
        ->and(StatusKerjasama::ambangHari())->toBe(20);
});

test('status memakai ambang 20 hari dan label yang tepat', function (int $sisa, string $kondisi, string $label) {
    $hariIni = StatusKerjasama::hariIni();
    $hasil = StatusKerjasama::hitung(
        $hariIni->subYear()->toDateString(),
        $hariIni->addDays($sisa)->toDateString(),
    );

    expect($hasil['kondisi'])->toBe($kondisi)
        ->and($hasil['sisa_hari'])->toBe($sisa)
        ->and($hasil['label'])->toBe($label);
})->with([
    'sisa 21' => [21, StatusKerjasama::AKTIF, 'Aktif'],
    'sisa 20' => [20, StatusKerjasama::SEGERA, 'Akan Berakhir (20 Hari Lagi)'],
    'sisa 1' => [1, StatusKerjasama::SEGERA, 'Akan Berakhir (1 Hari Lagi)'],
    'sisa 0' => [0, StatusKerjasama::SEGERA, 'Berakhir Hari Ini'],
    'lewat 1' => [-1, StatusKerjasama::BERAKHIR, 'Masa Aktif Berakhir'],
]);

test('data contoh berisi tiga kondisi yang relatif terhadap hari ini', function () {
    $rows = array_map([MasaAktifMitra::class, 'denganStatus'], MasaAktifMitra::all());

    expect($rows)->toHaveCount(3)
        ->and(array_map(fn (array $r) => $r['status']['kondisi'], $rows))
        ->toBe([StatusKerjasama::AKTIF, StatusKerjasama::SEGERA, StatusKerjasama::BERAKHIR])
        ->and(array_map(fn (array $r) => $r['status']['sisa_hari'], $rows))
        ->toBe([120, 15, -30]);
});

test('tabel admin memisahkan tanggal awal dan tanggal berakhir', function () {
    $html = $this->withSession(['admin_auth' => ['name' => 'Uji', 'role' => 'superadmin']])
        ->get(route('superadmin.masa_aktif'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Tanggal Awal Bermitra')
        ->toContain('Tanggal Berakhir Bermitra')
        ->toContain('Status Masa Aktif')
        ->toContain('Aktif')
        ->toContain('Akan Berakhir (15 Hari Lagi)')
        ->toContain('Masa Aktif Berakhir')
        ->not->toContain('Jangka Waktu Masa Aktif');
});

test('banner hanya tampil ketika masa aktif berakhir', function () {
    $teks = 'Masa aktif kemitraan Anda telah berakhir. Anda tetap dapat mengakses seluruh fitur, atau ajukan Draf Proposal baru untuk kembali bermitra.';

    $aktif = $this->withSession(['mitra_data' => ['username' => 'user1', 'selesai' => '2026-12-01']])
        ->get(route('mitra.status'));
    $aktif->assertOk()->assertDontSee($teks);

    $berakhir = $this->withSession(['mitra_data' => ['username' => 'user1', 'selesai' => '2026-05-31']])
        ->get(route('mitra.status'));
    $berakhir->assertOk()
        ->assertSee($teks)
        ->assertSee('Ajukan Draf Proposal')
        ->assertSee(route('mitra.mou.buat'), false);
});

test('mitra dengan masa aktif berakhir tetap membuka semua halaman', function (string $rute) {
    $this->withSession([
        'mitra_data' => ['username' => 'user1', 'mulai' => '2025-01-01', 'selesai' => '2026-05-31'],
    ])->get(route($rute))->assertOk();
})->with([
    'status' => ['mitra.status'],
    'profil' => ['mitra.profile'],
    'berkas' => ['mitra.mou'],
    'draf' => ['mitra.mou.draf'],
    'buat draf' => ['mitra.mou.buat'],
]);

test('atur masa aktif memperbarui tabel admin dan label mitra memakai perhitungan yang sama', function () {
    $baris = MasaAktifMitra::all()[0];

    $this->withSession(['admin_auth' => ['name' => 'Uji', 'role' => 'superadmin']])
        ->put(route('superadmin.masa_aktif.atur'), [
            'uuid' => $baris['uuid'],
            'tanggal_mulai' => '2026-01-01',
            'tanggal_berakhir' => '2026-06-16',
            'alasan' => 'Uji perubahan',
        ])
        ->assertSessionHasNoErrors();

    $tanggalAwalAdmin = StatusKerjasama::parseTanggal('2026-01-01')?->translatedFormat('d M Y');
    $tanggalAkhirAdmin = StatusKerjasama::parseTanggal('2026-06-16')?->translatedFormat('d M Y');
    $tanggalAwalMitra = StatusKerjasama::parseTanggal('2026-01-01')?->translatedFormat('d F Y');
    $tanggalAkhirMitra = StatusKerjasama::parseTanggal('2026-06-16')?->translatedFormat('d F Y');

    $this->withSession(['admin_auth' => ['name' => 'Uji', 'role' => 'superadmin']])
        ->get(route('superadmin.masa_aktif'))
        ->assertOk()
        ->assertSee($tanggalAwalAdmin)
        ->assertSee($tanggalAkhirAdmin)
        ->assertSee('Akan Berakhir (15 Hari Lagi)');

    $this->withSession([
        'mitra_data' => ['username' => 'user1', 'mulai' => '2026-01-01', 'selesai' => '2026-06-16'],
    ])->get(route('mitra.status'))
        ->assertOk()
        ->assertSee('Tanggal awal bermitra')
        ->assertSee('Tanggal berakhir bermitra')
        ->assertSee($tanggalAwalMitra)
        ->assertSee($tanggalAkhirMitra)
        ->assertSee('Akan Berakhir (15 Hari Lagi)');
});
