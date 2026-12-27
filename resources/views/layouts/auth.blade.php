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
                <i style="height: 16px; width: 44%; background: #1D1A2B; margin: 0 auto 22px"></i>
                <div class="tiga">
                    @foreach ([1, 2, 3] as $i)
                        <div class="kolom diam {{ $i === 2 ? 'pilih' : '' }}">
                            <span class="nomor">{{ $i }}<span class="lubang"></span></span>
                            <i style="height: 110px; background: #DCE2DF; border-radius: 4px"></i>
                            <i style="margin: 14px 24px 8px 0"></i>
                            <i style="margin-right: 52px; background: #DAD9E3"></i>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</body>

</html>
