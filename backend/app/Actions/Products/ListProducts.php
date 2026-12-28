<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProducts
{
    /**
     * @param  array<string, mixed>  $filters  Already checked by ListProductsRequest
     * @param  bool  $includeHidden  Only for the admin
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(array $filters, int $perPage, bool $includeHidden = false): LengthAwarePaginator
    {
        $sort = $filters['sort'] ?? '-created_at';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        return Product::query()
            ->unless($includeHidden, fn (Builder $query) => $query->where('is_published', true))
            ->when(isset($filters['is_published']), fn (Builder $query) => $query->where('is_published', (bool) $filters['is_published']))
            ->withRating()
            ->with(['category', 'images'])
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query->whereRelation('category', 'slug', $slug))
            ->when($filters['origin'] ?? null, fn (Builder $query, string $origin) => $query->where('origin', $origin))
            ->when($filters['min_price'] ?? null, fn (Builder $query, int|string $price) => $query->where('price', '>=', $price))
            // Not when(), which would skip a highest price of 0
            ->where(fn (Builder $query) => isset($filters['max_price']) ? $query->where('price', '<=', $filters['max_price']) : $query)
            ->when($filters['in_stock'] ?? false, fn (Builder $query) => $query->where('stock', '>', 0))
            ->when($filters['search'] ?? null, $this->search(...))
            ->orderBy(ltrim($sort, '-'), $direction)
            // Crafts with the same price need a fixed order, or one could be on two pages
            ->orderBy('id', $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Every word must be somewhere in the name or description, in either language.
     *
     * @param  Builder<Product>  $query
     */
    private function search(Builder $query, string $search): void
    {
        // \s with the u flag also finds the wide space of Japanese keyboards
        foreach (preg_split('/\s+/u', $search, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            // % and _ mean "anything" in SQL, but not to a customer
            $pattern = '%'.addcslashes($word, '%_\\').'%';

            $query->whereAny(['name_en', 'name_ja', 'description_en', 'description_ja'], 'like', $pattern);
        }
    }
}
