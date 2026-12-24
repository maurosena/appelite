<?php

namespace App\Http\Controllers;

use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleReturnService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Sale::with(['customer', 'user', 'items', 'creditAccount'])->latest('sold_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('sale_type')) {
            $query->where('sale_type', $request->string('sale_type'));
        }

        if ($request->filled('start_date')) {
            try {
                $query->where('sold_at', '>=', Carbon::parse((string) $request->input('start_date'))->startOfDay());
            } catch (\Throwable) {
            }
        }

        if ($request->filled('end_date')) {
            try {
                $query->where('sold_at', '<=', Carbon::parse((string) $request->input('end_date'))->endOfDay());
            } catch (\Throwable) {
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->whereLike('invoice_number', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->whereLike('name', "%{$search}%"))
                    ->orWhereHas('user', fn ($uq) => $uq->whereLike('name', "%{$search}%")->orWhereLike('username', "%{$search}%"));
            });
        }

        $summaryStats = (clone $query)
            ->reorder()
            ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN status = 'completed' THEN total ELSE 0 END), 0) as completed_total")
            ->first();
        $filteredSalesCount = (int) ($summaryStats->total_count ?? 0);
        $filteredSalesTotal = (float) ($summaryStats->completed_total ?? 0);

        $sales = $query->paginate(12)->withQueryString();
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'document_type', 'document_number']);
        $users = User::orderBy('name')->get(['id', 'name', 'username', 'role', 'is_active']);

        return view('sales.index', compact('sales', 'customers', 'users', 'filteredSalesCount', 'filteredSalesTotal'));
    }

    public function update(Request $request, Sale $sale): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'sale_type' => ['required', 'in:cash,credit,layaway'],
            'payment_method' => ['required', 'in:cash,card,transfer,nequi,daviplata,mixed'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:24'],
            'billing_frequency' => ['nullable', 'in:biweekly,monthly'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (in_array($validated['sale_type'], ['credit', 'layaway'], true) && empty($validated['customer_id'])) {
            return back()->with('error', 'Para cambiar una venta a Crédito o Plan Separe debes seleccionar un cliente.');
        }

        DB::transaction(function () use ($sale, $validated): void {
            $user = User::first() ?? User::factory()->create(['name' => 'Cajero Principal']);
            $existingCredit = CreditAccount::where('sale_id', $sale->id)->first();

            // 1. Revertir el saldo pendiente anterior del cliente previo (si existía cartera asociada)
            if ($sale->customer_id) {
                $previousCustomer = Customer::lockForUpdate()->find($sale->customer_id);
                $previousPending = $existingCredit
                    ? (float) $existingCredit->balance
                    : (float) $sale->balance_due;

                if ($previousCustomer && $previousPending > 0) {
                    $previousCustomer->update([
                        'current_balance' => max(0, (float) $previousCustomer->current_balance - $previousPending),
                    ]);
                }
            }

            $total = (float) $sale->total;
            $newCustomerId = ! empty($validated['customer_id']) ? (int) $validated['customer_id'] : null;

            // Identificar el pago inicial generado en el POS (si existe) y abonos posteriores de cartera
            $initialPayment = Payment::where('sale_id', $sale->id)
                ->whereIn('notes', ['Pago de contado POS', 'Abono inicial POS'])
                ->orderBy('id')
                ->first();

            $subsequentPaymentsSum = (float) Payment::where('sale_id', $sale->id)
                ->when($initialPayment, fn ($q) => $q->where('id', '!=', $initialPayment->id))
                ->sum('amount');

            if ($validated['sale_type'] === 'cash') {
                // Convertida a Contado: queda pagada en su totalidad y sin cuenta de cartera activa
                $appliedPaid = $total;
                $balanceDue = 0.0;
                $paymentStatus = 'paid';

                if ($existingCredit) {
                    Payment::where('credit_account_id', $existingCredit->id)->update(['credit_account_id' => null]);
                    $existingCredit->delete();
                }

                $neededInitialPaid = max(0, $total - $subsequentPaymentsSum);
                if ($initialPayment) {
                    $initialPayment->update([
                        'customer_id' => $newCustomerId,
                        'credit_account_id' => null,
                        'amount' => $neededInitialPaid,
                        'payment_method' => $validated['payment_method'],
                        'notes' => 'Pago de contado POS',
                    ]);
                } elseif ($neededInitialPaid > 0) {
                    $nextReceipt = (Payment::max('id') ?? 0) + 1;
                    Payment::create([
                        'receipt_number' => 'RC-'.str_pad((string) $nextReceipt, 6, '0', STR_PAD_LEFT),
                        'credit_account_id' => null,
                        'sale_id' => $sale->id,
                        'customer_id' => $newCustomerId,
                        'user_id' => $sale->user_id ?? $user->id,
                        'amount' => $neededInitialPaid,
                        'payment_method' => $validated['payment_method'],
                        'reference' => $sale->invoice_number,
                        'paid_at' => $sale->sold_at ?? now(),
                        'notes' => 'Pago de contado POS',
                    ]);
                }
            } else {
                // Convertida o editada como Crédito / Plan Separe
                $initialPaid = min($total, max(0, (float) ($validated['amount_paid'] ?? 0)));
                $appliedPaid = min($total, $initialPaid + $subsequentPaymentsSum);
                $balanceDue = max(0, $total - $appliedPaid);
                $paymentStatus = $balanceDue <= 0 ? 'paid' : ($appliedPaid > 0 ? 'partial' : 'pending');

                $installmentsCount = max(1, (int) ($validated['installments_count'] ?? ($existingCredit?->installments_count ?? 1)));
                $billingFrequency = (string) ($validated['billing_frequency'] ?? ($existingCredit?->billing_frequency ?? 'biweekly'));
                $firstDueDate = $validated['due_date'] ?? ($existingCredit?->next_due_date?->toDateString() ?? $existingCredit?->due_date?->toDateString() ?? now()->addDays(15)->toDateString());

                $creditAccount = CreditAccount::updateOrCreate(
                    ['sale_id' => $sale->id],
                    [
                        'customer_id' => $newCustomerId,
                        'user_id' => $sale->user_id ?? $user->id,
                        'type' => $validated['sale_type'],
                        'total_amount' => $total,
                        'paid_amount' => $appliedPaid,
                        'balance' => $balanceDue,
                        'installments_count' => $installmentsCount,
                        'billing_frequency' => $billingFrequency,
                        'installment_amount' => round($balanceDue / $installmentsCount, 2),
                        'next_due_date' => $firstDueDate,
                        'due_date' => $firstDueDate,
                        'status' => $balanceDue <= 0 ? 'paid' : 'active',
                        'notes' => ! empty($validated['notes'])
                            ? trim($validated['notes'])
                            : ($existingCredit?->notes ?? "Generado/corregido desde factura {$sale->invoice_number}"),
                    ]
                );

                if ($balanceDue > 0) {
                    $creditAccount->generateInstallmentSchedule($firstDueDate);
                }

                // Ajustar o eliminar el recibo de pago inicial de POS según el abono inicial real
                if ($initialPaid > 0) {
                    if ($initialPayment) {
                        $initialPayment->update([
                            'credit_account_id' => $creditAccount->id,
                            'customer_id' => $newCustomerId,
                            'amount' => $initialPaid,
                            'payment_method' => $validated['payment_method'],
                            'notes' => 'Abono inicial POS',
                        ]);
                    } else {
                        $nextReceipt = (Payment::max('id') ?? 0) + 1;
                        Payment::create([
                            'receipt_number' => 'RC-'.str_pad((string) $nextReceipt, 6, '0', STR_PAD_LEFT),
                            'credit_account_id' => $creditAccount->id,
                            'sale_id' => $sale->id,
                            'customer_id' => $newCustomerId,
                            'user_id' => $sale->user_id ?? $user->id,
                            'amount' => $initialPaid,
                            'payment_method' => $validated['payment_method'],
                            'reference' => $sale->invoice_number,
                            'paid_at' => $sale->sold_at ?? now(),
                            'notes' => 'Abono inicial POS',
                        ]);
                    }
                } elseif ($initialPayment) {
                    // Si se facturó por error de contado y en realidad fue fiado sin abono inicial ($0), eliminamos el pago de contado equivocado
                    $initialPayment->delete();
                }

                // Asegurar que abonos posteriores tengan el cliente y cuenta actualizados
                Payment::where('sale_id', $sale->id)->update([
                    'credit_account_id' => $creditAccount->id,
                    'customer_id' => $newCustomerId,
                ]);

                // Cargar el nuevo saldo pendiente al cliente seleccionado
                if ($newCustomerId && $balanceDue > 0) {
                    $newCustomer = Customer::lockForUpdate()->findOrFail($newCustomerId);
                    $updatedCustomerBalance = (float) $newCustomer->current_balance + $balanceDue;

                    $newCustomer->update([
                        'current_balance' => $updatedCustomerBalance,
                        'credit_limit' => max((float) $newCustomer->credit_limit, $updatedCustomerBalance),
                    ]);
                }
            }

            $sale->update([
                'customer_id' => $newCustomerId,
                'sale_type' => $validated['sale_type'],
                'payment_method' => $validated['payment_method'],
                'payment_status' => $paymentStatus,
                'amount_paid' => $appliedPaid,
                'change_amount' => 0,
                'balance_due' => $balanceDue,
                'notes' => $validated['notes'] ?? $sale->notes,
            ]);
        });

        return redirect()->route('sales.index')
            ->with('success', "Factura {$sale->invoice_number} corregida exitosamente (cliente, modalidad, caja y cartera actualizados).");
    }

    public function returnItems(Request $request, Sale $sale, SaleReturnService $returnService): RedirectResponse
    {
        $validated = $request->validate([
            'returns' => ['required', 'array'],
            'returns.*' => ['nullable', 'integer', 'min:0'],
            'restock_inventory' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $returnLines = [];
        foreach ($validated['returns'] as $saleItemId => $qty) {
            $qtyInt = (int) $qty;
            if ($qtyInt > 0) {
                $returnLines[] = [
                    'sale_item_id' => (int) $saleItemId,
                    'quantity' => $qtyInt,
                ];
            }
        }

        if ($returnLines === []) {
            return back()->with('error', 'Selecciona al menos 1 unidad de un producto para registrar la devolución.');
        }

        $restock = $request->boolean('restock_inventory', true);
        $reason = trim((string) ($validated['reason'] ?? ''));

        try {
            $result = $returnService->processReturn(
                $sale,
                $returnLines,
                $restock,
                $reason,
                $request->user()
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $formattedDiscounted = number_format($result['returned_amount'], 0, ',', '.');
        $message = "Devolución aplicada a {$sale->invoice_number}: ".implode(', ', $result['summary_lines'])." (-\${$formattedDiscounted}).";

        if ($sale->creditAccount()->exists()) {
            $formattedNewBal = number_format($result['new_credit_balance'], 0, ',', '.');
            $message .= " Nuevo saldo en cartera: \${$formattedNewBal} (cuotas recalculadas).";
        }

        if ($result['refund_amount'] > 0) {
            $formattedRefund = number_format($result['refund_amount'], 0, ',', '.');
            $message .= " Saldo a favor / dinero a devolver al cliente: \${$formattedRefund}.";
        }

        if (! $result['restocked']) {
            $message .= ' Inventario conservado sin duplicar stock.';
        }

        return back()->with('success', $message);
    }
}
