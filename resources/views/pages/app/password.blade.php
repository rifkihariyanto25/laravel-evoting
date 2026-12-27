@extends('layouts.app')

@section('title', 'Ganti kata sandi')

@section('content')
<div>
    <a href="{{ route('app.dashboard') }}" class="baca">Kembali ke ringkasan</a>
    <h1>Ganti kata sandi</h1>
    <p class="brk">Untuk akun {{ Auth::user()->email }}</p>
</div>
<form action="{{ route('app.password.update') }}" method="POST" class="surat bantal tk formulir">
    @csrf
    @method('PUT')
    <input type="hidden" name="username" value="{{ Auth::user()->email }}" autocomplete="username">
    <x-isian name="current_password" label="Kata sandi sekarang" type="password" autocomplete="current-password" required />
    <x-isian name="password" label="Kata sandi baru" type="password" minlength="8" autocomplete="new-password" bantuan="Paling sedikit 8 karakter." required />
    <x-isian name="password_confirmation" label="Ulangi kata sandi baru" type="password" minlength="8" autocomplete="new-password" required />
    <button type="submit" class="t t1">Ganti Kata Sandi</button>
</form>
@endsection
