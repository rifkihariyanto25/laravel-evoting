@extends('layouts.app')

@section('title', 'Ubah pengguna')

@section('content')
<div>
    <a href="{{ route('app.user.index') }}" class="baca">Kembali ke daftar</a>
    <h1>Ubah pengguna</h1>
</div>
@include('pages.app.user.form')
@endsection
