<?php

namespace App\Models;

use App\Enums\IdeaStatus;
use App\Enums\Origin;
use App\Models\Concerns\HasTranslations;
use Database\Factories\ProductIdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something that customers can vote for. Only the admin adds them.
 *
 * @property IdeaStatus $status
 */
#[Fillable(['product_id', 'name_en', 'name_ja', 'description_en', 'description_ja', 'origin', 'status'])]
class ProductIdea extends Model
{
    /** @use HasFactory<ProductIdeaFactory> */
    use HasFactory, HasTranslations;

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<Vote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Counts the votes, and finds out if this customer has voted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withVotes(Builder $query, ?User $user = null): void
    {
        $query->withCount('votes');

        if ($user !== null) {
            $query->withExists(['votes as has_voted' => fn (Builder $query) => $query->where('user_id', $user->id)]);
        }
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'origin' => Origin::class,
            'status' => IdeaStatus::class,
        ];
    }
}
