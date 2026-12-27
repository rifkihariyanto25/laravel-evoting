@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<x-nama />
<h1>Masuk untuk memilih</h1>
<p>Isi nomor dan token yang tertulis di kartu Anda.</p>
<form action="{{ route('login.store') }}" method="POST" autocomplete="off">
    @csrf
    <x-isian name="identity_number" :label="$election->identity_label" autocapitalize="characters" spellcheck="false" maxlength="60" required />
    <x-isian name="token" label="Token" class="token" autocapitalize="characters" spellcheck="false" maxlength="20" bantuan="8 huruf dan angka. Huruf besar atau kecil sama saja, tanda hubung boleh dilewati." required />
    <button type="submit" class="t t1 penuh">Masuk</button>
</form>
<p class="kecil">Kartu hilang atau token ditolak? Minta kartu baru ke panitia pemilihan.</p>
<a href="{{ route('login.committee') }}" class="baca">Masuk sebagai admin atau panitia</a>
@endsection
