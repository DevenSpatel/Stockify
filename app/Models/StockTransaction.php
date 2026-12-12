<?php

namespace App\Models;

use App\StockTransactionType;
use App\Support\SqlLike;
use Carbon\CarbonImmutable;
use Database\Factories\StockTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;
use LogicException;
use Throwable;

#[Fillable([
    'product_id',
    'supplier_id',
    'corrected_transaction_id',
    'type',
    'quantity',
    'reference_number',
    'transaction_date',
    'notes',
])]
class StockTransaction extends Model
{
    /** @use HasFactory<StockTransactionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array{
     *     type: class-string<StockTransactionType>,
     *     quantity: 'integer',
     *     transaction_date: 'datetime',
     * }
     */
    protected function casts(): array
    {
        return [
            'type' => StockTransactionType::class,
            'quantity' => 'integer',
            'transaction_date' => 'datetime',
        ];
    }

    /**
     * Enforce positive transaction quantities and immutable audit history.
     */
    protected static function booted(): void
    {
        static::saving(function (self $transaction): void {
            if ((int) $transaction->quantity <= 0) {
                throw new InvalidArgumentException('Stock transaction quantity must be greater than zero.');
            }
        });

        static::updating(function (): void {
            throw new LogicException('Historical stock transactions cannot be modified.');
        });

        static::deleting(function (): void {
            throw new LogicException('Historical stock transactions cannot be deleted.');
        });
    }

    /**
     * Scope transactions matching a search term across product name or SKU.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearchProduct(Builder $query, ?string $term): Builder
    {
        $search = trim((string) $term);

        if ($search === '') {
            return $query;
        }

        $like = SqlLike::contains($search);
        $escape = SqlLike::ESCAPE_CHAR;

        return $query->whereHas('product', function (Builder $productQuery) use ($like, $escape): void {
            $productQuery->withTrashed()
                ->where(function (Builder $builder) use ($productQuery, $like, $escape): void {
                    $builder->whereRaw($productQuery->qualifyColumn('name')." LIKE ? ESCAPE '{$escape}'", [$like])
                        ->orWhereRaw($productQuery->qualifyColumn('sku')." LIKE ? ESCAPE '{$escape}'", [$like]);
                });
        });
    }

    /**
     * Scope transactions by movement type when a valid type is supplied.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterType(Builder $query, ?string $type): Builder
    {
        $resolvedType = StockTransactionType::tryFrom((string) $type);

        if ($resolvedType === null) {
            return $query;
        }

        return $query->where($this->qualifyColumn('type'), $resolvedType->value);
    }

    /**
     * Scope transactions within an inclusive transaction date range.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterDateRange(Builder $query, ?string $dateFrom, ?string $dateTo): Builder
    {
        $from = trim((string) $dateFrom);
        $to = trim((string) $dateTo);

        $timezone = (string) config('app.timezone', 'UTC');

        if ($from !== '') {
            try {
                $start = CarbonImmutable::parse($from, $timezone)->startOfDay();
                $query->where($this->qualifyColumn('transaction_date'), '>=', $start);
            } catch (Throwable) {
                // Ignore unparseable query date values rather than failing the filter request.
            }
        }

        if ($to !== '') {
            try {
                $end = CarbonImmutable::parse($to, $timezone)->endOfDay();
                $query->where($this->qualifyColumn('transaction_date'), '<=', $end);
            } catch (Throwable) {
                // Ignore unparseable query date values rather than failing the filter request.
            }
        }

        return $query;
    }

    /**
     * Get the product associated with this stock movement.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /**
     * Get the supplier recorded for an inbound stock movement.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /**
     * Get the original transaction compensated by this movement, if applicable.
     *
     * @return BelongsTo<self, $this>
     */
    public function correctedTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrected_transaction_id');
    }

    /**
     * Get any compensating movements recorded against this transaction.
     *
     * @return HasMany<self, $this>
     */
    public function compensatingTransactions(): HasMany
    {
        return $this->hasMany(self::class, 'corrected_transaction_id');
    }
}
