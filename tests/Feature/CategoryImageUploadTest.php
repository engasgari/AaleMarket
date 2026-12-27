<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Livewire\Categories\CategoryForm;
use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_category_image_is_fitted_to_a_square(): void
    {
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);

        $role = Role::query()->where('name', 'super_admin')->firstOrFail();
        $admin = User::factory()->create([
            'mobile' => '09120000002',
            'status' => 'active',
        ]);
        $admin->roles()->sync([$role->id]);

        $category = Category::query()->create([
            'name' => 'دوربین تست',
            'slug' => 'camera-fit-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Livewire::actingAs($admin)
            ->test(CategoryForm::class, ['category' => $category])
            ->set('image', UploadedFile::fake()->image('wide.jpg', 640, 240))
            ->call('save')
            ->assertHasNoErrors();

        $category->refresh();
        $this->assertNotNull($category->image_path);
        $this->assertStringEndsWith('.jpg', $category->image_path);
        Storage::disk('public')->assertExists($category->image_path);

        $info = getimagesize(Storage::disk('public')->path($category->image_path));
        $this->assertSame(800, $info[0]);
        $this->assertSame(800, $info[1]);
    }

    public function test_category_image_can_be_chosen_from_server_library(): void
    {
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);

        $source = imagecreatetruecolor(320, 180);
        $blue = imagecolorallocate($source, 20, 70, 160);
        imagefilledrectangle($source, 0, 0, 319, 179, $blue);
        ob_start();
        imagejpeg($source, null, 90);
        $binary = (string) ob_get_clean();
        imagedestroy($source);
        Storage::disk('public')->put('products/library-source.jpg', $binary);

        $role = Role::query()->where('name', 'super_admin')->firstOrFail();
        $admin = User::factory()->create([
            'mobile' => '09120000003',
            'status' => 'active',
        ]);
        $admin->roles()->sync([$role->id]);

        $category = Category::query()->create([
            'name' => 'شبکه تست',
            'slug' => 'network-library-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Livewire::actingAs($admin)
            ->test(CategoryForm::class, ['category' => $category])
            ->call('chooseLibraryImage', 'products/library-source.jpg')
            ->call('save')
            ->assertHasNoErrors();

        $category->refresh();
        $this->assertNotNull($category->image_path);
        $this->assertNotSame('products/library-source.jpg', $category->image_path);
        Storage::disk('public')->assertExists('products/library-source.jpg');
        Storage::disk('public')->assertExists($category->image_path);

        $info = getimagesize(Storage::disk('public')->path($category->image_path));
        $this->assertSame(800, $info[0]);
        $this->assertSame(800, $info[1]);
    }
}
