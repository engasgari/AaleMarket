<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Livewire\Customers\CustomerForm;
use App\Modules\Admin\Livewire\Customers\CustomerIndex;
use App\Modules\Admin\Livewire\Users\UserForm;
use App\Modules\Identity\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomersAdminTest extends TestCase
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

    public function test_customers_index_excludes_staff_users(): void
    {
        $admin = $this->adminUser();

        $customer = User::factory()->create([
            'name' => 'مشتری تست',
            'mobile' => '09121110000',
            'status' => 'active',
        ]);

        Livewire::actingAs($admin)
            ->test(CustomerIndex::class)
            ->assertSee('مشتری تست')
            ->assertDontSee($admin->name);

        $this->assertFalse($customer->isStaff());
        $this->assertTrue($admin->isStaff());
    }

    public function test_admin_can_create_and_update_customer(): void
    {
        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(CustomerForm::class)
            ->set('name', 'علی مشتری')
            ->set('mobile', '09125556677')
            ->set('email', 'customer@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('status', 'active')
            ->set('notes', 'یادداشت تست')
            ->call('save')
            ->assertHasNoErrors();

        $customer = User::query()->where('mobile', '09125556677')->first();
        $this->assertNotNull($customer);
        $this->assertFalse($customer->isStaff());
        $this->assertSame('یادداشت تست', $customer->profile?->notes);

        Livewire::actingAs($admin)
            ->test(CustomerForm::class, ['customer' => $customer])
            ->set('name', 'علی به‌روز')
            ->set('mobile', '09125556677')
            ->set('status', 'inactive')
            ->set('notes', 'ویرایش شد')
            ->call('save')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertSame('علی به‌روز', $customer->name);
        $this->assertSame('inactive', $customer->status);
        $this->assertSame('ویرایش شد', $customer->fresh()->profile?->notes);
        $this->assertFalse($customer->isStaff());
    }

    public function test_staff_user_cannot_be_edited_as_customer(): void
    {
        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(CustomerForm::class, ['customer' => $admin])
            ->assertStatus(404);
    }

    public function test_customer_cannot_be_edited_as_staff_user(): void
    {
        $admin = $this->adminUser();

        $customer = User::factory()->create([
            'mobile' => '09129998877',
            'status' => 'active',
        ]);

        Livewire::actingAs($admin)
            ->test(UserForm::class, ['user' => $customer])
            ->assertStatus(404);
    }
}
