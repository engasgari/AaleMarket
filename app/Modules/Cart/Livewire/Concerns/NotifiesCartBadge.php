<?php

namespace App\Modules\Cart\Livewire\Concerns;

trait NotifiesCartBadge
{
    protected function notifyCartUpdated(bool $openMiniCart = true): void
    {
        $open = $openMiniCart ? 'true' : 'false';

        $this->js(<<<JS
            queueMicrotask(() => {
                if (window.AaleCart?.sync) {
                    window.AaleCart.sync({ open: {$open}, skipBadge: false });
                }
            });
        JS);
    }
}
