<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo de Abono {{ $payment->receipt_number }} — ELITE (T80A 80mm)</title>
    <style>
        /* Configuración exacta para rollo térmico de 80mm en impresora T80A */
        @page {
            size: 80mm auto;
            margin: 0mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            background-color: #111520;
            color: #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px;
        }

        .receipt-80mm {
            width: 76mm;
            max-width: 76mm;
            background: #fff;
            color: #000;
            padding: 4mm 3mm;
            font-size: 12px;
            line-height: 1.35;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.5);
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: 700; }

        .logo-box {
            text-align: center;
            margin-bottom: 6px;
        }

        .logo-box img {
            width: 58px;
            height: 58px;
            object-fit: cover;
            border-radius: 8px;
            filter: grayscale(100%) contrast(150%);
        }

        .store-title {
            font-size: 16px;
            font-weight: 900;
            letter-spacing: 1px;
        }

        .receipt-badge {
            display: inline-block;
            border: 1.5px solid #000;
            padding: 2px 8px;
            font-weight: 900;
            font-size: 12px;
            margin: 4px 0;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .double-divider {
            border-top: 2px solid #000;
            margin: 6px 0;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th {
            text-align: left;
            border-bottom: 1px dashed #000;
            padding-bottom: 3px;
            font-size: 11px;
        }

        .items-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 11px;
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            margin: 3px 0;
        }

        .totals-row.grand-total {
            font-size: 14px;
            font-weight: 900;
            padding: 4px 0;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            margin: 5px 0;
        }

        .barcode-visual {
            margin: 8px auto 4px auto;
            text-align: center;
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
        }

        .barcode-bars {
            display: inline-block;
            height: 36px;
            width: 85%;
            background: repeating-linear-gradient(
                90deg,
                #000,
                #000 2px,
                #fff 2px,
                #fff 4px,
                #000 4px,
                #000 5px,
                #fff 5px,
                #fff 8px
            );
        }

        .no-print-toolbar {
            width: 76mm;
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
        }

        .btn-action {
            flex: 1;
            padding: 12px 10px;
            border: none;
            border-radius: 10px;
            font-weight: 800;
            cursor: pointer;
            font-size: 13px;
            text-align: center;
            text-decoration: none;
        }

        .btn-print { background: #f59e0b; color: #1c1917; }
        .btn-close-win { background: #334155; color: #fff; }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print-toolbar {
                display: none !important;
            }
            .receipt-80mm {
                width: 76mm;
                max-width: 76mm;
                box-shadow: none;
                padding: 1mm 2mm;
            }
        }
    </style>
</head>
<body>
    @php
        $creditAccount = $payment->creditAccount;
        $customer = $payment->customer ?? $creditAccount?->customer;
        $isUnifiedPayment = $payment->sale_id === null && str_starts_with((string) $payment->notes, 'Abono unificado');
        $sale = $isUnifiedPayment ? null : ($payment->sale ?? $creditAccount?->sale);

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
    @endphp

    <div class="no-print-toolbar">
        <button type="button" class="btn-action btn-print" onclick="window.print()">
            🖨️ Imprimir T80A (80mm)
        </button>
        <a href="{{ route('credits.index') }}" class="btn-action btn-close-win" onclick="if (window.opener) { window.close(); return false; }">
            Volver / Cerrar
        </a>
    </div>

    <div class="receipt-80mm">
        <div class="logo-box">
            <img src="{{ asset('images/logo-elite.jpg') }}" alt="ELITE">
            <div class="store-title">ELITE</div>
            <div style="font-size: 10px;">{{ config('pos.store.tagline', 'DIESEL • HUGO BOSS • OAKLEY') }}</div>
            @if (config('pos.store.address'))
                <div style="font-size: 11px;">{{ config('pos.store.address') }}</div>
            @endif
            <div class="receipt-badge">COMPROBANTE DE ABONO</div>
        </div>

        <div class="double-divider"></div>

        <div>
            <div class="fw-bold">RECIBO CAJA: {{ $payment->receipt_number }}</div>
            <div>Fecha: {{ ($payment->paid_at ?? now())->format('d/m/Y H:i:s') }}</div>
            <div>Cajero: {{ $payment->user?->name ?? 'Cajero Principal' }}</div>
            <div>Cliente: {{ $customer?->name ?? 'Cliente Cartera' }}</div>
            @if ($customer?->document_number)
                <div>Documento: {{ $customer->document_type }} {{ $customer->document_number }}</div>
            @endif
            @if ($isUnifiedPayment)
                <div>Origen: <strong>CARTERA UNIFICADA</strong></div>
            @elseif ($sale?->invoice_number)
                <div>Factura Origen: <strong>{{ $sale->invoice_number }}</strong></div>
            @else
                <div>Origen: <strong>CARTERA ANTERIOR</strong></div>
            @endif
            <div>
                Modalidad:
                <strong>
                    @if ($creditAccount?->type === 'layaway')
                        PLAN SEPARE
                    @else
                        CRÉDITO / CARTERA
                    @endif
                </strong>
            </div>
            <div>
                Medio de Pago: <strong>{{ strtoupper($payment->payment_method) }}</strong>
                @if ($payment->reference)
                    ({{ $payment->reference }})
                @endif
            </div>
        </div>

        @if ($sale && $sale->items->isNotEmpty())
            <div class="divider"></div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>ARTÍCULOS DE LA CUENTA</th>
                        <th class="text-right">VALOR</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td>{{ $item->quantity }}x {{ $item->product_name }}</td>
                            <td class="text-right">${{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="divider"></div>

        <div class="totals-row">
            <span>VALOR TOTAL CUENTA:</span>
            <span>${{ number_format($totalAccount, 0, ',', '.') }}</span>
        </div>

        <div class="totals-row">
            <span>SALDO ANTERIOR:</span>
            <span>${{ number_format($previousBalance, 0, ',', '.') }}</span>
        </div>

        <div class="totals-row grand-total">
            <span>ABONO RECIBIDO:</span>
            <span>${{ number_format($payment->amount, 0, ',', '.') }}</span>
        </div>

        <div class="totals-row">
            <span>TOTAL ABONADO ACUM.:</span>
            <span>${{ number_format($totalPaidAccum, 0, ',', '.') }}</span>
        </div>

        <div class="totals-row fw-bold" style="font-size: 13px; margin-top: 4px;">
            <span>NUEVO SALDO PENDIENTE:</span>
            <span>${{ number_format($newBalance, 0, ',', '.') }}</span>
        </div>

        @if ($newBalance > 0 && ($nextInstallmentAmount > 0 || $nextDueDate))
            @php
                $paymentPlanRows = ($customer && ($isUnifiedPayment || $customer->activeCreditAccounts()->count() > 1))
                    ? $customer->consolidatedPendingSchedule()
                    : ($creditAccount ? $creditAccount->pendingSchedule() : []);
            @endphp
            <div style="font-size: 11px; margin: 4px 0; padding: 4px 0; border-top: 1px dotted #000;">
                <div class="totals-row">
                    <span>FRECUENCIA:</span>
                    <span>{{ strtoupper($nextFrequencyLabel) }}</span>
                </div>
                @if ($nextInstallmentAmount > 0)
                    <div class="totals-row">
                        <span>PROXIMA CUOTA:</span>
                        <span class="fw-bold">${{ number_format($nextInstallmentAmount, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ($nextDueDate)
                    <div class="totals-row">
                        <span>FECHA PROX. COBRO:</span>
                        <span class="fw-bold">{{ $nextDueDate->format('d/m/Y') }}</span>
                    </div>
                @endif
                @if (! empty($paymentPlanRows))
                    <div class="fw-bold" style="margin-top: 4px; padding-top: 3px; border-top: 1px dotted #000;">
                        PROXIMAS CUOTAS PENDIENTES ({{ count($paymentPlanRows) }}):
                    </div>
                    @foreach ($paymentPlanRows as $planRow)
                        <div class="totals-row" style="font-size: 11px;">
                            <span>#{{ $planRow['number'] }} — {{ $planRow['due_date']->format('d/m/Y') }}</span>
                            <span class="fw-bold">${{ number_format($planRow['amount'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                @endif
            </div>
        @endif

        @if ($newBalance <= 0)
            <div class="text-center fw-bold" style="margin-top: 6px; padding: 3px; border: 1px dashed #000;">
                *** CUENTA A PAZ Y SALVO ***
            </div>
        @endif

        @if ($payment->notes)
            <div class="divider"></div>
            <div style="font-size: 11px;">
                <strong>Obs:</strong> {{ $payment->notes }}
            </div>
        @endif

        <div class="barcode-visual">
            <div class="barcode-bars"></div>
            <div style="font-size: 11px; font-weight: bold;">*{{ $payment->receipt_number }}*</div>
        </div>

        <div class="divider"></div>

        <div class="text-center" style="font-size: 10px;">
            <div>{{ config('pos.store.footer_message', 'Gracias por tu abono en ELITE STORE') }}</div>
            <div style="margin-top: 3px;">Thermal Printer {{ config('pos.printer.model', 'T80A') }} — 80mm ESC/POS</div>
        </div>
    </div>

    @if (request()->boolean('autoprint', true))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () {
                    window.print();
                }, 250);
            });
        </script>
    @endif
</body>
</html>
