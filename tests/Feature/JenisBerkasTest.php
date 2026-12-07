<?php

/*
|--------------------------------------------------------------------------
| Jenis berkas kerja sama (MoU / PKS / IA)
|--------------------------------------------------------------------------
| Satu sumber config('kerjasama.jenis_berkas'). Diuji: opsi form = config,
| kode di luar config ditolak server (422 via session errors), badge tampil
| di setiap tabel, data lama tanpa jenis tampil "-", dan istilah "MoU" tidak
| lagi dipakai sebagai label tampilan di luar isi dokumen resmi.
*/

use App\Support\DrafMitra;
use App\Support\JenisBerkas;
use App\Support\MasaAktifMitra;
use App\Support\Mou\DrafMouMitra;
use App\Support\Mou\StrukturTemplateMou;
use App\Support\PengajuanMasuk;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

function sesiAdminBerkas(string $role = 'superadmin'): array
{
    return ['admin_auth' => ['name' => 'Uji', 'role' => $role]];
}

/** Cadangkan lalu pulihkan berkas data demo agar tidak mengubah data asli. */
function denganDataDemo(array $berkas, Closure $uji): void
{
    $cadangan = [];

    foreach ($berkas as $path) {
        $cadangan[$path] = File::exists($path) ? File::get($path) : null;
    }

    try {
        $uji();
    } finally {
        foreach ($cadangan as $path => $isi) {
            if ($isi === null) {
                @unlink($path);
            } else {
                File::put($path, $isi);
            }
        }
    }
}

function payloadPengajuanBerkas(array $ubah = []): array
{
    return array_merge([
        'instansi' => 'Universitas Uji',
        'jenis_instansi' => 'perguruan_tinggi',
        'organisasi' => 'Fakultas Ilmu Komputer',
        'kota' => 'Kota Medan',
        'provinsi' => 'Sumatera Utara',
        'alamat' => 'Jl. Uji No. 1',
        'pic' => 'Budi',
        'email' => 'budi@gmail.com',
        'telp' => '0812000000',
        'bidang' => 'VSGA',
        'jenis_berkas' => 'MoU',
        'metode_pelatihan' => 'hybrid',
        'pembiayaan' => 'cost_sharing',
    ], $ubah);
}

// ------------------------------------------------------------ config & form

test('config jenis berkas berisi MoU, PKS, dan IA dengan warna badge', function () {
    $daftar = JenisBerkas::daftar();

    expect(array_keys($daftar))->toBe(['MoU', 'PKS', 'IA'])
        ->and(array_column($daftar, 'warna'))->toBe(['biru', 'ungu', 'hijau'])
        ->and(JenisBerkas::label('PKS'))->toBe('PKS')
        ->and(JenisBerkas::label('tidak-ada'))->toBe('');
});

test('opsi jenis berkas di form pengajuan sama persis dengan config', function () {
    $body = $this->get(route('pengajuan.create'))->getContent();

    foreach (JenisBerkas::daftar() as $kode => $item) {
        expect($body)->toContain('name="jenis_berkas" value="'.$kode.'"');
    }

    expect(substr_count($body, 'name="jenis_berkas"'))->toBe(count(JenisBerkas::kode()));
});

// ------------------------------------------------------------------ validasi

test('pengajuan menyimpan jenis berkas yang dipilih', function () {
    $temp = sys_get_temp_dir().'/kerjasama-berkas-'.uniqid();
    File::makeDirectory($temp.'/app', 0755, true);
    $this->app->useStoragePath($temp);

    $this->post(route('pengajuan.store'), payloadPengajuanBerkas(['jenis_berkas' => 'IA']))
        ->assertRedirect(route('pengajuan.create'))
        ->assertSessionHasNoErrors();

    $data = json_decode(File::get($temp.'/app/storage_pengajuan.json'), true)[0];
    expect($data['jenis_berkas'])->toBe('IA');

    File::deleteDirectory($temp);
});

test('pengajuan menolak kode jenis berkas di luar config', function () {
    $temp = sys_get_temp_dir().'/kerjasama-berkas-'.uniqid();
    File::makeDirectory($temp.'/app', 0755, true);
    $this->app->useStoragePath($temp);

    $this->post(route('pengajuan.store'), payloadPengajuanBerkas(['jenis_berkas' => 'KONTRAK']))
        ->assertSessionHasErrors(['jenis_berkas']);

    expect(File::exists($temp.'/app/storage_pengajuan.json'))->toBeFalse();

    File::deleteDirectory($temp);
});

test('pengajuan mewajibkan jenis berkas', function () {
    $temp = sys_get_temp_dir().'/kerjasama-berkas-'.uniqid();
    File::makeDirectory($temp.'/app', 0755, true);
    $this->app->useStoragePath($temp);

    $payload = payloadPengajuanBerkas();
    unset($payload['jenis_berkas']);

    $this->post(route('pengajuan.store'), $payload)->assertSessionHasErrors(['jenis_berkas']);

    File::deleteDirectory($temp);
});

