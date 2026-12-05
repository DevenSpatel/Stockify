<?php

namespace App\Models;

use App\Support\SqlLike;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * Boot model event hooks to keep category slugs populated and unique.
     */
    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            if (blank($category->slug) || ($category->isDirty('name') && ! $category->isDirty('slug'))) {
                $category->slug = static::generateUniqueSlug($category->name, $category->exists ? $category->id : null);
            }
        });
    }

    /**
     * Generate a unique URL-safe slug from a category name.
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::limit(Str::slug($name), 125, '');

        if ($baseSlug === '') {
            $baseSlug = 'category';
        }

        $slug = $baseSlug;
        $suffix = 2;

        while (static::query()
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = Str::limit($baseSlug, 125, '').'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Scope categories matching a name search term.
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

        return $query->whereRaw($this->qualifyColumn('name')." LIKE ? ESCAPE '{$escape}'", [$like]);
    }

    /**
     * Get the products assigned to this category.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
