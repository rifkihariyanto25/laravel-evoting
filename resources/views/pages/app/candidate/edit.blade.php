@extends('layouts.app')

@section('title', 'Ubah pasangan calon')

@section('content')
<div>
    <a href="{{ route('app.candidate.index') }}" class="baca">Kembali ke daftar</a>
    <h1>Ubah pasangan calon</h1>
</div>
@include('pages.app.candidate.form')
@endsection
