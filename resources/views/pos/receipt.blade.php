<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket POS {{ $sale->invoice_number }} — ELITE (T80A 80mm)</title>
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
            padding: 3px 0;
            vertical-align: top;
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            margin: 2px 0;
        }

        .totals-row.grand-total {
            font-size: 15px;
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

        .btn-print { background: #10b981; color: #022c22; }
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

    <div class="no-print-toolbar">
        <button type="button" class="btn-action btn-print" onclick="window.print()">
            🖨️ Imprimir T80A (80mm)
        </button>
        <button type="button" class="btn-action btn-close-win" onclick="window.close()">
            Cerrar
        </button>
    </div>

    <div class="receipt-80mm">
        <div class="logo-box">
            <img src="{{ asset('images/logo-elite.jpg') }}" alt="ELITE">
            <div class="store-title">ELITE</div>
            <div style="font-size: 10px;">{{ config('pos.store.tagline', 'DIESEL • HUGO BOSS • OAKLEY') }}</div>
            @if (config('pos.store.address'))
                <div style="font-size: 11px;">{{ config('pos.store.address') }}</div>
            @endif
        </div>

        <div class="double-divider"></div>

        <div>
            <div class="fw-bold">FACTURA POS: {{ $sale->invoice_number }}</div>
            <div>Fecha: {{ $sale->sold_at->format('d/m/Y H:i:s') }}</div>
            <div>Cajero: {{ $sale->user?->name ?? 'Cajero Principal' }}</div>
            <div>Cliente: {{ $sale->customer?->name ?? 'Cliente Mostrador' }}</div>
            @if ($sale->customer?->document_number)
                <div>Documento: {{ $sale->customer->document_type }} {{ $sale->customer->document_number }}</div>
            @endif
            <div>
                Modalidad:
                <strong>
                    @if ($sale->sale_type === 'credit')
                        CRÉDITO / FIADO
                    @elseif ($sale->sale_type === 'layaway')
                        PLAN SEPARE
                    @else
                        CONTADO
                    @endif
                </strong>
                ({{ strtoupper($sale->payment_method) }})
            </div>
        </div>

        <div class="divider"></div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>CANT / ARTÍCULO</th>
                    <th class="text-right">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $item)
                    @php
                        $itemGrossSubtotal = (float) $item->subtotal + (float) $item->discount_amount;
                        $itemGrossUnitPrice = $item->quantity > 0
                            ? round($itemGrossSubtotal / (int) $item->quantity, 2)
                            : (float) $item->unit_price;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $item->quantity }}x {{ $item->product_name }}</div>
                            <div style="font-size: 10px;">
                                EAN: {{ $item->barcode }} • ${{ number_format($itemGrossUnitPrice, 0, ',', '.') }} c/u
                            </div>
                            @if ((float) $item->discount_amount > 0)
                                <div style="font-size: 10px; font-weight: bold;">
                                    * Desc. artículo: -${{ number_format($item->discount_amount, 0, ',', '.') }} (Neto: ${{ number_format($item->subtotal, 0, ',', '.') }})
                                </div>
                            @endif
                        </td>
                        <td class="text-right fw-bold">
                            ${{ number_format($itemGrossSubtotal, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="divider"></div>

        @php
            $totalItemsQty = (int) $sale->items->sum('quantity');
            $itemsDiscountTotal = (float) $sale->items->sum('discount_amount');
            $generalDiscount = (float) $sale->discount_amount;
            $totalDiscountApplied = $itemsDiscountTotal + $generalDiscount;
            $grossTotal = (float) $sale->subtotal + $itemsDiscountTotal;
            $netSale = max(0, $grossTotal - $totalDiscountApplied);
            $generalDiscountPct = ($sale->subtotal > 0 && $generalDiscount > 0)
                ? round(($generalDiscount / (float) $sale->subtotal) * 100, 1)
                : 0;
            $generalDiscountPctLabel = $generalDiscountPct > 0
                ? (fmod($generalDiscountPct, 1.0) === 0.0 ? (int) $generalDiscountPct : $generalDiscountPct).'%'
                : '';
        @endphp

        <div class="totals-row fw-bold">
            <span>TOTAL ITEMS</span>
            <span>{{ $totalItemsQty }}</span>
        </div>

        <div class="divider"></div>

        <div class="totals-row">
            <span>VENTA BRUTA</span>
            <span>${{ number_format($grossTotal, 0, ',', '.') }}</span>
        </div>

        @if ($totalDiscountApplied > 0)
            <div class="totals-row fw-bold">
                <span>DESCUENTOS</span>
                <span>-${{ number_format($totalDiscountApplied, 0, ',', '.') }}</span>
            </div>
            @if ($itemsDiscountTotal > 0 && $generalDiscount > 0)
                <div class="totals-row" style="font-size: 10px;">
                    <span>&nbsp;&nbsp;• Promo artículos</span>
                    <span>-${{ number_format($itemsDiscountTotal, 0, ',', '.') }}</span>
                </div>
                <div class="totals-row" style="font-size: 10px;">
                    <span>&nbsp;&nbsp;• Dcto factura{{ $generalDiscountPctLabel ? " ({$generalDiscountPctLabel})" : '' }}</span>
                    <span>-${{ number_format($generalDiscount, 0, ',', '.') }}</span>
                </div>
            @elseif ($generalDiscount > 0 && $generalDiscountPctLabel)
                <div class="totals-row" style="font-size: 10px;">
                    <span>&nbsp;&nbsp;• Dcto factura ({{ $generalDiscountPctLabel }})</span>
                    <span>-${{ number_format($generalDiscount, 0, ',', '.') }}</span>
                </div>
            @endif
        @endif

        @if ((float) $sale->tax_amount > 0)
            <div class="totals-row">
                <span>VENTA NETA</span>
                <span>${{ number_format($netSale, 0, ',', '.') }}</span>
            </div>
            <div class="totals-row">
                <span>IVA</span>
                <span>${{ number_format($sale->tax_amount, 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="totals-row grand-total">
            <span>TOTAL A PAGAR</span>
            <span>${{ number_format($sale->total, 0, ',', '.') }}</span>
        </div>

        <div class="totals-row">
            <span>RECIBIDO / ABONO:</span>
            <span>${{ number_format($sale->amount_paid, 0, ',', '.') }}</span>
        </div>

        @if ($sale->payment_method === 'mixed' && $sale->payments->isNotEmpty())
            <div style="font-size: 11px; margin: 3px 0; padding: 3px 0; border-top: 1px dotted #000;">
                <div class="fw-bold">DESGLOSE PAGO MIXTO:</div>
                @foreach ($sale->payments as $payPart)
                    <div class="totals-row">
                        <span>• {{ strtoupper($payPart->payment_method) }}:</span>
                        <span>${{ number_format($payPart->amount, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($sale->change_amount > 0)
            <div class="totals-row fw-bold">
                <span>CAMBIO DEVUELTO:</span>
                <span>${{ number_format($sale->change_amount, 0, ',', '.') }}</span>
            </div>
        @endif

        @if ($sale->balance_due > 0)
            <div class="totals-row fw-bold">
                <span>SALDO CARTERA:</span>
                <span>${{ number_format($sale->balance_due, 0, ',', '.') }}</span>
            </div>
            @if ($sale->creditAccount)
                @php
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
                @endphp
                <div style="font-size: 11px; margin: 4px 0; padding: 4px 0; border-top: 1px dotted #000;">
                    <div class="fw-bold" style="margin-bottom: 3px;">
                        {{ $useUnifiedPlan ? 'PLAN DE PAGOS UNIFICADO' : 'PLAN DE PAGOS' }} ({{ strtoupper($sale->creditAccount->frequencyLabel()) }})
                    </div>
                    @if ($useUnifiedPlan && $saleCustomer)
                        <div class="totals-row" style="font-size: 10px; margin-bottom: 2px;">
                            <span>SALDO TOTAL UNIFICADO:</span>
                            <span class="fw-bold">${{ number_format((float) $saleCustomer->activeCreditAccounts()->sum('balance'), 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if (! empty($upcomingPlanRows))
                        <div class="totals-row fw-bold" style="font-size: 10px; border-bottom: 1px dotted #000; padding-bottom: 2px; margin-bottom: 2px;">
                            <span>CUOTA / FECHA</span>
                            <span>VALOR</span>
                        </div>
                        @foreach ($upcomingPlanRows as $planRow)
                            <div class="totals-row" style="font-size: 11px;">
                                <span>#{{ $planRow['number'] }} — {{ $planRow['due_date']->format('d/m/Y') }}</span>
                                <span class="fw-bold">${{ number_format($planRow['amount'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    @else
                        <div class="totals-row">
                            <span>VALOR CUOTA:</span>
                            <span class="fw-bold">${{ number_format($sale->creditAccount->installment_amount ?? ($sale->balance_due / max(1, $sale->creditAccount->installments_count)), 0, ',', '.') }}</span>
                        </div>
                        @if ($sale->creditAccount->next_due_date)
                            <div class="totals-row">
                                <span>PROXIMO PAGO:</span>
                                <span class="fw-bold">{{ $sale->creditAccount->next_due_date->format('d/m/Y') }}</span>
                            </div>
                        @endif
                    @endif
                </div>
            @endif
        @endif

        <div class="barcode-visual">
            <div class="barcode-bars"></div>
            <div style="font-size: 11px; font-weight: bold;">*{{ $sale->invoice_number }}*</div>
        </div>

        <div class="divider"></div>

        <div class="text-center" style="font-size: 10px;">
            <div>{{ config('pos.store.footer_message') }}</div>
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
