@extends('layouts.app')

@section('title', 'Ringkasan')

@section('content')
@if ($election->closed_at)
    <x-hasil :candidates="$candidates" :total="$total" :voted="$voted" />
@else
    <div class="kpl">
        <div class="tk8">
            @if ($election->isOpen())
                <p class="st sdh"><x-ikon n="jam" />Sedang berlangsung</p>
                <h1>Pemungutan suara dibuka</h1>
            @else
                <p class="st"><x-ikon n="jam" />Belum dibuka</p>
                <h1>Siapkan pemilihan</h1>
            @endif
        </div>
        @can('vote-update')
            @if ($election->isOpen())
                <x-tanya id="tutup" segar :action="route('app.election.close')" tombol="Tutup Pemungutan Suara" judul="Tutup pemungutan suara?" ya="Tutup dan Umumkan">
                    {{ $voted < $total ? ($total - $voted) . ' pemilih belum memberikan suara dan tidak bisa memilih lagi.' : 'Semua pemilih sudah memberikan suara.' }} Hasil langsung terlihat oleh semua pemilih, dan pemungutan suara tidak bisa dibuka lagi.
                </x-tanya>
            @elseif ($total && $candidates->isNotEmpty())
                <x-tanya id="buka" :action="route('app.election.open')" tombol="Buka Pemungutan Suara" judul="Buka pemungutan suara?" ya="Buka Sekarang">
                    {{ $total }} pemilih bisa langsung memilih. Data pasangan calon terkunci dan tidak bisa diubah lagi.
                </x-tanya>
            @endif
        @endcan
    </div>

    @if ($election->isOpen())
        <div class="dua ptsp">
            <section class="surat bantal tk" id="partisipasi" data-segarkan>
                <h2>Partisipasi</h2>
                @php($percent = $total ? floor($voted / $total * 100) : 0)
                <p><strong class="angka">{{ $voted }}</strong> dari {{ $total }} pemilih sudah memilih</p>
                <div class="meter" aria-hidden="true"><i style="width: {{ $percent }}%"></i></div>
                <p class="kecil">{{ $percent }} persen. Diperbarui otomatis.</p>
            </section>
            <section class="surat bantal tk">
                <h2>Perolehan suara masih dikunci</h2>
                <p>Angkanya dibuka untuk semua orang bersamaan setelah pemungutan suara ditutup, supaya tidak memengaruhi yang belum memilih.</p>
                <p class="st"><x-ikon n="kunci" />Panitia juga belum bisa melihat</p>
            </section>
        </div>

        @can('voter-view')
            <section class="tk" id="belum-memilih" data-segarkan>
                @if ($pending->isNotEmpty())
                    <div class="kpl">
                        <h2>Belum memilih</h2>
                        <a href="{{ route('app.voter.index', ['status' => 'belum']) }}" class="baca">Lihat semua yang belum memilih</a>
                    </div>
                    <ul class="brs surat">
                        @foreach ($pending as $voter)
                            <li><div class="lbr"><strong>{{ $voter->name }}</strong><br><span class="kecil">{{ $voter->user->email }}</span></div></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endcan
    @else
        <ul class="brs surat">
            <li>
                <div class="lbr"><h2>Pasangan calon</h2><p>{{ $candidates->count() ? $candidates->count() . ' pasangan sudah didaftarkan.' : 'Belum ada pasangan calon.' }}</p></div>
                @can('candidate-create')<a href="{{ route('app.candidate.create') }}" class="t pendek">Tambah Pasangan</a>@endcan
            </li>
            <li>
                <div class="lbr"><h2>Pemilih</h2><p>{{ $total ? $total . ' pemilih sudah terdaftar.' : 'Belum ada pemilih.' }}</p></div>
                @can('voter-create')<a href="{{ route('app.voter.create') }}" class="t pendek">Tambah Pemilih</a>@endcan
            </li>
        </ul>
        <p class="kecil">Pemungutan suara bisa dibuka setelah ada pasangan calon dan pemilih.</p>
    @endif
@endif
@endsection
