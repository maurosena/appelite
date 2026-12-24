@extends('layouts.app')

@section('title', 'Reporte de Ventas y Abonos de Cartera — ELITE URBAN STORE')

@push('styles')
<style>
    @media print {
        .floating-sidebar,
        .floating-nav-trigger,
        .no-print {
            display: none !important;
        }
        .app-main-wrapper {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        body {
            background: #0b0d13 !important;
        }
    }
</style>
@endpush

@section('header')
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.45);">
            <i class="bi bi-bar-chart-line-fill me-1"></i> REPORTE FINANCIERO & ARQUEO
        </span>
        <span class="badge rounded-pill px-3 py-2 bg-dark border border-secondary text-warning font-mono">
            <i class="bi bi-calendar-range me-1"></i> {{ $startDateFormatted }} — {{ $endDateFormatted }}
        </span>
        @if ($selectedUser)
            <span class="badge rounded-pill px-3 py-2" style="background: rgba(139, 92, 246, 0.22); color: #c4b5fd; border: 1px solid rgba(139, 92, 246, 0.5);">
                <i class="bi bi-person-badge-fill me-1"></i> Vendedor: {{ $selectedUser->name }} ({{ $selectedUser->username }})
            </span>
        @endif
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Reporte de Ventas y Abonos de Cartera</h1>
@endsection

@section('actions')
    <button type="button" class="btn btn-outline-light btn-touch no-print" onclick="window.print()">
        <i class="bi bi-printer-fill text-info"></i> Imprimir Reporte
    </button>
@endsection

