@props(['user' => null, 'name' => null])

@php
    $full = $name ?? $user?->name ?? 'Invité';
    $short = \Illuminate\Support\Str::before($full, ' (');
    $parts = preg_split('/\s+/u', trim($short)) ?: [];
    $initials = collect($parts)
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<span {{ $attributes->merge(['class' => 'avatar']) }} aria-hidden="true">{{ $initials ?: '?' }}</span>
