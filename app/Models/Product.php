<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable([
    'category_id',
    'brand_id',
    'supplier_id',
    'name',
    'slug',
    'sku',
    'barcode',
    'secondary_barcode',
    'supplier_reference',
    'size',
    'color',
    'description',
    'cost_price',
    'sale_price',
    'wholesale_price',
    'is_on_promotion',
    'discount_percentage',
    'promotional_price',
    'promo_starts_at',
    'promo_ends_at',
    'tax_rate',
    'stock',
    'min_stock',
    'has_variants',
    'track_inventory',
    'is_active',
    'image_path',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'is_on_promotion' => 'boolean',
            'discount_percentage' => 'decimal:2',
            'promotional_price' => 'decimal:2',
            'promo_starts_at' => 'date',
            'promo_ends_at' => 'date',
            'tax_rate' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'has_variants' => 'boolean',
            'track_inventory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    #[Scope]
    protected function byBarcode(Builder $query, string $barcode): Builder
    {
        $candidates = self::buildBarcodeCandidates($barcode);

        return $query->where(function (Builder $q) use ($candidates) {
            $q->whereIn('barcode', $candidates)
                ->orWhereIn('secondary_barcode', $candidates)
                ->orWhereIn('sku', $candidates)
                ->orWhereIn('supplier_reference', $candidates)
                ->orWhereHas('variants', function (Builder $variantQuery) use ($candidates) {
                    $variantQuery->whereIn('barcode', $candidates)
                        ->orWhereIn('sku', $candidates);
                });
        });
    }

    /**
     * Construye todas las variantes normalizadas de un código leído por el escáner YHDAA YHD-9300D:
     * - Soporta FNSKU alfanuméricos (X0058XRFQR, X004HRK4QD)
     * - Soporta EAN-13 europeos/colombianos (8059038626623, 7701344281887)
     * - Soporta equivalencia UPC-A (12 dígitos: 194895692546) <-> EAN-13 con '0' inicial (0194895692546)
     * - Soporta códigos con espacios o guiones (A 00200241185645, CU5552 - 907, A110690CATM100)
     *
     * @return list<string>
     */
    public static function buildBarcodeCandidates(string $raw): array
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($raw)) ?? '';
        $clean = preg_replace('/^\][A-Za-z][0-9]/', '', $clean) ?? $clean;
        $clean = strtoupper(str_replace(["'", '´', '?'], '-', trim($clean)));

        if ($clean === '') {
            return [];
        }

        $candidates = [$clean];

        // Variante sin espacios internos (ej: "1 94895 69254 6" -> "194895692546", "CU5552 - 907" -> "CU5552-907")
        $noSpaces = preg_replace('/\s+/', '', $clean) ?? $clean;
        if ($noSpaces !== '' && $noSpaces !== $clean) {
            $candidates[] = $noSpaces;
        }

        // Variante solo alfanumérica sin guiones ni espacios (ej: "CU5552-907" -> "CU5552907")
        $alphaNumOnly = preg_replace('/[^A-Z0-9]/', '', $noSpaces) ?? '';
        if ($alphaNumOnly !== '' && ! in_array($alphaNumOnly, $candidates, true)) {
            $candidates[] = $alphaNumOnly;
        }

        // Si trae prefijo de letra + espacio + dígitos como en etiquetas Oakley ("A 00200241185645")
        if (preg_match('/^[A-Z]\s*([0-9]{10,16})$/', $clean, $matches)) {
            $candidates[] = $matches[1];
            $candidates[] = ltrim($matches[1], '0');
        }

        // Equivalencia UPC-A (12 dígitos) <-> EAN-13 (13 dígitos con 0 al inicio)
        foreach ([$clean, $noSpaces] as $code) {
            if (preg_match('/^[0-9]{12}$/', $code)) {
                $candidates[] = '0'.$code;
            } elseif (preg_match('/^0([0-9]{12})$/', $code, $m)) {
                $candidates[] = $m[1];
            }
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * Verifica si la promoción directa del producto está vigente hoy.
     */
    public function hasValidDirectPromotion(): bool
    {
        if (! $this->is_on_promotion) {
            return false;
        }

        if ((float) $this->discount_percentage <= 0 && (float) $this->promotional_price <= 0) {
            return false;
        }

        $today = today();
        if ($this->promo_starts_at && $today->lt($this->promo_starts_at)) {
            return false;
        }

        if ($this->promo_ends_at && $today->gt($this->promo_ends_at)) {
            return false;
        }

        return true;
    }

    /**
     * Evalúa tanto la promoción directa del producto como las campañas por temporada
     * activas y retorna el mejor precio para el cliente en el POS.
     *
     * @param  Collection<int, Promotion>|null  $activePromotions
     * @return array{has_promotion: bool, original_price: float, final_price: float, discount_amount: float, discount_percentage: float, badge: ?string}
     */
    public function resolvePricing(?Collection $activePromotions = null): array
    {
        $basePrice = (float) $this->sale_price;
        $bestPrice = $basePrice;
        $badge = null;

        // 1. Evaluar promoción directa del producto
        if ($this->hasValidDirectPromotion()) {
            if ((float) $this->promotional_price > 0 && (float) $this->promotional_price < $basePrice) {
                $bestPrice = (float) $this->promotional_price;
                $pct = round((($basePrice - $bestPrice) / max(1, $basePrice)) * 100);
                $badge = "PROMO -{$pct}%";
            } elseif ((float) $this->discount_percentage > 0) {
                $pct = min(100, (float) $this->discount_percentage);
                $candidate = max(0, round($basePrice * (1 - ($pct / 100)), -2));
                if ($candidate < $bestPrice) {
                    $bestPrice = $candidate;
                    $badge = 'PROMO -'.rtrim(rtrim(number_format($pct, 1), '0'), '.').'%';
                }
            }
        }

        // 2. Evaluar campañas de temporada activas (por marca, categoría, producto o toda la tienda)
        $promotions = $activePromotions ?? Promotion::activeNow()->get();
        foreach ($promotions as $promo) {
            if (! $promo->isCurrentlyValid() || ! $promo->appliesToProduct($this)) {
                continue;
            }

            $candidate = $promo->calculateDiscountedPrice($basePrice);
            if ($candidate < $bestPrice) {
                $bestPrice = $candidate;
                $labelVal = $promo->discount_type === 'percentage'
                    ? '-'.rtrim(rtrim(number_format((float) $promo->discount_value, 1), '0'), '.').'%'
                    : '-$'.number_format((float) $promo->discount_value, 0, ',', '.');
                $badge = "{$promo->name} ({$labelVal})";
            }
        }

        $discountAmount = max(0, $basePrice - $bestPrice);
        $discountPct = $basePrice > 0 ? round(($discountAmount / $basePrice) * 100, 1) : 0.0;

        return [
            'has_promotion' => $bestPrice < $basePrice,
            'original_price' => $basePrice,
            'final_price' => $bestPrice,
            'discount_amount' => $discountAmount,
            'discount_percentage' => $discountPct,
            'badge' => $badge,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
