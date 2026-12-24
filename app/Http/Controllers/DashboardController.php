<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user() && ! $request->user()->isAdmin()) {
            return redirect()->route('pos.index');
        }

        $birthdayAlerts = Customer::buildBirthdayAlertsPayload(3);
        if ($birthdayAlerts !== null) {
            $request->session()->now('birthday_alerts', $birthdayAlerts);
        }
        $todayStart = now()->startOfDay();
        $monthStart = now()->startOfMonth()->startOfDay();
        $todayEnd = now()->endOfDay();

        $salesStats = Sale::query()
            ->where('status', 'completed')
            ->whereBetween('sold_at', [$monthStart, $todayEnd])
            ->selectRaw('COALESCE(SUM(total), 0) as month_sales, COALESCE(SUM(CASE WHEN sold_at >= ? THEN total ELSE 0 END), 0) as today_sales', [$todayStart])
            ->first();

        $todaySales = (float) ($salesStats->today_sales ?? 0);
        $monthSales = (float) ($salesStats->month_sales ?? 0);

        $portfolioStats = CreditAccount::query()
            ->whereIn('status', ['active', 'overdue'])
            ->where('balance', '>', 0)
            ->selectRaw('COALESCE(SUM(balance), 0) as total_portfolio, COUNT(*) as active_credits_count')
            ->first();

        $totalPortfolio = (float) ($portfolioStats->total_portfolio ?? 0);
        $activeCreditsCount = (int) ($portfolioStats->active_credits_count ?? 0);

        $lowStockProducts = Product::with(['brand:id,name', 'category:id,name'])
            ->whereColumn('stock', '<=', 'min_stock')
            ->where('is_active', true)
            ->orderBy('stock')
            ->limit(8)
            ->get(['id', 'brand_id', 'category_id', 'name', 'barcode', 'stock', 'min_stock']);

        $recentSales = Sale::with(['customer:id,name'])
            ->latest('sold_at')
            ->limit(6)
            ->get(['id', 'invoice_number', 'customer_id', 'sale_type', 'total', 'balance_due', 'sold_at']);

        $topBrands = Brand::withCount('products')
            ->orderByDesc('products_count')
            ->limit(6)
            ->get(['id', 'name']);

        $productStats = Product::query()
            ->where('is_active', true)
            ->selectRaw('COUNT(*) as total_products, COALESCE(SUM(stock), 0) as total_units')
            ->first();

        $totalProducts = (int) ($productStats->total_products ?? 0);
        $totalUnitsInStock = (int) ($productStats->total_units ?? 0);
        $totalCustomers = Customer::where('is_active', true)->count();

        return view('dashboard.index', compact(
            'todaySales',
            'monthSales',
            'totalPortfolio',
            'activeCreditsCount',
            'lowStockProducts',
            'recentSales',
            'topBrands',
            'totalProducts',
            'totalUnitsInStock',
            'totalCustomers'
        ));
    }
}
