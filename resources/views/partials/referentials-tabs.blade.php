<nav class="grid grid-cols-2 gap-1 rounded-control border border-line bg-white p-1" aria-label="Référentiels">
    <a href="{{ route('admin.localities.index') }}" @class(['tab-btn', 'is-active' => request()->routeIs('admin.localities.*')])>
        Localités
    </a>
    <a href="{{ route('admin.syndromes.index') }}" @class(['tab-btn', 'is-active' => request()->routeIs('admin.syndromes.*')])>
        Syndromes
    </a>
</nav>
