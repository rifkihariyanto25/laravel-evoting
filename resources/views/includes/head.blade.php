<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ isset($errors) && $errors->any() ? 'Perlu diperbaiki: ' : '' }}@yield('title') | {{ config('election.name') ?: config('election.organization') ?: 'E-Voting' }}</title>
<link rel="preload" href="{{ asset('assets/fonts/atkinson-hyperlegible-next-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/css/evoting.css') }}?v={{ filemtime(public_path('assets/css/evoting.css')) }}">
<script src="{{ asset('assets/js/evoting.js') }}?v={{ filemtime(public_path('assets/js/evoting.js')) }}" defer></script>
