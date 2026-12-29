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
        // Demo accounts, see config/shop.php. Made without a factory, because the tool that
        // factories need is only installed for development, and the live demo needs them too.
        foreach (['customer@example.com' => 'Hana Sato', 'admin@example.com' => 'Tekala Admin'] as $email => $name) {
            $user = new User(['name' => $name, 'email' => $email, 'password' => 'password']);
            $user->forceFill(['is_admin' => $email === 'admin@example.com', 'email_verified_at' => now()])->save();

            // To order with. In the live demo, these accounts can't add an address themselves.
            $user->addresses()->create([
                'name' => $name,
                'phone' => '0312345678',
                'postal_code' => '100-0001',
                'prefecture' => '東京都',
                'city' => '千代田区',
                'line1' => '千代田1-1',
            ]);
        }

        $this->call([ProductSeeder::class, ProductIdeaSeeder::class, PhotoSeeder::class, DemoActivitySeeder::class]);
    }
}
