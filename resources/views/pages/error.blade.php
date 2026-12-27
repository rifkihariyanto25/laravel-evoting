@extends('layouts.app')

@php($code = $exception->getStatusCode())
@section('title', 'Halaman tidak bisa dibuka')

@section('content')
<div class="surat bantal" style="max-width: 720px">
    @if ($code === 419)
        <h1>Halaman ini sudah terlalu lama dibuka</h1>
        <p>Demi keamanan, sesinya berakhir dan kiriman terakhir belum masuk. Masuk lagi, lalu ulangi.</p>
    @elseif ($code === 403)
        <h1>Halaman ini tidak bisa Anda buka</h1>
        <p>{{ str_contains($exception->getMessage(), 'terkunci') ? $exception->getMessage() : 'Akun Anda tidak punya izin untuk halaman ini. Minta izin ke admin pemilihan.' }}</p>
    @else
        <h1>Halaman tidak ditemukan</h1>
        <p>Alamatnya mungkin salah ketik, atau datanya sudah dihapus.</p>
    @endif
    <a href="{{ url('/') }}" class="t t1" style="justify-self: start">Ke Halaman Utama</a>
</div>
@endsection
