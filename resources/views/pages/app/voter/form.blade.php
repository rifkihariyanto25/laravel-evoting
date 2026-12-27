@php($voter ??= null)
<form action="{{ $voter ? route('app.voter.update', $voter->id) : route('app.voter.store') }}" method="POST" class="surat bantal tk" style="gap: 20px; max-width: 620px" autocomplete="off">
    @csrf
    @if ($voter) @method('PUT') @endif
    <x-isian name="name" label="Nama lengkap" :value="$voter?->name" maxlength="255" required />
    <x-isian name="email" label="Email" type="email" :value="$voter?->user->email" required />
    <x-isian name="password" :label="$voter ? 'Kata sandi baru' : 'Kata sandi awal'" type="password" minlength="8" autocomplete="new-password" :bantuan="$voter ? 'Kosongkan kalau tidak diganti. Paling sedikit 8 karakter.' : 'Paling sedikit 8 karakter. Berikan langsung ke pemilihnya.'" :required="! $voter" />
    <label class="cek"><input type="checkbox" class="kotak" data-tampilkan="password">Tampilkan kata sandi</label>
    <div class="jejer">
        <button type="submit" class="t t1">Simpan Pemilih</button>
        <a href="{{ route('app.voter.index') }}" class="t">Batal</a>
    </div>
</form>
