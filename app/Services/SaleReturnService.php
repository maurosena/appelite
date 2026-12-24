<?php

namespace App\Services;

use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaleReturnService
{
    /**
     * Procesa la devolución parcial o total de artículos de una venta.
     * - Opcionalmente reingresa el stock al inventario (Kardex).
     * - Recalcula subtotal, total y saldo de la factura.
     * - Descuenta el valor devuelto de la cartera (CreditAccount), de la deuda del cliente
     *   y recalcula automáticamente las cuotas pendientes (CreditInstallment).
     *
     * @param  array<int, array{sale_item_id: int, quantity: int}>  $returnLines
     * @return array{
     *     returned_items_count: int,
     *     returned_amount: float,
     *     new_sale_total: float,
     *     new_credit_balance: float,
     *     refund_amount: float,
     *     restocked: bool,
     *     summary_lines: array<int, string>
     * }
     */
    public function processReturn(
        Sale $sale,
        array $returnLines,
        bool $restockInventory = true,
        string $reason = '',
        ?User $actor = null
    ): array {
        $normalizedLines = collect($returnLines)
            ->map(fn (array $line): array => [
                'sale_item_id' => (int) ($line['sale_item_id'] ?? 0),
                'quantity' => (int) ($line['quantity'] ?? 0),
            ])
            ->filter(fn (array $line): bool => $line['sale_item_id'] > 0 && $line['quantity'] > 0)
            ->values();

        if ($normalizedLines->isEmpty()) {
            throw new InvalidArgumentException('Debes indicar al menos un producto y una cantidad válida para devolver.');
        }

        return DB::transaction(function () use ($sale, $normalizedLines, $restockInventory, $reason, $actor): array {
            /** @var Sale $lockedSale */
            $lockedSale = Sale::with(['items', 'creditAccount'])->lockForUpdate()->findOrFail($sale->id);
            $user = $actor ?? User::first();

            $oldTotal = round((float) $lockedSale->total, 2);
            $oldDiscount = round((float) $lockedSale->discount_amount, 2);
            $oldPaid = round((float) $lockedSale->amount_paid, 2);

            $returnedUnitsTotal = 0;
            $summaryLines = [];

            foreach ($normalizedLines as $line) {
                /** @var SaleItem|null $saleItem */
                $saleItem = $lockedSale->items->firstWhere('id', $line['sale_item_id']);
                if (! $saleItem) {
                    throw new InvalidArgumentException('Uno de los artículos seleccionados no pertenece a esta factura.');
                }

                $qtyToReturn = $line['quantity'];
                if ($qtyToReturn > (int) $saleItem->quantity) {
                    throw new InvalidArgumentException(
                        "No puedes devolver {$qtyToReturn} uds de {$saleItem->product_name}; solo quedan {$saleItem->quantity} uds facturadas."
                    );
                }

                $newQty = (int) $saleItem->quantity - $qtyToReturn;
                $newReturnedQty = (int) $saleItem->returned_quantity + $qtyToReturn;
                $newItemSubtotal = round($newQty * (float) $saleItem->unit_price, 2);

                $saleItem->update([
                    'quantity' => $newQty,
                    'returned_quantity' => $newReturnedQty,
                    'subtotal' => $newItemSubtotal,
                ]);

                $returnedUnitsTotal += $qtyToReturn;
                $summaryLines[] = "{$qtyToReturn}x {$saleItem->product_name}";

                if ($restockInventory && $saleItem->product_id) {
                    $product = Product::lockForUpdate()->find($saleItem->product_id);
                    if ($product && $product->track_inventory) {
                        $previousStock = (int) $product->stock;
                        $newStock = $previousStock + $qtyToReturn;

                        $product->update(['stock' => $newStock]);

                        InventoryMovement::create([
                            'product_id' => $product->id,
                            'user_id' => $user?->id,
                            'type' => 'return',
                            'quantity' => $qtyToReturn,
                            'previous_stock' => $previousStock,
                            'new_stock' => $newStock,
                            'unit_cost' => (float) $saleItem->unit_cost > 0 ? $saleItem->unit_cost : $product->cost_price,
                            'reference_type' => Sale::class,
                            'reference_id' => $lockedSale->id,
                            'notes' => "Devolución factura {$lockedSale->invoice_number}".($reason !== '' ? " — {$reason}" : ''),
                        ]);
                    }
                }
            }

            $lockedSale->load('items');
            $newSubtotal = round((float) $lockedSale->items->sum('subtotal'), 2);
            $newDiscount = round(min($oldDiscount, $newSubtotal), 2);
            $newTotal = round(max(0, $newSubtotal - $newDiscount), 2);
            $effectiveReturnedAmount = round(max(0, $oldTotal - $newTotal), 2);

            $auditDate = now()->format('d/m/Y');
            $auditLine = "Devolución {$auditDate}: ".implode(', ', $summaryLines)
                .' (-$'.number_format($effectiveReturnedAmount, 0, ',', '.').')'
                .($restockInventory ? ' [Stock reingresado]' : ' [Ajuste sin duplicar stock]')
                .($reason !== '' ? " Motivo: {$reason}" : '');

            $newCreditBalance = 0.0;
            $refundAmount = 0.0;
            $newSalePaid = min($oldPaid, $newTotal);
            $newSaleBalanceDue = round(max(0, $newTotal - $newSalePaid), 2);

            /** @var CreditAccount|null $creditAccount */
            $creditAccount = CreditAccount::where('sale_id', $lockedSale->id)->lockForUpdate()->first();

            if ($creditAccount) {
                $oldCreditBalance = round((float) $creditAccount->balance, 2);
                $oldCreditPaid = round((float) $creditAccount->paid_amount, 2);

                if ($oldCreditPaid <= $newTotal) {
                    $newCreditPaid = $oldCreditPaid;
                    $newCreditBalance = round(max(0, $newTotal - $oldCreditPaid), 2);
                    $refundAmount = 0.0;
                } else {
                    $newCreditPaid = $newTotal;
                    $newCreditBalance = 0.0;
                    $refundAmount = round($oldCreditPaid - $newTotal, 2);
                }

                $balanceReduction = round(max(0, $oldCreditBalance - $newCreditBalance), 2);
                $newCreditStatus = $newCreditBalance <= 0
                    ? ($newTotal <= 0 ? 'cancelled' : 'paid')
                    : 'active';

                $existingCreditNotes = trim((string) ($creditAccount->notes ?? ''));
                $updatedCreditNotes = $existingCreditNotes !== ''
                    ? $existingCreditNotes.' | '.$auditLine
                    : $auditLine;

                $creditAccount->update([
                    'total_amount' => $newTotal,
                    'paid_amount' => $newCreditPaid,
                    'balance' => $newCreditBalance,
                    'status' => $newCreditStatus,
                    'notes' => $updatedCreditNotes,
                ]);

                if ($creditAccount->customer_id && $balanceReduction > 0) {
                    $customer = Customer::lockForUpdate()->find($creditAccount->customer_id);
                    if ($customer) {
                        $customer->update([
                            'current_balance' => round(max(0, (float) $customer->current_balance - $balanceReduction), 2),
                        ]);
                    }
                }

                // Actualizar cuotas proyectadas (CreditInstallment) según el nuevo saldo
                if ($newCreditBalance <= 0) {
                    $creditAccount->installments()->where('paid_amount', '<=', 0)->delete();
                    $creditAccount->installments()->where('balance', '>', 0)->update([
                        'balance' => 0,
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);
                    $creditAccount->update([
                        'next_due_date' => null,
                        'installment_amount' => 0,
                    ]);
                } else {
                    $pendingInstallments = $creditAccount->installments()
                        ->where('balance', '>', 0)
                        ->orderBy('installment_number')
                        ->get();

                    $pendingCount = max(1, $pendingInstallments->count() ?: (int) $creditAccount->installments_count);
                    $firstPendingDate = $pendingInstallments->first()?->due_date?->toDateString()
                        ?? $creditAccount->next_due_date?->toDateString()
                        ?? $creditAccount->due_date?->toDateString();

                    $creditAccount->reschedulePendingInstallments(
                        $pendingCount,
                        (string) ($creditAccount->billing_frequency ?: 'biweekly'),
                        $firstPendingDate
                    );
                }

                $newSalePaid = $newCreditPaid;
                $newSaleBalanceDue = $newCreditBalance;
            } else {
                $refundAmount = round(max(0, $oldPaid - $newTotal), 2);
            }

            $existingSaleNotes = trim((string) ($lockedSale->notes ?? ''));
            $updatedSaleNotes = $existingSaleNotes !== ''
                ? $existingSaleNotes.' | '.$auditLine
                : $auditLine;

            $lockedSale->update([
                'subtotal' => $newSubtotal,
                'discount_amount' => $newDiscount,
                'total' => $newTotal,
                'amount_paid' => $newSalePaid,
                'balance_due' => $newSaleBalanceDue,
                'payment_status' => $newSaleBalanceDue <= 0 ? 'paid' : ($newSalePaid > 0 ? 'partial' : 'pending'),
                'status' => $newTotal <= 0 ? 'returned' : 'completed',
                'notes' => $updatedSaleNotes,
            ]);

            return [
                'returned_items_count' => $returnedUnitsTotal,
                'returned_amount' => $effectiveReturnedAmount,
                'new_sale_total' => $newTotal,
                'new_credit_balance' => $newCreditBalance,
                'refund_amount' => $refundAmount,
                'restocked' => $restockInventory,
                'summary_lines' => $summaryLines,
            ];
        });
    }
}
