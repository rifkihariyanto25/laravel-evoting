@extends('layouts.app')

@section('title', 'Ubah pemilih')

@section('content')
<div>
    <a href="{{ route('app.voter.index') }}" class="baca">Kembali ke daftar</a>
    <h1>Ubah pemilih</h1>
</div>
@include('pages.app.voter.form')
@endsection
