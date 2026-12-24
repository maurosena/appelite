<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'document_type',
    'document_number',
    'name',
    'phone',
    'birth_date',
    'email',
    'address',
    'personal_reference_name',
    'personal_reference_phone',
    'credit_limit',
    'current_balance',
    'is_active',
    'notes',
])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'credit_limit' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function creditAccounts(): HasMany
    {
        return $this->hasMany(CreditAccount::class);
    }

    public function activeCreditAccounts(): HasMany
    {
        return $this->hasMany(CreditAccount::class)
            ->where('balance', '>', 0)
            ->whereIn('status', ['active', 'overdue'])
            ->orderBy('next_due_date')
            ->orderBy('due_date');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(CreditInstallment::class);
    }

    public function pendingInstallments(): HasMany
    {
        return $this->hasMany(CreditInstallment::class)
            ->where('balance', '>', 0)
            ->whereHas('creditAccount', fn ($q) => $q->where('balance', '>', 0)->whereIn('status', ['active', 'overdue']))
            ->orderBy('due_date')
            ->orderBy('installment_number');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function hasAvailableCredit(float $amount): bool
    {
        return ($this->current_balance + $amount) <= $this->credit_limit;
    }

    /**
     * Retorna la fecha más lejana entre las cuotas pendientes de créditos activos del cliente.
     * Permite encadenar nuevas compras fiadas después del último pago ya programado.
     */
    public function lastPendingInstallmentDueDate(): ?Carbon
    {
        if ($this->relationLoaded('pendingInstallments')) {
            $maxFromInstallments = $this->pendingInstallments
                ->filter(fn (CreditInstallment $inst): bool => (float) $inst->balance > 0)
                ->max('due_date');
        } else {
            $rawMax = $this->installments()
                ->where('balance', '>', 0)
                ->whereHas('creditAccount', fn ($q) => $q->where('balance', '>', 0)->whereIn('status', ['active', 'overdue']))
                ->max('due_date');

            $maxFromInstallments = $rawMax ? Carbon::parse($rawMax) : null;
        }

        if ($maxFromInstallments instanceof Carbon) {
            return $maxFromInstallments->copy()->startOfDay();
        }

        if ($this->relationLoaded('activeCreditAccounts')) {
            $maxFromAccounts = $this->activeCreditAccounts
                ->filter(fn (CreditAccount $acc): bool => (float) $acc->balance > 0)
                ->max('due_date');
        } else {
            $rawAccountMax = $this->activeCreditAccounts()->max('due_date');
            $maxFromAccounts = $rawAccountMax ? Carbon::parse($rawAccountMax) : null;
        }

        return $maxFromAccounts instanceof Carbon ? $maxFromAccounts->copy()->startOfDay() : null;
    }

    /**
     * Calcula la fecha sugerida para la 1.ª cuota de una nueva compra a crédito:
     * - Si el cliente tiene cuotas pendientes hoy o a futuro, encadena +15 días (quincenal)
     *   o +1 mes (mensual) después de la última fecha de pago ya programada.
     * - Si no tiene cuotas futuras vigentes, proyecta desde hoy (+15 días o +1 mes).
     */
    public function suggestedNextCreditStartDate(string $billingFrequency = 'biweekly'): Carbon
    {
        $lastPendingDue = $this->lastPendingInstallmentDueDate();
        $today = now()->startOfDay();

        $anchorDate = ($lastPendingDue && $lastPendingDue->gte($today))
            ? $lastPendingDue->copy()
            : $today->copy();

        return $billingFrequency === 'monthly'
            ? $anchorDate->addMonthNoOverflow()
            : $anchorDate->addDays(15);
    }

    /**
     * Retorna el cronograma consolidado de cuotas pendientes del cliente agrupado por fecha
     * (sumando segmentos de distintas cuentas que compartan exactamente la misma due_date).
     *
     * @return array<int, array{number: int, due_date: Carbon, amount: float}>
     */
    public function consolidatedPendingSchedule(): array
    {
        $pending = $this->pendingInstallments()->get();

        $grouped = $pending
            ->groupBy(fn (CreditInstallment $inst): string => $inst->due_date?->toDateString() ?? 'sin-fecha')
            ->sortKeys();

        $rows = [];
        $num = 1;

        foreach ($grouped as $items) {
            /** @var CreditInstallment|null $first */
            $first = $items->first();
            $dueDate = $first?->due_date;
            $amount = round((float) $items->sum('balance'), 2);

            if (! $dueDate || $amount <= 0) {
                continue;
            }

            $rows[] = [
                'number' => $num++,
                'due_date' => $dueDate->copy(),
                'amount' => $amount,
            ];
        }

        return $rows;
    }

    public function isBirthdayToday(): bool
    {
        if (! $this->birth_date) {
            return false;
        }

        $today = now();

        return $this->birth_date->month === $today->month
            && $this->birth_date->day === $today->day;
    }

    public function daysUntilNextBirthday(): ?int
    {
        if (! $this->birth_date) {
            return null;
        }

        $today = now()->startOfDay();
        $month = (int) $this->birth_date->month;
        $day = (int) $this->birth_date->day;

        $year = (int) $today->year;
        $maxDayThisYear = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $nextBirthday = Carbon::createFromDate($year, $month, min($day, $maxDayThisYear))->startOfDay();

        if ($nextBirthday->lt($today)) {
            $nextYear = $year + 1;
            $maxDayNextYear = Carbon::createFromDate($nextYear, $month, 1)->daysInMonth;
            $nextBirthday = Carbon::createFromDate($nextYear, $month, min($day, $maxDayNextYear))->startOfDay();
        }

        return (int) $today->diffInDays($nextBirthday);
    }

    /**
     * Construye el payload para los mensajes flash de alertas de cumpleaños del propietario
     * (clientes que cumplen años hoy y en los próximos N días).
     *
     * @return array{
     *     today: array<int, array{id: int, name: string, phone: ?string, whatsapp_phone: ?string, birth_date_formatted: string, days_until: int}>,
     *     upcoming: array<int, array{id: int, name: string, phone: ?string, whatsapp_phone: ?string, birth_date_formatted: string, days_until: int}>
     * }|null
     */
    public static function buildBirthdayAlertsPayload(int $upcomingDays = 3): ?array
    {
        $customersWithBirthday = self::query()
            ->where('is_active', true)
            ->whereNotNull('birth_date')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'birth_date']);

        $todayList = [];
        $upcomingList = [];

        foreach ($customersWithBirthday as $customer) {
            $days = $customer->daysUntilNextBirthday();
            if ($days === null || $days > $upcomingDays) {
                continue;
            }

            $cleanPhone = preg_replace('/[^0-9]/', '', (string) ($customer->phone ?? '')) ?: '';
            if (strlen($cleanPhone) === 10) {
                $cleanPhone = '57'.$cleanPhone;
            }

            $entry = [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'whatsapp_phone' => $cleanPhone !== '' ? $cleanPhone : null,
                'birth_date_formatted' => $customer->birth_date->format('d/m'),
                'days_until' => $days,
            ];

            if ($days === 0) {
                $todayList[] = $entry;
            } else {
                $upcomingList[] = $entry;
            }
        }

        usort($upcomingList, fn (array $a, array $b): int => $a['days_until'] <=> $b['days_until']);

        if ($todayList === [] && $upcomingList === []) {
            return null;
        }

        return [
            'today' => $todayList,
            'upcoming' => $upcomingList,
        ];
    }
}
