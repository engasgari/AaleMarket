<?php

use App\Http\Controllers\PaymentCallbackController;
use App\Modules\Admin\Livewire\Admin\ActivityLogIndex;
use App\Modules\Admin\Livewire\Attributes\AttributeForm;
use App\Modules\Admin\Livewire\Attributes\AttributeIndex;
use App\Modules\Admin\Livewire\Brands\BrandForm;
use App\Modules\Admin\Livewire\Brands\BrandIndex;
use App\Modules\Admin\Livewire\Catalog\ProductForm;
use App\Modules\Admin\Livewire\Catalog\ProductIndex as AdminProductIndex;
use App\Modules\Admin\Livewire\Categories\CategoryForm;
use App\Modules\Admin\Livewire\Categories\CategoryIndex as AdminCategoryIndex;
use App\Modules\Admin\Livewire\Coupons\CouponForm;
use App\Modules\Admin\Livewire\Coupons\CouponIndex;
use App\Modules\Admin\Livewire\Customers\CustomerForm;
use App\Modules\Admin\Livewire\Customers\CustomerIndex;
use App\Modules\Admin\Livewire\Dashboard;
use App\Modules\Admin\Livewire\Inventory\DocumentForm;
use App\Modules\Admin\Livewire\Inventory\DocumentIndex;
use App\Modules\Admin\Livewire\Inventory\MovementIndex;
use App\Modules\Admin\Livewire\Inventory\StockIndex;
use App\Modules\Admin\Livewire\Inventory\WarehouseForm;
use App\Modules\Admin\Livewire\Inventory\WarehouseIndex;
use App\Modules\Admin\Livewire\Notifications\SmsLogIndex;
use App\Modules\Admin\Livewire\Orders\OrderIndex;
use App\Modules\Admin\Livewire\Orders\OrderShow;
use App\Modules\Admin\Livewire\Payments\PaymentIndex;
use App\Modules\Admin\Livewire\Payments\PaymentMethodForm;
use App\Modules\Admin\Livewire\Payments\PaymentMethodIndex;
use App\Modules\Admin\Livewire\Settings\SettingsPage;
use App\Modules\Admin\Livewire\Shipping\ShippingMethodForm;
use App\Modules\Admin\Livewire\Shipping\ShippingMethodIndex;
use App\Modules\Admin\Livewire\Users\UserForm;
use App\Modules\Admin\Livewire\Users\UserIndex;
use App\Modules\Cart\Livewire\CartPage;
use App\Modules\Catalog\Livewire\CategoryIndex;
use App\Modules\Catalog\Livewire\CategoryShow;
use App\Modules\Catalog\Livewire\HomePage;
use App\Modules\Catalog\Livewire\ProductComparePage;
use App\Modules\Catalog\Livewire\ProductIndex;
use App\Modules\Catalog\Livewire\ProductShow;
use App\Modules\Catalog\Livewire\SearchPage;
use App\Modules\Checkout\Livewire\CheckoutPage;
use App\Modules\Customers\Livewire\AddressBookPage;
use App\Modules\Customers\Livewire\ProfilePage;
use App\Modules\Identity\Livewire\Login;
use App\Modules\Identity\Livewire\Register;
use App\Modules\Orders\Livewire\OrderListPage;
use App\Modules\Orders\Livewire\OrderPayPage;
use App\Modules\Orders\Livewire\OrderShowPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', HomePage::class)->name('home');
Route::get('/products', ProductIndex::class)->name('products.index');
Route::get('/products/compare', ProductComparePage::class)->name('products.compare');
Route::get('/products/{product:slug}', ProductShow::class)->name('products.show');
Route::get('/categories', CategoryIndex::class)->name('categories.index');
Route::get('/categories/{category:slug}', CategoryShow::class)->name('categories.show');
Route::get('/search', SearchPage::class)->name('search');
Route::get('/search/suggest', function (\Illuminate\Http\Request $request, \App\Modules\Catalog\Services\CatalogQueryService $catalog) {
    $term = trim((string) $request->query('q', ''));

    return response()->json([
        'items' => $catalog->searchSuggestions($term, 8)->map(fn ($product) => [
            'name' => $product->name,
            'url' => route('products.show', $product),
        ])->values(),
    ]);
})->name('search.suggest');
Route::get('/cart', CartPage::class)->name('cart.index');

Route::view('/pages/shopping-guide', 'storefront.pages.shopping-guide')->name('pages.shopping-guide');
Route::view('/pages/privacy', 'storefront.pages.privacy')->name('pages.privacy');
Route::view('/pages/terms', 'storefront.pages.terms')->name('pages.terms');

