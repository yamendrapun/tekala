<?php

namespace Database\Seeders;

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
        // Demo accounts for development. Both have the password "password".
        User::factory()->create(['name' => 'Hana Sato', 'email' => 'customer@example.com']);
        User::factory()->admin()->create(['name' => 'Tekala Admin', 'email' => 'admin@example.com']);

        $this->call([ProductSeeder::class, ProductIdeaSeeder::class, PhotoSeeder::class]);
    }
}
