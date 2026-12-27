@php($user ??= null)
@php($current = old('role', $user?->roles->first()?->name))
<form action="{{ $user ? route('app.user.update', $user->id) : route('app.user.store') }}" method="POST" class="surat bantal tk" style="gap: 20px; max-width: 620px" autocomplete="off">
    @csrf
    @if ($user) @method('PUT') @endif
    <x-isian name="email" label="Email" type="email" :value="$user?->email" required />
    <div class="f">
        <label for="role">Peran</label>
        <select id="role" name="role" required @error('role') aria-invalid="true" aria-describedby="role-galat" @enderror>
            <option value="">Pilih peran</option>
            @foreach ($roles->where('name', '!=', 'voter') as $role)
                <option value="{{ $role->name }}" @selected($role->name === $current)>{{ ucfirst($role->name) }}</option>
            @endforeach
        </select>
        @error('role')<span class="salah" id="role-galat">{{ $message }}</span>@enderror
        <span class="kecil">Untuk pemilih, pakai menu Pemilih.</span>
    </div>
    <x-isian name="password" :label="$user ? 'Kata sandi baru' : 'Kata sandi awal'" type="password" minlength="8" autocomplete="new-password" :bantuan="$user ? 'Kosongkan kalau tidak diganti. Paling sedikit 8 karakter.' : 'Paling sedikit 8 karakter.'" :required="! $user" />
    <label class="cek"><input type="checkbox" class="kotak" data-tampilkan="password">Tampilkan kata sandi</label>
    <div class="jejer">
        <button type="submit" class="t t1">Simpan Pengguna</button>
        <a href="{{ route('app.user.index') }}" class="t">Batal</a>
    </div>
</form>
