<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'image',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if (blank($category->slug)) {
                $base = Str::slug($category->name) ?: 'category';
                $slug = $base;
                $i = 2;
                while (static::query()
                    ->where('slug', $slug)
                    ->when($category->exists, fn (Builder $q) => $q->whereKeyNot($category->getKey()))
                    ->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $category->slug = $slug;
            }

            if ($category->exists && (int) $category->parent_id === (int) $category->id) {
                $category->parent_id = null;
            }
        });

        static::saved(function (): void {
            try {
                app(\App\Services\StorefrontCache::class)->flush(['categories', 'settings', 'home']);
            } catch (\Throwable) {
            }
        });

        static::deleted(function (): void {
            try {
                app(\App\Services\StorefrontCache::class)->flush(['categories', 'settings', 'home']);
            } catch (\Throwable) {
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
