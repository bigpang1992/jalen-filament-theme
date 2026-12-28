<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\Concerns\HasShopCatalogQueries;
use App\Models\Comment;
use App\Models\Shop\Brand;
use App\Models\Shop\Product;
use App\Models\Shop\ProductCategory;
use App\Models\Shop\ShopArticle;
use App\Models\Shop\ShopAttribute;
use App\Models\Shop\ShopBanner;
use App\Models\Shop\ShopCoupon;
use App\Models\Shop\ShopFavorite;
use App\Models\Shop\ShopGroup;
use App\Models\Shop\ShopProductAttribute;
use App\Models\Shop\ShopSeckill;
use App\Support\Forum\ForumFeed;
use App\Support\Mobile\FrontView;
use App\Support\Shop\ShopDigital;
use App\Support\ShopCatalog;
use App\Support\ShopMember;
use App\Support\ShopPlaceholder;
use App\Support\ShopRecent;
use App\Support\TableExists;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ShopCatalogController extends Controller
{
    use HasShopCatalogQueries;

    public function home(): View
    {
        $categories = $this->categories();
        $hot = $this->visibleProducts()->orderByDesc('sales_count')->orderByDesc('featured')->limit(8)->get();
        $featured = $this->visibleProducts()->where('featured', true)->limit(8)->get();
        $newest = $this->visibleProducts()->orderByDesc('published_at')->orderByDesc('id')->limit(8)->get();
        $banners = ShopBanner::query()->where('is_visible', true)->orderBy('sort')->get();
        $brands = Brand::query()->where('is_visible', true)->orderBy('position')->orderBy('name')->get();
        $seckills = ShopSeckill::query()->with('product')->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now())->limit(4)->get();
        $groups = $this->visibleProducts()->where('group_enabled', true)->limit(4)->get();
        $news = ShopArticle::query()->visible()->where('kind', 'news')->orderByDesc('published_at')->limit(4)->get();
        $allCategoryIds = $categories
            ->flatMap(fn (ProductCategory $category) => $category->children->pluck('id')->push($category->id))
            ->unique()
            ->values();
        $floorPool = $allCategoryIds->isEmpty()
            ? collect()
            : $this->visibleProducts()
                ->whereHas('productCategories', fn ($query) => $query->whereIn('product_categories.id', $allCategoryIds))
                ->orderByDesc('featured')
                ->orderByDesc('id')
                ->get();
        $floors = $categories->map(function (ProductCategory $category) use ($floorPool) {
            $ids = $category->children->pluck('id')->push($category->id)->all();

            return [
                'category' => $category,
                'products' => $floorPool
                    ->filter(fn (Product $product): bool => $product->productCategories->pluck('id')->intersect($ids)->isNotEmpty())
                    ->take(4)
                    ->values(),
            ];
        })->filter(fn (array $floor): bool => $floor['products']->isNotEmpty());

        return FrontView::page('front.shop.home', [
            'categories' => $categories,
            'hot' => $hot,
            'featured' => $featured,
            'newest' => $newest,
            'banners' => $banners,
            'seckills' => $seckills,
            'groups' => $groups,
            'news' => $news,
            'floors' => $floors,
            'brands' => $brands,
        ]);
    }

    public function index(Request $request): View
    {
        $categorySlug = trim((string) $request->query('category', ''));
        $brandSlug = trim((string) $request->query('brand', ''));
        $sort = trim((string) $request->query('sort', ''));
        $attrFilters = $this->attributeFilters($request);
        $query = $this->visibleProducts()->with(['productCategories', 'brand']);
        $facet = $this->visibleProducts();
        $active = null;
        $brand = null;

        if ($categorySlug !== '') {
            $active = ShopDigital::scopeCategories(ProductCategory::query())
                ->where('is_visible', true)
                ->where('slug', $categorySlug)
                ->with(['children' => fn ($query) => $query->where('is_visible', true)])
                ->firstOrFail();
            // 复用已预加载的 children，避免重复查询
            $ids = $active->children->pluck('id')->push($active->id);
            $query->whereHas('productCategories', fn ($inner) => $inner->whereIn('product_categories.id', $ids));
            $facet->whereHas('productCategories', fn ($inner) => $inner->whereIn('product_categories.id', $ids));
        }

        if ($brandSlug !== '') {
            $brand = Brand::query()->where('is_visible', true)->where('slug', $brandSlug)->firstOrFail();
            $query->where('brand_id', $brand->id);
            $facet->where('brand_id', $brand->id);
        }

        foreach ($attrFilters as $attributeId => $value) {
            $query->whereHas('productAttributes', function ($inner) use ($attributeId, $value): void {
                $inner->where('shop_attribute_id', $attributeId)->where('value', $value);
            });
        }

        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'new' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'hot' => $query->orderByDesc('sales_count')->orderByDesc('id'),
            'pick' => $query->where('featured', true)->orderByDesc('id'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'sales_asc' => $query->orderBy('sales_count')->orderBy('id'),
            default => $query->orderByDesc('featured')->orderBy('name'),
        };

        return FrontView::page('front.shop.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => $this->categories(),
            'category' => $active,
            'brand' => $brand,
            'brands' => Brand::query()->where('is_visible', true)->orderBy('name')->get(),
            'sort' => $sort,
            'attrFilters' => $attrFilters,
            'filterAttributes' => $this->listingFilterAttributes($facet->pluck('id')->all()),
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $product = $this->visibleProducts()->with([
            'productCategories',
            'brand',
            'skus' => fn ($q) => $q->where('is_visible', true),
            'productAttributes.attribute',
        ])->where('slug', $slug)->firstOrFail();
        ShopRecent::remember((int) $product->id);
        if (Schema::hasColumn('products', 'view_count')) {
            $product->increment('view_count');
        }
        $related = $this->visibleProducts()
            ->where('id', '!=', $product->id)
            ->whereHas('productCategories', function ($query) use ($product): void {
                $query->whereIn('product_categories.id', $product->productCategories->pluck('id'));
            })
            ->limit(4)
            ->get();
        $seckill = ShopSeckill::query()->where('product_id', $product->id)->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now())->first();
        $reviews = Comment::query()->where('commentable_type', Product::class)->where('commentable_id', $product->id)->where('is_visible', true)->latest()->limit(20)->get();
        $favorited = ShopMember::check() && ShopFavorite::query()->where('customer_id', ShopMember::id())->where('product_id', $product->id)->exists();
        $openGroups = ShopGroup::query()->where('product_id', $product->id)->where('status', 'open')->where('expires_at', '>', now())->latest()->limit(5)->get();
        $coupons = ShopCoupon::query()->where('is_active', true)->latest()->limit(3)->get()->filter(fn (ShopCoupon $coupon): bool => $coupon->isOpen())->values();

        return FrontView::page('front.shop.show', [
            'product' => $product,
            'related' => $related,
            'seckill' => $seckill,
            'reviews' => $reviews,
            'favorited' => $favorited,
            'openGroups' => $openGroups,
            'coupons' => $coupons,
            'gallery' => ShopPlaceholder::gallery($product),
            'recent' => ShopRecent::products((int) $product->id),
            'discussions' => ForumFeed::forProduct((int) $product->id),
        ]);
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $products = collect();
        if ($term !== '') {
            $translated = ShopCatalog::matchingProductSlugs($term);
            $products = $this->visibleProducts()
                ->where(function ($query) use ($term, $translated): void {
                    $query->where('name', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhere('sku', 'like', '%'.$term.'%');
                    if ($translated !== []) {
                        $query->orWhereIn('slug', $translated);
                    }
                })
                ->paginate(12)
                ->withQueryString();
        }

        return FrontView::page('front.shop.search', [
            'term' => $term,
            'products' => $products,
            'categories' => $this->categories(),
        ]);
    }

    public function brands(): View
    {
        $brands = Brand::query()->where('is_visible', true)->orderBy('name')->get();
        $groups = $brands->groupBy(function (Brand $brand): string {
            $letter = strtoupper(substr((string) $brand->slug, 0, 1));

            return preg_match('/^[A-Z]$/', $letter) ? $letter : '#';
        })->sortKeys();

        return FrontView::page('front.shop.brands', [
            'groups' => $groups,
        ]);
    }

    public function brandShow(string $locale, string $slug): View
    {
        $brand = Brand::query()->where('is_visible', true)->where('slug', $slug)->firstOrFail();
        $products = $this->visibleProducts()->where('brand_id', $brand->id)->orderByDesc('featured')->paginate(12);

        return FrontView::page('front.shop.brand-show', [
            'brand' => $brand,
            'products' => $products,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function attributeFilters(Request $request): array
    {
        $raw = $request->query('attr', []);
        if (! is_array($raw) || ! TableExists::has('shop_attributes') || ! Schema::hasColumn('shop_attributes', 'is_filterable')) {
            return [];
        }

        $allowed = ShopAttribute::query()->filterable()->pluck('id')->all();
        $filters = [];
        foreach ($raw as $id => $value) {
            $attributeId = (int) $id;
            $text = trim((string) $value);
            if ($attributeId > 0 && $text !== '' && in_array($attributeId, $allowed, true)) {
                $filters[$attributeId] = mb_substr(ShopCatalog::attrStoredValue($text), 0, 160);
            }
        }

        return $filters;
    }

    /**
     * @param  list<int>  $productIds
     */
    private function listingFilterAttributes(array $productIds)
    {
        if ($productIds === [] || ! TableExists::has('shop_attributes') || ! Schema::hasColumn('shop_attributes', 'is_filterable')) {
            return collect();
        }

        $attributes = ShopAttribute::query()
            ->filterable()
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
        if ($attributes->isEmpty()) {
            return collect();
        }

        $grouped = ShopProductAttribute::query()
            ->whereIn('shop_attribute_id', $attributes->pluck('id'))
            ->whereIn('product_id', $productIds)
            ->orderBy('value')
            ->get(['shop_attribute_id', 'value'])
            ->groupBy('shop_attribute_id');

        return $attributes
            ->map(function (ShopAttribute $attribute) use ($grouped): array {
                $values = collect($grouped->get($attribute->id, collect()))
                    ->pluck('value')
                    ->unique()
                    ->values();

                return [
                    'attribute' => $attribute,
                    'values' => $values,
                ];
            })
            ->filter(fn (array $row): bool => $row['values']->isNotEmpty())
            ->values();
    }
}
