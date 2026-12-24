<?php

namespace App\Http\Controllers;

use App\Models\CreditAccount;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDateInput = (string) $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDateInput = (string) $request->input('end_date', now()->toDateString());

        try {
            $startDate = Carbon::parse($startDateInput)->startOfDay();
        } catch (\Throwable) {
            $startDate = now()->startOfMonth()->startOfDay();
        }

        try {
            $endDate = Carbon::parse($endDateInput)->endOfDay();
        } catch (\Throwable) {
            $endDate = now()->endOfDay();
        }

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $saleType = (string) $request->input('sale_type', '');
        $paymentMethod = (string) $request->input('payment_method', '');
        $selectedUserId = $request->filled('user_id') ? $request->integer('user_id') : null;

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'role', 'is_active']);
        $selectedUser = $selectedUserId ? $users->firstWhere('id', $selectedUserId) : null;

        // 1. Consulta de Ventas en el rango de fechas
        $salesQuery = Sale::with(['customer', 'user', 'items', 'payments'])
            ->where('status', 'completed')
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->latest('sold_at');

        if ($selectedUserId !== null) {
            $salesQuery->where('user_id', $selectedUserId);
        }

        if ($saleType !== '') {
            $salesQuery->where('sale_type', $saleType);
        }

        if ($paymentMethod !== '') {
            $salesQuery->where(function ($q) use ($paymentMethod) {
                $q->where('payment_method', $paymentMethod)
                    ->orWhereHas('payments', fn ($pq) => $pq->where('payment_method', $paymentMethod));
            });
        }

        $sales = $salesQuery->get();

        // 2. Consulta de Abonos de Cartera / Recibos de Caja en el rango de fechas
        $creditPaymentsQuery = Payment::with(['customer', 'user', 'sale', 'creditAccount'])
            ->whereNotNull('credit_account_id')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->latest('paid_at');

        if ($selectedUserId !== null) {
            $creditPaymentsQuery->where('user_id', $selectedUserId);
        }

        if ($paymentMethod !== '') {
            $creditPaymentsQuery->where('payment_method', $paymentMethod);
        }

        if ($saleType !== '' && in_array($saleType, ['credit', 'layaway'], true)) {
            $creditPaymentsQuery->whereHas('creditAccount', fn ($q) => $q->where('type', $saleType));
        }

        $creditPayments = $creditPaymentsQuery->get();

        // Todos los pagos recibidos en caja dentro del rango (contado + abonos iniciales + abonos de cartera)
        $allPaymentsQuery = Payment::with(['customer', 'sale', 'creditAccount'])
            ->whereBetween('paid_at', [$startDate, $endDate]);

        if ($selectedUserId !== null) {
            $allPaymentsQuery->where('user_id', $selectedUserId);
        }

        if ($paymentMethod !== '') {
            $allPaymentsQuery->where('payment_method', $paymentMethod);
        }

        $allPaymentsInPeriod = $allPaymentsQuery->get();

        // Resumen consolidado de ventas y abonos por cada usuario activo en el período
        $userIdsInPeriod = $sales->pluck('user_id')
            ->merge($creditPayments->pluck('user_id'))
            ->filter(fn ($id) => $id !== null)
            ->unique()
            ->values();

        $salesByUser = $userIdsInPeriod
            ->map(function ($uid) use ($sales, $creditPayments, $users) {
                $userId = (int) $uid;
                /** @var Collection<int, Sale> $userSales */
                $userSales = $sales->where('user_id', $userId);
                /** @var Collection<int, Payment> $userCreditPayments */
                $userCreditPayments = $creditPayments->where('user_id', $userId);
                $seller = $users->firstWhere('id', $userId)
                    ?? $userSales->first()?->user
                    ?? $userCreditPayments->first()?->user;

                return [
                    'user_id' => $userId,
                    'name' => $seller?->name ?? 'Usuario eliminado',
                    'username' => $seller?->username,
                    'role' => $seller?->role ?? 'ventas',
                    'sales_count' => $userSales->count(),
                    'total_sold' => (float) $userSales->sum('total'),
                    'cash_sold' => (float) $userSales->where('sale_type', 'cash')->sum('total'),
                    'credit_sold' => (float) $userSales->whereIn('sale_type', ['credit', 'layaway'])->sum('total'),
                    'abonos_count' => $userCreditPayments->count(),
                    'abonos_collected' => (float) $userCreditPayments->sum('amount'),
                ];
            })
            ->sortByDesc(fn (array $row): float => $row['total_sold'] + $row['abonos_collected'])
            ->values();

        $abonosByUser = $creditPayments
            ->groupBy('user_id')
            ->map(function ($userPayments, $uid) use ($users) {
                /** @var Collection<int, Payment> $userPayments */
                $userId = (int) $uid;
                $collector = $users->firstWhere('id', $userId) ?? $userPayments->first()?->user;

                return [
                    'user_id' => $userId,
                    'name' => $collector?->name ?? 'Sistema',
                    'username' => $collector?->username,
                    'role' => $collector?->role ?? 'ventas',
                    'abonos_count' => $userPayments->count(),
                    'total_collected' => (float) $userPayments->sum('amount'),
                ];
            })
            ->sortByDesc('total_collected')
            ->values();

        // Indicadores de Ventas
        $totalSalesAmount = (float) $sales->sum('total');
        $totalSalesCount = $sales->count();
        $cashSalesAmount = (float) $sales->where('sale_type', 'cash')->sum('total');
        $creditSalesAmount = (float) $sales->whereIn('sale_type', ['credit', 'layaway'])->sum('total');
        $newPortfolioGenerated = (float) $sales->sum('balance_due');
        $totalDiscounts = (float) $sales->sum('discount_amount');

        // Utilidad bruta estimada sobre las ventas del período
        $saleIds = $sales->pluck('id');
        $totalCostOfGoods = (float) SaleItem::whereIn('sale_id', $saleIds)
            ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as total_cost')
            ->value('total_cost');
        $estimatedGrossProfit = max(0, $totalSalesAmount - $totalCostOfGoods);

        // Indicadores de Abonos a Cartera
        $totalCreditPaymentsAmount = (float) $creditPayments->sum('amount');
        $totalCreditPaymentsCount = $creditPayments->count();

        // Indicadores de Cartera Total Vigente (saldo total actual por cobrar)
        $activePortfolioQuery = CreditAccount::whereIn('status', ['active', 'overdue'])
            ->where('balance', '>', 0);

        if ($saleType !== '' && in_array($saleType, ['credit', 'layaway'], true)) {
            $activePortfolioQuery->where('type', $saleType);
        }

        $portfolioSummary = $activePortfolioQuery
            ->selectRaw('COALESCE(SUM(balance), 0) as total_balance, COUNT(*) as accounts_count, COUNT(DISTINCT customer_id) as customers_count')
            ->first();

        $totalPortfolioBalance = (float) ($portfolioSummary->total_balance ?? 0);
        $totalPortfolioAccountsCount = (int) ($portfolioSummary->accounts_count ?? 0);
        $totalPortfolioCustomersCount = (int) ($portfolioSummary->customers_count ?? 0);

        // Total Recaudado en Caja (flujo real de dinero recibido en el rango)
        $totalCashFlowInPeriod = (float) $allPaymentsInPeriod->sum('amount');

        // Desglose por Medio de Pago (sobre todos los recibos de caja del período)
        $paymentMethodsLabels = [
            'cash' => 'Efectivo',
            'nequi' => 'Nequi',
            'daviplata' => 'Daviplata',
            'transfer' => 'Transferencia',
            'card' => 'Tarjeta / Datáfono',
        ];

        $breakdownByMethod = [];
        foreach ($paymentMethodsLabels as $methodKey => $label) {
            $salesFromPayments = (float) $allPaymentsInPeriod
                ->whereNull('credit_account_id')
                ->where('payment_method', $methodKey)
                ->sum('amount');

            $salesWithoutPaymentRows = (float) $sales
                ->where('sale_type', 'cash')
                ->where('payment_method', $methodKey)
                ->filter(fn (Sale $s) => $s->payments->isEmpty())
                ->sum('amount_paid');

            $salesCashPortion = $salesFromPayments + $salesWithoutPaymentRows;

            $creditPaymentsPortion = (float) $creditPayments
                ->where('payment_method', $methodKey)
                ->sum('amount');

            $breakdownByMethod[$methodKey] = [
                'label' => $label,
                'sales_paid' => $salesCashPortion,
                'credit_abonos' => $creditPaymentsPortion,
                'total' => $salesCashPortion + $creditPaymentsPortion,
            ];
        }

        $totalCashCollectedCombined = (float) collect($breakdownByMethod)->sum('total');

        return view('reports.index', [
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'startDateFormatted' => $startDate->format('d/m/Y'),
            'endDateFormatted' => $endDate->format('d/m/Y'),
            'saleType' => $saleType,
            'paymentMethod' => $paymentMethod,
            'selectedUserId' => $selectedUserId,
            'selectedUser' => $selectedUser,
            'users' => $users,
            'salesByUser' => $salesByUser,
            'abonosByUser' => $abonosByUser,
            'sales' => $sales,
            'creditPayments' => $creditPayments,
            'totalSalesAmount' => $totalSalesAmount,
            'totalSalesCount' => $totalSalesCount,
            'cashSalesAmount' => $cashSalesAmount,
            'creditSalesAmount' => $creditSalesAmount,
            'newPortfolioGenerated' => $newPortfolioGenerated,
            'totalDiscounts' => $totalDiscounts,
            'estimatedGrossProfit' => $estimatedGrossProfit,
            'totalCreditPaymentsAmount' => $totalCreditPaymentsAmount,
            'totalCreditPaymentsCount' => $totalCreditPaymentsCount,
            'totalPortfolioBalance' => $totalPortfolioBalance,
            'totalPortfolioAccountsCount' => $totalPortfolioAccountsCount,
            'totalPortfolioCustomersCount' => $totalPortfolioCustomersCount,
            'totalCashFlowInPeriod' => max($totalCashFlowInPeriod, $totalCashCollectedCombined),
            'breakdownByMethod' => $breakdownByMethod,
        ]);
    }
}
