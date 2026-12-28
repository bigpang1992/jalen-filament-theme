<?php

namespace App\Http\Controllers\Front\Concerns;

use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Support\Shop\ShopDigital;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

trait HasShopCatalogQueries
{
    /**
     * @return Builder<Product>
     */
    protected function visibleProducts(): Builder
    {
        return ShopDigital::scopeCatalog(Product::query()
            ->with('productCategories')
            ->where('is_visible', true));
    }

    /**
     * @return Collection<int, ProductCategory>
     */
    protected function categories(): Collection
    {
        return ShopDigital::scopeCategories(ProductCategory::query())
            ->where('is_visible', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->where('is_visible', true)->orderBy('position')])
            ->orderBy('position')
            ->get();
    }
}
