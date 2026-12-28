<?php

namespace App\Models;

use App\Enums\IdeaStatus;
use App\Enums\OrderStatus;
use App\Enums\Origin;
use App\Models\Concerns\HasTranslations;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

// stock is left out on purpose. Only ChangeStock may change it.
#[Fillable([
    'category_id', 'slug', 'name_en', 'name_ja', 'description_en', 'description_ja',
    'origin', 'price', 'is_published',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasTranslations;

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The vote that is running about this craft, usually because it is sold out.
     *
     * @return HasOne<ProductIdea, $this>
     */
    public function openIdea(): HasOne
    {
        return $this->hasOne(ProductIdea::class)->whereNot('status', IdeaStatus::InShop);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** A cancelled order doesn't count, so nobody can review a craft after getting the money back. */
    public function wasBoughtBy(User $user): bool
    {
        return $user->orders()
            ->whereIn('status', [OrderStatus::Paid, OrderStatus::Shipped])
            ->whereRelation('items', 'product_id', $this->id)
            ->exists();
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Adds the average stars and the number of reviews.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRating(Builder $query): void
    {
        $query->withAvg('reviews', 'rating')->withCount('reviews');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'origin' => Origin::class,
            'is_published' => 'boolean',
        ];
    }
}
