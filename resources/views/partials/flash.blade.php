@if (session('status'))
    <div class="toast-wrap" data-server-toast>
        <div class="toast" role="status">
            <x-icon name="check-circle" class="size-5 shrink-0 text-[#8ee0b0]" />
            <p>{{ session('status') }}</p>
            <button type="button" data-toast-close aria-label="Fermer la notification">
                <x-icon name="x" class="size-4" />
            </button>
        </div>
    </div>
@endif

<div id="toast-root" class="toast-wrap" aria-live="polite" aria-atomic="true"></div>
