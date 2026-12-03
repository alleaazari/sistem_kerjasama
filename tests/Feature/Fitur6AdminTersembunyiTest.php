<?php

/*
|--------------------------------------------------------------------------
| Fitur 6 — Panel admin tidak ditautkan dari halaman publik
|--------------------------------------------------------------------------
| Mengunci tiga hal:
|   1. Halaman publik tidak memuat prefix panel admin mana pun.
|   2. Sumber view/JS tidak menulis URL admin secara hardcode.
|   3. Prefix panel tetap mengikuti .env (SUPERADMIN_PATH, dst.), sehingga
|      tautan admin tidak 404 saat nilainya diganti.
|
| Proteksi sesungguhnya tetap di server (middleware admin.only + Policy).
*/

use App\Support\AdminAkses;
use App\Support\ArtikelPublik;
use Illuminate\Foundation\Application;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Prefix URL panel admin yang sedang aktif, termasuk alamat lama. */
function prefixPanelAdmin(): array
{
    $prefix = array_map(
        static fn (string $peran): string => '/'.AdminAkses::path($peran),
        AdminAkses::semua()
    );

    $lama = AdminAkses::pathLama();
    if ($lama !== '') {
        $prefix[] = '/'.$lama;
    }

    return array_values(array_unique($prefix));
}

test('halaman publik tidak memuat tautan panel admin', function () {
    // Halaman error dirender seperti produksi agar tidak membocorkan detail.
    config(['app.debug' => false]);

    $artikel = ArtikelPublik::semua()[0] ?? null;
    $halaman = [
        'beranda' => route('landing'),
        'form pengajuan' => route('pengajuan.create'),
        'login mitra' => route('login'),
        'daftar artikel per tag' => route('artikel.tag', 'Komdigi'),
        'feed artikel' => route('artikel.feed'),
        'detail artikel' => $artikel === null
            ? null
            : route('berita.detail', Str::slug((string) $artikel['judul'])),
        'halaman tidak ditemukan' => '/halaman-yang-tidak-ada',
    ];

    foreach (array_filter($halaman) as $nama => $url) {
        $respons = $this->get($url);
        $respons->assertStatus($nama === 'halaman tidak ditemukan' ? 404 : 200);
        $html = $respons->getContent();

        foreach (prefixPanelAdmin() as $prefix) {
            expect(str_contains($html, $prefix))
                ->toBeFalse("Halaman {$nama} memuat tautan panel {$prefix}.");
        }

        expect(str_contains($html, 'Login Admin'))->toBeFalse("Halaman {$nama} memuat tombol Login Admin.");
        expect(str_contains($html, 'Masuk Admin'))->toBeFalse("Halaman {$nama} memuat tombol Masuk Admin.");
    }
});

test('sumber view dan js tidak menulis url panel admin hardcode', function () {
    // Hasil generate Wayfinder (routes/actions) memang memuat URL absolut dari
    // tabel route; berkas itu dibangun ulang saat `npm run build`, bukan ditulis
    // tangan. Semua berkas lain harus memakai route()/data-* dari server.
    $dikecualikan = [
        resource_path('js'.DIRECTORY_SEPARATOR.'actions'),
        resource_path('js'.DIRECTORY_SEPARATOR.'routes'),
        resource_path('js'.DIRECTORY_SEPARATOR.'wayfinder'),
    ];

    $pola = '/(["\'])\/(superadmin|admin-kerjasama|admin-konten|admin-mitrakerjasama|admin)(?=[\/"\'])/';

    $pelanggaran = [];

    $berkas = array_merge(
        File::allFiles(resource_path('views')),
        File::allFiles(resource_path('js')),
    );

    foreach ($berkas as $file) {
        $path = $file->getPathname();

        foreach ($dikecualikan as $folder) {
            if (str_starts_with($path, $folder)) {
                continue 2;
            }
        }

        foreach (File::lines($path) as $nomor => $baris) {
            if (preg_match($pola, $baris) === 1) {
                $pelanggaran[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path).':'.($nomor + 1);
            }
        }
    }

    expect($pelanggaran)->toBe([]);
});

