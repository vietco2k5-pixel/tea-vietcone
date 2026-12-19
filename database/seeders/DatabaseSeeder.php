<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogSeeder::class, CustomerSeeder::class, AdminSeeder::class, ShippingSeeder::class, E2eCustomerSeeder::class, TeaKnowledgeSeeder::class, OrderSeeder::class]);
    }
}
