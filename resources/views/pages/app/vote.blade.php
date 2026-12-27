@extends('layouts.app')

@section('title', $election->closed_at ? 'Hasil pemilihan' : ($voter?->voted_at ? 'Suara Anda sudah masuk' : 'Memilih'))

@section('content')
@if ($election->closed_at)
    <x-hasil :candidates="$candidates" :total="$total" :voted="$voted" />
@elseif (! $voter)
    <div class="surat bantal">
        <h1>Akun ini bukan pemilih</h1>
        <p>Akun {{ Auth::user()->email }} tidak ada di daftar pemilih. Hubungi panitia pemilihan supaya didaftarkan.</p>
    </div>
@elseif ($voter->voted_at)
    @include('includes.langkah', ['kini' => 3])
    <div class="surat bantal dua selesai">
        <svg viewBox="0 0 200 170" class="jari" aria-hidden="true"><path d="M70 170V52a30 30 0 0 1 60 0v118z" fill="#D9A57F"/><path d="M70 74V52a30 30 0 0 1 60 0v22c-9 7-15-3-24 3-10 7-20-5-36-3z" fill="#35266F"/><path d="M83 46a17 17 0 0 1 34 0v14a17 17 0 0 1-34 0z" fill="#6A5BB0"/><path d="M82 118q18 7 36 0M84 128q16 6 32 0" fill="none" stroke="#A8744F" stroke-width="3" stroke-linecap="round"/></svg>
        <div class="tk" style="justify-items: start; align-self: center">
            <h1>Suara Anda sudah masuk</h1>
            <p>Terima kasih sudah memilih. Pilihan Anda rahasia, jadi tidak ditampilkan lagi di sini.</p>
            <p class="kecil">Dikirim {{ $voter->voted_at->timezone('Asia/Jakarta')->translatedFormat('j F Y') }}, pukul {{ $voter->voted_at->timezone('Asia/Jakarta')->format('H.i') }} WIB. Hasil diumumkan setelah pemungutan suara ditutup.</p>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="t t1">Keluar</button>
            </form>
        </div>
    </div>
@elseif (! $election->opened_at)
    <div class="surat bantal sempit">
        <p class="st"><x-ikon n="jam" />Belum dibuka</p>
        <h1>Pemungutan suara belum dibuka</h1>
        <p>{{ $candidates->isEmpty() ? 'Calon belum diumumkan. Buka lagi halaman ini setelah ada kabar dari panitia.' : 'Tunggu kabar dari panitia. Sambil menunggu, baca dulu visi dan misi tiap calon.' }}</p>
    </div>
    @if ($candidates->isNotEmpty())
        <h2>Kenali para calon</h2>
        <ul class="calon {{ $candidates->count() < 3 ? 'sedikit' : '' }}">
            @foreach ($candidates as $candidate)
                <li class="surat" style="padding: 18px; gap: 14px">
                    <img class="foto" src="{{ asset('storage/' . $candidate->image) }}" alt="Foto {{ $candidate->label() }}" width="640" height="480" loading="lazy">
                    <div style="display: flex; gap: 14px; align-items: center">
                        <span class="nmr">{{ $candidate->sort_order }}</span>
                        <div style="min-width: 0"><strong>{{ $candidate->namaKetua }}</strong>@if ($candidate->namaWakilKetua)<br>Wakil: {{ $candidate->namaWakilKetua }}@endif</div>
                    </div>
                    @include('includes.visi')
                </li>
            @endforeach
        </ul>
    @endif
