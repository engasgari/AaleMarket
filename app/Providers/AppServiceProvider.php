<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Cart\Livewire\CartBadge;
use App\Modules\Cart\Livewire\MobileBottomNav;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /** @var list<string> */
    protected array $permissionModules = [
        'products',
        'categories',
        'brands',
        'inventory',
        'orders',
        'customers',
        'payments',
        'coupons',
        'shipping',
        'settings',
        'users',
        'sms',
        'activity_logs',
    ];

    /** @var list<string> */
    protected array $permissionActions = ['view', 'create', 'update', 'delete'];

    public function register(): void
    {
        $this->app->booting(function () {
            config([
                'livewire.temporary_file_upload.disk' => 'local',
                'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:8192'],
            ]);
        });

        $this->app->bind(
            \App\Modules\Payments\Contracts\PaymentGatewayInterface::class,
            function () {
                $driver = config('aale.payment.driver', 'zarinpal');

                return match ($driver) {
                    'zarinpal' => $this->app->make(\App\Modules\Payments\Gateways\ZarinpalGateway::class),
                    default => throw new \InvalidArgumentException('درایور پرداخت پشتیبانی نمی‌شود: '.$driver),
                };
            }
        );
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Livewire::component('cart-badge', CartBadge::class);
        Livewire::component('mobile-bottom-nav', MobileBottomNav::class);

        Carbon::setLocale(config('app.locale', 'fa'));

        Gate::before(function (?User $user, string $ability) {
            if (! $user instanceof User) {
                return null;
            }

            if ($user->hasRole('super_admin')) {
                return true;
            }

            return null;
        });

        foreach ($this->permissionModules as $module) {
            foreach ($this->permissionActions as $action) {
                $name = "{$module}.{$action}";
                Gate::define($name, fn (User $user) => $user->hasPermission($name));
            }
            Gate::define("{$module}.*", fn (User $user) => $user->hasPermission("{$module}.*"));
        }
    }
}
