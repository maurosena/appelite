<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ThermalPrinterService
{
    public function __construct(public CashDrawerService $cashDrawer) {}

    /**
     * Construye la secuencia binaria ESC/POS de 80mm (48 columnas) para un
     * comprobante de abono / recibo de caja de cartera en la impresora T80A.
     */
    public function buildPaymentTicketEscPos(Payment $payment, bool $kickCashDrawer = false): string
    {
        $payment->loadMissing(['creditAccount.sale.items', 'creditAccount.installments', 'customer', 'user', 'sale']);

        $cols = (int) config('pos.printer.columns', 48);
        $divider = str_repeat('-', $cols)."\n";
        $doubleDivider = str_repeat('=', $cols)."\n";

        $esc = "\x1B";
        $gs = "\x1D";

        $init = $esc.'@';
        $alignCenter = $esc.'a'."\x01";
        $alignLeft = $esc.'a'."\x00";
        $boldOn = $esc.'E'."\x01";
        $boldOff = $esc.'E'."\x00";
        $doubleSizeOn = $gs.'!'."\x11";
        $normalSize = $gs.'!'."\x00";

        $buffer = $init;

        if ($kickCashDrawer) {
            $buffer .= $this->cashDrawer->getKickCommandBytes();
        }

        $storeName = 'ELITE';
        $tagline = $this->cleanText((string) config('pos.store.tagline', 'DIESEL - HUGO BOSS - OAKLEY'));
        $address = $this->cleanText((string) config('pos.store.address', ''));

        $buffer .= $alignCenter;
        $buffer .= $boldOn.$doubleSizeOn.$storeName.$normalSize.$boldOff."\n";
        $buffer .= $tagline."\n";
        if ($address !== '') {
            $buffer .= $address."\n";
        }
        $buffer .= $doubleDivider;
        $buffer .= $boldOn."COMPROBANTE DE ABONO / RECIBO DE CAJA\n".$boldOff;
        $buffer .= $divider;

        $creditAccount = $payment->creditAccount;
        $customer = $payment->customer ?? $creditAccount?->customer;
        $isUnifiedPayment = $payment->sale_id === null && str_starts_with((string) $payment->notes, 'Abono unificado');
        $sale = $isUnifiedPayment ? null : ($payment->sale ?? $creditAccount?->sale);

        $buffer .= $alignLeft;
        $buffer .= $boldOn."RECIBO NO: {$payment->receipt_number}".$boldOff."\n";
        $buffer .= 'Fecha:     '.($payment->paid_at ?? now())->format('d/m/Y H:i:s')."\n";
        $buffer .= 'Cajero:    '.$this->cleanText($payment->user?->name ?? 'Cajero Principal')."\n";
        $buffer .= 'Cliente:   '.$this->cleanText($customer?->name ?? 'Cliente Cartera')."\n";
        if ($customer?->document_number) {
            $buffer .= 'Documento: '.$customer->document_type.' '.$customer->document_number."\n";
        }
        if ($isUnifiedPayment) {
            $buffer .= "Origen:    CARTERA UNIFICADA\n";
        } elseif ($sale?->invoice_number) {
            $buffer .= 'Factura:   '.$sale->invoice_number."\n";
        } else {
            $buffer .= "Origen:    CARTERA ANTERIOR\n";
        }

        $accountTypeLabel = match ($creditAccount?->type) {
            'layaway' => 'PLAN SEPARE',
            default => 'CREDITO / CARTERA',
        };
        $buffer .= "Modalidad: {$accountTypeLabel}\n";
        $buffer .= 'Medio Pago: '.strtoupper($payment->payment_method);
        if ($payment->reference) {
            $buffer .= ' (Ref: '.$this->cleanText($payment->reference).')';
        }
        $buffer .= "\n";
        $buffer .= $divider;

        if ($isUnifiedPayment && $customer) {
            $customerCreditAccounts = $customer->creditAccounts()->get();
            $totalAccount = (float) $customerCreditAccounts->sum('total_amount');
            $totalPaidAccum = (float) $customerCreditAccounts->sum('paid_amount');
            $newBalance = (float) $customerCreditAccounts->where('balance', '>', 0)->sum('balance');
            $previousBalance = $newBalance + (float) $payment->amount;
            $pendingCustomerInstallments = $customer->pendingInstallments()->with('creditAccount')->get();
            $nextCustomerInstallment = $pendingCustomerInstallments->first();
            $nextDueDate = $nextCustomerInstallment?->due_date;
            $nextInstallmentAmount = $nextDueDate
                ? (float) $pendingCustomerInstallments
                    ->filter(fn ($i) => $i->due_date?->toDateString() === $nextDueDate->toDateString())
                    ->sum('balance')
                : 0.0;
            $nextFrequencyLabel = $nextCustomerInstallment?->creditAccount?->frequencyLabel() ?? 'Quincenal';
        } else {
            $totalAccount = (float) ($creditAccount?->total_amount ?? $sale?->total ?? $payment->amount);
            $newBalance = (float) ($creditAccount?->balance ?? 0);
            $totalPaidAccum = (float) ($creditAccount?->paid_amount ?? $payment->amount);
            $previousBalance = $newBalance + (float) $payment->amount;
            $nextDueDate = $creditAccount?->next_due_date;
            $nextInstallmentAmount = (float) ($creditAccount?->installment_amount ?? 0);
            if ($customer && $nextDueDate) {
                $sameDateSum = (float) $customer->pendingInstallments()
                    ->whereDate('due_date', $nextDueDate->toDateString())
                    ->sum('balance');
                if ($sameDateSum > $nextInstallmentAmount) {
                    $nextInstallmentAmount = $sameDateSum;
                }
            }
            $nextFrequencyLabel = $creditAccount?->frequencyLabel() ?? 'Quincenal';
        }

        $buffer .= $this->formatColumns('VALOR TOTAL CUENTA:', '$'.number_format($totalAccount, 0, ',', '.'), $cols)."\n";
        $buffer .= $this->formatColumns('SALDO ANTERIOR:', '$'.number_format($previousBalance, 0, ',', '.'), $cols)."\n";
        $buffer .= $boldOn.$this->formatColumns('ABONO RECIBIDO:', '$'.number_format((float) $payment->amount, 0, ',', '.'), $cols).$boldOff."\n";
        $buffer .= $this->formatColumns('TOTAL ABONADO ACUM.:', '$'.number_format($totalPaidAccum, 0, ',', '.'), $cols)."\n";
        $buffer .= $divider;
        $buffer .= $boldOn.$this->formatColumns('NUEVO SALDO PENDIENTE:', '$'.number_format($newBalance, 0, ',', '.'), $cols).$boldOff."\n";

        if ($newBalance > 0 && ($nextInstallmentAmount > 0 || $nextDueDate)) {
            if ($nextInstallmentAmount > 0) {
                $buffer .= $this->formatColumns('PROXIMA CUOTA ('.strtoupper($nextFrequencyLabel).'):', '$'.number_format($nextInstallmentAmount, 0, ',', '.'), $cols)."\n";
            }
            if ($nextDueDate) {
                $buffer .= $this->formatColumns('FECHA PROX. COBRO:', $nextDueDate->format('d/m/Y'), $cols)."\n";
            }

            $paymentPlanRows = ($customer && ($isUnifiedPayment || $customer->activeCreditAccounts()->count() > 1))
                ? $customer->consolidatedPendingSchedule()
                : ($creditAccount ? $creditAccount->pendingSchedule() : []);

            if ($paymentPlanRows !== []) {
                $buffer .= $divider;
                $buffer .= $boldOn.'PROXIMAS CUOTAS PENDIENTES ('.count($paymentPlanRows)."):\n".$boldOff;
                foreach ($paymentPlanRows as $planRow) {
                    $left = '#'.$planRow['number'].' - '.$planRow['due_date']->format('d/m/Y');
                    $right = '$'.number_format($planRow['amount'], 0, ',', '.');
                    $buffer .= $this->formatColumns($left, $right, $cols)."\n";
                }
            }
        }

        if ($newBalance <= 0) {
            $buffer .= $alignCenter.$boldOn."*** CUENTA A PAZ Y SALVO ***\n".$boldOff.$alignLeft;
        }

        if ($payment->notes) {
            $buffer .= $divider;
            $buffer .= 'Nota: '.$this->cleanText($payment->notes)."\n";
        }

        $buffer .= $doubleDivider;

        $receiptCode = preg_replace('/[^A-Z0-9\-]/', '', strtoupper($payment->receipt_number)) ?: 'RC0001';
        $codeData = '{B'.$receiptCode;
        $buffer .= $alignCenter;
        $buffer .= $gs.'h'."\x40";
        $buffer .= $gs.'w'."\x02";
        $buffer .= $gs.'H'."\x02";
        $buffer .= $gs.'k'.chr(73).chr(strlen($codeData)).$codeData."\n\n";

        $footer = $this->cleanText((string) config('pos.store.footer_message', 'Gracias por tu abono en ELITE STORE'));
        $buffer .= $footer."\n";
        $buffer .= 'Impresora POS: '.config('pos.printer.model', 'T80A')." (80mm ESC/POS)\n\n\n";

        if (config('pos.printer.auto_cut', true)) {
            $buffer .= $gs.'V'.chr(66).chr(3);
        }

        return $buffer;
    }

    /**
     * Construye la secuencia binaria ESC/POS de 80mm (48 columnas) para la
     * impresora térmica T80A (USB / ESC/POS, 160mm/s), incluyendo código de
     * barras CODE128, corte automático y pulso opcional al cajón Audiotek.
     */
    public function buildSaleTicketEscPos(Sale $sale, bool $kickCashDrawer = false): string
    {
        $sale->loadMissing(['customer', 'user', 'items', 'payments', 'creditAccount.installments']);

        $cols = (int) config('pos.printer.columns', 48);
        $divider = str_repeat('-', $cols)."\n";
        $doubleDivider = str_repeat('=', $cols)."\n";

        $esc = "\x1B";
        $gs = "\x1D";

        $init = $esc.'@'; // Inicializar impresora T80A
        $alignCenter = $esc.'a'."\x01";
        $alignLeft = $esc.'a'."\x00";
        $boldOn = $esc.'E'."\x01";
        $boldOff = $esc.'E'."\x00";
        $doubleSizeOn = $gs.'!'."\x11";
        $normalSize = $gs.'!'."\x00";

        $buffer = $init;

        if ($kickCashDrawer) {
            $buffer .= $this->cashDrawer->getKickCommandBytes();
        }

        $storeName = 'ELITE';
        $tagline = $this->cleanText((string) config('pos.store.tagline', 'DIESEL - HUGO BOSS - OAKLEY'));
        $address = $this->cleanText((string) config('pos.store.address', ''));

        // Encabezado centrado
        $buffer .= $alignCenter;
        $buffer .= $boldOn.$doubleSizeOn.$storeName.$normalSize.$boldOff."\n";
        $buffer .= $tagline."\n";
        if ($address !== '') {
            $buffer .= $address."\n";
        }
        $buffer .= $doubleDivider;

        // Datos de la factura
        $buffer .= $alignLeft;
        $buffer .= $boldOn."FACTURA POS: {$sale->invoice_number}".$boldOff."\n";
        $buffer .= 'Fecha:    '.$sale->sold_at->format('d/m/Y H:i:s')."\n";
        $buffer .= 'Cajero:   '.$this->cleanText($sale->user?->name ?? 'Cajero Principal')."\n";
        $buffer .= 'Cliente:  '.$this->cleanText($sale->customer?->name ?? 'Cliente Mostrador')."\n";
        if ($sale->customer?->document_number) {
            $buffer .= 'Documento: '.$sale->customer->document_type.' '.$sale->customer->document_number."\n";
        }

        $saleTypeLabel = match ($sale->sale_type) {
            'credit' => 'CREDITO / FIADO',
            'layaway' => 'PLAN SEPARE',
            default => 'CONTADO',
        };
        $buffer .= "Modalidad: {$saleTypeLabel} (".strtoupper($sale->payment_method).")\n";
        $buffer .= $divider;

        // Encabezado de columnas (48 caracteres para papel 80mm)
        $buffer .= $boldOn.$this->formatColumns('CANT DESCRIPCION', 'SUBTOTAL', $cols).$boldOff."\n";
        $buffer .= $divider;

        foreach ($sale->items as $item) {
            $itemName = $this->cleanText($item->product_name);
            $qtyPrefix = $item->quantity.'x ';
            $itemGrossSubtotal = (float) $item->subtotal + (float) $item->discount_amount;
            $itemGrossUnitPrice = $item->quantity > 0
                ? round($itemGrossSubtotal / (int) $item->quantity, 2)
                : (float) $item->unit_price;
            $priceFormatted = '$'.number_format($itemGrossSubtotal, 0, ',', '.');

            $buffer .= $this->formatColumns($qtyPrefix.Str::limit($itemName, 30, ''), $priceFormatted, $cols)."\n";
            if ($item->barcode) {
                $buffer .= '   EAN: '.$item->barcode.' ($'.number_format($itemGrossUnitPrice, 0, ',', '.')." c/u)\n";
            }
            if ((float) $item->discount_amount > 0) {
                $buffer .= '   * Desc. articulo: -$'.number_format((float) $item->discount_amount, 0, ',', '.').' (Neto: $'.number_format((float) $item->subtotal, 0, ',', '.').")\n";
            }
        }

        $totalItemsQty = (int) $sale->items->sum('quantity');
        $itemsDiscountTotal = (float) $sale->items->sum('discount_amount');
        $generalDiscount = (float) $sale->discount_amount;
        $totalDiscountApplied = $itemsDiscountTotal + $generalDiscount;
        $grossTotal = (float) $sale->subtotal + $itemsDiscountTotal;
        $netSale = max(0, $grossTotal - $totalDiscountApplied);
        $generalDiscountPct = ((float) $sale->subtotal > 0 && $generalDiscount > 0)
            ? round(($generalDiscount / (float) $sale->subtotal) * 100, 1)
            : 0;
        $generalDiscountPctLabel = $generalDiscountPct > 0
            ? (fmod($generalDiscountPct, 1.0) === 0.0 ? (int) $generalDiscountPct : $generalDiscountPct).'%'
            : '';

        $buffer .= $divider;
        $buffer .= $boldOn.$this->formatColumns('TOTAL ITEMS', (string) $totalItemsQty, $cols).$boldOff."\n";
        $buffer .= $divider;
        $buffer .= $this->formatColumns('VENTA BRUTA', '$'.number_format($grossTotal, 0, ',', '.'), $cols)."\n";

        if ($totalDiscountApplied > 0) {
            $buffer .= $boldOn.$this->formatColumns('DESCUENTOS', '-$'.number_format($totalDiscountApplied, 0, ',', '.'), $cols).$boldOff."\n";
            if ($itemsDiscountTotal > 0 && $generalDiscount > 0) {
                $buffer .= $this->formatColumns('  * Promo articulos', '-$'.number_format($itemsDiscountTotal, 0, ',', '.'), $cols)."\n";
                $pctText = $generalDiscountPctLabel ? " ({$generalDiscountPctLabel})" : '';
                $buffer .= $this->formatColumns("  * Dcto factura{$pctText}", '-$'.number_format($generalDiscount, 0, ',', '.'), $cols)."\n";
            } elseif ($generalDiscount > 0 && $generalDiscountPctLabel) {
                $buffer .= $this->formatColumns("  * Dcto factura ({$generalDiscountPctLabel})", '-$'.number_format($generalDiscount, 0, ',', '.'), $cols)."\n";
            }
        }

        if ((float) $sale->tax_amount > 0) {
            $buffer .= $this->formatColumns('VENTA NETA', '$'.number_format($netSale, 0, ',', '.'), $cols)."\n";
            $buffer .= $this->formatColumns('IVA', '$'.number_format((float) $sale->tax_amount, 0, ',', '.'), $cols)."\n";
        }

        $buffer .= $boldOn.$this->formatColumns('TOTAL A PAGAR', '$'.number_format((float) $sale->total, 0, ',', '.'), $cols).$boldOff."\n";
        $buffer .= $divider;
        $buffer .= $this->formatColumns('VALOR RECIBIDO / ABONO:', '$'.number_format((float) $sale->amount_paid, 0, ',', '.'), $cols)."\n";

        if ($sale->payment_method === 'mixed' && $sale->payments->isNotEmpty()) {
            foreach ($sale->payments as $payPart) {
                $buffer .= $this->formatColumns('  * '.strtoupper($payPart->payment_method).':', '$'.number_format((float) $payPart->amount, 0, ',', '.'), $cols)."\n";
            }
        }

        if ((float) $sale->change_amount > 0) {
            $buffer .= $boldOn.$this->formatColumns('CAMBIO DEVUELTO:', '$'.number_format((float) $sale->change_amount, 0, ',', '.'), $cols).$boldOff."\n";
        }

        if ((float) $sale->balance_due > 0) {
            $buffer .= $boldOn.$this->formatColumns('SALDO PENDIENTE CARTERA:', '$'.number_format((float) $sale->balance_due, 0, ',', '.'), $cols).$boldOff."\n";
            if ($sale->creditAccount) {
                $freqLabel = strtoupper($sale->creditAccount->frequencyLabel());
                $accountPendingSchedule = $sale->creditAccount->pendingSchedule();
                $saleCustomer = $sale->customer;
                $useUnifiedPlan = false;
                $upcomingPlanRows = $accountPendingSchedule;

                if ($saleCustomer && $saleCustomer->activeCreditAccounts()->count() > 1) {
                    $accountDates = collect($accountPendingSchedule)->map(fn (array $r): string => $r['due_date']->toDateString())->all();
                    $otherPendingDates = $saleCustomer->pendingInstallments()
                        ->where('credit_account_id', '!=', $sale->creditAccount->id)
                        ->get(['due_date'])
                        ->map(fn ($i): ?string => $i->due_date?->toDateString())
                        ->filter()
                        ->all();

                    if (array_intersect($accountDates, $otherPendingDates) !== []) {
                        $useUnifiedPlan = true;
                        $upcomingPlanRows = $saleCustomer->consolidatedPendingSchedule();
                    }
                }

                $buffer .= $divider;
                $planTitle = $useUnifiedPlan ? "PLAN DE PAGOS UNIFICADO ({$freqLabel})" : "PLAN DE PAGOS ({$freqLabel})";
                $buffer .= $boldOn.$planTitle."\n".$boldOff;

                if ($useUnifiedPlan && $saleCustomer) {
                    $unifiedBal = (float) $saleCustomer->activeCreditAccounts()->sum('balance');
                    $buffer .= $this->formatColumns('SALDO TOTAL UNIFICADO:', '$'.number_format($unifiedBal, 0, ',', '.'), $cols)."\n";
                }

                if ($upcomingPlanRows !== []) {
                    foreach ($upcomingPlanRows as $planRow) {
                        $left = '#'.$planRow['number'].' - '.$planRow['due_date']->format('d/m/Y');
                        $right = '$'.number_format($planRow['amount'], 0, ',', '.');
                        $buffer .= $this->formatColumns($left, $right, $cols)."\n";
                    }
                } else {
                    $instCount = (int) $sale->creditAccount->installments_count;
                    $instAmount = (float) ($sale->creditAccount->installment_amount ?: ($sale->balance_due / max(1, $instCount)));
                    $buffer .= $this->formatColumns("PLAN ({$instCount} CUOTAS {$freqLabel}):", '$'.number_format($instAmount, 0, ',', '.').' c/u', $cols)."\n";
                    if ($sale->creditAccount->next_due_date) {
                        $buffer .= $this->formatColumns('PROXIMO COBRO:', $sale->creditAccount->next_due_date->format('d/m/Y'), $cols)."\n";
                    }
                }
            }
        }

        $buffer .= $doubleDivider;

        // Código de barras nativo ESC/POS (GS k 73 = CODE128)
        $invoiceCode = preg_replace('/[^A-Z0-9\-]/', '', strtoupper($sale->invoice_number)) ?: 'FAC0001';
        $codeData = '{B'.$invoiceCode;
        $buffer .= $alignCenter;
        $buffer .= $gs.'h'."\x40"; // Altura del barcode (64 dots)
        $buffer .= $gs.'w'."\x02"; // Ancho del módulo
        $buffer .= $gs.'H'."\x02"; // Imprimir texto HRI debajo del código
        $buffer .= $gs.'k'.chr(73).chr(strlen($codeData)).$codeData."\n\n";

        $footer = $this->cleanText((string) config('pos.store.footer_message', 'Gracias por tu compra en ELITE STORE'));
        $buffer .= $footer."\n";
        $buffer .= 'Impresora POS: '.config('pos.printer.model', 'T80A')." (80mm ESC/POS)\n\n\n";

        // Corte parcial de papel automático (GS V 66 3)
        if (config('pos.printer.auto_cut', true)) {
            $buffer .= $gs.'V'.chr(66).chr(3);
        }

        return $buffer;
    }

    /**
     * Genera un ticket de prueba de autodiagnóstico para la impresora T80A (80mm).
     */
    public function buildTestTicketEscPos(bool $kickCashDrawer = false): string
    {
        $cols = (int) config('pos.printer.columns', 48);
        $divider = str_repeat('-', $cols)."\n";
        $esc = "\x1B";
        $gs = "\x1D";

        $buffer = $esc.'@';
        if ($kickCashDrawer) {
            $buffer .= $this->cashDrawer->getKickCommandBytes();
        }

        $buffer .= $esc.'a'."\x01";
        $buffer .= $esc.'E'."\x01".$gs.'!'."\x11"."ELITE STORE\n".$gs.'!'."\x00".$esc.'E'."\x00";
        $buffer .= "TEST IMPRESORA TERMICA POS 80MM\n";
        $buffer .= $divider;
        $buffer .= $esc.'a'."\x00";
        $buffer .= 'Modelo:         '.config('pos.printer.model', 'T80A')."\n";
        $buffer .= 'Serial S/N:     '.config('pos.printer.serial_number', 'T80A-BU2306020566')."\n";
        $buffer .= 'Ancho Papel:    '.config('pos.printer.paper_width_mm', 80)."mm (48 cols)\n";
        $buffer .= "Velocidad:      160mm/s | Interfaz: USB\n";
        $buffer .= "Comandos:       ESC/POS + Auto-Cutter\n";
        $buffer .= "Cajon Monedero: Audiotek mkz-cajondineneg (RJ11)\n";
        $buffer .= 'Fecha Prueba:   '.now()->format('d/m/Y H:i:s')."\n";
        $buffer .= $divider;
        $buffer .= $esc.'a'."\x01"."ESTADO: CONECTADA Y OPERATIVA\n\n\n";

        if (config('pos.printer.auto_cut', true)) {
            $buffer .= $gs.'V'.chr(66).chr(3);
        }

        return $buffer;
    }

    /**
     * Envía los bytes ESC/POS a la impresora USB T80A compartida en Windows (\\localhost\T80A).
     *
     * @return array{printed: bool, share_name: string, message: string, raw_base64: string, command_bytes: list<int>}
     */
    public function sendRawToPrinter(string $escPosBytes, string $jobTitle = 'Ticket POS ELITE'): array
    {
        $shareName = trim((string) config('pos.printer.share_name', 'T80A'));
        $byteArray = array_values(unpack('C*', $escPosBytes) ?: []);

        if (! config('pos.printer.enabled', true) || PHP_OS_FAMILY !== 'Windows' || (bool) env('VERCEL', false)) {
            return [
                'printed' => false,
                'dispatched_raw' => false,
                'share_name' => $shareName,
                'message' => 'Impresión directa Windows omitida en entorno nube/no-Windows. Ticket 80mm disponible en navegador.',
                'raw_base64' => base64_encode($escPosBytes),
                'command_bytes' => $byteArray,
            ];
        }

        $dispatched = false;
        if ($shareName !== '') {
            $sharePath = str_starts_with($shareName, '\\\\')
                ? $shareName
                : '\\\\localhost\\'.$shareName;

            try {
                $written = @file_put_contents($sharePath, $escPosBytes);
                $dispatched = $written !== false;
            } catch (Throwable $e) {
                Log::warning("Aviso al enviar RAW a impresora T80A ({$sharePath}): ".$e->getMessage());
            }
        }

        Log::info('Impresión térmica T80A (80mm ESC/POS)', [
            'job' => $jobTitle,
            'share_name' => $shareName,
            'dispatched_raw' => $dispatched,
        ]);

        return [
            'printed' => true,
            'dispatched_raw' => $dispatched,
            'share_name' => $shareName,
            'message' => $dispatched
                ? "Ticket enviado en modo directo ESC/POS a la impresora T80A ({$shareName})."
                : 'Ticket 80mm generado. Listo para impresión en navegador o puerto USB.',
            'raw_base64' => base64_encode($escPosBytes),
            'command_bytes' => $byteArray,
        ];
    }

    protected function formatColumns(string $left, string $right, int $width = 48): string
    {
        $leftLen = strlen($left);
        $rightLen = strlen($right);
        $spaces = max(1, $width - $leftLen - $rightLen);

        return substr($left, 0, max(1, $width - $rightLen - 1)).str_repeat(' ', $spaces).$right;
    }

    protected function cleanText(string $text): string
    {
        return Str::ascii($text);
    }
}
