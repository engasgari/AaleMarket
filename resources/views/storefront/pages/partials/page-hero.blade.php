@php
    /** @var string $title */
    /** @var string $intro */
    /** @var string $icon */
    /** @var string $eyebrow */
@endphp
<header class="relative overflow-hidden rounded-2xl border border-line bg-surface-secondary">
    <div class="pointer-events-none absolute inset-0 opacity-70"
         style="background:
            radial-gradient(ellipse 80% 60% at 100% 0%, color-mix(in srgb, var(--color-primary, #0f766e) 18%, transparent), transparent 55%),
            radial-gradient(ellipse 50% 40% at 0% 100%, color-mix(in srgb, var(--color-primary, #0f766e) 10%, transparent), transparent 50%);">
    </div>
    <div class="relative flex flex-col gap-5 p-6 sm:flex-row sm:items-center sm:gap-6 sm:p-8">
        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-primary text-white shadow-sm sm:h-20 sm:w-20">
            <i class="{{ $icon }} text-2xl sm:text-3xl" aria-hidden="true"></i>
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium text-primary">{{ $eyebrow }}</p>
            <h1 class="mt-1 text-2xl font-semibold text-ink md:text-3xl">{{ $title }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-7 text-ink-muted">{{ $intro }}</p>
            @isset($updatedAt)
                <p class="mt-3 text-xs text-ink-muted">آخرین به‌روزرسانی: {{ $updatedAt }}</p>
            @endisset
        </div>
    </div>
</header>
