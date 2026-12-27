@props(['id', 'action', 'tombol', 'judul', 'ya', 'method' => 'POST', 'kelas' => 't1', 'segar' => false])
<div class="tny">
    <button type="button" class="t {{ $kelas }}" data-buka="{{ $id }}" {{ $attributes }}>{{ $tombol }}</button>
    <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul" aria-describedby="{{ $id }}-isi">
        <form action="{{ $action }}" method="POST" class="tk">
            @csrf
            @method($method)
            <h2 id="{{ $id }}-judul">{{ $judul }}</h2>
            <p id="{{ $id }}-isi" @if ($segar) data-segarkan @endif>{{ $slot }}</p>
            <div class="jejer">
                <button type="button" class="t" data-tutup>Batal</button>
                <button type="submit" class="t {{ $method === 'DELETE' ? 'tb' : 't1' }}">{{ $ya }}</button>
            </div>
        </form>
    </dialog>
</div>
