<?php

namespace App\Services;

use App\Models\CreditAccount;
use App\Models\CreditInstallment;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CustomerScheduleService
{
    public const MAX_INSTALLMENTS = 60;

    /**
     * Construye el cronograma maestro unificado sobre un saldo total consolidado.
     * Reutiliza la misma regla de fechas de CreditAccount::buildSchedule:
     * - Cuota 1 = $firstDueDate
     * - Cuota i > 1: 'biweekly' => addDays(15 * (i - 1)); 'monthly' => addMonthsNoOverflow(i - 1)
     *
     * @return array<int, array{number: int, due_date: string, amount: float}>
     */
    public function buildMasterSchedule(
        float $totalUnifiedBalance,
        string $billingFrequency,
        string $firstDueDate,
        string $scheduleMode,
        ?int $installmentsCount = null,
        ?float $installmentAmount = null
    ): array {
        $balance = round(max(0, $totalUnifiedBalance), 2);
        if ($balance <= 0) {
            throw new InvalidArgumentException('El cliente no tiene saldo pendiente para reformular.');
        }

        $frequency = in_array($billingFrequency, ['biweekly', 'monthly'], true)
            ? $billingFrequency
            : 'biweekly';

        $mode = in_array($scheduleMode, ['by_count', 'by_amount'], true)
            ? $scheduleMode
            : 'by_count';

        try {
            $firstDate = Carbon::parse($firstDueDate)->startOfDay();
        } catch (\Throwable) {
            throw new InvalidArgumentException('La fecha de la primera cuota no es válida.');
        }

        if ($mode === 'by_count') {
            $count = (int) ($installmentsCount ?? 0);
            if ($count < 1 || $count > self::MAX_INSTALLMENTS) {
                throw new InvalidArgumentException('La cantidad de cuotas debe estar entre 1 y '.self::MAX_INSTALLMENTS.'.');
            }

            return CreditAccount::buildSchedule($balance, $count, $frequency, $firstDate->toDateString());
        }

        // Modo 'by_amount': generar cuotas de valor fijo hasta cubrir el saldo total, residuo en la última
        $fixedAmount = round((float) ($installmentAmount ?? 0), 2);
        if ($fixedAmount <= 0) {
            throw new InvalidArgumentException('El valor de cuota debe ser mayor a $0.');
        }

        if ($fixedAmount > $balance) {
            throw new InvalidArgumentException(
                'El valor de la cuota ($'.number_format($fixedAmount, 0, ',', '.').') no puede superar el saldo unificado ($'.number_format($balance, 0, ',', '.').').'
            );
        }

        $estimatedCount = (int) ceil($balance / $fixedAmount);
        if ($estimatedCount > self::MAX_INSTALLMENTS) {
            $minAllowed = (int) ceil($balance / self::MAX_INSTALLMENTS);

            throw new InvalidArgumentException(
                "El valor de cuota ingresado genera {$estimatedCount} cuotas (máximo permitido: ".self::MAX_INSTALLMENTS.' cuotas). Ingresa un valor mínimo de $'.number_format($minAllowed, 0, ',', '.').'.'
            );
        }

        $schedule = [];
        $remaining = $balance;
        $index = 1;

        while ($remaining > 0.0001) {
            if ($index > self::MAX_INSTALLMENTS) {
                throw new InvalidArgumentException('El cronograma supera el límite máximo de '.self::MAX_INSTALLMENTS.' cuotas.');
            }

            $dueDate = $firstDate->copy();
            if ($index > 1) {
                if ($frequency === 'biweekly') {
                    $dueDate->addDays(15 * ($index - 1));
                } else {
                    $dueDate->addMonthsNoOverflow($index - 1);
                }
            }

            $currentAmount = ($remaining <= $fixedAmount)
                ? round($remaining, 2)
                : $fixedAmount;

            $schedule[] = [
                'number' => $index,
                'due_date' => $dueDate->toDateString(),
                'amount' => $currentAmount,
            ];

            $remaining = round($remaining - $currentAmount, 2);
            $index++;
        }

        return $schedule;
    }

    /**
     * Reformula de forma unificada el plan de pagos de todas las cuentas activas de un cliente
     * distribuyendo el cronograma maestro en orden FIFO sobre credit_installments sin fusionar ni
     * eliminar filas de credit_accounts y preservando intacto el historial de cuotas pagadas/parciales.
     *
     * @return array{
     *     total_unified_balance: float,
     *     accounts_count: int,
     *     master_installments_count: int,
     *     first_due_date: string,
     *     last_due_date: string,
     *     first_installment_amount: float,
     *     billing_frequency: string,
     *     schedule: array<int, array{number: int, due_date: string, amount: float}>
     * }
     */
    public function reformulate(
        Customer $customer,
        string $billingFrequency,
        string $firstDueDate,
        string $scheduleMode,
        ?int $installmentsCount = null,
        ?float $installmentAmount = null
    ): array {
        return DB::transaction(function () use (
            $customer,
            $billingFrequency,
            $firstDueDate,
            $scheduleMode,
            $installmentsCount,
            $installmentAmount
        ): array {
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::lockForUpdate()->findOrFail($customer->id);

            $activeAccounts = CreditAccount::where('customer_id', $lockedCustomer->id)
                ->where('balance', '>', 0)
                ->whereIn('status', ['active', 'overdue'])
                ->orderByRaw('CASE WHEN next_due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('next_due_date')
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $totalUnifiedBalance = round((float) $activeAccounts->sum('balance'), 2);
            if ($activeAccounts->isEmpty() || $totalUnifiedBalance <= 0) {
                throw new InvalidArgumentException("{$lockedCustomer->name} no tiene cuentas activas con saldo pendiente para reformular.");
            }

            $frequency = in_array($billingFrequency, ['biweekly', 'monthly'], true)
                ? $billingFrequency
                : 'biweekly';

            $masterSchedule = $this->buildMasterSchedule(
                $totalUnifiedBalance,
                $frequency,
                $firstDueDate,
                $scheduleMode,
                $installmentsCount,
                $installmentAmount
            );

            // Paso 1: En cada cuenta activa, cerrar cuotas 'partial' (paid_amount > 0 y balance > 0)
            // para que su paid_amount siga cuadrando al centavo, y eliminar únicamente cuotas sin abonos.
            /** @var array<int, array{account: CreditAccount, remaining_balance: float, next_number: int, created_rows: array<int, array{due_date: string, amount: float}>, kept_count: int}> $accountStates */
            $accountStates = [];

            foreach ($activeAccounts as $account) {
                $partialInstallments = $account->installments()
                    ->where('paid_amount', '>', 0)
                    ->where('balance', '>', 0)
                    ->get();

                foreach ($partialInstallments as $partial) {
                    $partial->update([
                        'amount' => round((float) $partial->paid_amount, 2),
                        'balance' => 0,
                        'status' => 'paid',
                        'paid_at' => $partial->paid_at ?? now(),
                    ]);
                }

                // Eliminar únicamente las cuotas pendientes sin ningún abono
                $account->installments()
                    ->where('paid_amount', '<=', 0)
                    ->where('balance', '>', 0)
                    ->delete();

                $keptCount = (int) $account->installments()->count();
                $maxNumber = (int) ($account->installments()->max('installment_number') ?? 0);

                $accountStates[] = [
                    'account' => $account,
                    'remaining_balance' => round((float) $account->balance, 2),
                    'next_number' => max($keptCount, $maxNumber) + 1,
                    'kept_count' => $keptCount,
                    'created_rows' => [],
                ];
            }

            // Paso 2: Distribución FIFO de cada cuota del cronograma maestro entre las cuentas activas
            $accountCursor = 0;
            $accountsTotal = count($accountStates);

            foreach ($masterSchedule as $masterRow) {
                $masterRemaining = round((float) $masterRow['amount'], 2);
                $dueDateStr = $masterRow['due_date'];

                while ($masterRemaining > 0.0001 && $accountCursor < $accountsTotal) {
                    if ($accountStates[$accountCursor]['remaining_balance'] <= 0.0001) {
                        $accountCursor++;

                        continue;
                    }

                    $allocated = round(min($accountStates[$accountCursor]['remaining_balance'], $masterRemaining), 2);

                    /** @var CreditAccount $targetAccount */
                    $targetAccount = $accountStates[$accountCursor]['account'];
                    $nextNum = $accountStates[$accountCursor]['next_number'];

                    CreditInstallment::create([
                        'credit_account_id' => $targetAccount->id,
                        'customer_id' => $lockedCustomer->id,
                        'installment_number' => $nextNum,
                        'due_date' => $dueDateStr,
                        'amount' => $allocated,
                        'paid_amount' => 0,
                        'balance' => $allocated,
                        'status' => 'pending',
                    ]);

                    $accountStates[$accountCursor]['created_rows'][] = [
                        'due_date' => $dueDateStr,
                        'amount' => $allocated,
                    ];
                    $accountStates[$accountCursor]['next_number'] = $nextNum + 1;
                    $accountStates[$accountCursor]['remaining_balance'] = round($accountStates[$accountCursor]['remaining_balance'] - $allocated, 2);
                    $masterRemaining = round($masterRemaining - $allocated, 2);

                    if ($accountStates[$accountCursor]['remaining_balance'] <= 0.0001) {
                        $accountCursor++;
                    }
                }
            }

            // Paso 3: Actualizar metadatos de cronograma en cada CreditAccount activa
            foreach ($accountStates as $state) {
                /** @var CreditAccount $account */
                $account = $state['account'];
                $createdRows = $state['created_rows'];
                $firstRow = $createdRows[0] ?? null;
                $lastRow = $createdRows !== [] ? $createdRows[count($createdRows) - 1] : null;
                $totalInstallmentsForAccount = $state['kept_count'] + count($createdRows);

                $account->update([
                    'billing_frequency' => $frequency,
                    'installments_count' => max(1, $totalInstallmentsForAccount),
                    'installment_amount' => $firstRow ? $firstRow['amount'] : $account->balance,
                    'next_due_date' => $firstRow ? $firstRow['due_date'] : $account->next_due_date,
                    'due_date' => $lastRow ? $lastRow['due_date'] : $account->due_date,
                ]);
            }

            $firstMaster = $masterSchedule[0];
            $lastMaster = $masterSchedule[count($masterSchedule) - 1];

            return [
                'total_unified_balance' => $totalUnifiedBalance,
                'accounts_count' => $activeAccounts->count(),
                'master_installments_count' => count($masterSchedule),
                'first_due_date' => $firstMaster['due_date'],
                'last_due_date' => $lastMaster['due_date'],
                'first_installment_amount' => $firstMaster['amount'],
                'billing_frequency' => $frequency,
                'schedule' => $masterSchedule,
            ];
        });
    }
}
