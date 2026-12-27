@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
<div>
    <a href="{{ route('app.dashboard') }}" class="baca">Kembali ke ringkasan</a>
    <h1>Pengaturan</h1>
</div>
<form action="{{ route('app.setting.update') }}" method="POST" class="surat bantal tk formulir">
    @csrf
    @method('PUT')
    <x-isian name="organization" label="Nama organisasi" :value="$election->organization" maxlength="100" bantuan="Nama kampus, sekolah, atau wilayah RT/RW." required />
    <x-isian name="name" label="Nama pemilihan" :value="$election->name" maxlength="100" bantuan="Tampil di semua halaman, surat suara, dan kartu pemilih." required />
    @php($locked = $election->labelLocked())
    <fieldset class="tk8">
        <legend>Pemilih masuk dengan</legend>
        @foreach (['NIM' => 'untuk kampus', 'NIS/NISN' => 'untuk sekolah', 'Nomor Pemilih' => 'untuk RT/RW atau pemilihan lain'] as $label => $hint)
            <label class="cek"><input type="radio" class="kotak" name="identity_label" value="{{ $label }}" @checked(old('identity_label', $election->identity_label) === $label) @disabled($locked)><span><strong>{{ $label }}</strong>, {{ $hint }}</span></label>
        @endforeach
        @error('identity_label')<span class="salah" role="alert">{{ $message }}</span>@enderror
        <p class="kecil">{{ $locked ? 'Terkunci karena pemungutan suara sudah dibuka dan labelnya sudah tercetak di kartu.' : 'Nomor Pemilih cukup nomor urut. Jangan memakai NIK atau nomor KK.' }}</p>
    </fieldset>
    <button type="submit" class="t t1">Simpan Pengaturan</button>
</form>
@endsection
