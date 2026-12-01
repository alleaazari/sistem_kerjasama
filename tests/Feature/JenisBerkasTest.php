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
use App\Support\PengajuanMasuk;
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
    denganDataDemo([PengajuanMasuk::path(), DrafMitra::path(), MasaAktifMitra::path()], function () {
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

        $inbox = $this->withSession(sesiAdminBerkas())->get('/superadmin/inbox');
        $inbox->assertOk();
        $inbox->assertSee('badge-berkas--ungu', false);
        expect($inbox->getContent())->toContain('class="badge-berkas badge-berkas--ungu">PKS</span>');

        // Draf proposal & masa aktif: seed bawaan tidak punya jenis berkas.
        $draf = $this->withSession(sesiAdminBerkas())->get('/superadmin/draf-proposal');
        $draf->assertOk();
        expect($draf->getContent())->toContain('badge-berkas-kosong');

        $masa = $this->withSession(sesiAdminBerkas())->get('/superadmin/masa-aktif');
        $masa->assertOk();
        expect($masa->getContent())->toContain('badge-berkas-kosong');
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

        $response = $this->withSession(sesiAdminBerkas())->get('/superadmin/inbox');

        $response->assertOk();
        expect($response->getContent())->toContain('badge-berkas-kosong');
    });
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
