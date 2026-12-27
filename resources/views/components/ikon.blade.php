@props(['n'])
@php($path = [
    'cek' => 'M5 12.500l4.500 4.500L19 7.500',
    'jam' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 7v5l3.500 2',
    'rumah' => 'M4 11l8-7 8 7v9H4zM10 20v-6h4v6',
    'paslon' => 'M8.500 11a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7ZM2.500 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M17 14.200a5.500 5.500 0 0 1 4.500 5.800',
    'daftar' => 'M4 5h16v14H4zM8 9h8M8 13h8M8 16h4',
    'kunci' => 'M6 11h12v9H6zM8.500 11V8a3.500 3.500 0 0 1 7 0v3',
    'lihat' => 'M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
    'silang' => 'M6 6l12 12M18 6L6 18',
][$n])
<svg class="ik" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