// --------------------------------------------------------------------- badge

test('badge jenis berkas tampil di tabel inbox, draf proposal, dan masa aktif', function () {
    denganDataDemo([PengajuanMasuk::path(), DrafMitra::path(), MasaAktifMitra::path(), DrafMouMitra::path()], function () {
        PengajuanMasuk::save([[
            'id' => 1,
            'instansi' => 'Universitas Berkas',
            'organisasi' => 'Fakultas Uji',
            'pic' => 'Budi',
            'email' => 'budi@gmail.com',
            'telp' => '0812000000',
            'status' => 'Menunggu',
            'bidang' => 'VSGA',
            'jenis_berkas' => 'PKS',
        ]]);

        $inbox = $this->withSession(sesiAdminBerkas())->get(route('superadmin.inbox'));
        $inbox->assertOk();
        $inbox->assertSee('badge-berkas--ungu', false);
        expect($inbox->getContent())->toContain('class="badge-berkas badge-berkas--ungu">PKS</span>');

        // Draf proposal: draf tanpa jenis_berkas tampil badge "-" (data lama).
        DrafMouMitra::semua(); // memastikan berkas ada
        file_put_contents(DrafMouMitra::path(), json_encode([
            [
                'id' => '11111111-1111-4111-8111-111111111111',
                'pemilik' => 'user1',
                'instansi' => 'Universitas Indonesia',
                'jenis_berkas' => null,
                'judul' => 'Magang DTS',
                'status' => 'terkirim',
                'tanggal_dikirim' => '2026-10-01',
                'dibuat_pada' => '2026-10-01',
                'blok' => [],
            ],
        ], JSON_PRETTY_PRINT));

        $draf = $this->withSession(sesiAdminBerkas())->get(route('superadmin.draf_proposal'));
        $draf->assertOk();
        expect($draf->getContent())->toContain('badge-berkas-kosong');

        // Masa aktif: data contoh sudah memuat jenis berkas (MoU/PKS/IA).
        $masa = $this->withSession(sesiAdminBerkas())->get(route('superadmin.masa_aktif'));
        $masa->assertOk();
        expect($masa->getContent())->toContain('badge-berkas--');
    });
});

test('data lama tanpa jenis berkas tampil "-" tanpa error', function () {
    denganDataDemo([PengajuanMasuk::path()], function () {
        PengajuanMasuk::save([[
            'id' => 9,
            'instansi' => 'Mitra Lama',
            'organisasi' => 'Unit Uji',
            'pic' => 'Rina',
            'email' => 'rina@jabarprov.go.id',
            'telp' => '0812',
            'status' => 'Menunggu',
            'bidang' => 'VSGA',
        ]]);

        $response = $this->withSession(sesiAdminBerkas())->get(route('superadmin.inbox'));

        $response->assertOk();
        expect($response->getContent())->toContain('badge-berkas-kosong');
    });
});

test('badge jenis berkas ikut tampil di draf proposal, masa aktif, dan dashboard mitra', function () {
    denganDataDemo([PengajuanMasuk::path(), DrafMitra::path(), MasaAktifMitra::path(), DrafMouMitra::path()], function () {
        $pengajuan = PengajuanMasuk::all();
        $pengajuan[0]['jenis_berkas'] = 'PKS';
        $pengajuan[0]['status'] = 'Disetujui';
        PengajuanMasuk::save($pengajuan);

        // Draf proposal tanpa jenis_berkas tampil badge "-".
        file_put_contents(DrafMouMitra::path(), json_encode([
            [
                'id' => '11111111-1111-4111-8111-111111111111',
                'pemilik' => 'user1',
                'instansi' => 'Universitas Indonesia',
                'jenis_berkas' => null,
                'judul' => 'Magang DTS',
                'status' => 'terkirim',
                'tanggal_dikirim' => '2026-10-01',
                'dibuat_pada' => '2026-10-01',
                'blok' => [],
            ],
        ], JSON_PRETTY_PRINT));

        // Draf proposal tanpa jenis_berkas tampil badge "-"; masa aktif
        // memakai data contoh yang sudah berisi jenis berkas.
        $draf = $this->withSession(sesiAdminBerkas())->get(route('superadmin.draf_proposal'));
        $draf->assertOk();
        expect($draf->getContent())->toContain('badge-berkas-kosong');

        $masaAktif = $this->withSession(sesiAdminBerkas())->get(route('superadmin.masa_aktif'));
        $masaAktif->assertOk();
        expect($masaAktif->getContent())->toContain('badge-berkas--');

        $dashboard = $this->withSession(['admin_auth' => ['name' => 'Uji', 'role' => 'admin_konten']])
            ->get(route('konten.dashboard_konten'));

        $dashboard->assertOk();
        expect($dashboard->getContent())->toContain('badge-berkas--ungu');
    });
});

