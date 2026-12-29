<?php

namespace Database\Seeders;

use App\Actions\Orders\PlaceOrder;
use App\Actions\Reviews\WriteReview;
use App\Enums\IdeaStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductIdea;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Totals;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Orders, reviews and votes of made-up customers, so that the demo shop is not empty.
 * The dates count back from today.
 */
class DemoActivitySeeder extends Seeder
{
    /** @var array<string, User> */
    private array $customers = [];

    public function __construct(private readonly PlaceOrder $placeOrder, private readonly WriteReview $writeReview) {}

    /**
     * Can run again at any time. If the customers exist already, nothing changes.
     */
    public function run(): void
    {
        $data = require database_path('data/demo_activity.php');

        if (User::where('email', $this->emailOf(array_key_first($data['customers'])))->exists()) {
            return;
        }

        foreach ($data['customers'] as $key => $customer) {
            $this->addCustomer($key, $customer);
        }

        foreach ($data['orders'] as $order) {
            $this->addOrder($order);
        }

        foreach ($data['votes'] as $name => $voters) {
            // The owner may have closed the vote or deleted the idea
            $idea = ProductIdea::where('name_en', $name)->where('status', '!=', IdeaStatus::InShop)->first();

            if ($idea === null) {
                continue;
            }

            foreach ($voters as $voter) {
                $idea->votes()->create(['user_id' => $this->customers[$voter]->id]);
            }
        }
    }

    private function emailOf(string $key): string
    {
        return "$key@example.com";
    }

    /** @param  array<string, string>  $customer */
    private function addCustomer(string $key, array $customer): void
    {
        $user = User::create([
            'name' => $customer['name'],
            'email' => $this->emailOf($key),
            'locale' => $customer['locale'],
            // Nobody knows it, so nobody can log in
            'password' => Str::random(40),
        ]);

        $user->addresses()->create([
            'name' => $customer['name'],
            'phone' => '0300000000',
            'postal_code' => $customer['postal_code'],
            'prefecture' => $customer['prefecture'],
            'city' => $customer['city'],
            'line1' => $customer['line1'],
        ]);

        $this->customers[$key] = $user;
    }

    /** @param  array{customer: string, days_ago: int, crafts: array<string, int>, reviews: array<string, array{int, string}>}  $data */
    private function addOrder(array $data): void
    {
        $products = Product::published()->whereIn('slug', array_keys($data['crafts']))->get()->keyBy('slug');
        // The owner may have hidden or sold a craft
        $products = $products->filter(fn (Product $product): bool => $product->stock >= $data['crafts'][$product->slug]);

        if ($products->isEmpty()) {
            return;
        }

        $user = $this->customers[$data['customer']];
        $quantities = $products->mapWithKeys(fn (Product $product): array => [$product->id => $data['crafts'][$product->slug]])->all();
        $subtotal = (int) $products->sum(fn (Product $product): int => $product->price * $quantities[$product->id]);
        $order = $this->placeOrder->handle($user, $user->addresses()->firstOrFail(), $quantities, new Totals($subtotal)->total);

        $orderedAt = CarbonImmutable::now()->subDays($data['days_ago'])->subMinutes(10);
        $this->finishOrder($order, $orderedAt, isShipped: $data['days_ago'] > 1);

        foreach ($data['reviews'] as $slug => [$rating, $comment]) {
            if ($products->has($slug)) {
                $this->writeReview->handle($user, $products[$slug], ['rating' => $rating, 'comment' => $comment])
                    ->forceFill(['created_at' => $orderedAt->addDays(4)])
                    ->save();
            }
        }
    }

    /** There was no real payment, so the owner can ship these orders but not pay them back. */
    private function finishOrder(Order $order, CarbonImmutable $orderedAt, bool $isShipped): void
    {
        $order->forceFill([
            'status' => $isShipped ? OrderStatus::Shipped : OrderStatus::Paid,
            'created_at' => $orderedAt,
            'expires_at' => $orderedAt->addMinutes(config()->integer('shop.payment_minutes')),
            'paid_at' => $orderedAt->addMinutes(5),
            'shipped_at' => $isShipped ? $orderedAt->addDay() : null,
        ])->save();

        StockMovement::where('order_id', $order->id)->update(['created_at' => $orderedAt]);
    }
}
