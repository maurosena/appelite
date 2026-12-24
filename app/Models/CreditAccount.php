<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\CreditAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'customer_id',
    'sale_id',
    'user_id',
    'type',
    'total_amount',
    'paid_amount',
    'balance',
    'installments_count',
    'billing_frequency',
    'installment_amount',
    'next_due_date',
    'due_date',
    'status',
    'notes',
])]
class CreditAccount extends Model
{
    /** @use HasFactory<CreditAccountFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'installments_count' => 'integer',
            'installment_amount' => 'decimal:2',
            'next_due_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(CreditInstallment::class)->orderBy('installment_number');
    }

    public function frequencyLabel(): string
    {
        return $this->billing_frequency === 'biweekly' ? 'Quincenal' : 'Mensual';
    }

    /**
     * Retorna la lista de cuotas pendientes de esta cuenta ordenadas cronológicamente.
     *
     * @return array<int, array{number: int, due_date: Carbon, amount: float}>
     */
    public function pendingSchedule(): array
    {
        $pending = $this->relationLoaded('installments')
            ? $this->installments->filter(fn (CreditInstallment $i): bool => (float) $i->balance > 0)->sortBy('due_date')->values()
            : $this->installments()->where('balance', '>', 0)->orderBy('due_date')->orderBy('installment_number')->get();

        $rows = [];
        foreach ($pending as $idx => $inst) {
            if (! $inst->due_date) {
                continue;
            }

            $rows[] = [
                'number' => $idx + 1,
                'due_date' => $inst->due_date->copy(),
                'amount' => round((float) $inst->balance, 2),
            ];
        }

        return $rows;
    }

    /**
     * Construye el cronograma proyectado de cuotas según saldo, número de cuotas,
     * frecuencia ('biweekly' o 'monthly') y fecha de la primera cuota.
     *
     * @return array<int, array{number: int, due_date: string, amount: float}>
     */
    public static function buildSchedule(
        float $financedBalance,
        int $installmentsCount,
        string $billingFrequency = 'biweekly',
        ?string $firstDueDate = null
    ): array {
        $count = max(1, $installmentsCount);
        $balance = max(0, round($financedBalance, 2));
        $frequency = in_array($billingFrequency, ['biweekly', 'monthly'], true) ? $billingFrequency : 'biweekly';

        try {
            $firstDate = $firstDueDate
                ? Carbon::parse($firstDueDate)->startOfDay()
                : ($frequency === 'biweekly' ? now()->addDays(15)->startOfDay() : now()->addMonthNoOverflow()->startOfDay());
        } catch (\Throwable) {
            $firstDate = $frequency === 'biweekly' ? now()->addDays(15)->startOfDay() : now()->addMonthNoOverflow()->startOfDay();
        }

        $baseAmount = $count > 1 ? floor($balance / $count) : $balance;
        $accumulated = 0.0;
        $schedule = [];

        for ($i = 1; $i <= $count; $i++) {
            $dueDate = $firstDate->copy();
            if ($i > 1) {
                if ($frequency === 'biweekly') {
                    $dueDate->addDays(15 * ($i - 1));
                } else {
                    $dueDate->addMonthsNoOverflow($i - 1);
                }
            }

            $installmentVal = ($i === $count)
                ? round(max(0, $balance - $accumulated), 2)
                : round($baseAmount, 2);

            $accumulated += $installmentVal;

            $schedule[] = [
                'number' => $i,
                'due_date' => $dueDate->toDateString(),
                'amount' => $installmentVal,
            ];
        }

        return $schedule;
    }

    /**
     * Genera y persiste las cuotas individuales (CreditInstallment) para esta cuenta.
     */
    public function generateInstallmentSchedule(?string $firstDueDate = null): void
    {
        $frequency = in_array($this->billing_frequency, ['biweekly', 'monthly'], true)
            ? $this->billing_frequency
            : 'biweekly';
        $count = max(1, (int) $this->installments_count);
        $financedBalance = (float) $this->balance;

        $schedule = self::buildSchedule($financedBalance, $count, $frequency, $firstDueDate);

        $this->installments()->delete();

        foreach ($schedule as $row) {
            CreditInstallment::create([
                'credit_account_id' => $this->id,
                'customer_id' => $this->customer_id,
                'installment_number' => $row['number'],
                'due_date' => $row['due_date'],
                'amount' => $row['amount'],
                'paid_amount' => 0,
                'balance' => $row['amount'],
                'status' => $row['amount'] <= 0 ? 'paid' : 'pending',
            ]);
        }

        $firstRow = $schedule[0] ?? null;
        $lastRow = $schedule[count($schedule) - 1] ?? null;

        $this->update([
            'billing_frequency' => $frequency,
            'installments_count' => $count,
            'installment_amount' => $firstRow ? $firstRow['amount'] : $financedBalance,
            'next_due_date' => $firstRow ? $firstRow['due_date'] : $this->due_date,
            'due_date' => $lastRow ? $lastRow['due_date'] : $this->due_date,
        ]);
    }

