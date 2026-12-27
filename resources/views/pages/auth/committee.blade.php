@extends('layouts.auth')

@section('title', 'Masuk panitia')

@section('content')
<x-nama />
<h1>Masuk panitia</h1>
<form action="{{ route('login.committee.store') }}" method="POST">
    @csrf
    <x-isian name="email" label="Email" type="email" autocomplete="username" required />
    <div class="f">
        <label for="password">Kata sandi</label>
        <div class="sandi">
            <input id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-galat" @enderror>
            <button type="button" data-lihat-sandi aria-label="Tampilkan kata sandi" aria-pressed="false"><x-ikon n="lihat" /></button>
        </div>
        @error('password')<span class="salah" id="password-galat">{{ $message }}</span>@enderror
    </div>
    <div>
        <label class="cek"><input type="checkbox" name="remember" value="1" class="kotak">Ingat saya di perangkat ini</label>
        <p class="kecil">Jangan dicentang kalau perangkat ini dipakai bergantian.</p>
    </div>
    <button type="submit" class="t t1 penuh">Masuk</button>
</form>
<p class="kecil">Lupa kata sandi? Minta admin menggantinya di menu Akses.</p>
<a href="{{ route('login') }}" class="baca">Masuk sebagai pemilih</a>
@endsection
