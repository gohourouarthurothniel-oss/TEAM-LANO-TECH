@props(['status', 'pill' => false])

@php
    $map = [
        'detectee' => ['En attente', 'status-detected', 'pill-amber'],
        'validee' => ['Validée', 'status-validated', 'pill-danger'],
        'rejetee' => ['Rejetée', 'status-rejected', 'pill-muted'],
        'cloturee' => ['Clôturée', 'status-closed', 'pill-success'],
        'obsolete' => ['Obsolète', 'status-obsolete', 'pill-muted'],
        'published' => ['Publié', 'status-published', 'pill-success'],
        'archived' => ['Archivé', 'status-archived', 'pill-muted'],
    ];

    [$label, $class, $pillClass] = $map[$status] ?? [$status, 'status-obsolete', 'pill-muted'];
@endphp

@if ($pill)
    <span {{ $attributes->merge(['class' => 'pill ' . $pillClass]) }}>{{ $label }}</span>
@else
    <span {{ $attributes->merge(['class' => 'status ' . $class]) }}>
        <span class="dot" aria-hidden="true"></span>{{ $label }}
    </span>
@endif
