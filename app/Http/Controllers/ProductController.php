<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['brand', 'category', 'supplier']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $candidates = Product::buildBarcodeCandidates($search);

            $query->where(function ($q) use ($search, $candidates) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('barcode', "%{$search}%")
                    ->orWhereLike('secondary_barcode', "%{$search}%")
                    ->orWhereLike('sku', "%{$search}%")
                    ->orWhereLike('supplier_reference', "%{$search}%")
                    ->orWhereIn('barcode', $candidates)
                    ->orWhereIn('secondary_barcode', $candidates)
                    ->orWhereIn('sku', $candidates)
                    ->orWhereIn('supplier_reference', $candidates);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->integer('brand_id'));
        }

        if ($request->input('stock_filter') === 'low') {
            $query->whereColumn('stock', '<=', 'min_stock');
        }

        if ($request->input('promo_filter') === 'active') {
            $query->where('is_on_promotion', true);
        }

        $products = $query->latest()->paginate(12)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $activePromotions = Promotion::activeNow()->get();

        return view('products.index', compact('products', 'categories', 'brands', 'suppliers', 'activePromotions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['required', 'exists:brands,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],
            'secondary_barcode' => ['nullable', 'string', 'max:100', 'unique:products,secondary_barcode'],
            'supplier_reference' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:60'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'is_on_promotion' => ['nullable', 'boolean'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'promotional_price' => ['nullable', 'numeric', 'min:0'],
            'promo_starts_at' => ['nullable', 'date'],
            'promo_ends_at' => ['nullable', 'date', 'after_or_equal:promo_starts_at'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if (empty($validated['barcode'])) {
            $validated['barcode'] = '770'.str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT);
        }

        $validated['is_on_promotion'] = $request->boolean('is_on_promotion', false);
        $validated['discount_percentage'] = (float) ($validated['discount_percentage'] ?? 0);

        if ($validated['is_on_promotion'] && $validated['discount_percentage'] > 0 && empty($validated['promotional_price'])) {
            $validated['promotional_price'] = round((float) $validated['sale_price'] * (1 - ($validated['discount_percentage'] / 100)), -2);
        }

        DB::transaction(function () use ($validated) {
            $validated['slug'] = Str::slug($validated['name']).'-'.Str::lower(Str::random(4));
            $validated['is_active'] = true;
            $validated['track_inventory'] = true;

            $product = Product::create($validated);

            if ($product->stock > 0) {
                $user = User::first();
                InventoryMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $user?->id,
                    'type' => 'in',
                    'quantity' => $product->stock,
                    'previous_stock' => 0,
                    'new_stock' => $product->stock,
                    'unit_cost' => $product->cost_price,
                    'notes' => 'Stock inicial al crear artículo',
                ]);
            }
        });

        return redirect()->route('products.index')
            ->with('success', 'Producto registrado correctamente.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['required', 'exists:brands,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($product->id)],
            'secondary_barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'secondary_barcode')->ignore($product->id)],
            'supplier_reference' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:60'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'is_on_promotion' => ['nullable', 'boolean'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'promotional_price' => ['nullable', 'numeric', 'min:0'],
            'promo_starts_at' => ['nullable', 'date'],
            'promo_ends_at' => ['nullable', 'date', 'after_or_equal:promo_starts_at'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_on_promotion'] = $request->boolean('is_on_promotion', false);
        $validated['discount_percentage'] = (float) ($validated['discount_percentage'] ?? 0);

        if ($validated['is_on_promotion'] && $validated['discount_percentage'] > 0 && empty($validated['promotional_price'])) {
            $validated['promotional_price'] = round((float) $validated['sale_price'] * (1 - ($validated['discount_percentage'] / 100)), -2);
        } elseif (! $validated['is_on_promotion']) {
            $validated['promotional_price'] = null;
        }

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', "Producto {$product->name} actualizado correctamente.");
    }
}
