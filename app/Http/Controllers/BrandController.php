<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        $query = Brand::withCount('products');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('description', "%{$search}%");
            });
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $brands = $query->orderBy('name')->paginate(12)->withQueryString();
        $totalBrands = Brand::count();
        $activeBrandsCount = Brand::where('is_active', true)->count();

        return view('brands.index', compact('brands', 'totalBrands', 'activeBrandsCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:brands,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (Brand::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $brand = Brand::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?? 'Marca oficial '.trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Marca [{$brand->name}] agregada correctamente.");
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('brands', 'name')->ignore($brand->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $brand->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? $brand->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Marca [{$brand->name}] actualizada correctamente.");
    }

    public function toggle(Brand $brand): RedirectResponse
    {
        $brand->update([
            'is_active' => ! $brand->is_active,
        ]);

        $stateLabel = $brand->is_active ? 'activada' : 'desactivada';

        return back()->with('success', "Marca [{$brand->name}] {$stateLabel}.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->with('error', "No se puede eliminar la marca [{$brand->name}] porque tiene productos asociados. Puedes desactivarla.");
        }

        $name = $brand->name;
        $brand->delete();

        return back()->with('success', "Marca [{$name}] eliminada del catálogo.");
    }
}
