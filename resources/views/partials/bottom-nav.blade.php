<nav class="bottom-nav" aria-label="Navigation mobile">
    @foreach ($nav as $item)
        @if ($item['post'] ?? false)
            <form method="POST" action="{{ $item['url'] }}" class="flex flex-1">
                @csrf
                <button type="submit" class="tab-item">
                    <span class="tab-icon"><x-icon :name="$item['icon']" /></span>
                    <span>{{ $item['label'] }}</span>
                </button>
            </form>
        @else
            <a
                href="{{ $item['url'] }}"
                @class(['tab-item', 'is-active' => $item['active'], 'tab-raised' => $item['raised'] ?? false])
                @if ($item['active']) aria-current="page" @endif
            >
                <span class="tab-icon"><x-icon :name="$item['icon']" /></span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>
