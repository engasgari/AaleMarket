<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
            SuperAdminSeeder::class,
            WarehouseSeeder::class,
            ShippingMethodSeeder::class,
            PaymentMethodSeeder::class,
            DemoCatalogSeeder::class,
            ProductExperienceSeeder::class,
        ]);
    }
}