<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $movementsQuery = InventoryMovement::with(['product.brand', 'user'])->latest();

        if ($request->filled('type')) {
            $movementsQuery->where('type', $request->string('type'));
        }

        if ($request->filled('product_id')) {
            $movementsQuery->where('product_id', $request->integer('product_id'));
        }

        $movements = $movementsQuery->paginate(15)->withQueryString();
        $products = Product::with('brand:id,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'brand_id', 'name', 'barcode', 'stock']);

        $returnableSales = Sale::with(['customer:id,name'])
            ->where('status', 'completed')
            ->whereHas('items', fn ($q) => $q->where('quantity', '>', 0))
            ->latest('sold_at')
            ->limit(60)
            ->get(['id', 'invoice_number', 'customer_id', 'sale_type', 'balance_due', 'sold_at']);

        $inventoryStats = Product::query()
            ->where('is_active', true)
            ->selectRaw('COALESCE(SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END), 0) as low_stock_count, COALESCE(SUM(stock * cost_price), 0) as total_cost, COALESCE(SUM(stock * sale_price), 0) as total_sale')
            ->first();

        $lowStockCount = (int) ($inventoryStats->low_stock_count ?? 0);
        $totalInventoryCost = (float) ($inventoryStats->total_cost ?? 0);
        $totalInventorySale = (float) ($inventoryStats->total_sale ?? 0);

        return view('inventory.index', compact(
            'movements',
            'products',
            'returnableSales',
            'lowStockCount',
            'totalInventoryCost',
            'totalInventorySale'
        ));
    }

    public function storeMovement(Request $request, SaleReturnService $returnService): RedirectResponse
    {
        $validated = $request->validate([
            'barcode_or_id' => ['required', 'string'],
            'type' => ['required', 'in:in,out,adjustment,return'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'sale_id' => ['nullable', 'exists:sales,id'],
            'notes' => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($validated['barcode_or_id']);

        $product = Product::byBarcode($identifier)
            ->orWhere('id', $identifier)
            ->first();

        if (! $product) {
            return back()->with('error', "No se encontró producto con código o ID [{$identifier}].");
        }

        // Si es devolución de cliente asociada a una factura, descontar también factura, cartera y cuotas atómicamente
        if ($validated['type'] === 'return' && ! empty($validated['sale_id'])) {
            $sale = Sale::with(['items', 'creditAccount'])->findOrFail($validated['sale_id']);
            $qty = (int) $validated['quantity'];

            $matchingItem = $sale->items
                ->where('product_id', $product->id)
                ->where('quantity', '>=', $qty)
                ->first();

            if (! $matchingItem) {
                return back()->with(
                    'error',
                    "El producto [{$product->name}] no tiene {$qty} unidad(es) disponibles para devolución en la factura {$sale->invoice_number}."
                );
            }

            try {
                $result = $returnService->processReturn(
                    $sale,
                    [['sale_item_id' => $matchingItem->id, 'quantity' => $qty]],
                    true,
                    $validated['notes'],
                    $request->user()
                );
            } catch (InvalidArgumentException $e) {
                return back()->with('error', $e->getMessage());
            }

            $formattedDiscounted = number_format($result['returned_amount'], 0, ',', '.');
            $msg = "Devolución aplicada a [{$product->name}] (Nuevo stock: {$product->fresh()->stock} uds) y descontada de la factura {$sale->invoice_number} (-\${$formattedDiscounted}).";

            if ($sale->creditAccount) {
                $formattedBal = number_format($result['new_credit_balance'], 0, ',', '.');
                $msg .= " Nuevo saldo de cartera: \${$formattedBal} (cuotas actualizadas).";
            }

            return redirect()->route('inventory.index')->with('success', $msg);
        }

        DB::transaction(function () use ($request, $product, $validated) {
            $previousStock = $product->stock;
            $qty = (int) $validated['quantity'];

            $newStock = match ($validated['type']) {
                'in', 'return' => $previousStock + $qty,
                'out' => max(0, $previousStock - $qty),
                'adjustment' => $qty,
            };

            $product->update([
                'stock' => $newStock,
                'cost_price' => ! empty($validated['unit_cost']) ? $validated['unit_cost'] : $product->cost_price,
            ]);

            $user = $request->user() ?? User::first();

            InventoryMovement::create([
                'product_id' => $product->id,
                'user_id' => $user?->id,
                'type' => $validated['type'],
                'quantity' => $qty,
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'unit_cost' => $validated['unit_cost'] ?? $product->cost_price,
                'notes' => $validated['notes'],
            ]);
        });

        return redirect()->route('inventory.index')
            ->with('success', "Movimiento de inventario aplicado a [{$product->name}]. Nuevo stock: {$product->fresh()->stock} uds.");
    }
}
