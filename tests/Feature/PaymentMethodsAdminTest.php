<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Models\Role;
use App\Modules\Payments\Enums\PaymentMethodType;
use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentMethodsAdminTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $role = Role::query()->firstOrCreate(
            ['name' => 'super_admin'],
            ['label' => 'مدیر ارشد', 'description' => 'full']
        );

        $user = User::factory()->create([
            'mobile' => '09120000001',
        ]);

        if (method_exists($user, 'roles')) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        }

        return $user;
    }

    public function test_admin_can_create_card_transfer_method(): void
    {
        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(\App\Modules\Admin\Livewire\Payments\PaymentMethodForm::class)
            ->set('name', 'کارت به کارت تست')
            ->set('code', 'card_test')
            ->set('type', PaymentMethodType::CardTransfer->value)
            ->set('bank_name', 'ملی')
            ->set('account_holder', 'آله')
            ->set('card_number', '6037-0000-0000-0000')
            ->set('instructions', 'واریز و اعلام کنید')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('payment_methods', [
            'code' => 'card_test',
            'type' => 'card_transfer',
            'bank_name' => 'ملی',
        ]);
    }

    public function test_seeded_default_methods_exist_after_seeder(): void
    {
        $this->seed(\Database\Seeders\PaymentMethodSeeder::class);

        $this->assertSame(3, PaymentMethod::query()->count());
        $this->assertTrue(PaymentMethod::query()->where('code', 'online')->exists());
        $this->assertTrue(PaymentMethod::query()->where('code', 'cash')->exists());
        $this->assertTrue(PaymentMethod::query()->where('code', 'card_transfer')->exists());
    }
}
