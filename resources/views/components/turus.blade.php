@props(['n'])
{{-- di atas 100 suara garisnya terlalu banyak untuk dihitung mata, jadi cukup angkanya --}}
@if ($n > 0 && $n <= 100)
<div class="turus" aria-hidden="true">
    @for ($left = $n; $left > 0; $left -= 5)
        @php
            $k = min($left, 5);
            $path = collect(range(0, min($k, 4) - 1))->map(fn ($i) => 'M' . (6 + $i * 11) . ' 4l' . ($i % 2 ? -1 : 1) . ' 36')->implode('') . ($k === 5 ? 'M2 34L48 10' : '');
        @endphp
        <svg viewBox="0 0 {{ $k === 5 ? 52 : $k * 11 + 4 }} 44" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"><path d="{{ $path }}"/></svg>
    @endfor
</div>
@endif
