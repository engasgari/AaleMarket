<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Livewire\Users\UserForm;
use App\Modules\Admin\Livewire\Users\UserIndex;
use App\Modules\Identity\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UsersAdminTest extends TestCase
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

    public function test_admin_can_view_users_index(): void
    {
        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->assertStatus(200)
            ->assertSee('کاربران پنل');
    }

    public function test_admin_can_create_user_with_role(): void
    {
        $admin = $this->adminUser();
        $role = Role::query()->where('name', 'order_manager')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(UserForm::class)
            ->set('name', 'مدیر سفارش تست')
            ->set('mobile', '09123334455')
            ->set('email', 'order.manager@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('status', 'active')
            ->set('roleIds', [$role->id])
            ->call('save')
            ->assertHasNoErrors();

        $user = User::query()->where('mobile', '09123334455')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('order_manager'));
        $this->assertSame('مدیر سفارش تست', $user->name);
    }

    public function test_admin_can_update_user_roles(): void
    {
        $admin = $this->adminUser();

        $orderRole = Role::query()->where('name', 'order_manager')->firstOrFail();
        $inventoryRole = Role::query()->where('name', 'inventory_manager')->firstOrFail();

        $user = User::factory()->create([
            'mobile' => '09121112233',
            'status' => 'active',
        ]);
        $user->roles()->sync([$orderRole->id]);

        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $user])
            ->set('roleIds', [$inventoryRole->id])
            ->set('name', $user->name)
            ->set('mobile', $user->mobile)
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertFalse($user->hasRole('order_manager'));
        $this->assertTrue($user->hasRole('inventory_manager'));
    }

    public function test_cannot_remove_last_super_admin_role(): void
    {
        $admin = $this->adminUser();
        $orderRole = Role::query()->where('name', 'order_manager')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $admin])
            ->set('name', $admin->name)
            ->set('mobile', $admin->mobile)
            ->set('status', 'active')
            ->set('roleIds', [$orderRole->id])
            ->call('save')
            ->assertHasErrors(['roleIds']);

        $admin->refresh();
        $this->assertTrue($admin->hasRole('super_admin'));
    }
}
