<?php

/*
|--------------------------------------------------------------------------
| Artikel: keyword, hashtag, RSS
|--------------------------------------------------------------------------
| Normalisasi server (bukan percaya klien), chip aman dari innerHTML, halaman
| artikel + tag + feed, serta RBAC peran yang mengelola artikel.
*/

use App\Support\ArtikelTaxonomy;
use App\Support\LandingCms;
use Illuminate\Support\Facades\File;

function sesiArtikel(string $role = 'superadmin'): array
{
    return ['admin_auth' => ['name' => 'Uji', 'role' => $role]];
}

/** Cadangkan lalu pulihkan berkas data agar tidak mengubah data asli. */
function denganDataArtikel(array $berkas, Closure $uji): void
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

// ------------------------------------------------------------ normalisasi

test('keyword dinormalisasi: huruf kecil, tanpa duplikat, dibatasi sepuluh', function () {
    $masukan = 'Kerjasama Komdigi, Pelatihan Digital, kerjasama komdigi,  KERJASAMA   KOMDIGI ';

    expect(ArtikelTaxonomy::keyword($masukan))
        ->toBe(['kerjasama komdigi', 'pelatihan digital']);

    $sebelas = implode(',', array_map(fn (int $i): string => 'kata'.$i, range(1, 11)));

    expect(ArtikelTaxonomy::keyword($sebelas))->toHaveCount(10);
});

test('keyword terlalu panjang atau berkarakter asing dibuang, bukan error', function () {
    $panjang = str_repeat('a', 41);

    expect(ArtikelTaxonomy::keyword('aman, '.$panjang))->toBe(['aman'])
        // Tag HTML dibuang, hurufnya tersisa sebagai satu keyword bersih.
        ->and(ArtikelTaxonomy::keyword('<script>alert(1)</script>'))->toBe(['script alert 1 script'])
        ->and(ArtikelTaxonomy::keyword('"><img onerror=alert(1)>'))->toBe(['img onerror alert 1']);
});

test('tag hanya huruf/angka/underscore, spasi dibuang, maksimal 30 karakter', function () {
    expect(ArtikelTaxonomy::tag('Komdigi, Pelatihan Digital, komdigi'))
        ->toBe(['Komdigi', 'PelatihanDigital']);

    expect(ArtikelTaxonomy::tag('tag_aman123'))->toBe(['tag_aman123'])
        ->and(ArtikelTaxonomy::tag(str_repeat('a', 31)))->toBe([])
        ->and(ArtikelTaxonomy::tag(str_repeat('a', 30)))->toHaveCount(1);

    $duaBelas = implode(',', array_map(fn (int $i): string => 'tag'.$i, range(1, 12)));
    expect(ArtikelTaxonomy::tag($duaBelas))->toHaveCount(10);
});

test('tag dari array hidden (tags[]) dan dari string fallback diproses sama', function () {
    expect(ArtikelTaxonomy::tag(['Komdigi', 'DTS']))->toBe(['Komdigi', 'DTS'])
        ->and(ArtikelTaxonomy::tag('Komdigi,DTS'))->toBe(['Komdigi', 'DTS'])
        ->and(ArtikelTaxonomy::tag(['Komdigi, DTS', 'komdigi']))->toBe(['Komdigi', 'DTS']);
});

test('payload berbahaya pada tag tidak pernah menghasilkan karakter markup', function () {
    foreach (['<script>alert(1)</script>', '"><img onerror=x>', 'a;DROP TABLE artikel', "\u{1F600}tag"] as $jahat) {
        foreach (ArtikelTaxonomy::tag($jahat) as $tag) {
            expect($tag)->toMatch('/^[\p{L}\p{N}_]+$/u');
        }
    }
});

test('data lama tanpa keyword/tag dianggap kosong, bukan error', function () {
    expect(ArtikelTaxonomy::tagTersimpan(null))->toBe([])
        ->and(ArtikelTaxonomy::keywordTersimpan(null))->toBe([])
        ->and(ArtikelTaxonomy::tagTersimpan(['rusak' => true]))->toBe([])
        ->and(ArtikelTaxonomy::memuatTag(null, 'komdigi'))->toBeFalse();
});

// ------------------------------------------------------------ admin form

test('simpan artikel menyimpan keyword dan tag ternormalisasi', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        $this->withSession(sesiArtikel())
            ->post(route('superadmin.artikel.store'), [
                'judul' => 'Artikel Keyword Uji',
                'konten' => 'Isi artikel.',
                'keyword' => 'Komdigi, Pelatihan Digital, komdigi',
                'tags' => ['Komdigi', 'Pelatihan Digital', '<script>alert(1)</script>'],
            ])->assertRedirect();

        $rows = app(LandingCms::class)->all()['artikel'];
        $baru = collect($rows)->firstWhere('judul', 'Artikel Keyword Uji');

        expect($baru)->not->toBeNull()
            ->and($baru['keyword'])->toBe(['komdigi', 'pelatihan digital'])
            ->and($baru['tags'])->toBe(['Komdigi', 'PelatihanDigital', 'scriptalert1script']);
    });
});

