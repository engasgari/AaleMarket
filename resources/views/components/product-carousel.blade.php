@props([
    'itemWidth' => '11.5rem',
])

<div
    {{ $attributes->merge(['class' => 'product-carousel']) }}
    x-data="{
        canPrev: false,
        canNext: false,
        update() {
            const el = this.$refs.track;
            if (! el) return;
            const max = el.scrollWidth - el.clientWidth;
            if (max <= 2) {
                this.canPrev = false;
                this.canNext = false;
                return;
            }
            const pos = Math.abs(el.scrollLeft);
            this.canPrev = pos > 2;
            this.canNext = pos < max - 2;
        },
        move(dir) {
            // dir 1 = next (به چپ / اقلام بعدی)، dir -1 = prev (به راست)
            const el = this.$refs.track;
            if (! el) return;
            const amount = Math.max(240, Math.round(el.clientWidth * 0.72));
            const rtl = getComputedStyle(el).direction === 'rtl';
            // Chrome RTL: scrollLeft از 0 به منفی می‌رود؛ برای next باید left منفی بدهیم
            el.scrollBy({
                left: rtl ? (-dir * amount) : (dir * amount),
                behavior: 'smooth',
            });
            setTimeout(() => this.update(), 320);
        }
    }"
    x-init="$nextTick(() => { update(); requestAnimationFrame(() => update()); })"
>
    <button
        type="button"
        class="product-carousel__nav product-carousel__nav--prev"
        :disabled="! canPrev"
        @click.prevent="move(-1)"
        aria-label="اسکرول به راست"
    >
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
    </button>

    <div
        class="product-carousel__track"
        x-ref="track"
        @scroll.passive="update()"
        style="--carousel-item-width: {{ $itemWidth }};"
    >
        {{ $slot }}
    </div>

    <button
        type="button"
        class="product-carousel__nav product-carousel__nav--next"
        :disabled="! canNext"
        @click.prevent="move(1)"
        aria-label="اسکرول به چپ"
    >
        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
    </button>
</div>
