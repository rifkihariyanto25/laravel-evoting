@extends('layouts.app')

@section('title', 'Tambah pasangan calon')

@section('content')
<div>
    <a href="{{ route('app.candidate.index') }}" class="baca">Kembali ke daftar</a>
    <h1>Tambah pasangan calon</h1>
</div>
@include('pages.app.candidate.form')
@endsection
