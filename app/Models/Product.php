<?php

namespace App\Models;

use App\Support\SqlLike;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

#[Fillable([
    'category_id',
    'supplier_id',
    'name',
    'sku',
    'description',
    'purchase_price',
    'selling_price',
    'quantity',
    'low_stock_threshold',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    public const DEFAULT_LOW_STOCK_THRESHOLD = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array{
     *     purchase_price: 'decimal:2',
     *     selling_price: 'decimal:2',
     *     quantity: 'integer',
     *     low_stock_threshold: 'integer',
     * }
     */
    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'quantity' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    /**
     * Boot model event hooks to enforce inventory and pricing integrity.
     */
    protected static function booted(): void
    {
        static::saving(function (self $product): void {
            if ($product->quantity === null) {
                $product->quantity = 0;
            }

            if ($product->low_stock_threshold === null) {
                $product->low_stock_threshold = self::DEFAULT_LOW_STOCK_THRESHOLD;
            }

            if ((int) $product->quantity < 0) {
                throw new InvalidArgumentException('Product quantity cannot be negative.');
            }

            if ((int) $product->low_stock_threshold < 0) {
                throw new InvalidArgumentException('Low stock threshold cannot be negative.');
            }

            if ((float) $product->purchase_price < 0 || (float) $product->selling_price < 0) {
                throw new InvalidArgumentException('Product prices cannot be negative.');
            }
        });
    }

    /**
     * Generate a unique uppercase SKU code for a new product.
     */
    public static function generateUniqueSku(string $prefix = 'STK'): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $digits = (string) random_int(1000, 9999);
            $letters = $alphabet[random_int(0, strlen($alphabet) - 1)]
                .$alphabet[random_int(0, strlen($alphabet) - 1)]
                .$alphabet[random_int(0, strlen($alphabet) - 1)];

            $sku = sprintf('%s-%s-%s', $prefix, $digits, $letters);
        } while (static::withTrashed()->whereRaw('LOWER(sku) = ?', [mb_strtolower($sku)])->exists());

        return $sku;
    }

    /**
     * Compute aggregate catalog counts, stock status counts, and inventory valuation totals.
     *
     * @return array{
     *     total_products: int,
     *     total_units: int,
     *     low_stock_count: int,
     *     out_of_stock_count: int,
     *     total_purchase_value: float,
     *     total_selling_value: float,
     * }
     */
    public static function catalogSummary(): array
    {
        $stats = static::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_units')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= low_stock_threshold THEN 1 ELSE 0 END), 0) as low_stock_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->selectRaw('COALESCE(SUM(quantity * purchase_price), 0) as total_purchase_value')
            ->selectRaw('COALESCE(SUM(quantity * selling_price), 0) as total_selling_value')
            ->first();

        return [
            'total_products' => (int) ($stats->total_products ?? 0),
            'total_units' => (int) ($stats->total_units ?? 0),
            'low_stock_count' => (int) ($stats->low_stock_count ?? 0),
            'out_of_stock_count' => (int) ($stats->out_of_stock_count ?? 0),
            'total_purchase_value' => round((float) ($stats->total_purchase_value ?? 0), 2),
            'total_selling_value' => round((float) ($stats->total_selling_value ?? 0), 2),
        ];
    }

    /**
     * Scope products matching a search term across product name or SKU.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $search = trim((string) $term);

        if ($search === '') {
            return $query;
        }

        $like = SqlLike::contains($search);
        $escape = SqlLike::ESCAPE_CHAR;

        return $query->where(function (Builder $builder) use ($like, $escape): void {
            $builder->whereRaw($this->qualifyColumn('name')." LIKE ? ESCAPE '{$escape}'", [$like])
                ->orWhereRaw($this->qualifyColumn('sku')." LIKE ? ESCAPE '{$escape}'", [$like]);
        });
    }

    /**
     * Scope products belonging to a specific category when provided.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterCategory(Builder $query, ?int $categoryId): Builder
    {
        if ($categoryId === null || $categoryId <= 0) {
            return $query;
        }

        return $query->where($this->qualifyColumn('category_id'), $categoryId);
    }

    /**
     * Scope products supplied by a specific supplier when provided.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterSupplier(Builder $query, ?int $supplierId): Builder
    {
        if ($supplierId === null || $supplierId <= 0) {
            return $query;
        }

        return $query->where($this->qualifyColumn('supplier_id'), $supplierId);
    }

    /**
     * Scope products by archive status (all, active, or archived).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterArchiveStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'active' => $query,
            'archived' => $query->onlyTrashed(),
            default => $query->withTrashed(),
        };
    }

    /**
     * Scope products with low stock (above zero and at or below threshold).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query
            ->where('quantity', '>', 0)
            ->whereColumn('quantity', '<=', 'low_stock_threshold');
    }

    /**
     * Scope products that are completely out of stock (zero quantity).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('quantity', 0);
    }

    /**
     * Scope products whose stock is at or below their configured threshold (including zero stock).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAtOrBelowThreshold(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold');
    }

    /**
     * Determine whether the product has zero units on hand.
     */
    public function isOutOfStock(): bool
    {
        return (int) $this->quantity === 0;
    }

    /**
     * Determine whether the product is low on stock (non-zero and at or below threshold).
     */
    public function isLowStock(): bool
    {
        return (int) $this->quantity > 0
            && (int) $this->quantity <= (int) $this->low_stock_threshold;
    }

    /**
     * Return a human-readable stock status label.
     */
    public function stockStatusLabel(): string
    {
        if ($this->isOutOfStock()) {
            return 'Out of Stock';
        }

        if ($this->isLowStock()) {
            return 'Low Stock';
        }

        return 'In Stock';
    }

    /**
     * Get the category that owns the product.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the supplier that provides the product.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /**
     * Get the stock movements recorded for this product.
     *
     * @return HasMany<StockTransaction, $this>
     */
    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }
}
