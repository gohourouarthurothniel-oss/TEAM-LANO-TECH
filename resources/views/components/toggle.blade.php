@props(['active', 'action', 'label'])

<form method="POST" action="{{ $action }}">
    @csrf
    @method('PATCH')
    <button
        type="submit"
        role="switch"
        aria-checked="{{ $active ? 'true' : 'false' }}"
        aria-label="{{ $label }}"
        class="grid size-11 place-items-center rounded-control"
    >
        <span @class(['relative inline-flex h-6 w-11 items-center rounded-full transition-colors', 'bg-teal' => $active, 'bg-line-strong' => !$active])>
            <span @class(['inline-block size-5 rounded-full bg-white shadow transition-transform', 'translate-x-5' => $active, 'translate-x-0.5' => !$active])></span>
        </span>
    </button>
</form>
