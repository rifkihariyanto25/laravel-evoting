@extends('layouts.app')

@section('title', 'Ubah calon')

@section('content')
<div>
    <a href="{{ route('app.candidate.index') }}" class="baca">Kembali ke daftar</a>
    <h1>Ubah calon</h1>
</div>
@include('pages.app.candidate.form')
@endsection
