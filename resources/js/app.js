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

document.addEventListener('livewire:init', () => {
    Livewire.on('toast', (payload = {}) => {
        const data = Array.isArray(payload) ? (payload[0] || {}) : payload;
        window.AaleToast.push(data.message ?? '', data.type ?? 'success');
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
