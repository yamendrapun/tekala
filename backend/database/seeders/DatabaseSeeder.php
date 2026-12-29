<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo accounts, see config/shop.php. Both have the password "password".
        $customer = User::factory()->create(['name' => 'Hana Sato', 'email' => 'customer@example.com']);
        $admin = User::factory()->admin()->create(['name' => 'Tekala Admin', 'email' => 'admin@example.com']);
        // To order with. In the live demo, these accounts can't add an address themselves.
        Address::factory()->for($customer)->create();
        Address::factory()->for($admin)->create(['name' => 'Tekala Admin']);

        $this->call([ProductSeeder::class, ProductIdeaSeeder::class, PhotoSeeder::class]);
    }
}
