<?php

namespace App\Models\Common;

use App\Concerns\Blamable;
use App\Concerns\CompanyOwned;
use App\Enums\Accounting\AdjustmentCategory;
use App\Enums\Accounting\AdjustmentType;
use App\Enums\Common\ProductType;
use App\Models\Accounting\Account;
use App\Models\Accounting\Adjustment;
use App\Observers\ProductObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[ObservedBy(ProductObserver::class)]
class Product extends Model
{
    use Blamable;
    use CompanyOwned;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        // Existing ERP fields
        'company_id',
        'name',
        'slug',
        'sku',
        'description',
        'short_description',
        'type',
        'price',
        'cost_price',
        'compare_at_price',
        'tax_inclusive',
        'sellable',
        'purchasable',
        'income_account_id',
        'expense_account_id',
        
        // Category
        'category_id',
        
        // Inventory
        'stock_quantity',
        'low_stock_threshold',
        'stock_status',
        'track_inventory',
        
        // Specifications (Syrup-specific)
        'volume',
        'unit',
        'color_code',
        'flavor_notes',
        'usage_suggestions',
        'dietary_info',
        
        // Media
        'featured_image',
        'gallery_images',
        
        // SEO
        'meta_title',
        'meta_description',
        'meta_keywords',
        
        // Visibility
        'is_active',
        'is_featured',
        'is_new',
        'sort_order',
        'available_from',
        'available_until',
        
        // Analytics
        'views_count',
        'sales_count',
        'average_rating',
        'rating_count',
        
        // Business
        'supplier',
        'internal_notes',
        
        // Blamable
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'type' => ProductType::class,
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'tax_inclusive' => 'boolean',
        'sellable' => 'boolean',
        'purchasable' => 'boolean',
        'track_inventory' => 'boolean',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'available_from' => 'date',
        'available_until' => 'date',
        'average_rating' => 'decimal:2',
        'flavor_notes' => 'array',
        'usage_suggestions' => 'array',
        'dietary_info' => 'array',
        'gallery_images' => 'array',
    ];

    /**
     * Boot the model
     */
    protected static function boot(): void
    {
        parent::boot();

        // Auto-generate slug and SKU
        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });

        static::updating(function (Product $product) {
            if ($product->isDirty('name') && empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });
    }

    public function clearSellableAdjustments(): void
    {
        if (! $this->sellable) {
            $this->income_account_id = null;

            $adjustmentIds = $this->salesAdjustments()->pluck('adjustment_id');

            $this->adjustments()->detach($adjustmentIds);
        }
    }

    public function clearPurchasableAdjustments(): void
    {
        if (! $this->purchasable) {
            $this->expense_account_id = null;

            $adjustmentIds = $this->purchaseAdjustments()->pluck('adjustment_id');

            $this->adjustments()->detach($adjustmentIds);
        }
    }

    public function incomeAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'income_account_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }

    public function adjustments(): MorphToMany
    {
        return $this->morphToMany(Adjustment::class, 'adjustmentable', 'adjustmentables');
    }

    public function salesAdjustments(): MorphToMany
    {
        return $this->adjustments()->where('type', AdjustmentType::Sales);
    }

    public function purchaseAdjustments(): MorphToMany
    {
        return $this->adjustments()->where('type', AdjustmentType::Purchase);
    }

    public function salesTaxes(): MorphToMany
    {
        return $this->adjustments()->where('category', AdjustmentCategory::Tax)->where('type', AdjustmentType::Sales);
    }

    public function purchaseTaxes(): MorphToMany
    {
        return $this->adjustments()->where('category', AdjustmentCategory::Tax)->where('type', AdjustmentType::Purchase);
    }

    public function salesDiscounts(): MorphToMany
    {
        return $this->adjustments()->where('category', AdjustmentCategory::Discount)->where('type', AdjustmentType::Sales);
    }

    public function purchaseDiscounts(): MorphToMany
    {
        return $this->adjustments()->where('category', AdjustmentCategory::Discount)->where('type', AdjustmentType::Purchase);
    }

    public function hasInactiveAdjustments(): bool
    {
        return $this->adjustments->contains(function (Adjustment $adjustment) {
            return $adjustment->isInactive();
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock_status', 'in_stock');
    }

    public function scopeLowStock($query)
    {
        return $query->where('stock_status', 'low_stock');
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('stock_status', 'out_of_stock');
    }

    public function scopeSugarFree($query)
    {
        return $query->whereJsonContains('dietary_info', 'sugar_free');
    }

    // Helper Methods
    public function isLowStock(): bool
    {
        if (! $this->track_inventory) {
            return false;
        }

        return $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    public function updateRating(float $newRating): void
    {
        $currentTotal = ((float) $this->average_rating) * $this->rating_count;
        $this->rating_count += 1;
        $newAverage = ($currentTotal + $newRating) / $this->rating_count;
        
        $this->update([
            'average_rating' => $newAverage,
            'rating_count' => $this->rating_count,
        ]);
    }

    public function incrementSales(int $quantity = 1): void
    {
        $this->increment('sales_count', $quantity);
        
        if ($this->track_inventory) {
            $this->decrement('stock_quantity', $quantity);
            $this->updateStockStatus();
        }
    }

    public function updateStockStatus(): void
    {
        if (! $this->track_inventory) {
            $this->stock_status = 'in_stock';
            return;
        }

        if ($this->stock_quantity <= 0) {
            $this->stock_status = 'out_of_stock';
        } elseif ($this->stock_quantity <= $this->low_stock_threshold) {
            $this->stock_status = 'low_stock';
        } else {
            $this->stock_status = 'in_stock';
        }

        $this->save();
    }

    public function getDisplayPriceAttribute(): string
    {
        return 'KES ' . number_format((float) $this->price, 2);
    }

    public function getDiscountPercentageAttribute(): ?float
    {
        if ($this->compare_at_price && $this->compare_at_price > $this->price) {
            return round((($this->compare_at_price - $this->price) / $this->compare_at_price) * 100, 2);
        }

        return null;
    }
}
