@extends('layouts.app')

@section('title', 'Pasangan calon')

@section('content')
@php($locked = (bool) $election->opened_at)
<div class="kpl">
    <div>
        <h1>Pasangan calon</h1>
        <p>Urutannya sama dengan surat suara.</p>
    </div>
    @unless ($locked)
        @can('candidate-create')<a href="{{ route('app.candidate.create') }}" class="t t1">Tambah Pasangan</a>@endcan
    @endunless
</div>
@if ($locked)
    <p class="st"><x-ikon n="kunci" /><span style="white-space: normal">Terkunci karena pemungutan suara sudah dibuka.</span></p>
@endif
@if ($candidates->isEmpty())
    <p class="surat bantal">Belum ada pasangan calon. Tekan Tambah Pasangan untuk mengisi surat suara.</p>
@else
    <ul class="brs surat">
        @foreach ($candidates as $candidate)
            <li style="align-items: flex-start">
                <span class="nmr">{{ $candidate->sort_order }}</span>
                <img class="foto kcl" src="{{ asset('storage/' . $candidate->image) }}" alt="Foto {{ $candidate->namaKetua }} dan {{ $candidate->namaWakilKetua }}" width="120" height="90" loading="lazy">
                <div class="lbr">
                    <h2>{{ $candidate->namaKetua }} dan {{ $candidate->namaWakilKetua }}</h2>
                    <details>
                        <summary class="baca">Baca visi dan misi</summary>
                        <div class="tk">@include('includes.visi')</div>
                    </details>
                </div>
                @unless ($locked)
                    <div class="ak">
                        @can('candidate-update')<a href="{{ route('app.candidate.edit', $candidate->id) }}" class="t pendek" aria-label="Ubah pasangan nomor {{ $candidate->sort_order }}">Ubah</a>@endcan
                        @can('candidate-delete')
                            <x-tanya id="hapus-{{ $candidate->id }}" :action="route('app.candidate.destroy', $candidate->id)" method="DELETE" kelas="tb pendek" tombol="Hapus" judul="Hapus pasangan nomor {{ $candidate->sort_order }}?" ya="Hapus Pasangan" aria-label="Hapus pasangan nomor {{ $candidate->sort_order }}">
                                {{ $candidate->namaKetua }} dan {{ $candidate->namaWakilKetua }} hilang dari surat suara. Nomor urut di bawahnya naik satu.
                            </x-tanya>
                        @endcan
                    </div>
                @endunless
            </li>
        @endforeach
    </ul>
    @unless ($locked)<p class="kecil">Data pasangan calon terkunci begitu pemungutan suara dibuka.</p>@endunless
@endif
@endsection
