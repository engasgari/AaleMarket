import './bootstrap';

/**
 * Alpine.js is provided and started by Livewire 4.
 * Toast stack: colored readable popups at the bottom-left corner.
 */
document.addEventListener('alpine:init', () => {
    Alpine.store('toasts', {
        items: [],
        idleTimer: null,
        cascadeTimer: null,

        push(message, type = 'success') {
            const text = String(message || '').trim();
            if (! text) {
                return;
            }

            this.items.push({
                id: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
                message: text,
                type: type === 'error' ? 'error' : 'success',
                visible: true,
            });

            this.armIdleDismiss();
        },

        armIdleDismiss() {
            clearTimeout(this.idleTimer);
            clearInterval(this.cascadeTimer);

            this.idleTimer = setTimeout(() => {
                this.cascadeTimer = setInterval(() => {
                    if (this.items.length === 0) {
                        clearInterval(this.cascadeTimer);
                        this.cascadeTimer = null;
                        return;
                    }

                    this.items.shift();
                }, 450);
            }, 5000);
        },
    });
});

window.AaleCart = {
    pageNames: [
        'app.modules.catalog.livewire.home-page',
        'app.modules.catalog.livewire.product-show',
        'app.modules.catalog.livewire.product-index',
        'app.modules.catalog.livewire.search-page',
        'app.modules.catalog.livewire.category-show',
    ],

    isDesktop() {
        return window.matchMedia('(min-width: 768px)').matches;
    },

    async sync({ open = false, skipBadge = false } = {}) {
        if (! window.Livewire?.getByName) {
            return;
        }

        if (! skipBadge) {
            const badges = Livewire.getByName('cart-badge') || [];
            await Promise.all(badges.map((wire) => wire.call('refreshCart')));

            const mobileNavs = Livewire.getByName('mobile-bottom-nav') || [];
            await Promise.all(mobileNavs.map((wire) => wire.call('refreshCart')));
        }

        // Refresh page components so "در سبد" counters next to Add buttons stay correct.
        for (const name of this.pageNames) {
            const wires = Livewire.getByName(name) || [];
            await Promise.all(wires.map(async (wire) => {
                try {
                    if (typeof wire.call === 'function') {
                        await wire.call('syncCartQuantities');
                        return;
                    }
                } catch (_) {
                    // fall through to $refresh
                }

                if (typeof wire.$refresh === 'function') {
                    await wire.$refresh();
                }
            }));
        }

        // Side dock is desktop-only; never auto-open on checkout/payment pages.
        const onCheckoutFlow = document.body?.classList?.contains('storefront-shell--checkout');
        if (open && this.isDesktop() && ! onCheckoutFlow) {
            window.dispatchEvent(new CustomEvent('open-mini-cart'));
        }
    },
};

window.AaleToast = {
    push(message, type = 'success') {
        const fire = () => {
            if (window.Alpine?.store('toasts')) {
                Alpine.store('toasts').push(message, type);
                return true;
            }

            return false;
        };

        if (fire()) {
            return;
        }

        // Alpine may not be ready yet (flash on first paint).
        let attempts = 0;
        const timer = setInterval(() => {
            attempts += 1;
            if (fire() || attempts > 20) {
                clearInterval(timer);
            }
        }, 50);
    },
};

window.aaleSearchSuggest = ({ endpoint, initialQuery = '' } = {}) => ({
    query: initialQuery,
    open: false,
    loading: false,
    items: [],
    activeIndex: -1,
    debounceTimer: null,
    controller: null,

    onInput() {
        clearTimeout(this.debounceTimer);
        const value = this.query.trim();

        if (value.length < 2) {
            this.reset();
            return;
        }

        this.debounceTimer = setTimeout(() => this.fetch(), 180);
    },

    async fetch() {
        const value = this.query.trim();
        if (value.length < 2) {
            this.reset();
            return;
        }

        this.controller?.abort();
        this.controller = new AbortController();
        this.loading = true;

        try {
            const url = new URL(endpoint, window.location.origin);
            url.searchParams.set('q', value);

            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json' },
                signal: this.controller.signal,
            });

            if (!response.ok) {
                throw new Error(`Search suggest failed: ${response.status}`);
            }

            const data = await response.json();
            this.items = Array.isArray(data?.items) ? data.items : [];
            this.activeIndex = this.items.length ? 0 : -1;
            this.open = true;
        } catch (error) {
            if (error?.name !== 'AbortError') {
                this.items = [];
                this.activeIndex = -1;
                this.open = false;
            }
        } finally {
            this.loading = false;
        }
    },

    move(step) {
        if (!this.open || !this.items.length) {
            return;
        }

        const total = this.items.length;
        this.activeIndex = (this.activeIndex + step + total) % total;
    },

    goActive() {
        if (this.activeIndex < 0 || !this.items[this.activeIndex]) {
            return;
        }

        window.location = this.items[this.activeIndex].url;
    },

    reset() {
        this.items = [];
        this.activeIndex = -1;
        this.open = false;
        this.loading = false;
    },
});

function firstValidationMessage(errors) {
    if (! errors || typeof errors !== 'object') {
        return '';
    }

    for (const key of Object.keys(errors)) {
        const value = errors[key];
        if (Array.isArray(value) && value.length) {
            return String(value[0] || '').trim();
        }
        if (typeof value === 'string' && value.trim()) {
            return value.trim();
        }
    }

    return '';
}

document.addEventListener('livewire:navigated', () => {
    // Do NOT full-sync cart on every navigation/first paint.
    // Server-rendered HTML + remounted badge already have correct counts;
    // a sync here caused 3 extra Livewire round-trips (~90KB+) per page view.
});

document.addEventListener('livewire:init', () => {
    Livewire.on('toast', (payload = {}) => {
        const data = Array.isArray(payload) ? (payload[0] || {}) : payload;
        window.AaleToast.push(data.message ?? '', data.type ?? 'success');
    });

    // Only sync after real cart mutations (add/update/remove), not on page load.
    Livewire.on('cart-updated', () => {
        queueMicrotask(() => {
            window.AaleCart?.sync({ open: false, skipBadge: false });
        });
    });

    // Surface Livewire validation failures as left-corner toasts.
    Livewire.hook('commit', ({ succeed, fail }) => {
        fail(({ content }) => {
            const errors = content?.effects?.errors
                || content?.errors
                || content?.snapshot?.data?.errors
                || null;

            // Livewire 4 often returns 422 body with components payload.
            let message = firstValidationMessage(errors);

            if (! message && content?.components) {
                for (const component of content.components) {
                    message = firstValidationMessage(component?.effects?.errors);
                    if (message) {
                        break;
                    }
                }
            }

            if (message) {
                window.AaleToast.push(message, 'error');
            }
        });
    });
});
