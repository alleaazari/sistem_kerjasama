<?php

/*
|--------------------------------------------------------------------------
| Fitur 3 — menu Dokumen & filter status Inbox Pengajuan
|--------------------------------------------------------------------------
| Yang diuji: menu/akses Dokumen per peran (satu controller untuk dua prefix),
| isi tabel dokumen (badge jenis berkas, status Bermitra, paginasi, pencarian,
| state kosong), tab status Inbox (hitungan, badge, fallback ?status=),
| kombinasi dengan pencarian/paginasi, data lama tanpa status, aksi setujui/
| tolak setelah filter beserta log aktivitas, dan kontras badge status.
*/

use App\Support\AdminAkses;
use App\Support\DokumenMitra;
use App\Support\LogAktivitas;
use App\Support\ParameterKueri;
use App\Support\PengajuanMasuk;
use App\Support\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

function sesiFitur3(string $peran = 'superadmin'): array
{
    return ['admin_auth' => ['name' => 'Uji Fitur 3', 'role' => $peran]];
}

/** Cadangkan lalu pulihkan berkas data demo agar tidak mengubah data asli. */
function denganDataFitur3(array $berkas, Closure $uji): void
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

/** @return array<string, mixed> */
function pengajuanUjiFitur3(int $id, string $instansi, string $status, array $ubah = []): array
{
    return array_merge([
        'id' => $id,
        'instansi' => $instansi,
        'organisasi' => 'Unit Uji',
        'pic' => 'PIC Uji',
        'email' => 'uji'.$id.'@contoh.go.id',
        'telp' => '0812000000',
        'status' => $status,
        'bidang' => 'VSGA',
    ], $ubah);
}

/**
 * Peta id baris Inbox => tampil di server (tidak punya atribut hidden).
 *
 * @return array<string, bool>
 */
function barisInboxFitur3(string $html): array
{
    preg_match_all('/<tr id="row-inbox-([^"]+)"([^>]*)>/s', $html, $cocok, PREG_SET_ORDER);

    $hasil = [];
    foreach ($cocok as $baris) {
        $hasil[$baris[1]] = ! str_contains($baris[2], 'hidden');
    }

    return $hasil;
}

/** Angka pada tab status tertentu. */
function hitungTabFitur3(string $html, string $kunci): int
{
    preg_match(
        '/id="tab-'.preg_quote($kunci, '/').'"[\s\S]*?status-tab-count">(\d+)</',
        $html,
        $cocok
    );

    return (int) ($cocok[1] ?? -1);
}

