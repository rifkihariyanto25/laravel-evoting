@props(['candidates', 'total', 'voted'])
@php
    $sum = $candidates->sum('votes_count');
    $max = $candidates->max('votes_count');
    $tie = $candidates->where('votes_count', $max)->count() > 1;
    // semua calon digambar dengan cara yang sama; turus di atas 50 terlalu banyak untuk dihitung mata
    $useTally = $max <= 50;
@endphp
<div class="tk8">
    <p class="st"><x-ikon n="kunci" />Pemungutan suara sudah ditutup</p>
    <h1>Hasil pemilihan</h1>
    <p>{{ $voted }} dari {{ $total }} pemilih memberikan suara.</p>
</div>
<ul class="brs surat">
    @foreach ($candidates as $candidate)
        @php($share = $sum ? $candidate->votes_count / $sum * 100 : 0)
        <li class="hsl">
            <span class="nmr"><span class="luput">Nomor </span>{{ $candidate->sort_order }}</span>
            <div class="sdn tk8">
                <div class="kpl">
                    <h2>{{ $candidate->namaKetua }} dan {{ $candidate->namaWakilKetua }}</h2>
                    <p><strong class="suara">{{ $candidate->votes_count }}</strong> suara, {{ round($share) }}%</p>
                </div>
                @if ($useTally)
                    <x-turus :n="$candidate->votes_count" />
                @else
                    <div class="meter" aria-hidden="true"><i style="width: {{ round($share, 2) }}%"></i></div>
                @endif
                @if ($max && $candidate->votes_count === $max)
                    <p class="st sdh"><x-ikon n="cek" />{{ $tie ? 'Suara terbanyak, seri' : 'Suara terbanyak' }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ul>
@if ($max)<p class="kecil">{{ $useTally ? 'Satu garis berarti satu suara.' : 'Panjang batang menunjukkan bagian dari semua suara yang masuk.' }}</p>@endif
