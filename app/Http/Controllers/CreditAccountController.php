<?php

namespace App\Http\Controllers;

use App\Models\CreditAccount;
use App\Models\CreditInstallment;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use App\Services\CashDrawerService;
use App\Services\CustomerScheduleService;
use App\Services\ThermalPrinterService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class CreditAccountController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureInstallmentSchedulesExist();

        $statusFilter = trim((string) $request->input('status', ''));

        $query = CreditAccount::with(['customer', 'sale.items', 'payments.user', 'installments'])
            ->whereNotNull('customer_id')
            ->orderBy('next_due_date')
            ->orderBy('due_date')
            ->orderBy('id');

        if ($statusFilter === 'active') {
            $query->where('balance', '>', 0)->whereIn('status', ['active', 'overdue']);
        } elseif ($statusFilter === 'paid') {
            $query->where('balance', '<=', 0);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('frequency')) {
            $query->where('billing_frequency', $request->string('frequency'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('customer', function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('document_number', "%{$search}%");
            });
        }

        $allAccounts = $query->get();

        // Unificar la cartera por cliente: 1 tarjeta consolidada por cliente con todas sus compras activas y cuotas encadenadas
        $groupedPortfolios = $allAccounts
            ->groupBy('customer_id')
            ->map(function ($accounts) use ($statusFilter) {
                /** @var Collection<int, CreditAccount> $accounts */
                $customer = $accounts->first()?->customer;

                $activeAccounts = $accounts
                    ->filter(fn (CreditAccount $acc): bool => (float) $acc->balance > 0 && in_array($acc->status, ['active', 'overdue'], true))
                    ->sortBy(fn (CreditAccount $acc): string => ($acc->next_due_date?->toDateString() ?? $acc->due_date?->toDateString() ?? '9999-12-31').'-'.str_pad((string) $acc->id, 10, '0', STR_PAD_LEFT))
                    ->values();

                $paidAccounts = $accounts
                    ->filter(fn (CreditAccount $acc): bool => (float) $acc->balance <= 0 || $acc->status === 'paid')
                    ->sortByDesc('updated_at')
                    ->values();

                // Si el cliente tiene cuentas activas (y no estamos filtrando explícitamente "solo pagados"),
                // consolidamos el saldo, progreso y cronograma sobre sus compras vigentes; si ya está al día, mostramos su histórico pagado.
                $scopeAccounts = ($statusFilter !== 'paid' && $activeAccounts->isNotEmpty())
                    ? $activeAccounts
                    : $accounts;

                $totalAmount = round((float) $scopeAccounts->sum('total_amount'), 2);
                $paidAmount = round((float) $scopeAccounts->sum('paid_amount'), 2);
                $totalBalance = round((float) $activeAccounts->sum('balance'), 2);

                $timelineInstallments = $activeAccounts
                    ->flatMap(fn (CreditAccount $acc) => $acc->installments->map(function (CreditInstallment $inst) use ($acc) {
                        $inst->setRelation('creditAccount', $acc);

                        return $inst;
                    }))
                    ->sortBy(fn (CreditInstallment $inst): string => ($inst->due_date?->toDateString() ?? '9999-12-31').'-'.str_pad((string) $inst->credit_account_id, 8, '0', STR_PAD_LEFT).'-'.str_pad((string) $inst->installment_number, 4, '0', STR_PAD_LEFT))
                    ->values();

                // Agrupar visualmente cuotas que compartan exactamente la misma due_date (ej. transición FIFO entre 2 cuentas)
                $timelineGrouped = $timelineInstallments
                    ->groupBy(fn (CreditInstallment $inst): string => $inst->due_date?->toDateString() ?? 'sin-fecha')
                    ->map(function ($groupItems, string $dateKey) {
                        /** @var Collection<int, CreditInstallment> $groupItems */
                        $first = $groupItems->first();
                        $pendingSum = round((float) $groupItems->sum('balance'), 2);
                        $originalSum = round((float) $groupItems->sum('amount'), 2);
                        $isPaid = $pendingSum <= 0;
                        $dueDate = $first?->due_date;
                        $isOverdue = ! $isPaid && $dueDate && $dueDate->lt(today());
                        $displayItems = $isPaid
                            ? $groupItems
                            : $groupItems->filter(fn (CreditInstallment $i): bool => (float) $i->balance > 0)->values();

                        $breakdown = $displayItems->map(function (CreditInstallment $i): string {
                            $inv = $i->creditAccount?->sale?->invoice_number ?? '#'.$i->credit_account_id;
                            $val = (float) ($i->balance > 0 ? $i->balance : $i->amount);

                            return "{$inv}: $".number_format($val, 0, ',', '.');
                        })->implode(' + ');

                        return (object) [
                            'date_key' => $dateKey,
                            'due_date' => $dueDate,
                            'amount' => $isPaid ? $originalSum : $pendingSum,
                            'balance' => $pendingSum,
                            'is_paid' => $isPaid,
                            'is_overdue' => $isOverdue,
                            'segments_count' => $displayItems->count(),
                            'breakdown' => $breakdown,
                            'items' => $displayItems,
                        ];
                    })
                    ->values();

                $nextPendingInstallment = $timelineInstallments
                    ->first(fn (CreditInstallment $inst): bool => (float) $inst->balance > 0);

                $nextPendingGroup = $timelineGrouped
                    ->first(fn (object $g): bool => $g->balance > 0);

                $effectiveNextDate = $nextPendingGroup?->due_date
                    ?? $nextPendingInstallment?->due_date
                    ?? $activeAccounts->first()?->next_due_date
                    ?? $scopeAccounts->first()?->due_date;

                $effectiveFinalDueDate = $timelineInstallments->last()?->due_date
                    ?? $activeAccounts->max('due_date')
                    ?? $scopeAccounts->max('due_date');

                $effectiveInstallmentAmount = $nextPendingGroup
                    ? (float) $nextPendingGroup->balance
                    : ($nextPendingInstallment
                        ? (float) $nextPendingInstallment->balance
                        : (float) ($activeAccounts->first()?->installment_amount ?? 0));

                $isOverdue = $totalBalance > 0 && $effectiveNextDate && $effectiveNextDate->lt(today());

                $recentPayments = $accounts
                    ->flatMap(fn (CreditAccount $acc) => $acc->payments)
                    ->unique('id')
                    ->sortByDesc('id')
                    ->values();

                $frequencies = $scopeAccounts->pluck('billing_frequency')->filter()->unique()->values();
                $types = $scopeAccounts->pluck('type')->filter()->unique()->values();

                return (object) [
                    'customer' => $customer,
                    'accounts' => $scopeAccounts,
                    'active_accounts' => $activeAccounts,
                    'paid_accounts' => $paidAccounts,
                    'all_accounts' => $accounts,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'balance' => $totalBalance,
                    'timeline_installments' => $timelineInstallments,
                    'timeline_grouped' => $timelineGrouped,
                    'next_installment' => $nextPendingInstallment,
                    'next_group' => $nextPendingGroup,
                    'next_due_date' => $effectiveNextDate,
                    'final_due_date' => $effectiveFinalDueDate,
                    'next_installment_amount' => $effectiveInstallmentAmount,
                    'is_overdue' => $isOverdue,
                    'payments' => $recentPayments,
                    'frequencies' => $frequencies,
                    'types' => $types,
                ];
            })
            ->sortBy(function (object $portfolio): string {
                $hasBalanceRank = $portfolio->balance > 0 ? '0' : '1';
                $overdueRank = $portfolio->is_overdue ? '0' : '1';
                $dateKey = $portfolio->next_due_date?->toDateString() ?? '9999-12-31';

                return "{$hasBalanceRank}-{$overdueRank}-{$dateKey}-".strtolower((string) ($portfolio->customer?->name ?? ''));
            })
            ->values();

        $perPage = 12;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $customerPortfolios = new LengthAwarePaginator(
            $groupedPortfolios->forPage($currentPage, $perPage)->values(),
            $groupedPortfolios->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $customers = Customer::with(['pendingInstallments', 'activeCreditAccounts'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $totalReceivable = (float) CreditAccount::whereIn('status', ['active', 'overdue'])->sum('balance');
        $totalCollectedThisMonth = (float) Payment::whereNotNull('credit_account_id')
            ->whereBetween('paid_at', [now()->startOfMonth()->startOfDay(), now()->endOfMonth()->endOfDay()])
            ->sum('amount');
        $overdueCount = CreditAccount::where('status', 'active')
            ->where('balance', '>', 0)
            ->where(function ($q) {
                $q->whereDate('next_due_date', '<', today())
                    ->orWhere(function ($q2) {
                        $q2->whereNull('next_due_date')->whereDate('due_date', '<', today());
                    });
            })
            ->distinct('customer_id')
            ->count('customer_id');

        return view('credits.index', compact(
            'customerPortfolios',
            'customers',
            'totalReceivable',
            'totalCollectedThisMonth',
            'overdueCount'
        ));
    }

    /**
     * Historial detallado de Abonos de Cartera y Plan Separe con filtro por usuario, fechas, medio de pago y valor recaudado.
     */
    public function paymentsHistory(Request $request): View
    {
        $query = Payment::with(['customer', 'user', 'sale', 'creditAccount.sale'])
            ->whereNotNull('credit_account_id')
            ->latest('paid_at')
            ->latest('id');

        $selectedUserId = $request->filled('user_id') ? $request->integer('user_id') : null;

        if ($selectedUserId !== null) {
            $query->where('user_id', $selectedUserId);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', (string) $request->input('payment_method'));
        }

        if ($request->filled('account_type') && in_array((string) $request->input('account_type'), ['credit', 'layaway'], true)) {
            $accountType = (string) $request->input('account_type');
            $query->whereHas('creditAccount', fn ($q) => $q->where('type', $accountType));
        }

        if ($request->filled('start_date')) {
            try {
                $startDate = Carbon::parse((string) $request->input('start_date'))->startOfDay();
                $query->where('paid_at', '>=', $startDate);
            } catch (\Throwable) {
                // Ignorar fecha mal formada
            }
        }

        if ($request->filled('end_date')) {
            try {
                $endDate = Carbon::parse((string) $request->input('end_date'))->endOfDay();
                $query->where('paid_at', '<=', $endDate);
            } catch (\Throwable) {
                // Ignorar fecha mal formada
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->whereLike('receipt_number', "%{$search}%")
                    ->orWhereLike('reference', "%{$search}%")
                    ->orWhereLike('notes', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->whereLike('name', "%{$search}%")
                            ->orWhereLike('document_number', "%{$search}%");
                    })
                    ->orWhereHas('sale', fn ($sq) => $sq->whereLike('invoice_number', "%{$search}%"))
                    ->orWhereHas('creditAccount.sale', fn ($sq) => $sq->whereLike('invoice_number', "%{$search}%"))
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->whereLike('name', "%{$search}%")
                            ->orWhereLike('username', "%{$search}%");
                    });
            });
        }

        $paymentTotals = (clone $query)
            ->reorder()
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();
        $filteredPaymentsCount = (int) ($paymentTotals->total_count ?? 0);
        $filteredPaymentsTotal = (float) ($paymentTotals->total_amount ?? 0);

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'role', 'is_active']);
        $selectedUser = $selectedUserId ? $users->firstWhere('id', $selectedUserId) : null;

        $paymentsByUser = (clone $query)
            ->reorder()
            ->selectRaw('user_id, COUNT(*) as payments_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('user_id')
            ->get()
            ->map(function ($row) use ($users) {
                $userId = (int) $row->user_id;
                $collector = $users->firstWhere('id', $userId);

                return [
                    'user_id' => $userId,
                    'name' => $collector?->name ?? 'Sistema',
                    'username' => $collector?->username,
                    'role' => $collector?->role ?? 'ventas',
                    'payments_count' => (int) $row->payments_count,
                    'total_amount' => (float) $row->total_amount,
                ];
            })
            ->sortByDesc('total_amount')
            ->values();

        $payments = $query->paginate(20)->withQueryString();

        return view('credits.payments', compact(
            'payments',
            'users',
            'selectedUserId',
            'selectedUser',
            'filteredPaymentsCount',
            'filteredPaymentsTotal',
            'paymentsByUser'
        ));
    }

    /**
     * Informe Quincenal / Por Rango de Fechas de Cobro ("A quién cobrar").
     * Muestra al propietario los clientes y valores de cuota programados para el rango de fechas elegido,
     * además de cuotas en mora de quincenas pasadas si así lo desea.
     */
    public function collectionReport(Request $request): View
    {
        $this->ensureInstallmentSchedulesExist();

        $today = now();
        $defaultStart = $today->day <= 15
            ? $today->copy()->startOfMonth()->toDateString()
            : $today->copy()->day(16)->toDateString();
        $defaultEnd = $today->day <= 15
            ? $today->copy()->day(15)->toDateString()
            : $today->copy()->endOfMonth()->toDateString();

        $startDateInput = (string) $request->input('start_date', $defaultStart);
        $endDateInput = (string) $request->input('end_date', $defaultEnd);

        try {
            $startDate = Carbon::parse($startDateInput)->startOfDay();
        } catch (\Throwable) {
            $startDate = Carbon::parse($defaultStart)->startOfDay();
        }

        try {
            $endDate = Carbon::parse($endDateInput)->endOfDay();
        } catch (\Throwable) {
            $endDate = Carbon::parse($defaultEnd)->endOfDay();
        }

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $frequency = (string) $request->input('billing_frequency', '');
        $includeOverdue = $request->boolean('include_overdue', true);
        $search = trim((string) $request->input('search', ''));

        $baseQuery = CreditInstallment::with([
            'customer',
            'creditAccount.sale.items',
            'creditAccount.payments',
        ])
            ->where('balance', '>', 0)
            ->whereHas('creditAccount', function ($q) use ($frequency) {
                $q->where('balance', '>', 0)
                    ->whereIn('status', ['active', 'overdue']);
                if ($frequency !== '' && in_array($frequency, ['biweekly', 'monthly'], true)) {
                    $q->where('billing_frequency', $frequency);
                }
            });

        if ($search !== '') {
            $baseQuery->whereHas('customer', function ($q) use ($search) {
                $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('document_number', "%{$search}%")
                    ->orWhereLike('phone', "%{$search}%");
            });
        }

        // Cuotas programadas exactamente dentro del rango de fechas seleccionado
        $scheduledInstallments = (clone $baseQuery)
            ->whereBetween('due_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('due_date')
            ->orderBy('installment_number')
            ->get();

        // Cuotas vencidas anteriores a la fecha inicial del rango (mora acumulada)
        $overdueInstallments = collect();
        if ($includeOverdue) {
            $overdueInstallments = (clone $baseQuery)
                ->whereDate('due_date', '<', $startDate->toDateString())
                ->orderBy('due_date')
                ->orderBy('installment_number')
                ->get();
        }

        $allInstallmentsToCollect = $overdueInstallments->concat($scheduledInstallments);

        // Agrupar también por cliente para el resumen ejecutivo de cobro
        $customerIdsInReport = $allInstallmentsToCollect->pluck('customer_id')->unique()->filter()->values();
        $activeBalancesByCustomer = CreditAccount::whereIn('customer_id', $customerIdsInReport)
            ->where('balance', '>', 0)
            ->whereIn('status', ['active', 'overdue'])
            ->selectRaw('customer_id, SUM(balance) as total_balance')
            ->groupBy('customer_id')
            ->pluck('total_balance', 'customer_id');

        $customersSummary = $allInstallmentsToCollect
            ->groupBy('customer_id')
            ->map(function ($items) use ($startDate, $activeBalancesByCustomer) {
                /** @var CreditInstallment $first */
                $first = $items->first();
                $customer = $first->customer;
                $scheduledSum = (float) $items->filter(fn (CreditInstallment $i) => $i->due_date->gte($startDate->copy()->startOfDay()))->sum('balance');
                $overdueSum = (float) $items->filter(fn (CreditInstallment $i) => $i->due_date->lt($startDate->copy()->startOfDay()))->sum('balance');
                $distinctDatesCount = $items->pluck('due_date')->map(fn ($d) => $d?->toDateString())->unique()->count();

                return [
                    'customer' => $customer,
                    'installments' => $items,
                    'installments_count' => $distinctDatesCount,
                    'segments_count' => $items->count(),
                    'scheduled_amount' => $scheduledSum,
                    'overdue_amount' => $overdueSum,
                    'total_to_collect' => $scheduledSum + $overdueSum,
                    'customer_total_balance' => (float) ($activeBalancesByCustomer[$customer?->id] ?? ($scheduledSum + $overdueSum)),
                    'earliest_due_date' => $items->min('due_date'),
                ];
            })
            ->sortBy('earliest_due_date')
            ->values();

        $totalScheduledInRange = (float) $scheduledInstallments->sum('balance');
        $totalOverdueBeforeRange = (float) $overdueInstallments->sum('balance');
        $totalExpectedCollection = $totalScheduledInRange + $totalOverdueBeforeRange;
        $uniqueCustomersCount = $customersSummary->count();

        return view('credits.collection-report', [
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'startDateFormatted' => $startDate->format('d/m/Y'),
            'endDateFormatted' => $endDate->format('d/m/Y'),
            'frequency' => $frequency,
            'includeOverdue' => $includeOverdue,
            'search' => $search,
            'scheduledInstallments' => $scheduledInstallments,
            'overdueInstallments' => $overdueInstallments,
            'allInstallmentsToCollect' => $allInstallmentsToCollect,
            'customersSummary' => $customersSummary,
            'totalScheduledInRange' => $totalScheduledInRange,
            'totalOverdueBeforeRange' => $totalOverdueBeforeRange,
            'totalExpectedCollection' => $totalExpectedCollection,
            'uniqueCustomersCount' => $uniqueCustomersCount,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'type' => ['required', 'in:credit,layaway'],
            'balance' => ['required', 'numeric', 'min:100'],
            'total_amount' => ['nullable', 'numeric', 'min:100'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:24'],
            'billing_frequency' => ['nullable', 'in:biweekly,monthly'],
            'first_due_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $creditAccount = DB::transaction(function () use ($request, $validated): CreditAccount {
            $customer = Customer::lockForUpdate()->findOrFail($validated['customer_id']);
            $user = $request->user() ?? User::first() ?? User::factory()->create(['name' => 'Cajero Principal']);

            $balance = round((float) $validated['balance'], 2);
            $rawTotal = ! empty($validated['total_amount']) ? (float) $validated['total_amount'] : $balance;
            $totalAmount = round(max($balance, $rawTotal), 2);
            $paidAmount = round(max(0, $totalAmount - $balance), 2);

            $installmentsCount = max(1, (int) ($validated['installments_count'] ?? 1));
            $billingFrequency = (string) ($validated['billing_frequency'] ?? 'biweekly');
            $firstDueDate = $validated['first_due_date']
                ?? $validated['due_date']
                ?? $customer->suggestedNextCreditStartDate($billingFrequency)->toDateString();

            $account = CreditAccount::create([
                'customer_id' => $customer->id,
                'sale_id' => null,
                'user_id' => $user->id,
                'type' => $validated['type'],
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'installments_count' => $installmentsCount,
                'billing_frequency' => $billingFrequency,
                'installment_amount' => round($balance / $installmentsCount, 2),
                'next_due_date' => $firstDueDate,
                'due_date' => $firstDueDate,
                'status' => 'active',
                'notes' => ! empty($validated['notes'])
                    ? trim($validated['notes'])
                    : 'Saldo inicial / Cartera anterior migrada',
            ]);

            $account->generateInstallmentSchedule($firstDueDate);

            $newCustomerBalance = (float) $customer->current_balance + $balance;
            $newCreditLimit = max((float) $customer->credit_limit, $newCustomerBalance);

            $customer->update([
                'current_balance' => $newCustomerBalance,
                'credit_limit' => $newCreditLimit,
            ]);

            return $account;
        });

        $customerName = $creditAccount->customer?->name ?? 'el cliente';
        $formattedBalance = number_format((float) $creditAccount->balance, 0, ',', '.');

        return redirect()->route('credits.index')
            ->with('success', "Cartera anterior por \${$formattedBalance} cargada exitosamente a {$customerName} sin afectar el inventario.");
    }

    public function updateSchedule(Request $request, CreditAccount $creditAccount): RedirectResponse
    {
        if ((float) $creditAccount->balance <= 0) {
            return back()->with('error', 'No se puede reprogramar una cuenta que ya está a paz y salvo.');
        }

        $validated = $request->validate([
            'billing_frequency' => ['required', 'in:biweekly,monthly'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:24'],
            'first_due_date' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($creditAccount, $validated): void {
            $creditAccount->reschedulePendingInstallments(
                (int) $validated['installments_count'],
                (string) $validated['billing_frequency'],
                (string) $validated['first_due_date']
            );
        });

        $creditAccount->refresh();
        $freqLabel = strtolower($creditAccount->frequencyLabel());
        $customerName = $creditAccount->customer?->name ?? 'el cliente';
        $formattedInstallment = number_format((float) $creditAccount->installment_amount, 0, ',', '.');

        return back()->with(
            'success',
            "Plan de pagos de {$customerName} actualizado: {$validated['installments_count']} cuota(s) {$freqLabel}(es) de \${$formattedInstallment} a partir del ".$creditAccount->next_due_date?->format('d/m/Y').'.'
        );
    }

    /**
     * Reformula el plan de pagos unificado de todas las cuentas activas de un cliente
     * en orden FIFO (por número de cuotas o por valor de cuota), conservando intacto
     * el historial de pagos y cuotas ya pagadas/parciales.
     */
    public function updateCustomerSchedule(
        Request $request,
        Customer $customer,
        CustomerScheduleService $scheduleService
    ): RedirectResponse {
        $validated = $request->validate([
            'billing_frequency' => ['required', 'in:biweekly,monthly'],
            'first_due_date' => ['required', 'date'],
            'schedule_mode' => ['required', 'in:by_count,by_amount'],
            'installments_count' => ['nullable', 'required_if:schedule_mode,by_count', 'integer', 'min:1', 'max:'.CustomerScheduleService::MAX_INSTALLMENTS],
            'installment_amount' => ['nullable', 'required_if:schedule_mode,by_amount', 'numeric', 'min:100'],
        ]);

        try {
            $result = $scheduleService->reformulate(
                $customer,
                (string) $validated['billing_frequency'],
                (string) $validated['first_due_date'],
                (string) $validated['schedule_mode'],
                isset($validated['installments_count']) ? (int) $validated['installments_count'] : null,
                isset($validated['installment_amount']) ? (float) $validated['installment_amount'] : null
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $freqLabel = $result['billing_frequency'] === 'biweekly' ? 'quincenal(es)' : 'mensual(es)';
        $formattedBalance = number_format($result['total_unified_balance'], 0, ',', '.');
        $formattedFirst = number_format($result['first_installment_amount'], 0, ',', '.');
        $firstDateDisplay = Carbon::parse($result['first_due_date'])->format('d/m/Y');

        return back()->with(
            'success',
            "Plan unificado de {$customer->name} reformulado sobre \${$formattedBalance}: {$result['master_installments_count']} cuota(s) {$freqLabel} desde el {$firstDateDisplay} (1.ª cuota: \${$formattedFirst})."
        );
    }

    public function storePayment(
        Request $request,
        CreditAccount $creditAccount,
        CashDrawerService $cashDrawer,
        ThermalPrinterService $printer
    ): RedirectResponse {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:100', 'max:'.$creditAccount->balance],
            'payment_method' => ['required', 'in:cash,card,transfer,nequi,daviplata'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = DB::transaction(function () use ($request, $creditAccount, $validated, $cashDrawer, $printer): Payment {
            $amount = (float) $validated['amount'];
            $newPaid = (float) $creditAccount->paid_amount + $amount;
            $newBalance = max(0, (float) $creditAccount->total_amount - $newPaid);
            $newStatus = $newBalance <= 0 ? 'paid' : $creditAccount->status;

            $creditAccount->update([
                'paid_amount' => $newPaid,
                'balance' => $newBalance,
                'status' => $newStatus,
            ]);

            $creditAccount->applyPaymentToInstallments($amount);

            if ($creditAccount->sale) {
                $creditAccount->sale->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'payment_status' => $newBalance <= 0 ? 'paid' : 'partial',
                ]);
            }

            $customer = $creditAccount->customer;
            if ($customer) {
                $customer->update([
                    'current_balance' => max(0, (float) $customer->current_balance - $amount),
                ]);
            }

            $user = $request->user() ?? User::first() ?? User::factory()->create(['name' => 'Cajero Principal']);
            $nextReceipt = (Payment::max('id') ?? 0) + 1;

            $payment = Payment::create([
                'receipt_number' => 'RC-'.str_pad((string) $nextReceipt, 6, '0', STR_PAD_LEFT),
                'credit_account_id' => $creditAccount->id,
                'sale_id' => $creditAccount->sale_id,
                'customer_id' => $creditAccount->customer_id,
                'user_id' => $user->id,
                'amount' => $amount,
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'paid_at' => now(),
                'notes' => $validated['notes'] ?? 'Abono de cartera',
            ]);

            $shouldOpenDrawer = $validated['payment_method'] === 'cash'
                && config('pos.cash_drawer.auto_open_on_cash', true);

            $escPosBytes = $printer->buildPaymentTicketEscPos($payment, $shouldOpenDrawer);
            $printResult = $printer->sendRawToPrinter($escPosBytes, "Recibo Abono {$payment->receipt_number}");

            if ($shouldOpenDrawer && ! ($printResult['dispatched_raw'] ?? false)) {
                $cashDrawer->openDrawer("Abono de cartera en efectivo {$payment->receipt_number}");
            }

            return $payment;
        });

        $receiptUrl = route('credits.payments.receipt', ['payment' => $payment->id, 'autoprint' => 1]);

        $redirectTo = $request->filled('redirect_to') && str_starts_with((string) $request->input('redirect_to'), url('/'))
            ? (string) $request->input('redirect_to')
            : route('credits.index');

        return redirect()->to($redirectTo)
            ->with('success', "Abono {$payment->receipt_number} registrado y tiquete de 80mm generado.")
            ->with('payment_receipt_url', $receiptUrl)
            ->with('payment_receipt_number', $payment->receipt_number);
    }

    /**
     * Registra un abono unificado a la cartera consolidada de un cliente.
     * Aplica el monto en cascada (FIFO) desde la cuenta/cuota más antigua hacia las siguientes
     * y genera un único recibo de caja (80mm) con el detalle exacto.
     */
    public function storeCustomerPayment(
        Request $request,
        Customer $customer,
        CashDrawerService $cashDrawer,
        ThermalPrinterService $printer
    ): RedirectResponse {
        $activeAccountsPreview = CreditAccount::where('customer_id', $customer->id)
            ->where('balance', '>', 0)
            ->whereIn('status', ['active', 'overdue'])
            ->get();

        $maxUnifiedBalance = round((float) $activeAccountsPreview->sum('balance'), 2);

        if ($maxUnifiedBalance <= 0) {
            return back()->with('error', "{$customer->name} no tiene saldo pendiente en cartera.");
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:100', 'max:'.$maxUnifiedBalance],
            'payment_method' => ['required', 'in:cash,card,transfer,nequi,daviplata'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = DB::transaction(function () use ($request, $customer, $validated, $cashDrawer, $printer): Payment {
            $lockedCustomer = Customer::lockForUpdate()->findOrFail($customer->id);
            $activeAccounts = CreditAccount::with('sale')
                ->where('customer_id', $lockedCustomer->id)
                ->where('balance', '>', 0)
                ->whereIn('status', ['active', 'overdue'])
                ->orderBy('next_due_date')
                ->orderBy('due_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $amountTotal = round((float) $validated['amount'], 2);
            $remaining = $amountTotal;
            $appliedDetails = [];
            $primaryAccount = null;

            foreach ($activeAccounts as $account) {
                if ($remaining <= 0) {
                    break;
                }

                $accountBalance = round((float) $account->balance, 2);
                if ($accountBalance <= 0) {
                    continue;
                }

                $applied = round(min($accountBalance, $remaining), 2);
                $newPaid = round((float) $account->paid_amount + $applied, 2);
                $newBalance = round(max(0, (float) $account->total_amount - $newPaid), 2);
                $newStatus = $newBalance <= 0 ? 'paid' : $account->status;

                $account->update([
                    'paid_amount' => $newPaid,
                    'balance' => $newBalance,
                    'status' => $newStatus,
                ]);

                $account->applyPaymentToInstallments($applied);

                if ($account->sale) {
                    $account->sale->update([
                        'amount_paid' => $newPaid,
                        'balance_due' => $newBalance,
                        'payment_status' => $newBalance <= 0 ? 'paid' : 'partial',
                    ]);
                }

                if (! $primaryAccount) {
                    $primaryAccount = $account;
                }

                $label = $account->sale?->invoice_number ?? "Cartera #{$account->id}";
                $appliedDetails[] = $label.': $'.number_format($applied, 0, ',', '.').($newBalance <= 0 ? ' (Paz y Salvo)' : '');
                $remaining = round($remaining - $applied, 2);
            }

            $actuallyApplied = round($amountTotal - max(0, $remaining), 2);

            $lockedCustomer->update([
                'current_balance' => round(max(0, (float) $lockedCustomer->current_balance - $actuallyApplied), 2),
            ]);

            $user = $request->user() ?? User::first() ?? User::factory()->create(['name' => 'Cajero Principal']);
            $nextReceipt = (Payment::max('id') ?? 0) + 1;

            $userNote = trim((string) ($validated['notes'] ?? ''));
            $cascadeSummary = count($appliedDetails) > 1
                ? 'Abono unificado ('.implode(' + ', $appliedDetails).')'
                : ($userNote !== '' ? $userNote : 'Abono de cartera');

            if (count($appliedDetails) > 1 && $userNote !== '') {
                $cascadeSummary .= " — {$userNote}";
            }

            $payment = Payment::create([
                'receipt_number' => 'RC-'.str_pad((string) $nextReceipt, 6, '0', STR_PAD_LEFT),
                'credit_account_id' => $primaryAccount?->id,
                'sale_id' => count($appliedDetails) === 1 ? $primaryAccount?->sale_id : null,
                'customer_id' => $lockedCustomer->id,
                'user_id' => $user->id,
                'amount' => $actuallyApplied,
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'paid_at' => now(),
                'notes' => $cascadeSummary,
            ]);

            $shouldOpenDrawer = $validated['payment_method'] === 'cash'
                && config('pos.cash_drawer.auto_open_on_cash', true);

            $escPosBytes = $printer->buildPaymentTicketEscPos($payment, $shouldOpenDrawer);
            $printResult = $printer->sendRawToPrinter($escPosBytes, "Recibo Abono {$payment->receipt_number}");

            if ($shouldOpenDrawer && ! ($printResult['dispatched_raw'] ?? false)) {
                $cashDrawer->openDrawer("Abono de cartera en efectivo {$payment->receipt_number}");
            }

            return $payment;
        });

        $receiptUrl = route('credits.payments.receipt', ['payment' => $payment->id, 'autoprint' => 1]);

        $redirectTo = $request->filled('redirect_to') && str_starts_with((string) $request->input('redirect_to'), url('/'))
            ? (string) $request->input('redirect_to')
            : route('credits.index');

        return redirect()->to($redirectTo)
            ->with('success', "Abono unificado {$payment->receipt_number} aplicado a la cartera de {$customer->name} y tiquete de 80mm generado.")
            ->with('payment_receipt_url', $receiptUrl)
            ->with('payment_receipt_number', $payment->receipt_number);
    }

    public function showReceipt(Payment $payment): View
    {
        $payment->load(['creditAccount.sale.items', 'creditAccount.installments', 'customer', 'user', 'sale.items']);

        return view('credits.receipt', compact('payment'));
    }

    public function printReceipt(Request $request, Payment $payment, ThermalPrinterService $printer): JsonResponse
    {
        $kickDrawer = $request->boolean('kick_drawer', false);
        $escPosBytes = $printer->buildPaymentTicketEscPos($payment, $kickDrawer);
        $printResult = $printer->sendRawToPrinter($escPosBytes, "Recibo Abono {$payment->receipt_number}");

        return response()->json([
            'success' => true,
            'printer' => $printResult,
            'receipt_url' => route('credits.payments.receipt', ['payment' => $payment->id, 'autoprint' => 1]),
        ]);
    }

    /**
     * Sincroniza cuentas activas existentes que aún no tengan filas en credit_installments.
     */
    protected function ensureInstallmentSchedulesExist(): void
    {
        $accountsWithoutSchedule = CreditAccount::doesntHave('installments')
            ->where('balance', '>', 0)
            ->get();

        foreach ($accountsWithoutSchedule as $account) {
            $firstDue = $account->next_due_date?->toDateString()
                ?? $account->due_date?->toDateString()
                ?? now()->addDays(15)->toDateString();
            $account->generateInstallmentSchedule($firstDue);
        }
    }
}
