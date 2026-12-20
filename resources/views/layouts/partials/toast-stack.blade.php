<div
    id="aale-toast-stack"
    class="pointer-events-none fixed bottom-[calc(4.75rem+env(safe-area-inset-bottom,0px))] left-4 z-[90] flex w-[min(100%-2rem,20rem)] flex-col-reverse gap-2 md:bottom-4"
    x-data
    x-cloak
>
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div
            class="pointer-events-auto w-full rounded-lg border px-3.5 py-3 text-right shadow-lg transition-all duration-300"
            :class="toast.type === 'error'
                ? 'border-danger/30 bg-danger text-white'
                : 'border-success/30 bg-success text-white'"
            x-show="toast.visible"
            x-transition:enter="ease-out duration-250"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="ease-in duration-250"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
            role="status"
            aria-live="polite"
        >
            <div class="flex items-start gap-2">
                <i
                    class="mt-0.5 shrink-0 text-sm"
                    :class="toast.type === 'error' ? 'fa-solid fa-circle-exclamation' : 'fa-solid fa-circle-check'"
                    aria-hidden="true"
                ></i>
                <p class="text-sm font-semibold leading-6 whitespace-normal" x-text="toast.message"></p>
            </div>
        </div>
    </template>
</div>
