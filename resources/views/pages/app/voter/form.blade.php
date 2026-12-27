@php($voter ??= null)
@php($sequence = ! $voter && $label === App\Models\Election::GENERIC_LABEL)
<form action="{{ $voter ? route('app.voter.update', $voter->id) : route('app.voter.store') }}" method="POST" class="surat bantal tk formulir" autocomplete="off">
    @csrf
    @if ($voter) @method('PUT') @endif
    <x-isian name="name" label="Nama lengkap" :value="$voter?->name" maxlength="255" required />
    <x-isian name="identity_number" :label="$label" :value="$voter?->identity_number" maxlength="50" autocapitalize="characters" spellcheck="false" :bantuan="$sequence ? 'Kosongkan untuk memakai nomor urut berikutnya. Jangan isi NIK atau nomor KK.' : ($voter?->token_created_at ? 'Kartu yang sudah dicetak memuat nomor lama. Kalau nomornya diganti, buat kartu baru.' : null)" :required="! $sequence" />
    <div class="jejer">
        <button type="submit" class="t t1">Simpan Pemilih</button>
        <a href="{{ route('app.voter.index') }}" class="t">Batal</a>
    </div>
</form>