/** Rasio kontras dua token warna pada panel.css/tokens.css. */
function kontrasBadgeFitur3(string $kelas): float
{
    $css = (string) file_get_contents(public_path('assets/admin/css/panel.css'));
    $tokens = (string) file_get_contents(public_path('assets/shared/css/tokens.css'));

    preg_match('/\.'.preg_quote($kelas, '/').'\s*\{([^}]*)\}/', $css, $blok);
    $isi = $blok[1] ?? '';

    $token = static function (string $nama) use ($tokens): string {
        preg_match('/--'.preg_quote($nama, '/').'\s*:\s*(#[0-9A-Fa-f]{6})/', $tokens, $cocok);

        return $cocok[1] ?? '';
    };

    preg_match('/(?<!-)color:\s*var\(--([\w-]+)\)/', $isi, $fg);
    preg_match('/background-color:\s*var\(--([\w-]+)\)/', $isi, $bg);

    $luminansi = static function (string $hex): float {
        $kanal = [];
        foreach ([0, 2, 4] as $i) {
            $v = hexdec(substr(ltrim($hex, '#'), $i, 2)) / 255;
            $kanal[] = $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $kanal[0] + 0.7152 * $kanal[1] + 0.0722 * $kanal[2];
    };

    $l1 = $luminansi($token($fg[1] ?? ''));
    $l2 = $luminansi($token($bg[1] ?? ''));

    return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
}

// ------------------------------------------------------------------ pemetaan

test('pemetaan status internal memakai satu sumber config', function () {
    expect(StatusPengajuan::label('Menunggu'))->toBe('Pending')
        ->and(StatusPengajuan::label('disetujui'))->toBe('Approved')
        ->and(StatusPengajuan::label('Ditolak'))->toBe('Ditolak')
        ->and(StatusPengajuan::kelas('Menunggu'))->toBe('badge badge-warning')
        ->and(StatusPengajuan::kelas('Disetujui'))->toBe('badge badge-success')
        ->and(StatusPengajuan::kelas('Ditolak'))->toBe('badge badge-danger');

    // Nilai asing tidak dianggap status dan tidak pernah diteruskan mentah.
    expect(StatusPengajuan::kunci('menunggu-sekali'))->toBe('')
        ->and(StatusPengajuan::filter('<script>alert(1)</script>'))->toBe('semua')
        ->and(StatusPengajuan::filter(['menunggu']))->toBe('semua')
        ->and(StatusPengajuan::filter('Disetujui'))->toBe('disetujui');

    expect(StatusPengajuan::hitung([
        ['status' => 'Menunggu'],
        ['status' => 'Disetujui'],
        ['status' => 'Ditolak'],
        ['status' => 'Tidak Dikenal'],
        [],
    ]))->toBe(['semua' => 5, 'menunggu' => 1, 'disetujui' => 1, 'ditolak' => 1]);

    // Data kosong: semua tab bernilai nol, bukan error.
    expect(StatusPengajuan::hitung([]))->toBe([
        'semua' => 0, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0,
    ]);
});

// --------------------------------------------------------------- menu & akses

test('menu Dokumen hanya muncul pada peran berhak', function () {
    $superadmin = $this->withSession(sesiFitur3('superadmin'))
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->getContent();

    expect($superadmin)->toContain(route('superadmin.dokumen'))
        ->toContain('<span class="link-label">Dokumen</span>');

    // Urutan sidebar: Inbox Pengajuan -> Dokumen -> Draf Proposal.
    $posisi = static fn (string $jarum): int => (int) strpos($superadmin, $jarum);
    expect($posisi(route('superadmin.inbox')))->toBeGreaterThan(0)
        ->and($posisi(route('superadmin.dokumen')))->toBeGreaterThan(0)
        ->and($posisi(route('superadmin.inbox')))->toBeLessThan($posisi(route('superadmin.dokumen')))
        ->and($posisi(route('superadmin.dokumen')))->toBeLessThan($posisi(route('superadmin.draf_proposal')));

    $kerjasama = $this->withSession(sesiFitur3('admin_kerjasama'))
        ->get(route('kerjasama.inbox'))
        ->assertOk()
        ->getContent();

    expect($kerjasama)->toContain(route('kerjasama.dokumen'))
        ->toContain('<span class="link-label">Dokumen</span>');

    $konten = $this->withSession(sesiFitur3('admin_konten'))
        ->get(route('konten.dashboard_konten'))
        ->assertOk()
        ->getContent();

    expect($konten)->not->toContain('/'.AdminAkses::path('admin_konten').'/dokumen');
});

test('akses halaman Dokumen mengikuti peta izin, termasuk lintas prefix', function () {
    // Tamu: route ada, middleware mengarahkan ke login prefix peran.
    $this->get(route('superadmin.dokumen'))
        ->assertRedirect(route('superadmin.login'));
    $this->get(route('kerjasama.dokumen'))
        ->assertRedirect(route('kerjasama.login'));
    $this->get(route('superadmin.dashboard'))
        ->assertRedirect(route('superadmin.login'));

    $this->withSession(sesiFitur3('superadmin'))
        ->get(route('superadmin.dokumen'))
        ->assertOk();

    // Prefix lain = 404 (pola proyek), bukan hanya menu disembunyikan.
    $this->withSession(sesiFitur3('superadmin'))
        ->get(route('kerjasama.dokumen'))
        ->assertNotFound();

    $this->withSession(sesiFitur3('admin_kerjasama'))
        ->get(route('kerjasama.dokumen'))
        ->assertOk();

    $this->withSession(sesiFitur3('admin_kerjasama'))
        ->get(route('superadmin.dokumen'))
        ->assertNotFound();

    // Admin konten tidak punya kemampuan dokumen.
    $this->withSession(sesiFitur3('admin_konten'))
        ->get('/'.AdminAkses::path('admin_konten').'/dokumen')
        ->assertNotFound();

    // Sesi mitra tidak membuka panel admin.
    $this->flushSession();
    $this->withSession(['mitra_data' => ['username' => 'user1']])
        ->get(route('superadmin.dokumen'))
        ->assertRedirect(route('superadmin.login'));
});

test('dua nama route Dokumen memakai controller yang sama', function () {
    $superadmin = Route::getRoutes()->getByName('superadmin.dokumen');
    $kerjasama = Route::getRoutes()->getByName('kerjasama.dokumen');

    expect($superadmin)->not->toBeNull()
        ->and($kerjasama)->not->toBeNull()
        ->and($superadmin->getActionName())->toBe($kerjasama->getActionName())
        ->and($superadmin->getActionName())->toContain('AdminDokumenController@indeks');
});

// -------------------------------------------------------------------- dokumen

test('halaman Dokumen menampilkan kolom, badge jenis berkas, dan status Bermitra', function () {
    denganDataFitur3([DokumenMitra::path()], function () {
        File::put(DokumenMitra::path(), json_encode([
            [
                'uuid' => '11111111-1111-4111-8111-111111111111',
                'instansi' => 'Universitas Uji',
                'jenis_berkas' => 'PKS',
                'tanggal_disetujui' => '2026-05-04',
            ],
            [
                'uuid' => '22222222-2222-4222-8222-222222222222',
                'instansi' => 'Mitra Arsip Lama',
                'jenis_berkas' => null,
                'tanggal_disetujui' => 'bukan-tanggal',
            ],
        ], JSON_PRETTY_PRINT));

        $html = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.dokumen'))
            ->assertOk()
            ->getContent();

        $tanggal = CarbonImmutable::parse('2026-05-04')->translatedFormat('d F Y');

        expect($html)->toContain('Nama Mitra')
            ->toContain('Jenis Berkas')
            ->toContain('Tanggal Disetujui')
            ->toContain('Status')
            ->toContain('Aksi')
            ->toContain('Bermitra')
            ->toContain('badge badge-success')
            ->toContain('badge-berkas--ungu')
            ->toContain('badge-berkas-kosong')
            ->toContain($tanggal)
            ->toContain('Belum tersedia')
            ->not->toContain('onerror=');
    });
});

test('pencarian dan paginasi Dokumen bekerja, state kosong aman', function () {
    denganDataFitur3([DokumenMitra::path()], function () {
        $rows = [];
        for ($i = 1; $i <= 12; $i++) {
            $rows[] = [
                'uuid' => sprintf('33333333-3333-4333-8333-%012d', $i),
                'instansi' => 'Mitra Uji '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'jenis_berkas' => 'MoU',
                'tanggal_disetujui' => '2026-01-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ];
        }
        File::put(DokumenMitra::path(), json_encode($rows, JSON_PRETTY_PRINT));

        $satu = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.dokumen'))
            ->assertOk();

        expect(substr_count($satu->getContent(), 'class="cell-strong"'))->toBe(10);
        $satu->assertSee('Menampilkan halaman 1 dari 2');

        $dua = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.dokumen', ['page' => 2]))
            ->assertOk();

        expect(substr_count($dua->getContent(), 'class="cell-strong"'))->toBe(2);
        $dua->assertSee('Mitra Uji 12');

        $cari = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.dokumen', ['q' => 'Uji 03']))
            ->assertOk();

        expect(substr_count($cari->getContent(), 'class="cell-strong"'))->toBe(1);
        $cari->assertSee('Mitra Uji 03');

        $kosong = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.dokumen', ['q' => 'tidak-ada']))
            ->assertOk();

        $kosong->assertSee('Tidak ada dokumen yang cocok')
            ->assertSee('Tampilkan semua dokumen');
    });
});

test('Dokumen tanpa data menampilkan state kosong tanpa error', function () {
    denganDataFitur3([DokumenMitra::path()], function () {
        File::put(DokumenMitra::path(), '[]');

        $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.dokumen'))
            ->assertOk()
            ->assertSee('Belum ada dokumen kerja sama yang disetujui.')
            ->assertDontSee('Navigasi halaman dokumen');
    });
});

test('pencarian Dokumen meng-escape input pengguna', function () {
    $html = $this->withSession(sesiFitur3('superadmin'))
        ->get(route('superadmin.dokumen', ['q' => '<script>alert("xss")</script>']))
        ->assertOk()
        ->getContent();

    expect($html)->not->toContain('<script>alert("xss")</script>')
        ->toContain('&lt;script&gt;');
});

// ---------------------------------------------------------------------- inbox

test('Inbox menampilkan tab status dengan hitungan dan badge yang benar', function () {
    denganDataFitur3([PengajuanMasuk::path()], function () {
        PengajuanMasuk::save([
            pengajuanUjiFitur3(1, 'Universitas Satu', 'Menunggu'),
            pengajuanUjiFitur3(2, 'Universitas Dua', 'Menunggu'),
            pengajuanUjiFitur3(3, 'Institut Tiga', 'Disetujui'),
            pengajuanUjiFitur3(4, 'Politeknik Empat', 'Disetujui'),
            pengajuanUjiFitur3(5, 'Sekolah Lima', 'Ditolak'),
        ]);

        $html = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox'))
            ->assertOk()
            ->getContent();

        expect($html)->toContain('role="tablist"')
            ->toContain('aria-label="Filter status pengajuan"')
            ->toContain('role="tab"')
            ->toContain('aria-selected="true"')
            ->toContain('aria-controls="panel-inbox"')
            ->toContain('role="tabpanel"')
            ->toContain('aria-labelledby="tab-semua"')
            ->toContain('badge badge-warning">Pending</span>')
            ->toContain('badge badge-success">Approved</span>')
            ->toContain('badge badge-danger">Ditolak</span>');

        expect(hitungTabFitur3($html, 'semua'))->toBe(5)
            ->and(hitungTabFitur3($html, 'menunggu'))->toBe(2)
            ->and(hitungTabFitur3($html, 'disetujui'))->toBe(2)
            ->and(hitungTabFitur3($html, 'ditolak'))->toBe(1);

        // Tab aktif awal = Semua; semua baris halaman 1 tampil.
        expect(barisInboxFitur3($html))->toBe([
            '1' => true, '2' => true, '3' => true, '4' => true, '5' => true,
        ]);
    });
});

test('filter status sisi server hanya menampilkan baris yang cocok', function (string $status, array $harapan) {
    denganDataFitur3([PengajuanMasuk::path()], function () use ($status, $harapan) {
        PengajuanMasuk::save([
            pengajuanUjiFitur3(1, 'Universitas Satu', 'Menunggu'),
            pengajuanUjiFitur3(2, 'Universitas Dua', 'Menunggu'),
            pengajuanUjiFitur3(3, 'Institut Tiga', 'Disetujui'),
            pengajuanUjiFitur3(4, 'Politeknik Empat', 'Disetujui'),
            pengajuanUjiFitur3(5, 'Sekolah Lima', 'Ditolak'),
        ]);

        $html = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox', ['status' => $status]))
            ->assertOk()
            ->getContent();

        expect(barisInboxFitur3($html))->toBe($harapan);
    });
})->with([
    'pending' => ['menunggu', ['1' => true, '2' => true, '3' => false, '4' => false, '5' => false]],
    'approved' => ['disetujui', ['1' => false, '2' => false, '3' => true, '4' => true, '5' => false]],
    'ditolak' => ['ditolak', ['1' => false, '2' => false, '3' => false, '4' => false, '5' => true]],
    // Nilai tersimpan boleh berhuruf besar; filter menormalkan sendiri.
    'label tersimpan' => ['Disetujui', ['1' => false, '2' => false, '3' => true, '4' => true, '5' => false]],
]);

test('parameter status asing diabaikan tanpa error dan tanpa XSS', function () {
    denganDataFitur3([PengajuanMasuk::path()], function () {
        PengajuanMasuk::save([
            pengajuanUjiFitur3(1, 'Universitas Satu', 'Menunggu'),
            pengajuanUjiFitur3(2, 'Institut Dua', 'Disetujui'),
        ]);

        foreach (['aneh', '<script>alert(1)</script>', 'OR 1=1--'] as $status) {
            $html = $this->withSession(sesiFitur3('superadmin'))
                ->get(route('superadmin.inbox', ['status' => $status]))
                ->assertOk()
                ->getContent();

            // Kembali ke tab Semua, semua baris tampil, tidak ada payload mentah.
            expect(barisInboxFitur3($html))->toBe(['1' => true, '2' => true])
                ->and($html)->not->toContain('<script>alert(1)</script>')
                ->and($html)->toContain('id="tab-semua"');
        }

        // ?status[]=... (array) juga tidak boleh memecahkan halaman.
        $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox', ['status' => ['menunggu']]))
            ->assertOk();
    });
});

test('filter status benar saat digabung pencarian dan paginasi', function () {
    denganDataFitur3([PengajuanMasuk::path()], function () {
        $rows = [];
        for ($i = 1; $i <= 12; $i++) {
            $rows[] = pengajuanUjiFitur3($i, 'Mitra Uji '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'Menunggu');
        }
        $rows[] = pengajuanUjiFitur3(13, 'Mitra Khusus', 'Disetujui');
        PengajuanMasuk::save($rows);

        // 12 pending -> halaman 2 berisi 2 baris.
        $page2 = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox', ['status' => 'menunggu', 'page' => 2]))
            ->assertOk();

        $html = $page2->getContent();
        $tampil = barisInboxFitur3($html);
        $terlihat = array_keys(array_filter($tampil));

        expect($terlihat)->toBe([11, 12])
            ->and(hitungTabFitur3($html, 'menunggu'))->toBe(12)
            ->and($html)->toContain('Menampilkan halaman 2 dari 2');

        // Pencarian mempersempit dataset & hitungan tab.
        $cari = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox', ['q' => 'Khusus']))
            ->assertOk()
            ->getContent();

        expect(hitungTabFitur3($cari, 'semua'))->toBe(1)
            ->and(hitungTabFitur3($cari, 'menunggu'))->toBe(0)
            ->and(barisInboxFitur3($cari))->toBe(['13' => true]);

        // Kombinasi pencarian + status tanpa hasil: state kosong tampil.
        $kosong = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox', ['q' => 'Khusus', 'status' => 'menunggu']))
            ->assertOk()
            ->getContent();

        expect(barisInboxFitur3($kosong))->toBe(['13' => false])
            ->and(hitungTabFitur3($kosong, 'semua'))->toBe(1);

        preg_match('/<tr data-kosong([^>]*)>/', $kosong, $barisKosong);
        expect($barisKosong[1] ?? '')->not->toContain('hidden');
    });
});

test('form pencarian membawa tab aktif dan URL diselaraskan tanpa reload', function () {
    denganDataFitur3([PengajuanMasuk::path()], function () {
        PengajuanMasuk::save([pengajuanUjiFitur3(1, 'Universitas Satu', 'Menunggu')]);

        $tanpaFilter = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox'))
            ->assertOk()
            ->getContent();

        // Input status selalu ada agar skrip bisa memperbaruinya saat tab diganti.
        expect($tanpaFilter)->toContain('id="form-cari-inbox"')
            ->toContain('name="status" value=""');

        $denganFilter = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox', ['status' => 'menunggu']))
            ->assertOk()
            ->getContent();

        expect($denganFilter)->toContain('name="status" value="menunggu"')
            // Skrip: form & URL mengikuti tab yang terlihat, bukan status muat awal.
            ->toContain("inputStatus.value = kunci === 'semua'")
            ->toContain('window.history.replaceState')
            ->toContain('data-hapus-cari');
    });
});

test('data lama tanpa status tetap tampil tanpa error', function () {
    denganDataFitur3([PengajuanMasuk::path()], function () {
        $lama = pengajuanUjiFitur3(9, 'Mitra Lama', 'Menunggu');
        unset($lama['status']);
        PengajuanMasuk::save([$lama]);

        $html = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox'))
            ->assertOk()
            ->getContent();

        expect(barisInboxFitur3($html))->toBe(['9' => true])
            ->and(hitungTabFitur3($html, 'semua'))->toBe(1)
            ->and(hitungTabFitur3($html, 'menunggu'))->toBe(0);
    });
});

// ------------------------------------------------------------- aksi & log

test('aksi setujui dan tolak tetap bekerja setelah filter serta tercatat di log', function () {
    denganDataFitur3([PengajuanMasuk::path(), LogAktivitas::path()], function () {
        PengajuanMasuk::save([
            pengajuanUjiFitur3(77, 'Universitas Setuju', 'Menunggu'),
            pengajuanUjiFitur3(78, 'Universitas Tolak', 'Menunggu'),
        ]);

        $kembali = route('superadmin.inbox', ['status' => 'menunggu']);

        $this->withSession(sesiFitur3('superadmin'))
            ->from($kembali)
            ->post(route('superadmin.inbox.approve', '77'))
            ->assertRedirect($kembali)
            ->assertSessionHas('ok');

        expect(PengajuanMasuk::cari(77)['status'] ?? null)->toBe('Disetujui');

        $log = LogAktivitas::all()[0] ?? [];
        expect($log['aksi'] ?? null)->toBe('inbox.approve')
            ->and($log['target'] ?? null)->toBe('77')
            ->and($log['peran'] ?? null)->toBe('superadmin');

        $this->withSession(sesiFitur3('superadmin'))
            ->from($kembali)
            ->post(route('superadmin.inbox.reject', '78'), [
                'feedback' => 'Alasan uji penolakan yang sah.',
            ])
            ->assertRedirect($kembali)
            ->assertSessionHas('ok');

        $ditolak = PengajuanMasuk::cari(78);
        expect($ditolak['status'] ?? null)->toBe('Ditolak')
            ->and($ditolak['feedback'] ?? null)->toBe('Alasan uji penolakan yang sah.');

        expect(LogAktivitas::all()[0]['aksi'] ?? null)->toBe('inbox.reject');
    });
});

// -------------------------------------------------------------------- tampilan

test('ParameterKueri hanya menerima string dan membatasi panjang', function () {
    expect(ParameterKueri::teks(['<script>']))->toBe('')
        ->and(ParameterKueri::teks(null))->toBe('')
        ->and(ParameterKueri::teks(123))->toBe('')
        ->and(ParameterKueri::teks('  Universitas Indonesia  '))->toBe('Universitas Indonesia')
        ->and(ParameterKueri::teks(str_repeat('a', 150)))->toBe(str_repeat('a', 100));
});

test('parameter kueri berbentuk array tidak membuat halaman error', function () {
    denganDataFitur3([PengajuanMasuk::path(), DokumenMitra::path()], function () {
        PengajuanMasuk::save([pengajuanUjiFitur3(1, 'Universitas Satu', 'Menunggu')]);

        // ?q[]=x tidak boleh menjadi 500; dianggap pencarian kosong.
        $html = $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.inbox', ['q' => ['<script>'], 'page' => ['1']]))
            ->assertOk()
            ->getContent();

        expect(barisInboxFitur3($html))->toBe(['1' => true])
            ->and($html)->toContain('name="q" value=""');

        $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.dokumen', ['q' => ['x'], 'page' => ['2']]))
            ->assertOk();

        // Halaman lain memakai pembaca kueri yang sama (pencegahan 500).
        $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.masa_aktif', ['q' => ['x']]))
            ->assertOk();

        // Aktivitas: array ditolak validasi (redirect), bukan error 500.
        $this->withSession(sesiFitur3('superadmin'))
            ->get(route('superadmin.aktivitas', ['q' => ['x']]))
            ->assertStatus(302);
    });
});

test('badge status memenuhi kontras AA terhadap latarnya', function (string $kelas) {
    $rasio = kontrasBadgeFitur3($kelas);

    expect($rasio)->toBeGreaterThanOrEqual(4.5, "Kontras {$kelas} = ".round($rasio, 2));
})->with(['badge-warning', 'badge-success', 'badge-danger']);

test('tab status dapat digulir horizontal dan skrip tidak memakai innerHTML', function () {
    $css = (string) file_get_contents(public_path('assets/admin/css/panel.css'));

    preg_match('/\.status-tabs\s*\{([^}]*)\}/', $css, $blokTab);
    preg_match('/\.table-scroll\s*\{([^}]*)\}/', $css, $blokTabel);

    expect($blokTab[1] ?? '')->toContain('overflow-x: auto')
        ->and($blokTabel[1] ?? '')->toContain('overflow-x: auto');

    $view = (string) file_get_contents(resource_path('views/admin/inbox.blade.php'));
    expect($view)->not->toContain('innerHTML')
        ->toContain('textContent');
});