@else
    <form action="{{ route('app.vote.store') }}" method="POST" id="surat-suara" autocomplete="off" style="display: contents">
        @csrf
        <div id="pilih" class="tk renggang">
            @include('includes.langkah', ['kini' => 1])
            <div class="tk8">
                <h1 tabindex="-1">Coblos satu calon</h1>
                <p class="htg">Klik di mana saja di dalam kotak. Anda masih bisa mengganti sebelum suara dikirim.</p>
                <p class="snt">Lihat dulu semua calon. Setelah yakin, tekan tombol Coblos. Anda masih bisa membatalkannya.</p>
                @error('candidate_id')<p class="pesan gagal" role="alert">{{ $message }}</p>@enderror
            </div>
            <noscript><p class="pesan gagal">Nyalakan JavaScript di browser ini supaya pilihan bisa diperiksa dan dikirim.</p></noscript>
            <div class="lembar">
                <p class="kop"><strong>Surat Suara</strong>@if ($election->name) <span>{{ $election->name }}</span>@endif</p>
                <fieldset class="calon {{ $candidates->count() < 3 ? 'sedikit' : '' }}">
                    <legend class="luput">Daftar calon</legend>
                    @foreach ($candidates as $candidate)
                        <div>
                            <div class="kolom">
                                <span class="nomor"><span class="luput">Nomor </span>{{ $candidate->sort_order }}</span>
                                <img class="foto" src="{{ asset('storage/' . $candidate->image) }}" alt="" width="640" height="480" @if ($loop->first) fetchpriority="high" @endif>
                                <span class="pasang"><strong>{{ $candidate->namaKetua }}</strong>@if ($candidate->namaWakilKetua)<span>Wakil: {{ $candidate->namaWakilKetua }}</span>@endif</span>
                                {{-- di laptop radio menutupi seluruh kotak, di layar sentuh hanya menutupi tombolnya --}}
                                <div class="aksi">
                                    <input type="radio" name="candidate_id" value="{{ $candidate->id }}" aria-label="Coblos Nomor {{ $candidate->sort_order }}, {{ $candidate->namaKetua }}{{ $candidate->namaWakilKetua ? ", wakil {$candidate->namaWakilKetua}" : "" }}" data-nomor="{{ $candidate->sort_order }}" data-ketua="{{ $candidate->namaKetua }}">
                                    <span class="t t1 cbl" aria-hidden="true">Coblos Nomor {{ $candidate->sort_order }}</span>
                                    <span class="sdhc" aria-hidden="true"><x-ikon n="cek" />Sudah dicoblos</span>
                                    <button type="button" class="t btl" data-batal>Batalkan Coblosan</button>
                                </div>
                            </div>
                            <details>
                                <summary class="baca">Baca visi dan misi nomor {{ $candidate->sort_order }}</summary>
                                <div class="tk visi">@include('includes.visi')</div>
                            </details>
                        </div>
                    @endforeach
                </fieldset>
                {{-- hanya ada satu lubang; skrip memindahkannya ke kotak yang dicoblos --}}
                <x-lubang id="lubang" hidden />
                <x-paku />
            </div>
            <p class="luput" role="status" id="siar"></p>
            <div class="surat kpl bar">
                <p id="ringkas">Belum mencoblos</p>
                <button type="button" class="t t1" id="ke-periksa" disabled>Periksa Pilihan</button>
            </div>
        </div>
        <div id="periksa" class="tk renggang" hidden>
            @include('includes.langkah', ['kini' => 2])
            <div class="dua priksa">
                <h1 tabindex="-1" aria-describedby="salinan">Ini pilihan Anda</h1>
                <div id="salinan" class="lembar"></div>
                <div class="tk">
                    <p>Suara belum terkirim. Kalau sudah benar, tekan Kirim Suara.</p>
                    <p class="pesan gagal" id="gagal" tabindex="-1" hidden></p>
                    <div class="jejer">
                        <button type="button" class="t t1" id="kirim" data-buka="yakin">Kirim Suara</button>
                        <button type="button" class="t" id="ganti">Ganti Pilihan</button>
                    </div>
                    <p role="status" id="kabar"></p>
                </div>
            </div>
            <dialog id="yakin" aria-labelledby="yakin-judul" aria-describedby="yakin-isi">
                <div class="tk">
                    <h2 id="yakin-judul">Kirim suara ini?</h2>
                    <p id="yakin-isi"></p>
                    <div class="jejer">
                        <button type="button" class="t" data-tutup>Kembali</button>
                        <button type="submit" class="t t1">Ya, Kirim</button>
                    </div>
                </div>
            </dialog>
        </div>
        <div id="diterima" class="tk renggang" hidden>
            <p class="besar">Suara Anda sudah masuk</p>
            <x-kotak-suara />
        </div>
    </form>
@endif
@endsection