    /**
     * Reprograma las cuotas pendientes de una cuenta (por ejemplo al corregir de Mensual a Quincenal,
     * cambiar el número de cuotas o ajustar la fecha de la próxima cuota) conservando las cuotas ya pagadas.
     */
    public function reschedulePendingInstallments(
        int $pendingInstallmentsCount,
        string $billingFrequency,
        ?string $firstDueDate = null
    ): void {
        $frequency = in_array($billingFrequency, ['biweekly', 'monthly'], true)
            ? $billingFrequency
            : 'biweekly';
        $count = max(1, $pendingInstallmentsCount);
        $remainingBalance = max(0, round((float) $this->balance, 2));

        $paidInstallments = $this->installments()
            ->where('balance', '<=', 0)
            ->orderBy('installment_number')
            ->get();

        if ($paidInstallments->isEmpty()) {
            $this->billing_frequency = $frequency;
            $this->installments_count = $count;
            $this->generateInstallmentSchedule($firstDueDate);

            return;
        }

        $this->installments()->where('balance', '>', 0)->delete();

        $paidCount = $paidInstallments->count();
        $schedule = self::buildSchedule($remainingBalance, $count, $frequency, $firstDueDate);

        foreach ($schedule as $index => $row) {
            CreditInstallment::create([
                'credit_account_id' => $this->id,
                'customer_id' => $this->customer_id,
                'installment_number' => $paidCount + $index + 1,
                'due_date' => $row['due_date'],
                'amount' => $row['amount'],
                'paid_amount' => 0,
                'balance' => $row['amount'],
                'status' => $row['amount'] <= 0 ? 'paid' : 'pending',
            ]);
        }

        $firstRow = $schedule[0] ?? null;
        $lastRow = $schedule[count($schedule) - 1] ?? null;

        $this->update([
            'billing_frequency' => $frequency,
            'installments_count' => $paidCount + $count,
            'installment_amount' => $firstRow ? $firstRow['amount'] : $remainingBalance,
            'next_due_date' => $firstRow ? $firstRow['due_date'] : $this->next_due_date,
            'due_date' => $lastRow ? $lastRow['due_date'] : $this->due_date,
        ]);
    }

    /**
     * Aplica un abono en cascada sobre las cuotas pendientes (de la más antigua a la más reciente)
     * y actualiza la próxima fecha de cobro y valor de cuota de la cuenta.
     */
    public function applyPaymentToInstallments(float $paymentAmount): void
    {
        $remainingToApply = max(0, round($paymentAmount, 2));

        $pendingInstallments = $this->installments()
            ->where('balance', '>', 0)
            ->orderBy('installment_number')
            ->get();

        // Si es una cuenta antigua que no tenía filas en credit_installments, crearlas o sincronizarlas
        if ($pendingInstallments->isEmpty() && $this->installments()->count() === 0 && (float) $this->balance > 0) {
            $this->generateInstallmentSchedule($this->next_due_date?->toDateString() ?? $this->due_date?->toDateString());
            $pendingInstallments = $this->installments()
                ->where('balance', '>', 0)
                ->orderBy('installment_number')
                ->get();
        }

        foreach ($pendingInstallments as $installment) {
            if ($remainingToApply <= 0) {
                break;
            }

            $currentInstallmentBalance = (float) $installment->balance;
            $applied = min($currentInstallmentBalance, $remainingToApply);

            $newPaid = round((float) $installment->paid_amount + $applied, 2);
            $newBalance = round(max(0, (float) $installment->amount - $newPaid), 2);
            $newStatus = $newBalance <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'pending');

            $installment->update([
                'paid_amount' => $newPaid,
                'balance' => $newBalance,
                'status' => $newStatus,
                'paid_at' => $newBalance <= 0 ? now() : $installment->paid_at,
            ]);

            $remainingToApply = round($remainingToApply - $applied, 2);
        }

        $nextPending = $this->installments()
            ->where('balance', '>', 0)
            ->orderBy('installment_number')
            ->first();

        $this->update([
            'next_due_date' => $nextPending?->due_date,
            'installment_amount' => $nextPending ? $nextPending->balance : $this->installment_amount,
        ]);
    }
}
