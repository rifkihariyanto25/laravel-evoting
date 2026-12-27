@extends('layouts.app')

@section('title', 'Cetak kartu')

@section('content')
<div class="tk layar">
    <h1>{{ $voters->count() }} kartu siap dicetak</h1>
    <p class="pesan gagal"><x-ikon n="kunci" /><span>Cetak atau simpan sebagai PDF sekarang. Token di halaman ini tidak bisa ditampilkan lagi. Jangan muat ulang halamannya.</span></p>
    <div class="jejer">
        <button type="button" class="t t1" data-cetak>Cetak Kartu</button>
        <a href="{{ route('app.token.index') }}" class="t">Selesai</a>
    </div>
    <p class="kecil">Kertas A4, 10 kartu per lembar. Potong di garis putus-putus.</p>
</div>
<ul class="kartu">
    @foreach ($voters as $voter)
        <li>
            <p><strong>{{ $election->name ?: 'E-Voting' }}</strong>@if ($election->organization)<br>{{ $election->organization }}@endif</p>
            <p>{{ $voter->name }}</p>
            <dl>
                <div><dt>{{ $election->identity_label }}</dt><dd>{{ $voter->identity_number }}</dd></div>
                <div><dt>Token</dt><dd>{{ substr($voter->plainToken, 0, 4) }}-{{ substr($voter->plainToken, 4) }}</dd></div>
            </dl>
            <p>Masuk di {{ preg_replace('#^https?://#', '', route('login')) }}. Jangan berikan token ini kepada siapa pun.</p>
        </li>
    @endforeach
</ul>
@endsection