@section('content')
    <!-- Filtro por Rango de Fechas Cualquiera + Botones Rápidos -->
    <div class="elite-card p-3 p-md-4 mb-4 no-print" style="border-left: 5px solid #10b981;">
        <form action="{{ route('reports.index') }}" method="GET" id="reportFilterForm">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                <div class="fw-bold text-white">
                    <i class="bi bi-calendar3-range text-success me-1"></i> Selecciona cualquier rango de fechas:
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setClientReportPreset('today')">
                        Hoy
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setClientReportPreset('yesterday')">
                        Ayer
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setClientReportPreset('last7')">
                        Últimos 7 Días
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setClientReportPreset('thisMonth')">
                        Este Mes
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setClientReportPreset('lastMonth')">
                        Mes Anterior
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setClientReportPreset('thisYear')">
                        Todo el Año
                    </button>
                </div>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Fecha Inicial (Desde)</label>
                    <input type="date" name="start_date" id="reportStartDate" value="{{ $startDate }}"
                           class="form-control form-control-touch font-mono" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Fecha Final (Hasta)</label>
                    <input type="date" name="end_date" id="reportEndDate" value="{{ $endDate }}"
                           class="form-control form-control-touch font-mono" required>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small text-info fw-bold">Usuario / Vendedor</label>
                    <select name="user_id" class="form-select form-select-touch fw-bold">
                        <option value="">Todos los usuarios</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected($selectedUserId === $u->id)>
                                {{ $u->name }} ({{ strtoupper($u->role) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Modalidad</label>
                    <select name="sale_type" class="form-select form-select-touch">
                        <option value="">Todas</option>
                        <option value="cash" @selected($saleType === 'cash')>Contado</option>
                        <option value="credit" @selected($saleType === 'credit')>Crédito / Fiado</option>
                        <option value="layaway" @selected($saleType === 'layaway')>Plan Separe</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Medio de Pago</label>
                    <select name="payment_method" class="form-select form-select-touch">
                        <option value="">Todos los medios</option>
                        <option value="cash" @selected($paymentMethod === 'cash')>💵 Efectivo</option>
                        <option value="nequi" @selected($paymentMethod === 'nequi')>📱 Nequi</option>
                        <option value="daviplata" @selected($paymentMethod === 'daviplata')>📲 Daviplata</option>
                        <option value="transfer" @selected($paymentMethod === 'transfer')>🏦 Transferencia</option>
                        <option value="card" @selected($paymentMethod === 'card')>💳 Tarjeta</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-touch flex-grow-1 fw-bold" style="background: #10b981; border: none; color: #042f2e;">
                        <i class="bi bi-funnel-fill"></i> Consultar
                    </button>
                    <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-touch" title="Restablecer filtros">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Tarjetas KPI del Rango Seleccionado -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #10b981;">
                <span class="text-uppercase small fw-bold text-success">Total Ventas Facturadas</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">${{ number_format($totalSalesAmount, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    <span class="text-light fw-bold">{{ $totalSalesCount }}</span> facturas
                    • Contado: <span class="font-mono text-success">${{ number_format($cashSalesAmount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #f59e0b;">
                <span class="text-uppercase small fw-bold text-warning">Abonos de Cartera Recibidos</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">${{ number_format($totalCreditPaymentsAmount, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    <span class="text-light fw-bold">{{ $totalCreditPaymentsCount }}</span> recibos de caja (Crédito / Separe)
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #06b6d4;">
                <span class="text-uppercase small fw-bold text-info">Recaudo Total en Caja</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">${{ number_format($totalCashFlowInPeriod, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    Ventas de contado + iniciales + abonos de cartera
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #e11d48;">
                <span class="text-uppercase small fw-bold text-danger">Valor Total de Cartera</span>
                <h2 class="fw-bolder text-warning font-mono mt-1 mb-1">${{ number_format($totalPortfolioBalance, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    <span class="text-light fw-bold">{{ $totalPortfolioCustomersCount }}</span> cliente(s) •
                    <span class="text-light fw-bold">{{ $totalPortfolioAccountsCount }}</span> cuenta(s) activas
                    <a href="{{ route('credits.index') }}" class="text-warning text-decoration-none fw-bold ms-1 no-print">Ver →</a>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #8b5cf6;">
                <span class="text-uppercase small fw-bold" style="color: #c4b5fd;">Utilidad Bruta / Cartera Nueva</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">${{ number_format($estimatedGrossProfit, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    Saldo fiado en el rango: <span class="font-mono text-warning">${{ number_format($newPortfolioGenerated, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Desglose de Ingresos por Medio de Pago en el Rango -->
    <div class="elite-card p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bolder text-white mb-0">
                    <i class="bi bi-cash-stack text-info me-2"></i>Arqueo por Medio de Pago ({{ $startDateFormatted }} al {{ $endDateFormatted }})
                </h5>
                <small class="text-secondary">Suma consolidada de ventas de contado y abonos de cartera recibidos por cada canal</small>
            </div>
        </div>
        <div class="row g-2">
            @foreach ($breakdownByMethod as $methodKey => $methodData)
                <div class="col-6 col-md-4 col-xl">
                    <div class="p-3 rounded-4 h-100" style="background: #111520; border: 1px solid rgba(255,255,255,0.07);">
                        <div class="small text-secondary fw-bold text-uppercase">{{ $methodData['label'] }}</div>
                        <div class="fs-4 fw-bolder text-white font-mono my-1">${{ number_format($methodData['total'], 0, ',', '.') }}</div>
                        <div class="small text-secondary font-mono" style="font-size: 0.75rem;">
                            Ventas: ${{ number_format($methodData['sales_paid'], 0, ',', '.') }}<br>
                            Abonos: ${{ number_format($methodData['credit_abonos'], 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Resumen de Ventas y Abonos por Usuario / Vendedor en el Rango -->
    @if ($salesByUser->isNotEmpty())
        <div class="elite-card p-3 p-md-4 mb-4" style="border-top: 4px solid #8b5cf6;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bolder text-white mb-0">
                        <i class="bi bi-person-badge-fill me-2" style="color: #c4b5fd;"></i>Ventas y Abonos por Usuario ({{ $startDateFormatted }} al {{ $endDateFormatted }})
                    </h5>
                    <small class="text-secondary">Valor vendido y abonos de cartera registrados por cada usuario del sistema</small>
                </div>
                @if ($selectedUser)
                    <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate, 'sale_type' => $saleType, 'payment_method' => $paymentMethod]) }}"
                       class="btn btn-sm btn-outline-light rounded-pill px-3 fw-bold no-print">
                        <i class="bi bi-people me-1"></i> Ver todos los usuarios
                    </a>
                @endif
            </div>
            <div class="row g-3">
                @foreach ($salesByUser as $sellerStat)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="p-3 rounded-4 h-100 d-flex flex-column justify-content-between"
                             style="background: #111520; border: 1px solid {{ $selectedUserId === $sellerStat['user_id'] ? 'rgba(139, 92, 246, 0.7)' : 'rgba(255,255,255,0.08)' }};">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <div class="fw-bolder text-white">{{ $sellerStat['name'] }}</div>
                                        <div class="small text-secondary font-mono">
                                            <span class="badge {{ $sellerStat['role'] === 'admin' ? 'bg-danger' : 'bg-success text-dark' }}" style="font-size: 0.65rem;">
                                                {{ strtoupper($sellerStat['role']) }}
                                            </span>
                                            @if ($sellerStat['username'])
                                                {{ '@'.$sellerStat['username'] }}
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-dark border border-secondary font-mono d-block mb-1">{{ $sellerStat['sales_count'] }} venta(s)</span>
                                        <span class="badge bg-warning bg-opacity-25 text-warning border border-warning font-mono d-block">{{ $sellerStat['abonos_count'] }} abono(s)</span>
                                    </div>
                                </div>
                                <div class="row g-2 my-2">
                                    <div class="col-6">
                                        <div class="small text-secondary">Ventas</div>
                                        <div class="fs-5 fw-bolder text-success font-mono">
                                            ${{ number_format($sellerStat['total_sold'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="small text-secondary">Abonos Cartera</div>
                                        <div class="fs-5 fw-bolder text-warning font-mono">
                                            ${{ number_format($sellerStat['abonos_collected'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                </div>
                                <div class="small text-secondary font-mono">
                                    Contado: <span class="text-light">${{ number_format($sellerStat['cash_sold'], 0, ',', '.') }}</span>
                                    • Crédito: <span class="text-warning">${{ number_format($sellerStat['credit_sold'], 0, ',', '.') }}</span>
                                </div>
                            </div>
                            @if ($selectedUserId !== $sellerStat['user_id'])
                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25 no-print">
                                    <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $sellerStat['user_id'], 'sale_type' => $saleType, 'payment_method' => $paymentMethod]) }}"
                                       class="btn btn-sm btn-outline-info w-100 rounded-3 fw-bold">
                                        <i class="bi bi-funnel me-1"></i> Filtrar movimientos de {{ $sellerStat['name'] }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Tablas Especializadas: Ventas del Período y Abonos de Cartera del Período -->
    <div class="row g-4">
        <!-- Tabla 1: Ventas Registradas en el Rango -->
        <div class="col-12">
            <div class="elite-card p-4" style="border-top: 4px solid #10b981;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bolder text-white mb-0">
                            <i class="bi bi-receipt-cutoff text-success me-2"></i>1. Ventas Facturadas en el Rango ({{ $totalSalesCount }})
                        </h5>
                        <small class="text-secondary">Facturas emitidas entre el {{ $startDateFormatted }} y el {{ $endDateFormatted }}</small>
                    </div>
                    <span class="badge bg-success bg-opacity-25 text-success border border-success fs-6 font-mono px-3 py-2">
                        Total Facturado: ${{ number_format($totalSalesAmount, 0, ',', '.') }}
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-secondary small text-uppercase">
                                <th>Factura</th>
                                <th>Fecha / Hora</th>
                                <th>Vendedor</th>
                                <th>Cliente</th>
                                <th>Artículos Vendidos</th>
                                <th>Modalidad</th>
                                <th>Medio Pago</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Pagado</th>
                                <th class="text-end">Saldo</th>
                                <th class="text-end no-print">Ticket</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sales as $sale)
                                <tr>
                                    <td class="font-mono fw-bolder text-info">{{ $sale->invoice_number }}</td>
                                    <td class="small text-secondary font-mono">{{ $sale->sold_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <div class="fw-bold text-white small">{{ $sale->user?->name ?? 'Sin usuario' }}</div>
                                        @if ($sale->user?->username)
                                            <small class="font-mono text-info" style="font-size: 0.72rem;">{{ '@'.$sale->user->username }}</small>
                                        @endif
                                    </td>
                                    <td class="fw-semibold">{{ $sale->customer?->name ?? 'Cliente Mostrador' }}</td>
                                    <td>
                                        @foreach ($sale->items as $item)
                                            <div class="small">
                                                <span class="badge bg-secondary font-mono">{{ $item->quantity }}x</span>
                                                {{ $item->product_name }}
                                            </div>
                                        @endforeach
                                    </td>
                                    <td>
                                        @if ($sale->sale_type === 'cash')
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success">Contado</span>
                                        @elseif ($sale->sale_type === 'credit')
                                            <span class="badge bg-warning bg-opacity-25 text-warning border border-warning">Crédito</span>
                                        @else
                                            <span class="badge bg-info bg-opacity-25 text-info border border-info">Plan Separe</span>
                                        @endif
                                    </td>
                                    <td class="font-mono small text-uppercase text-secondary">{{ $sale->payment_method }}</td>
                                    <td class="text-end font-mono fw-bolder">${{ number_format($sale->total, 0, ',', '.') }}</td>
                                    <td class="text-end font-mono text-success">${{ number_format($sale->amount_paid, 0, ',', '.') }}</td>
                                    <td class="text-end font-mono">
                                        @if ($sale->balance_due > 0)
                                            <span class="text-warning fw-bold">${{ number_format($sale->balance_due, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-secondary">$0</span>
                                        @endif
                                    </td>
                                    <td class="text-end no-print">
                                        <a href="{{ route('pos.receipt.show', $sale) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-info rounded-3 px-2 py-1 font-mono">
                                            <i class="bi bi-printer"></i> 80mm
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-secondary py-4">
                                        No se registraron ventas con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($sales->isNotEmpty())
                            <tfoot>
                                <tr class="border-top border-secondary">
                                    <th colspan="7" class="text-end text-secondary">TOTALES DEL PERÍODO:</th>
                                    <th class="text-end font-mono text-white fs-6">${{ number_format($totalSalesAmount, 0, ',', '.') }}</th>
                                    <th class="text-end font-mono text-success fs-6">${{ number_format($sales->sum('amount_paid'), 0, ',', '.') }}</th>
                                    <th class="text-end font-mono text-warning fs-6">${{ number_format($newPortfolioGenerated, 0, ',', '.') }}</th>
                                    <th class="no-print"></th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <!-- Tabla 2: Abonos de Cartera / Recibos de Caja en el Rango -->
        <div class="col-12">
            <div class="elite-card p-4" style="border-top: 4px solid #f59e0b;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bolder text-white mb-0">
                            <i class="bi bi-wallet2 text-warning me-2"></i>2. Abonos de Cartera y Plan Separe en el Rango ({{ $totalCreditPaymentsCount }})
                        </h5>
                        <small class="text-secondary">Recibos de caja y abonos registrados entre el {{ $startDateFormatted }} y el {{ $endDateFormatted }}</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-warning bg-opacity-25 text-warning border border-warning fs-6 font-mono px-3 py-2">
                            Total Abonos Cartera: ${{ number_format($totalCreditPaymentsAmount, 0, ',', '.') }}
                        </span>
                        <a href="{{ route('credits.payments.index', array_filter(['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $selectedUserId, 'payment_method' => $paymentMethod])) }}"
                           class="btn btn-sm btn-outline-warning rounded-3 fw-bold no-print">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Historial Completo
                        </a>
                    </div>
                </div>

                @if ($abonosByUser->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach ($abonosByUser as $abonoUser)
                            <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate, 'user_id' => $abonoUser['user_id'], 'sale_type' => $saleType, 'payment_method' => $paymentMethod]) }}"
                               class="text-decoration-none px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2 small"
                               style="background: #111520; border: 1px solid {{ $selectedUserId === $abonoUser['user_id'] ? 'rgba(245, 158, 11, 0.7)' : 'rgba(255,255,255,0.08)' }};">
                                <i class="bi bi-person-check-fill text-warning"></i>
                                <span class="fw-bold text-white">{{ $abonoUser['name'] }}</span>
                                <span class="badge bg-dark border border-secondary font-mono">{{ $abonoUser['abonos_count'] }}</span>
                                <span class="font-mono fw-bolder text-warning">${{ number_format($abonoUser['total_collected'], 0, ',', '.') }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-secondary small text-uppercase">
                                <th>Recibo N°</th>
                                <th>Fecha / Hora</th>
                                <th>Registró</th>
                                <th>Cliente</th>
                                <th>Factura Origen</th>
                                <th>Tipo Cuenta</th>
                                <th>Medio Pago</th>
                                <th>Referencia / Nota</th>
                                <th class="text-end">Valor Abonado</th>
                                <th class="text-end">Saldo Restante Cuenta</th>
                                <th class="text-end no-print">Comprobante</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($creditPayments as $payment)
                                <tr>
                                    <td class="font-mono fw-bolder text-warning">{{ $payment->receipt_number }}</td>
                                    <td class="small text-secondary font-mono">{{ ($payment->paid_at ?? $payment->created_at)->format('d/m/Y H:i') }}</td>
                                    <td class="small">
                                        <div class="fw-bold text-white">{{ $payment->user?->name ?? 'Sistema' }}</div>
                                        @if ($payment->user?->username)
                                            <small class="font-mono text-info" style="font-size: 0.72rem;">{{ '@'.$payment->user->username }}</small>
                                        @endif
                                    </td>
                                    <td class="fw-semibold">{{ $payment->customer?->name ?? 'Cliente Cartera' }}</td>
                                    <td class="font-mono text-info">{{ $payment->sale?->invoice_number ?? $payment->creditAccount?->sale?->invoice_number ?? 'N/A' }}</td>
                                    <td>
                                        @if ($payment->creditAccount?->type === 'layaway')
                                            <span class="badge bg-info bg-opacity-25 text-info border border-info">Plan Separe</span>
                                        @else
                                            <span class="badge bg-warning bg-opacity-25 text-warning border border-warning">Crédito / Fiado</span>
                                        @endif
                                    </td>
                                    <td class="font-mono small text-uppercase text-light">{{ $payment->payment_method }}</td>
                                    <td class="small text-secondary">
                                        @if ($payment->reference)
                                            <span class="font-mono text-info">[{{ $payment->reference }}]</span>
                                        @endif
                                        {{ $payment->notes }}
                                    </td>
                                    <td class="text-end font-mono fw-bolder text-success">+${{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    <td class="text-end font-mono">
                                        @if (($payment->creditAccount?->balance ?? 0) > 0)
                                            <span class="text-warning">${{ number_format($payment->creditAccount->balance, 0, ',', '.') }}</span>
                                        @else
                                            <span class="badge bg-success">PAZ Y SALVO</span>
                                        @endif
                                    </td>
                                    <td class="text-end no-print">
                                        <a href="{{ route('credits.payments.receipt', ['payment' => $payment->id, 'autoprint' => 1]) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-warning rounded-3 px-2 py-1 font-mono">
                                            <i class="bi bi-printer"></i> 80mm
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-secondary py-4">
                                        No se registraron abonos de cartera con los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($creditPayments->isNotEmpty())
                            <tfoot>
                                <tr class="border-top border-secondary">
                                    <th colspan="8" class="text-end text-secondary">TOTAL ABONOS RECAUDADOS EN EL PERÍODO:</th>
                                    <th class="text-end font-mono text-success fs-6">+${{ number_format($totalCreditPaymentsAmount, 0, ',', '.') }}</th>
                                    <th colspan="2"></th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function setReportRange(start, end) {
        document.getElementById('reportStartDate').value = start;
        document.getElementById('reportEndDate').value = end;
        document.getElementById('reportFilterForm').submit();
    }

    function setClientReportPreset(preset) {
        const now = new Date();
        const fmt = window.EliteClientClock
            ? window.EliteClientClock.formatDate
            : (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

        let start = new Date(now.getTime());
        let end = new Date(now.getTime());

        if (preset === 'today') {
            // start y end son hoy en el equipo cliente
        } else if (preset === 'yesterday') {
            start.setDate(start.getDate() - 1);
            end.setDate(end.getDate() - 1);
        } else if (preset === 'last7') {
            start.setDate(start.getDate() - 6);
        } else if (preset === 'thisMonth') {
            start = new Date(now.getFullYear(), now.getMonth(), 1);
        } else if (preset === 'lastMonth') {
            start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            end = new Date(now.getFullYear(), now.getMonth(), 0);
        } else if (preset === 'thisYear') {
            start = new Date(now.getFullYear(), 0, 1);
        }

        setReportRange(fmt(start), fmt(end));
    }
</script>
@endpush
