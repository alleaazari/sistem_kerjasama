{{--
    Badge jenis berkas kerja sama (MoU / PKS / IA).

    Pemakaian:
        <x-badge-berkas :kode="$row['jenis_berkas'] ?? null" />

    Teks selalu tampil (tidak bergantung warna). Kode yang belum dikenal atau
    kosong (data lama tanpa kolom jenis_berkas) tampil sebagai "-" tanpa error.
--}}
@props(['kode' => null])

@php
    $item = \App\Support\JenisBerkas::item($kode);
@endphp

@if ($item !== null)
    <span class="badge-berkas badge-berkas--{{ $item['warna'] }}">{{ $item['label'] }}</span>
@else
    <span class="badge-berkas-kosong" title="Jenis berkas belum tercatat">-</span>
@endif
