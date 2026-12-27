@php($committee = Auth::user()?->isCommittee())
@php($menu = array_filter([
    ['app.dashboard', ['app/dashboard', 'app/setting', 'app/password'], 'rumah', 'Ringkasan', 'Ringkasan', true],
    ['app.candidate.index', 'app/candidate*', 'paslon', 'Calon', 'Calon', Auth::user()?->can('candidate-view')],
    ['app.voter.index', ['app/voter*', 'app/token'], 'daftar', 'Pemilih', 'Pemilih', Auth::user()?->can('voter-view')],
    [Auth::user()?->can('user-view') ? 'app.user.index' : 'app.role.index', ['app/user*', 'app/role*'], 'kunci', 'Akses', 'Akses', Auth::user()?->canAny(['user-view', 'role-view'])],
    ['app.vote', 'app/vote', 'cek', 'Memilih', 'Memilih', Auth::user()?->voter],
], fn ($item) => $item[5]))
<!DOCTYPE html>
<html lang="id">

<head>
    @include('includes.head')
</head>

<body @class(['pnt' => $committee])>
    <a href="#isi" class="lewati">Langsung ke isi</a>
    <header class="atas">
        <x-nama />
        @auth
            <form action="{{ route('logout') }}" method="POST" class="klr">
                @csrf
                <button type="submit" class="baca">Keluar</button>
            </form>
        @endauth
        @if ($committee)
            <nav class="menu" aria-label="Menu panitia">
                @foreach ($menu as [$route, $pattern, $icon, $label, $short])
                    <a href="{{ route($route) }}" @if (request()->is($pattern)) class="kini" aria-current="page" @endif><x-ikon :n="$icon" /><span class="pnj">{{ $label }}</span><span class="pdk">{{ $short }}</span></a>
                @endforeach
            </nav>
        @endif
    </header>

    <main class="isi" id="isi">
        @include('includes.alert')
        @yield('content')
    </main>
</body>

</html>
