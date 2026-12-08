<?php

namespace App\Services;

use App\Models\FoodItem;
use Illuminate\Database\Eloquent\Collection;

class FoodSearchService
{
    /**
     * Cari item makanan pada tabel singgahan lokal (food_items).
     * Pada Tahap 4, metode ini akan diperluas dengan fallback ke API Edamam/FatSecret.
     *
     * @return Collection<int, FoodItem>
     */
    public function search(string $keyword = '', int $limit = 20): Collection
    {
        $trimmed = trim($keyword);

        return FoodItem::query()
            ->when($trimmed !== '', function ($query) use ($trimmed): void {
                $query->where('name', 'like', '%'.$trimmed.'%');
            })
            ->orderBy('name')
            ->limit(max(1, min($limit, 50)))
            ->get();
    }
}