test('badge selalu menampilkan teks, bukan hanya warna, dan aman dari XSS', function () {
    foreach (JenisBerkas::daftar() as $kode => $item) {
        $html = (string) Blade::render(
            '<x-badge-berkas :kode="$kode" />',
            ['kode' => $kode],
        );

        expect($html)->toContain('>'.$item['label'].'<')
            ->and($html)->toContain('badge-berkas--'.$item['warna']);
    }

    foreach (['<script>alert(1)</script>', '" onmouseover="alert(1)', 'XYZ', null] as $jahat) {
        $html = (string) Blade::render(
            '<x-badge-berkas :kode="$kode" />',
            ['kode' => $jahat],
        );

        expect($html)->not->toContain('<script')
            ->and($html)->not->toContain('onmouseover=')
            ->and($html)->toContain('badge-berkas-kosong');
    }
});

test('varian warna badge memenuhi kontras AAA terhadap latarnya', function () {
    $css = file_get_contents(public_path('assets/shared/css/badge-berkas.css'));
    $tokens = file_get_contents(public_path('assets/shared/css/tokens.css'));

    $token = static function (string $nama) use ($tokens): string {
        preg_match('/--'.preg_quote($nama, '/').'\s*:\s*(#[0-9A-Fa-f]{6})/', $tokens, $m);

        return $m[1] ?? '';
    };

    $luminansi = static function (string $hex): float {
        $c = [];
        foreach ([0, 2, 4] as $i) {
            $v = hexdec(substr(ltrim($hex, '#'), $i, 2)) / 255;
            $c[] = $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    };

    foreach (['biru', 'ungu', 'hijau'] as $warna) {
        preg_match('/\.badge-berkas--'.$warna.'\s*\{([^}]*)\}/', $css, $blok);
        $isi = $blok[1] ?? '';

        preg_match('/(?<!-)color:\s*(?:var\(--([\w-]+)\)|(#[0-9A-Fa-f]{6}))/', $isi, $fg);
        preg_match('/background-color:\s*(?:var\(--([\w-]+)\)|(#[0-9A-Fa-f]{6}))/', $isi, $bg);

        $warna1 = ($fg[2] ?? '') !== '' ? $fg[2] : $token($fg[1] ?? '');
        $warna2 = ($bg[2] ?? '') !== '' ? $bg[2] : $token($bg[1] ?? '');

        $l1 = $luminansi($warna1);
        $l2 = $luminansi($warna2);
        $rasio = (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);

        expect($rasio)->toBeGreaterThanOrEqual(7.0, "Kontras varian {$warna} = ".round($rasio, 2));
    }
});

test('judul resmi di dalam dokumen template tidak berubah', function () {
    $harapan = [
        'kerangka_umum' => 'NOTA KESEPAKATAN',
        'nota_kesepakatan_pemda' => 'NOTA KESEPAKATAN',
        'nota_kesepakatan_pemda_pdp' => 'NOTA KESEPAKATAN',
        'pks_beasiswa_talenta_digital' => 'PERJANJIAN KERJA SAMA',
    ];

    foreach ($harapan as $kode => $judul) {
        $template = StrukturTemplateMou::untuk($kode);

        expect($template)->not->toBeNull();

        $sampul = '';
        foreach ((array) ($template['blok'] ?? []) as $blok) {
            if (($blok['tipe'] ?? '') === 'sampul') {
                $sampul = (string) ($blok['isi'] ?? $blok['teks'] ?? '');
                break;
            }
        }

        expect(strtoupper(trim(explode("\n", $sampul)[0])))->toBe($judul);
    }
});

// ------------------------------------------------- istilah tampilan "Berkas"

test('istilah MoU tidak lagi dipakai sebagai label tampilan di area admin dan mitra', function () {
    $terlarang = [
        'Daftar MoU',
        'Isi MoU',
        'Buat MoU',
        'Kirim MoU',
        'Berkas MoU',
        'Template MoU',
        'Draf MoU',
        'Detail MoU',
    ];

    $berkas = array_merge(
        File::glob(resource_path('views/user/*.blade.php')) ?: [],
        File::glob(resource_path('views/admin/*.blade.php')) ?: [],
        [resource_path('views/layouts/user.blade.php'), resource_path('views/layouts/admin.blade.php')],
    );

    foreach ($berkas as $path) {
        $isi = File::get($path);

        foreach ($terlarang as $teks) {
            expect($isi)->not->toContain($teks, 'Masih ada label "'.$teks.'" di '.$path);
        }
    }
});