Route::get('/payments/zarinpal/callback', [PaymentCallbackController::class, 'zarinpal'])
    ->name('payments.zarinpal.callback');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::view('/account', 'storefront.account')->name('account.index');
    Route::get('/account/profile', ProfilePage::class)->name('account.profile');
    Route::get('/account/addresses', AddressBookPage::class)->name('account.addresses.index');
    Route::get('/account/orders', OrderListPage::class)->name('account.orders.index');
    Route::get('/account/orders/{order}/pay', OrderPayPage::class)->name('account.orders.pay');
    Route::get('/account/orders/{order}', OrderShowPage::class)->name('account.orders.show');
    Route::get('/checkout', CheckoutPage::class)->name('checkout');
});

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');

        Route::get('/products', AdminProductIndex::class)->name('products.index');
        Route::get('/products/create', ProductForm::class)->name('products.create');
        Route::get('/products/{product}/edit', ProductForm::class)->name('products.edit');

        Route::get('/attributes', AttributeIndex::class)->name('attributes.index');
        Route::get('/attributes/create', AttributeForm::class)->name('attributes.create');
        Route::get('/attributes/{attribute}/edit', AttributeForm::class)->name('attributes.edit');

        Route::get('/categories', AdminCategoryIndex::class)->name('categories.index');
        Route::get('/categories/create', CategoryForm::class)->name('categories.create');
        Route::get('/categories/{category}/edit', CategoryForm::class)->name('categories.edit');

        Route::get('/brands', BrandIndex::class)->name('brands.index');
        Route::get('/brands/create', BrandForm::class)->name('brands.create');
        Route::get('/brands/{brand}/edit', BrandForm::class)->name('brands.edit');

        Route::get('/warehouses', WarehouseIndex::class)->name('warehouses.index');
        Route::get('/warehouses/create', WarehouseForm::class)->name('warehouses.create');
        Route::get('/warehouses/{warehouse}/edit', WarehouseForm::class)->name('warehouses.edit');

        Route::get('/inventory', StockIndex::class)->name('inventory.index');
        Route::get('/inventory/movements', MovementIndex::class)->name('inventory.movements');
        Route::get('/inventory/documents', DocumentIndex::class)->name('inventory.documents.index');
        Route::get('/inventory/documents/create', DocumentForm::class)->name('inventory.documents.create');
        Route::get('/inventory/documents/{document}', DocumentForm::class)->name('inventory.documents.edit');

        Route::get('/orders', OrderIndex::class)->name('orders.index');
        Route::get('/orders/product-suggest', function (\Illuminate\Http\Request $request, \App\Modules\Catalog\Services\CatalogQueryService $catalog) {
            $user = $request->user();
            abort_unless(
                $user?->can('orders.view')
                || $user?->can('inventory.view')
                || $user?->can('products.view'),
                403
            );

            $term = trim((string) $request->query('q', ''));
            $exclude = $request->query('exclude', []);
            if (! is_array($exclude)) {
                $exclude = array_filter(explode(',', (string) $exclude));
            }

            $adminScope = $request->boolean('admin');

            return response()->json([
                'items' => $catalog->searchSuggestions($term, 8, $exclude, publishedOnly: ! $adminScope)->map(fn ($product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'price' => $product->finalPrice(),
                    'price_formatted' => number_format($product->finalPrice()).' ریال',
                    'purchase_price' => (int) ($product->purchase_price ?? 0),
                    'image' => $product->main_image_path
                        ? '/storage/'.ltrim((string) $product->main_image_path, '/')
                        : null,
                ])->values(),
            ]);
        })->name('orders.product-suggest');
        Route::get('/orders/{order}', OrderShow::class)->name('orders.show');

        Route::get('/customers', CustomerIndex::class)->name('customers.index');
        Route::get('/customers/create', CustomerForm::class)->name('customers.create');
        Route::get('/customers/{customer}/edit', CustomerForm::class)->name('customers.edit');

        Route::get('/users', UserIndex::class)->name('users.index');
        Route::get('/users/create', UserForm::class)->name('users.create');
        Route::get('/users/{user}/edit', UserForm::class)->name('users.edit');

        Route::get('/payments', PaymentIndex::class)->name('payments.index');
        Route::get('/payment-methods', PaymentMethodIndex::class)->name('payment-methods.index');
        Route::get('/payment-methods/create', PaymentMethodForm::class)->name('payment-methods.create');
        Route::get('/payment-methods/{paymentMethod}/edit', PaymentMethodForm::class)->name('payment-methods.edit');

        Route::get('/coupons', CouponIndex::class)->name('coupons.index');
        Route::get('/coupons/create', CouponForm::class)->name('coupons.create');
        Route::get('/coupons/{coupon}/edit', CouponForm::class)->name('coupons.edit');

        Route::get('/shipping', ShippingMethodIndex::class)->name('shipping.index');
        Route::get('/shipping/create', ShippingMethodForm::class)->name('shipping.create');
        Route::get('/shipping/{shippingMethod}/edit', ShippingMethodForm::class)->name('shipping.edit');

        Route::get('/sms-logs', SmsLogIndex::class)->name('sms-logs.index');
        Route::get('/activity-logs', ActivityLogIndex::class)->name('activity-logs.index');
        Route::get('/settings', SettingsPage::class)->name('settings.index');
    });
