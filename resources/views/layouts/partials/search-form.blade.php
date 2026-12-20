@php
    $searchInputClass = $inputClass ?? 'input';
@endphp

<form
    action="{{ route('search') }}"
    method="GET"
    class="relative flex flex-1 {{ $formClass ?? '' }}"
    x-data="aaleSearchSuggest({ endpoint: '{{ route('search.suggest') }}', initialQuery: @js((string) request('q')) })"
    @keydown.escape="reset()"
    @click.outside="reset()"
    @submit="if (activeIndex >= 0 && items[activeIndex]) { $event.preventDefault(); goActive() }"
>
    <div class="relative w-full">
        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-sm text-ink-muted" aria-hidden="true"></i>
        <input
            type="search"
            name="q"
            x-model="query"
            @input="onInput()"
            @focus="if (items.length) open = true"
            @keydown.arrow-down.prevent="move(1)"
            @keydown.arrow-up.prevent="move(-1)"
            @keydown.enter="if (activeIndex >= 0 && items[activeIndex]) { $event.preventDefault(); goActive() }"
            placeholder="جستجوی محصول، کد یا برند..."
            class="{{ $searchInputClass }} ps-10"
            autocomplete="off"
            enterkeyhint="search"
        >
    </div>

    <div
        x-cloak
        x-show="open && (items.length || loading)"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-1"
        class="absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-xl border border-line bg-surface shadow-lg"
    >
        <template x-if="loading">
            <div class="px-4 py-3 text-sm text-ink-muted">در حال جستجو...</div>
        </template>

        <template x-if="!loading && !items.length">
            <div class="px-4 py-3 text-sm text-ink-muted">نتیجه مشابهی پیدا نشد.</div>
        </template>

        <template x-if="!loading && items.length">
            <div class="py-2">
                <template x-for="(item, index) in items" :key="item.url">
                    <a
                        :href="item.url"
                        class="flex items-center gap-2 px-4 py-2.5 text-sm text-ink transition"
                        :class="activeIndex === index ? 'bg-primary/10 text-primary' : 'hover:bg-primary/5'"
                        @mouseenter="activeIndex = index"
                        @click="reset()"
                    >
                        <i class="fa-solid fa-magnifying-glass text-xs text-ink-muted" aria-hidden="true"></i>
                        <span class="truncate" x-text="item.name"></span>
                    </a>
                </template>
            </div>
        </template>
    </div>
</form>
