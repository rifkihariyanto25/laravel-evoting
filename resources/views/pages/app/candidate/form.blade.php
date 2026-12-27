@php($candidate ??= null)
<div class="dua frm">
    <form action="{{ $candidate ? route('app.candidate.update', $candidate->id) : route('app.candidate.store') }}" method="POST" enctype="multipart/form-data" class="surat bantal tk" style="gap: 20px">
        @csrf
        @if ($candidate) @method('PUT') @endif
        <div style="max-width: 160px"><x-isian name="sort_order" label="Nomor urut" type="number" min="1" max="999" :value="$candidate?->sort_order ?? App\Models\Candidate::max('sort_order') + 1" required data-salin="nomor" /></div>
        <x-isian name="namaKetua" label="Nama calon ketua" :value="$candidate?->namaKetua" maxlength="255" required data-salin="ketua" />
        <x-isian name="namaWakilKetua" label="Nama calon wakil ketua" :value="$candidate?->namaWakilKetua" maxlength="255" bantuan="Kosongkan kalau pemilihannya tanpa wakil." data-salin="wakil" />
        <x-isian name="image" label="Foto calon" type="file" accept="image/jpeg,image/png" :bantuan="'JPG atau PNG, paling besar 2 MB.' . ($candidate ? ' Kosongkan kalau fotonya tetap.' : '')" :required="! $candidate" data-foto />
        <x-isian name="visi" label="Visi" :value="$candidate?->visi" rows="3" maxlength="500" bantuan="Paling panjang 500 karakter." required data-salin="visi" />
        <x-isian name="misi" label="Misi" :value="$candidate?->misi" rows="5" maxlength="2000" bantuan="Tulis satu misi per baris." required />
        <div class="jejer">
            <button type="submit" class="t t1">Simpan Calon</button>
            <a href="{{ route('app.candidate.index') }}" class="t">Batal</a>
        </div>
    </form>
    <section class="tk">
        <h2>Tampil di surat suara</h2>
        <div class="kolom diam">
            <span class="nomor" data-tempel="nomor">{{ old('sort_order', $candidate?->sort_order) }}</span>
            <img class="foto empat" id="foto-contoh" src="{{ $candidate ? asset('storage/' . $candidate->image) : '' }}" alt="Foto yang dipilih" width="640" height="480" @unless ($candidate) hidden @endunless>
            @unless ($candidate)<span class="slot" id="foto-kosong">Foto belum dipilih</span>@endunless
            <span class="pasang"><strong data-tempel="ketua">{{ old('namaKetua', $candidate?->namaKetua) }}</strong><span>Wakil: <span data-tempel="wakil">{{ old('namaWakilKetua', $candidate?->namaWakilKetua) }}</span></span></span>
        </div>
        <div class="surat" style="padding: 18px"><h3>Visi</h3><p class="brk" data-tempel="visi">{{ old('visi', $candidate?->visi) }}</p></div>
    </section>
</div>
