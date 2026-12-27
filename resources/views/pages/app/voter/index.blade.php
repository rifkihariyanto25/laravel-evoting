@extends('layouts.app')

@section('title', 'Pemilih')

@section('content')
<div class="kpl">
    <h1>Pemilih</h1>
    <div class="jejer">
        @can('voter-create')
            <a href="{{ route('app.voter.create') }}" class="t t1">Tambah Pemilih</a>
            <a href="{{ route('app.voter.import') }}" class="t">Impor CSV</a>
        @endcan
        @can('token-create')<a href="{{ route('app.token.index') }}" class="t">Kartu Token</a>@endcan
    </div>
</div>
<div class="kpl" style="align-items: end">
    <form action="{{ route('app.voter.index') }}" method="GET" class="f" role="search" style="flex: 1 1 300px; max-width: 480px">
        <label for="cari">Cari nama atau nomor</label>
        <div class="cari">
            <input id="cari" name="cari" type="search" value="{{ $search }}">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <button type="submit" class="t">Cari</button>
        </div>
    </form>
    <nav class="pilihan" aria-label="Saring status">
        @foreach (['' => 'Semua', 'belum' => 'Belum memilih', 'sudah' => 'Sudah memilih', 'token' => 'Belum ada token'] as $key => $text)
            <a href="{{ route('app.voter.index', array_filter(['cari' => $search, 'status' => $key])) }}" @if ($status === (string) $key) class="aktif" aria-current="true" @endif>{{ $text }}</a>
        @endforeach
    </nav>
</div>
@if ($voters->isEmpty())
    <p class="surat bantal">{{ $search || $status ? 'Tidak ada pemilih yang cocok. Coba kata lain atau pilih Semua.' : 'Belum ada pemilih. Tekan Tambah Pemilih untuk satu orang, atau Impor CSV untuk banyak sekaligus.' }}</p>
@else
    <p class="kecil">Menampilkan {{ $voters->firstItem() }} sampai {{ $voters->lastItem() }} dari {{ $voters->total() }} pemilih</p>
    <ul class="brs surat">
        @foreach ($voters as $voter)
            <li>
                <div class="lbr"><strong>{{ $voter->name }}</strong><br><span class="kecil">{{ $voter->identity_number ? "$label $voter->identity_number" : "$label belum diisi" }}@if ($voter->user->email)<br>{{ $voter->user->email }}@endif</span></div>
                @if ($voter->voted_at)
                    <span class="st sdh"><x-ikon n="cek" />Sudah memilih</span>
                @elseif (! $voter->token_created_at)
                    <span class="st"><x-ikon n="kunci" />Belum ada token</span>
                @else
                    <span class="st blm"><x-ikon n="jam" />Belum memilih</span>
                @endif
                <div class="ak">
                    @can('voter-update')<a href="{{ route('app.voter.edit', $voter->id) }}" class="t pendek" aria-label="Ubah {{ $voter->name }}">Ubah</a>@endcan
                    @unless ($voter->voted_at)
                        @can('voter-delete')
                            <x-tanya id="hapus-{{ $voter->id }}" :action="route('app.voter.destroy', $voter->id)" method="DELETE" kelas="tb pendek" tombol="Hapus" judul="Hapus {{ $voter->name }}?" ya="Hapus Pemilih" aria-label="Hapus {{ $voter->name }}">
                                Akunnya ikut terhapus dan tidak bisa dipakai masuk lagi.
                            </x-tanya>
                        @endcan
                    @endunless
                </div>
            </li>
        @endforeach
    </ul>
    @if ($voters->hasPages())
        <nav class="kpl" aria-label="Halaman daftar pemilih">
            @if ($voters->previousPageUrl())<a href="{{ $voters->previousPageUrl() }}" class="t">Sebelumnya</a>@endif
            <p>Halaman {{ $voters->currentPage() }} dari {{ $voters->lastPage() }}</p>
            @if ($voters->nextPageUrl())<a href="{{ $voters->nextPageUrl() }}" class="t">Berikutnya</a>@endif
        </nav>
    @endif
@endif
<p class="kecil">Pemilih yang sudah memilih tidak bisa dihapus, supaya jumlah suara tetap cocok.</p>
@endsection
