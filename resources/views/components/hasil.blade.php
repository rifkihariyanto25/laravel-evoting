@props(['candidates', 'total', 'voted'])
@php($sum = $candidates->sum('votes_count'))
@php($max = $candidates->max('votes_count'))
@php($tie = $candidates->where('votes_count', $max)->count() > 1)
<div class="tk8">
    <p class="st"><x-ikon n="kunci" />Pemungutan suara sudah ditutup</p>
    <h1>Hasil pemilihan</h1>
    <p>{{ $voted }} dari {{ $total }} pemilih memberikan suara.</p>
</div>
<ul class="brs surat">
    @foreach ($candidates as $candidate)
        <li style="flex-wrap: nowrap; align-items: flex-start">
            <span class="nmr">{{ $candidate->sort_order }}</span>
            <div class="sdn tk8">
                <div class="kpl" style="align-items: baseline">
                    <h2 class="j3">{{ $candidate->namaKetua }} dan {{ $candidate->namaWakilKetua }}</h2>
                    <p><strong class="suara">{{ $candidate->votes_count }}</strong> suara, {{ $sum ? round($candidate->votes_count / $sum * 100) : 0 }}%</p>
                </div>
                <x-turus :n="$candidate->votes_count" />
                @if ($max && $candidate->votes_count === $max)
                    <p class="st sdh"><x-ikon n="cek" />{{ $tie ? 'Suara terbanyak, seri' : 'Suara terbanyak' }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ul>
@if ($max > 0 && $max <= 100)<p class="kecil">Satu garis berarti satu suara.</p>@endif
