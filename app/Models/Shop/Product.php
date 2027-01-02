<?php

namespace App\Models\Shop;

use App\Models\Comment;
use App\Models\Forum\ForumMembershipPlan;
use Database\Factories\Shop\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use InteractsWithMedia;
    use Searchable;

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'sku' => (string) ($this->sku ?? ''),
            'description' => (string) ($this->description ?? ''),
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_visible;
    }

    /**
     * @var string
     */
    protected $table = 'products';

    /**
     * @var list<string>
     */
    protected $guarded = [];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'featured' => 'boolean',
        'is_visible' => 'boolean',
        'backorder' => 'boolean',
        'requires_shipping' => 'boolean',
        'published_at' => 'date',
        'group_enabled' => 'boolean',
        'group_size' => 'integer',
        'group_price' => 'float',
        'member_price' => 'float',
        'cost_price' => 'float',
        'dist_enabled' => 'boolean',
        'dist_rate_override' => 'float',
        'sales_count' => 'integer',
        'view_count' => 'integer',
    ];

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /** @return BelongsToMany<ProductCategory, $this> */
    public function productCategories(): BelongsToMany
    {
        return $this->belongsToMany(ProductCategory::class, 'product_category_product', 'product_id', 'product_category_id')->withTimestamps();
    }

    /** @return MorphMany<Comment, $this> */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /** @return HasMany<ProductSku, $this> */
    public function skus(): HasMany
    {
        return $this->hasMany(ProductSku::class, 'product_id');
    }

    /** @return HasMany<ShopSeckill, $this> */
    public function seckills(): HasMany
    {
        return $this->hasMany(ShopSeckill::class, 'product_id');
    }

    /** @return HasMany<ShopProductAttribute, $this> */
    public function productAttributes(): HasMany
    {
        return $this->hasMany(ShopProductAttribute::class, 'product_id');
    }

    /** @return HasMany<ShopVirtualCode, $this> */
    public function virtualCodes(): HasMany
    {
        return $this->hasMany(ShopVirtualCode::class, 'product_id');
    }

    /** @return BelongsTo<ForumMembershipPlan, $this> */
    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(ForumMembershipPlan::class, 'membership_plan_id');
    }

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('product-images')
            ->acceptsMimeTypes(['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])
            ->registerMediaConversions(function (Media $media): void {
                $this
                    ->addMediaConversion('thumb')
                    ->width(40)
                    ->height(40);
            });
    }
}
