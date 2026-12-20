<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Livewire\Catalog\ProductForm;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Identity\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductGalleryUploadTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $role = Role::query()->where('name', 'super_admin')->firstOrFail();

        $user = User::factory()->create([
            'mobile' => '09120000001',
            'status' => 'active',
        ]);

        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_admin_can_create_product_with_multiple_images(): void
    {
        Storage::fake('public');

        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(ProductForm::class)
            ->set('name', 'دوربین تست گالری')
            ->set('slug', 'camera-gallery-test')
            ->set('sku', 'SKU-GALLERY-1')
            ->set('purchase_price', 1000)
            ->set('selling_price', 2000)
            ->set('min_order_qty', 1)
            ->set('status', 'draft')
            ->set('gallery_uploads', [
                UploadedFile::fake()->image('front.jpg', 800, 800),
                UploadedFile::fake()->image('side.jpg', 800, 800),
                UploadedFile::fake()->image('back.jpg', 800, 800),
            ])
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->where('sku', 'SKU-GALLERY-1')->first();

        $this->assertNotNull($product);
        $this->assertNotEmpty($product->main_image_path);
        $this->assertSame(3, ProductImage::query()->where('product_id', $product->id)->count());
        $this->assertSame(1, ProductImage::query()->where('product_id', $product->id)->where('is_main', true)->count());
        Storage::disk('public')->assertExists($product->main_image_path);
    }

    public function test_admin_can_append_and_change_main_image(): void
    {
        Storage::fake('public');

        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(ProductForm::class)
            ->set('name', 'محصول ویرایش گالری')
            ->set('slug', 'gallery-edit-test')
            ->set('sku', 'SKU-GALLERY-2')
            ->set('purchase_price', 1000)
            ->set('selling_price', 2000)
            ->set('status', 'draft')
            ->set('gallery_uploads', [
                UploadedFile::fake()->image('one.jpg'),
            ])
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->where('sku', 'SKU-GALLERY-2')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ProductForm::class, ['product' => $product])
            ->set('gallery_uploads', [
                UploadedFile::fake()->image('two.jpg'),
                UploadedFile::fake()->image('three.jpg'),
            ])
            ->call('save')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame(3, $product->images()->count());

        $second = $product->images()->orderBy('id')->skip(1)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ProductForm::class, ['product' => $product->fresh()])
            ->call('setMainImage', $second->id)
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertSame($second->path, $product->main_image_path);
        $this->assertTrue((bool) $second->fresh()->is_main);
    }

    public function test_admin_can_reorder_product_images(): void
    {
        Storage::fake('public');

        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(ProductForm::class)
            ->set('name', 'محصول ترتیب گالری')
            ->set('slug', 'gallery-order-test')
            ->set('sku', 'SKU-GALLERY-3')
            ->set('purchase_price', 1000)
            ->set('selling_price', 2000)
            ->set('status', 'draft')
            ->set('gallery_uploads', [
                UploadedFile::fake()->image('one.jpg'),
                UploadedFile::fake()->image('two.jpg'),
                UploadedFile::fake()->image('three.jpg'),
            ])
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->where('sku', 'SKU-GALLERY-3')->firstOrFail();
        $ordered = $product->images()->orderBy('sort_order')->orderBy('id')->get();

        Livewire::actingAs($admin)
            ->test(ProductForm::class, ['product' => $product->fresh()])
            ->call('moveImage', $ordered[2]->id, -1)
            ->assertHasNoErrors();

        $reordered = $product->images()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();

        $this->assertSame([$ordered[0]->id, $ordered[2]->id, $ordered[1]->id], $reordered);
    }
}
