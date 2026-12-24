<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function index(): View
    {
        $promotions = Promotion::with(['category', 'brand', 'product'])->latest()->paginate(12);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $products = Product::with('brand')->where('is_active', true)->orderBy('name')->get();

        $promoProducts = Product::with(['brand', 'category'])
            ->where('is_on_promotion', true)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $activeSeasonCount = Promotion::activeNow()->count();

        return view('promotions.index', compact(
            'promotions',
            'categories',
            'brands',
            'products',
            'promoProducts',
            'activeSeasonCount'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'applies_to' => ['required', 'in:all,category,brand,product'],
            'category_id' => ['nullable', 'required_if:applies_to,category', 'exists:categories,id'],
            'brand_id' => ['nullable', 'required_if:applies_to,brand', 'exists:brands,id'],
            'product_id' => ['nullable', 'required_if:applies_to,product', 'exists:products,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($validated['discount_type'] === 'percentage' && (float) $validated['discount_value'] > 100) {
            return back()->with('error', 'El porcentaje de descuento no puede superar el 100%.');
        }

        $validated['category_id'] = $validated['applies_to'] === 'category' ? $validated['category_id'] : null;
        $validated['brand_id'] = $validated['applies_to'] === 'brand' ? $validated['brand_id'] : null;
        $validated['product_id'] = $validated['applies_to'] === 'product' ? $validated['product_id'] : null;
        $validated['is_active'] = true;

        Promotion::create($validated);

        return redirect()->route('promotions.index')
            ->with('success', "Campaña o promoción [{$validated['name']}] activada correctamente.");
    }

    public function toggle(Promotion $promotion): RedirectResponse
    {
        $promotion->update([
            'is_active' => ! $promotion->is_active,
        ]);

        $stateLabel = $promotion->is_active ? 'activada' : 'pausada';

        return back()->with('success', "Promoción [{$promotion->name}] {$stateLabel}.");
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $name = $promotion->name;
        $promotion->delete();

        return back()->with('success', "Campaña [{$name}] eliminada.");
    }
}
