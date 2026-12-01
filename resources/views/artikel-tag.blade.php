@extends('layouts.user-public')

@section('title', 'Artikel Tag #'.$tag)
@section('body_class', 'artikel-tag-page')

@push('meta')
    <meta name="robots" content="noindex, follow">
@endpush

@section('content')
<div class="wrap wrap-main artikel-tag-wrap">
    <nav class="berita-back-bar" aria-label="Navigasi halaman">
        <a href="{{ route('landing') }}#berita" class="berita-back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Kembali ke Beranda</span>
        </a>
    </nav>

    <header class="artikel-tag-head">
        <h1 class="artikel-tag-title">Artikel dengan tag <span class="chip chip-statis">#{{ $tag }}</span></h1>
        <p class="artikel-tag-desc">
            @if (count($artikel) > 0)
                {{ count($artikel) }} artikel membahas topik ini.
            @else
                Belum ada artikel dengan tag ini.
            @endif
        </p>
    </header>

    @if (count($artikel) > 0)
        <div class="grid3">
            @foreach ($artikel as $a)
                @php $slug = \Illuminate\Support\Str::slug($a['judul'] ?? ''); @endphp
                <article class="news-card">
                    <div class="card-img-wrap">
                        <img src="{{ $a['gambar'] ?? '' }}" alt="" loading="lazy">
                    </div>
                    <div class="in">
                        <time class="date">{{ $a['tanggal'] ?? '' }}</time>
                        <h2 class="news-card-judul">
                            <a href="{{ route('berita.detail', $slug) }}">{{ $a['judul'] ?? '' }}</a>
                        </h2>
                        <p class="excerpt">{{ \Illuminate\Support\Str::limit((string) ($a['konten'] ?? ''), 92) }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <p class="artikel-tag-kosong">Coba jelajahi <a href="{{ route('landing') }}#berita">semua berita</a> atau pilih tag lain dari salah satu artikel.</p>
    @endif

    <p class="artikel-tag-feed">
        <a href="{{ route('artikel.feed') }}" class="artikel-feed-link">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.18 17.82a2.18 2.18 0 1 1-4.36 0 2.18 2.18 0 0 1 4.36 0zM1.82 8.36V12a10 10 0 0 1 10 10h3.64c0-7.54-6.1-13.64-13.64-13.64zM1.82 1.82V5.5c9.14 0 16.55 7.41 16.55 16.55h3.68C22.05 10.86 13.11 1.82 1.82 1.82z"/></svg>
            <span>Berlangganan RSS artikel</span>
        </a>
    </p>
</div>
@endsection
