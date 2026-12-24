<?php

namespace App\Models;

use Database\Factories\PromotionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'code',
    'description',
    'discount_type',
    'discount_value',
    'applies_to',
    'category_id',
    'brand_id',
    'product_id',
    'starts_at',
    'ends_at',
    'is_active',
])]
class Promotion extends Model
{
    /** @use HasFactory<PromotionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    #[Scope]
    protected function activeNow(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function isCurrentlyValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function appliesToProduct(Product $product): bool
    {
        return match ($this->applies_to) {
            'all' => true,
            'category' => (int) $this->category_id === (int) $product->category_id,
            'brand' => (int) $this->brand_id === (int) $product->brand_id,
            'product' => (int) $this->product_id === (int) $product->id,
            default => false,
        };
    }

    public function calculateDiscountedPrice(float $basePrice): float
    {
        if ($this->discount_type === 'percentage') {
            $pct = min(100, max(0, (float) $this->discount_value));

            return max(0, round($basePrice * (1 - ($pct / 100)), -2));
        }

        return max(0, round($basePrice - (float) $this->discount_value, 2));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
