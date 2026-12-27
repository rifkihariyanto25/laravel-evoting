@extends('layouts.app')

@section('title', 'Impor pemilih')

@section('content')
@php($generic = $election->identity_label === App\Models\Election::GENERIC_LABEL)
<div>
    <a href="{{ route('app.voter.index') }}" class="baca">Kembali ke daftar</a>
    <h1>Impor pemilih dari CSV</h1>
</div>
@if ($csv?->errors)
    <section class="surat bantal tk" role="alert">
        <h2>Belum ada yang disimpan</h2>
        <p>Perbaiki {{ count($csv->errors) }} baris ini di berkasnya, lalu unggah lagi.</p>
        <ul class="tk8">
            @foreach (array_slice($csv->errors, 0, 50, true) as $line => $error)
                <li><strong>Baris {{ $line }}:</strong> {{ $error }}</li>
            @endforeach
        </ul>
        @if (count($csv->errors) > 50)<p class="kecil">Dan {{ count($csv->errors) - 50 }} baris lain.</p>@endif
    </section>
@elseif ($csv)
    @php($matched = count(array_filter($csv->rows, fn ($row) => $row['voter_id'])))
    <section class="surat bantal tk">
        <h2>Periksa sebelum disimpan</h2>
        <p>{{ count($csv->rows) - $matched }} pemilih baru.@if ($matched) {{ $matched }} pemilih lama dikenali dari emailnya dan hanya diberi nomor.@endif</p>
        <ul class="brs">
            @foreach (array_slice($csv->rows, 0, 20) as $row)
                <li><div class="lbr"><strong>{{ $row['name'] }}</strong><br><span class="kecil">{{ $election->identity_label }} {{ $row['number'] }}{{ $row['voter_id'] ? ', pemilih lama' : '' }}</span></div></li>
            @endforeach
        </ul>
        @if (count($csv->rows) > 20)<p class="kecil">Dan {{ count($csv->rows) - 20 }} pemilih lain.</p>@endif
        <form action="{{ route('app.voter.import.store') }}" method="POST" class="jejer">
            @csrf
            <input type="hidden" name="csv" value="{{ $csv->text }}">
            <button type="submit" class="t t1">Simpan {{ count($csv->rows) }} Pemilih</button>
            <a href="{{ route('app.voter.import') }}" class="t">Pilih Berkas Lain</a>
        </form>
    </section>
@endif
@if (! $csv || $csv->errors)
    <form action="{{ route('app.voter.import.store') }}" method="POST" enctype="multipart/form-data" class="surat bantal tk formulir">
        @csrf
        <x-isian name="file" label="Berkas CSV" type="file" accept=".csv,text/csv" bantuan="Paling besar 2 MB dan 5.000 pemilih. Hasilnya diperiksa dulu sebelum disimpan." required />
        <button type="submit" class="t t1">Periksa Berkas</button>
    </form>
    <section class="tk formulir">
        <h2>Isi berkasnya</h2>
        <p>Baris pertama berisi judul kolom: <strong>nomor</strong> dan <strong>nama</strong>. Pemisahnya boleh koma atau titik koma.</p>
        <ul class="poin">
            <li>{{ $generic ? 'Kolom nomor boleh dikosongkan. Nomor urut dibuat otomatis. Jangan isi NIK atau nomor KK.' : "Kolom nomor diisi {$election->identity_label}." }}</li>
            <li>Di Excel, atur format kolom nomor menjadi Teks supaya angka 0 di depan tidak hilang.</li>
            <li>Tambahkan kolom <strong>email</strong> hanya untuk memberi nomor kepada pemilih yang dulu didaftarkan dengan email.</li>
        </ul>
        <a href="data:text/csv;charset=utf-8,nomor%3Bnama%0D%0A" download="pemilih.csv" class="baca">Unduh berkas kosong</a>
    </section>
@endif
@endsection