test('form artikel memuat input keyword dan chip tag dengan fallback tanpa JS', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        $html = $this->withSession(sesiArtikel('admin_konten'))
            ->get(route('konten.artikel'))
            ->assertOk()
            ->getContent();

        expect($html)->toContain('name="keyword"')
            ->toContain('Pisahkan dengan koma, contoh: kerjasama komdigi, pelatihan digital')
            ->toContain('data-chip-input')
            ->toContain('data-chip-field');
    });
});

test('skrip chip tidak memakai innerHTML dan membangun chip dengan textContent', function () {
    $blade = file_get_contents(resource_path('views/admin/_cms.blade.php'));

    expect($blade)->not->toContain('innerHTML')
        ->and($blade)->toContain('teks.textContent')
        ->and($blade)->toContain("hidden.name = 'tags[]'")
        ->and($blade)->toContain("e.key === 'Backspace'")
        ->and($blade)->toContain('aria-label');
});

// ------------------------------------------------------------ halaman publik

test('halaman artikel menampilkan tag terklik dan meta keywords ter-escape', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        $cms = app(LandingCms::class);
        $cms->save('artikel', [[
            'id' => 501,
            'judul' => 'Artikel Untuk Tag',
            'tanggal' => '1 Januari 2026',
            'konten' => 'Isi artikel uji.',
            'gambar' => '',
            'keyword' => ['komdigi', 'digital "terbaik"'],
            'tags' => ['Komdigi', 'DTS'],
        ]]);

        $html = $this->get(route('berita.detail', 'artikel-untuk-tag'))
            ->assertOk()
            ->getContent();

        expect($html)->toContain('href="'.route('artikel.tag', 'Komdigi').'"')
            ->toContain('#Komdigi')
            // Atribut keluar sudah di-escape; tanda kutip tidak memutus atribut.
            ->toContain('name="keywords"')
            ->toContain('content="komdigi, digital terbaik"')
            ->toContain('rel="alternate"')
            ->toContain(route('artikel.feed'));

        $cms->reset('artikel');
    });
});

test('data lama tanpa keyword/tag tetap membuka halaman artikel', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        app(LandingCms::class)->save('artikel', [[
            'id' => 502,
            'judul' => 'Artikel Lama Tanpa Tag',
            'tanggal' => '1 Januari 2026',
            'konten' => 'Isi.',
            'gambar' => '',
        ]]);

        $this->get(route('berita.detail', 'artikel-lama-tanpa-tag'))->assertOk();

        app(LandingCms::class)->reset('artikel');
    });
});

test('halaman tag hanya memuat artikel bertag itu', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        app(LandingCms::class)->save('artikel', [
            ['id' => 601, 'judul' => 'Punya Tag', 'tanggal' => '1 Januari 2026', 'konten' => '', 'gambar' => '', 'tags' => ['Komdigi']],
            ['id' => 602, 'judul' => 'Tanpa Tag', 'tanggal' => '1 Januari 2026', 'konten' => '', 'gambar' => '', 'tags' => ['Lain']],
        ]);

        $html = $this->get(route('artikel.tag', 'komdigi'))->assertOk()->getContent();

        expect($html)->toContain('Punya Tag')
            ->and($html)->not->toContain('Tanpa Tag');

        app(LandingCms::class)->reset('artikel');
    });
});

test('tag tak dikenal atau berbahaya menghasilkan daftar kosong tanpa error', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        app(LandingCms::class)->save('artikel', [[
            'id' => 603, 'judul' => 'Artikel Uji', 'tanggal' => '1 Januari 2026',
            'konten' => '', 'gambar' => '', 'tags' => ['Komdigi'],
        ]]);

        foreach (['tidak-ada', 'or_1_1', 'scriptalert1script', "'OR 1=1--"] as $tag) {
            $html = $this->get('/artikel/tag/'.rawurlencode($tag))->assertOk()->getContent();

            expect($html)->toContain('Belum ada artikel dengan tag ini')
                ->and($html)->not->toContain('<script>alert(1)</script>')
                ->and($html)->not->toContain('Artikel Uji');
        }

        // Tag yang setelah disaring menjadi kosong: rute tidak cocok (404),
        // bukan halaman 500 dan tanpa kebocoran.
        $this->get('/artikel/tag/'.rawurlencode('<>'))->assertNotFound();
        $this->get('/artikel/tag/'.rawurlencode('<script>alert(1)</script>'))->assertNotFound();

        app(LandingCms::class)->reset('artikel');
    });
});

// ------------------------------------------------------------ RSS feed

