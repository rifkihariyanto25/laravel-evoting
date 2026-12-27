@php($name = config('election.name'))
@php($organization = config('election.organization'))
<span class="nama"><svg viewBox="0 0 30 30" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h20v24H5z"/><circle cx="15" cy="13" r="4.5" fill="currentColor"/><path d="M10 22h10"/></svg><span>{{ $name ?: $organization ?: 'E-Voting' }}@if ($name && $organization) <span class="org">{{ $organization }}</span>@endif</span></span>
