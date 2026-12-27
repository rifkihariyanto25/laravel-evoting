@extends('layouts.app')

@section('title', 'Ubah pemilih')

@section('content')
<div>
    <a href="{{ route('app.voter.index') }}" class="baca">Kembali ke daftar</a>
    <h1>Ubah pemilih</h1>
</div>
@include('pages.app.voter.form')
@can('token-create')
    @if ($voter->token_created_at && ! $voter->voted_at)
        <section class="tk formulir">
            <h2>Kartu hilang atau rusak</h2>
            <p>Token lama tidak bisa ditampilkan lagi. Buat token baru, lalu cetak kartunya.</p>
            <x-tanya id="token-baru" :action="route('app.token.store', ['voter_id' => $voter->id])" kelas="" tombol="Buat Token Baru" judul="Buat token baru untuk {{ $voter->name }}?" ya="Buat Token">
                Token di kartu lama langsung tidak berlaku.
            </x-tanya>
        </section>
    @endif
@endcan
@endsection
