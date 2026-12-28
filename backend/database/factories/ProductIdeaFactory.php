<?php

namespace Database\Factories;

use App\Enums\IdeaStatus;
use App\Enums\Origin;
use App\Models\ProductIdea;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductIdea>
 */
class ProductIdeaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name_en' => 'Test idea',
            'name_ja' => 'テスト案',
            'description_en' => 'Made for a test.',
            'description_ja' => 'テスト用です。',
            'origin' => Origin::Nepal,
            'status' => IdeaStatus::Open,
        ];
    }

    public function votedBy(User ...$users): static
    {
        return $this->afterCreating(function (ProductIdea $idea) use ($users): void {
            foreach ($users as $user) {
                $idea->votes()->create(['user_id' => $user->id]);
            }
        });
    }
}
