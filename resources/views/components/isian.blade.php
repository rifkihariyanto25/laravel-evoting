@props(['name', 'label', 'value' => null, 'type' => 'text', 'bantuan' => null, 'rows' => null])
<div class="f">
    <label for="{{ $name }}">{{ $label }}</label>
    @php($desc = collect([$errors->has($name) ? "$name-galat" : null, $bantuan ? "$name-bantuan" : null])->filter()->implode(' '))
    @if ($rows)
        <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @if ($desc) aria-describedby="{{ $desc }}" @endif @error($name) aria-invalid="true" @enderror {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @unless (in_array($type, ['file', 'password'])) value="{{ old($name, $value) }}" @endunless @if ($desc) aria-describedby="{{ $desc }}" @endif @error($name) aria-invalid="true" @enderror {{ $attributes }}>
    @endif
    @error($name)<span class="salah" id="{{ $name }}-galat">{{ $message }}</span>@enderror
    @if ($bantuan)<span class="kecil" id="{{ $name }}-bantuan">{{ $bantuan }}</span>@endif
</div>
