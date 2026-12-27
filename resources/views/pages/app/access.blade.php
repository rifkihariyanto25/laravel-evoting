@extends('layouts.app')

@section('title', 'Akses panitia')

@section('content')
@php($label = fn ($name) => $name === 'voter' ? 'Pemilih' : ucfirst($name))
@php($url = Auth::user()->can('role-view') ? 'app.role.index' : 'app.user.index')
<div class="kpl">
    <div>
        <h1>Akses panitia</h1>
        <p>Atur siapa yang boleh mengelola pemilihan.</p>
    </div>
    @can('user-create')<a href="{{ route('app.user.create') }}" class="t t1">Tambah Pengguna</a>@endcan
</div>
<div class="dua aks">
    @can('user-view')
        <section class="tk">
            <h2>Pengguna</h2>
            <ul class="brs surat">
                @foreach ($users as $user)
                    <li>
                        <div class="lbr">
                            <strong style="overflow-wrap: anywhere">{{ $user->email }}</strong><br>
                            <span class="kecil">{{ $user->roles->map(fn ($role) => $label($role->name))->implode(', ') ?: 'Belum punya peran' }}{{ $user->is(Auth::user()) ? ', akun Anda' : '' }}</span>
                        </div>
                        @unless ($user->is(Auth::user()))
                            <div class="ak">
                                @can('user-update')<a href="{{ route('app.user.edit', $user->id) }}" class="t pendek" aria-label="Ubah {{ $user->email }}">Ubah</a>@endcan
                                @can('user-delete')
                                    <x-tanya id="hapus-{{ $user->id }}" :action="route('app.user.destroy', $user->id)" method="DELETE" kelas="tb pendek" tombol="Hapus" judul="Hapus pengguna ini?" ya="Hapus Pengguna" aria-label="Hapus {{ $user->email }}">
                                        {{ $user->email }} tidak bisa masuk lagi.
                                    </x-tanya>
                                @endcan
                            </div>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </section>
    @endcan
    @can('role-view')
        <section class="tk">
            <h2>{{ $new ? 'Peran baru' : 'Peran: ' . $label($role->name) }}</h2>
            <nav class="pilihan" aria-label="Pilih peran">
                @foreach ($roles as $item)
                    <a href="{{ route($url, ['peran' => $item->id]) }}" @if (! $new && $item->is($role)) class="aktif" aria-current="true" @endif>{{ $label($item->name) }}</a>
                @endforeach
                @can('role-create')<a href="{{ route($url, ['peran' => 'baru']) }}" @if ($new) class="aktif" aria-current="true" @endif>Peran baru</a>@endcan
            </nav>
            @if ($role->name === 'admin')
                <p class="surat bantal">Admin selalu punya semua izin, supaya panitia tidak terkunci di luar.</p>
            @elseif ($role->name === 'voter')
                <p class="surat bantal">Peran ini diberikan otomatis saat pemilih ditambahkan. Pemilih hanya bisa memberikan suara dan melihat hasil.</p>
            @else
                @php($held = old('permission', $new ? [] : $role->permissions->pluck('name')->all()))
                @php($actions = ['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'])
                @php($modules = ['candidate' => 'Calon', 'voter' => 'Pemilih', 'user' => 'Pengguna', 'role' => 'Peran'])
                <div class="surat bantal">
                    <form action="{{ $new ? route('app.role.store') : route('app.role.update', $role->id) }}" method="POST" class="tk">
                        @csrf
                        @unless ($new) @method('PUT') @endunless
                        <x-isian name="name" label="Nama peran" :value="$role->name" maxlength="255" required />
                        <div>
                            @foreach ($modules as $module => $title)
                                <fieldset class="izin">
                                    <legend>{{ $title }}</legend>
                                    @foreach ($actions as $action => $text)
                                        <label class="cek"><input type="checkbox" class="kotak" name="permission[]" value="{{ $module }}-{{ $action }}" @checked(in_array("$module-$action", $held))><span class="luput">{{ $title }}: </span>{{ $text }}</label>
                                    @endforeach
                                </fieldset>
                            @endforeach
                            <fieldset class="izin" style="grid-template-columns: 1fr">
                                <legend>Pemungutan suara</legend>
                                <label class="cek"><input type="checkbox" class="kotak" name="permission[]" value="vote-update" @checked(in_array('vote-update', $held))>Buka dan tutup</label>
                                <label class="cek"><input type="checkbox" class="kotak" name="permission[]" value="token-create" @checked(in_array('token-create', $held))>Buat token dan cetak kartu pemilih</label>
                                <label class="cek"><input type="checkbox" class="kotak" name="permission[]" value="setting-update" @checked(in_array('setting-update', $held))>Ubah pengaturan pemilihan</label>
                            </fieldset>
                        </div>
                        @if ($new ? Auth::user()->can('role-create') : Auth::user()->can('role-update'))
                            <button type="submit" class="t t1">Simpan Peran</button>
                        @endif
                    </form>
                    @unless ($new)
                        @can('role-delete')
                            <div style="margin-top: 14px">
                                <x-tanya id="hapus-peran" :action="route('app.role.destroy', $role->id)" method="DELETE" kelas="tb penuh" tombol="Hapus Peran" judul="Hapus peran {{ $label($role->name) }}?" ya="Hapus Peran">Peran yang masih dipakai pengguna tidak bisa dihapus.</x-tanya>
                            </div>
                        @endcan
                    @endunless
                </div>
            @endif
        </section>
    @endcan
</div>
@endsection
