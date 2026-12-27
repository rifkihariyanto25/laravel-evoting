@if (session('error'))
    <p class="pesan gagal" role="alert"><x-ikon n="silang" />{{ session('error') }}</p>
@endif

@if (session('success'))
    <p class="pesan ok" role="status"><x-ikon n="cek" />{{ session('success') }}</p>
@endif
