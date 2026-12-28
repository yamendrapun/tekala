<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An order without crafts, for lists and sales numbers. PlaceOrder makes complete ones.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'number' => 'TK-'.fake()->unique()->regexify('[2-9A-H]{8}'),
            'user_id' => User::factory(),
            'status' => OrderStatus::Pending,
            'subtotal' => 1000,
            'shipping_fee' => 600,
            'total' => 1600,
            'tax' => 145,
            'ship_name' => '佐藤 花',
            'ship_phone' => '09012345678',
            'ship_postal_code' => '100-0001',
            'ship_prefecture' => '東京都',
            'ship_city' => '千代田区',
            'ship_line1' => '千代田1-1',
            'expires_at' => now()->addMinutes(30),
        ];
    }

    public function paid(): static
    {
        return $this->state(['status' => OrderStatus::Paid, 'paid_at' => now(), 'stripe_payment_intent_id' => 'pi_1']);
    }

    public function shipped(): static
    {
        return $this->paid()->state(['status' => OrderStatus::Shipped, 'shipped_at' => now()]);
    }

    public function refunded(): static
    {
        return $this->paid()->state(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'refunded_at' => now()]);
    }
}
