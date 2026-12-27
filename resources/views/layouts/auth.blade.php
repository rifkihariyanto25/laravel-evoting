<!DOCTYPE html>
<html lang="id">

<head>
    @include('includes.head')
</head>

<body>
    <div class="masuk">
        <main>
            <div>
                @yield('content')
            </div>
        </main>
        <div class="gbr" aria-hidden="true">
            <div class="surat">
                <i class="jdl"></i>
                <div class="tiga">
                    @foreach ([1, 2, 3] as $i)
                        <div class="kolom diam {{ $i === 2 ? 'pilih' : '' }}">
                            <span class="nomor">{{ $i }}</span>@if ($i === 2)<x-lubang />@endif
                            <i class="ptr"></i>
                            <i></i>
                            <i class="pdk2"></i>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</body>

</html>
