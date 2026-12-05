<?php

namespace App\Models;

use App\Support\SqlLike;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'company_name', 'contact_person', 'email', 'phone', 'address', 'notes'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    /**
     * Scope suppliers matching a search term across name, company, email, or phone.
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
                ->orWhereRaw($this->qualifyColumn('company_name')." LIKE ? ESCAPE '{$escape}'", [$like])
                ->orWhereRaw($this->qualifyColumn('email')." LIKE ? ESCAPE '{$escape}'", [$like])
                ->orWhereRaw($this->qualifyColumn('phone')." LIKE ? ESCAPE '{$escape}'", [$like]);
        });
    }

    /**
     * Get the products supplied by this supplier.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
