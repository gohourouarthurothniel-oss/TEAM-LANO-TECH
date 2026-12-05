@php
    $widthClass = match ($width ?? 'narrow') {
        'wide' => 'wide',
        'list' => 'list',
        default => '',
    };
@endphp

<div class="notice">
    <div @class(['notice-inner', $widthClass])>
        <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-teal" />
        <p>Cet outil ne pose pas de diagnostic et ne recommande aucun médicament.</p>
    </div>
</div>