test('prefix panel dari env acak tetap menghasilkan tautan yang benar', function () {
    $acak = [
        'SUPERADMIN_PATH' => 'panel-sa-9f3',
        'ADMIN_KERJASAMA_PATH' => 'panel-ks-2b7',
        'ADMIN_KONTEN_PATH' => 'panel-kt-4d1',
    ];

    $asli = [];
    foreach ($acak as $kunci => $nilai) {
        $asli[$kunci] = [$_ENV[$kunci] ?? null, $_SERVER[$kunci] ?? null];
        $_ENV[$kunci] = $nilai;
        $_SERVER[$kunci] = $nilai;
        putenv($kunci.'='.$nilai);
    }

    $appAsli = $this->app;

    try {
        // Repositori Env mengingat variabel yang sudah dimuat dari .env. Reset
        // dulu supaya nilai uji dianggap berasal dari luar dan tidak ditimpa.
        Env::enablePutenv();

        // Boot ulang aplikasi supaya grup route memakai prefix baru dari env.
        $this->refreshApplication();

        expect(AdminAkses::path('superadmin'))->toBe($acak['SUPERADMIN_PATH'])
            ->and(AdminAkses::path('admin_kerjasama'))->toBe($acak['ADMIN_KERJASAMA_PATH'])
            ->and(AdminAkses::path('admin_konten'))->toBe($acak['ADMIN_KONTEN_PATH']);

        // Halaman login tiap peran memakai prefix acak, bukan 404.
        $this->get(route('superadmin.login'))
            ->assertOk()
            ->assertSee('/'.$acak['SUPERADMIN_PATH'].'/login', false);
        $this->get(route('kerjasama.login'))
            ->assertOk()
            ->assertSee('/'.$acak['ADMIN_KERJASAMA_PATH'].'/login', false);
        $this->get(route('konten.login'))
            ->assertOk()
            ->assertSee('/'.$acak['ADMIN_KONTEN_PATH'].'/login', false);

        // Menu/tautan di beranda tiap peran ikut prefix acak.
        $superadmin = $this->withSession(['admin_auth' => ['name' => 'Uji', 'role' => 'superadmin']])
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->getContent();

        expect($superadmin)->toContain('/'.$acak['SUPERADMIN_PATH'].'/inbox')
            ->toContain('/'.$acak['SUPERADMIN_PATH'].'/dokumen')
            ->toContain('/'.$acak['SUPERADMIN_PATH'].'/draf-proposal');

        $kerjasama = $this->withSession(['admin_auth' => ['name' => 'Uji', 'role' => 'admin_kerjasama']])
            ->get(route('kerjasama.inbox'))
            ->assertOk()
            ->getContent();

        expect($kerjasama)->toContain('/'.$acak['ADMIN_KERJASAMA_PATH'].'/dokumen');

        $konten = $this->withSession(['admin_auth' => ['name' => 'Uji', 'role' => 'admin_konten']])
            ->get(route('konten.dashboard_konten'))
            ->assertOk()
            ->getContent();

        expect($konten)->toContain('/'.$acak['ADMIN_KONTEN_PATH'].'/artikel');
    } finally {
        foreach ($asli as $kunci => [$env, $server]) {
            if ($env === null) {
                unset($_ENV[$kunci]);
                putenv($kunci);
            } else {
                $_ENV[$kunci] = $env;
                putenv($kunci.'='.$env);
            }

            if ($server === null) {
                unset($_SERVER[$kunci]);
            } else {
                $_SERVER[$kunci] = $server;
            }
        }

        // Kembalikan aplikasi semula agar RefreshDatabase menutup transaksi
        // pada koneksi database yang benar.
        $this->app = $appAsli;
        Application::setInstance($appAsli);
        Facade::setFacadeApplication($appAsli);
        Env::enablePutenv();
    }
});

test('robots.txt bersih dari path admin dan login admin noindex', function () {
    $robots = File::get(public_path('robots.txt'));

    foreach (prefixPanelAdmin() as $prefix) {
        expect(str_contains($robots, $prefix))->toBeFalse("robots.txt menyebut {$prefix}.");
    }

    foreach (['superadmin', 'kerjasama', 'konten'] as $nama) {
        $this->get(route($nama.'.login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
});
