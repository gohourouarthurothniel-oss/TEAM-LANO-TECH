@props(['level'])

@php
    $map = [
        'eleve' => ['Vigilance élevée', 'status-high'],
        'modere' => ['Vigilance modérée', 'status-moderate'],
        'faible' => ['Vigilance faible', 'status-low'],
    ];

    [$label, $class] = $map[$level] ?? ['Vigilance non évaluée', 'status-obsolete'];
@endphp

<span {{ $attributes->merge(['class' => 'status ' . $class]) }}>
    <span class="dot" aria-hidden="true"></span>{{ $label }}
</span>
