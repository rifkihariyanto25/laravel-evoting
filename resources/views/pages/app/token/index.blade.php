@extends('layouts.app')

@section('title', 'Kartu token')

@section('content')
<div class="tk8">
    <a href="{{ route('app.voter.index') }}" class="baca">Kembali ke pemilih</a>
    <h1>Kartu token</h1>
    <p>Setiap pemilih menerima satu kartu berisi nomor dan token untuk masuk.</p>
</div>
@if ($election->closed_at)
    <p class="surat bantal">Pemungutan suara sudah ditutup, jadi token tidak bisa dibuat lagi.</p>
@else
    <section class="surat bantal tk">
        @if ($waiting)
            <p><strong class="angka">{{ $waiting }}</strong> pemilih belum punya token</p>
            <p>Siapkan printer dulu. Token hanya tampil satu kali, sesudah itu yang tersimpan hanya bentuk acaknya.</p>
            <form action="{{ route('app.token.store') }}" method="POST">
                @csrf
                <button type="submit" class="t t1">Buat {{ min($waiting, $batch) }} Kartu</button>
            </form>
            @if ($waiting > $batch)<p class="kecil">Dibuat {{ $batch }} per kelompok, urut nomor. Cetak dulu yang pertama, lalu kembali ke sini.</p>@endif
        @elseif ($ready)
            <p>Semua pemilih yang punya nomor sudah dibuatkan token.</p>
        @else
            <p>Belum ada pemilih yang bisa dibuatkan token. Tambahkan pemilih dulu.</p>
        @endif
        @if ($unnumbered)<p class="kecil">{{ $unnumbered }} pemilih belum punya {{ $election->identity_label }}, jadi belum bisa dibuatkan kartu. Isi lewat Ubah di daftar pemilih atau lewat impor CSV.</p>@endif
    </section>
@endif
@if ($history->isNotEmpty())
    <section class="tk">
        <h2>Yang sudah dibuat</h2>
        <ul class="brs surat">
            @foreach ($history as $row)
                <li>
                    <div class="lbr"><strong>{{ $row->total }} kartu</strong><br><span class="kecil">{{ $row->token_created_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H.i') }} WIB, oleh {{ $row->tokenCreator?->email ?? 'akun yang sudah dihapus' }}</span></div>
                    @if ($row->unused && ! $election->closed_at)
                        <x-tanya id="ulang-{{ $loop->index }}" :action="route('app.token.store', ['batch' => $row->token_created_at->toDateTimeString()])" kelas="pendek" tombol="Buat Ulang" judul="Buat ulang {{ $row->unused }} kartu?" ya="Buat Ulang" aria-label="Buat ulang {{ $row->unused }} kartu dari {{ $row->token_created_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H.i') }}">
                            Kartu lama di kelompok ini langsung tidak berlaku. Pemilih yang sudah memilih tidak ikut.
                        </x-tanya>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="kecil">Kalau hanya satu kartu yang hilang, buka Ubah pada pemilih itu.</p>
    </section>
@endif
@endsection