test('feed RSS valid, header benar, dan karakter khusus ter-escape', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        app(LandingCms::class)->save('artikel', [[
            'id' => 701,
            'judul' => 'Riset & Kolaborasi "Digital" <Terbaik>',
            'tanggal' => '1 Januari 2026',
            'konten' => 'Isi dengan & dan <tag>.',
            'gambar' => '',
            'tags' => ['Komdigi'],
        ]]);

        $response = $this->get(route('artikel.feed'));

        $response->assertOk();
        expect($response->headers->get('Content-Type'))->toContain('application/rss+xml');

        $xml = $response->getContent();

        expect($xml)->toContain('<rss version="2.0">')
            ->and($xml)->toContain('</channel>')
            ->and($xml)->toContain('Riset &amp; Kolaborasi &quot;Digital&quot; &lt;Terbaik&gt;')
            ->and($xml)->not->toContain('<Terbaik>');

        // XML harus terbaca parser.
        expect(simplexml_load_string($xml))->not->toBeFalse();

        app(LandingCms::class)->reset('artikel');
    });
});

test('feed maksimal dua puluh item dan hanya artikel yang ada di daftar publik', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        $rows = [];
        foreach (range(1, 25) as $i) {
            $rows[] = [
                'id' => 800 + $i,
                'judul' => 'Artikel Nomor '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'tanggal' => '1 Januari 2026',
                'konten' => 'Isi.',
                'gambar' => '',
            ];
        }

        app(LandingCms::class)->save('artikel', $rows);

        $xml = $this->get(route('artikel.feed'))->assertOk()->getContent();

        expect(substr_count($xml, '<item>'))->toBe(20);

        app(LandingCms::class)->reset('artikel');
    });
});

test('artikel bertanda draf tidak pernah muncul di feed, landing, tag, maupun detail', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        app(LandingCms::class)->save('artikel', [
            [
                'id' => 901, 'judul' => 'Artikel Terbit', 'tanggal' => '1 Januari 2026',
                'konten' => 'Isi terbit.', 'gambar' => '', 'tags' => ['Komdigi'], 'status' => 'terbit',
            ],
            [
                'id' => 902, 'judul' => 'Artikel Draf Rahasia', 'tanggal' => '1 Januari 2026',
                'konten' => 'Isi draf.', 'gambar' => '', 'tags' => ['Komdigi'], 'status' => 'draf',
            ],
            [
                'id' => 903, 'judul' => 'Artikel Tidak Diterbitkan', 'tanggal' => '1 Januari 2026',
                'konten' => 'Isi.', 'gambar' => '', 'tags' => ['Komdigi'], 'published' => false,
            ],
        ]);

        $feed = $this->get(route('artikel.feed'))->assertOk()->getContent();
        $landing = $this->get(route('landing'))->assertOk()->getContent();
        $tag = $this->get(route('artikel.tag', 'Komdigi'))->assertOk()->getContent();

        foreach ([$feed, $landing, $tag] as $html) {
            expect($html)->toContain('Artikel Terbit')
                ->and($html)->not->toContain('Artikel Draf Rahasia')
                ->and($html)->not->toContain('Artikel Tidak Diterbitkan');
        }

        // Detail artikel draf juga tidak boleh terbuka.
        $this->get(route('berita.detail', 'artikel-draf-rahasia'))->assertNotFound();

        app(LandingCms::class)->reset('artikel');
    });
});

// ------------------------------------------------------------ RBAC

test('admin_kerjasama dan tamu tidak boleh membuka atau menyimpan artikel', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        $sebelum = app(LandingCms::class)->all()['artikel'];

        // Tamu: dialihkan ke login (tidak 200, tidak menulis).
        $this->get(route('superadmin.artikel'))->assertRedirect();
        $this->post(route('superadmin.artikel.store'), ['judul' => 'Tamu'])->assertRedirect();

        // admin_kerjasama: ditolak (pola proyek menyamarkan sebagai 404),
        // pada GET maupun POST.
        foreach (['get', 'post'] as $metode) {
            $this->withSession(sesiArtikel('admin_kerjasama'))
                ->{$metode}(route('superadmin.artikel'))
                ->assertNotFound();
        }

        $this->withSession(sesiArtikel('admin_kerjasama'))
            ->post(route('superadmin.artikel.store'), ['judul' => 'Tidak Boleh'])
            ->assertNotFound();

        expect(app(LandingCms::class)->all()['artikel'])->toBe($sebelum);
    });
});

test('superadmin dan admin_konten sama-sama boleh mengelola artikel', function () {
    denganDataArtikel([app(LandingCms::class)->path()], function () {
        $this->withSession(sesiArtikel('superadmin'))
            ->get(route('superadmin.artikel'))->assertOk();

        $this->withSession(sesiArtikel('admin_konten'))
            ->get(route('konten.artikel'))->assertOk();

        $this->withSession(sesiArtikel('admin_konten'))
            ->post(route('konten.artikel.store'), [
                'judul' => 'Dari Admin Konten',
                'tags' => ['Komdigi'],
            ])->assertRedirect();

        $baru = collect(app(LandingCms::class)->all()['artikel'])
            ->firstWhere('judul', 'Dari Admin Konten');

        expect($baru['tags'])->toBe(['Komdigi']);
    });
});
