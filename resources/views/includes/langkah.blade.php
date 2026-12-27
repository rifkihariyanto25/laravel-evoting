<ol class="lkh">
    @foreach (['Pilih', 'Periksa', 'Selesai'] as $i => $langkah)
        <li @if ($i + 1 === $kini) class="kini" aria-current="step" @elseif ($i + 1 < $kini) class="lalu" @endif>{{ $langkah }}</li>
    @endforeach
</ol>
