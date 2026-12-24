@extends('layouts.app')

@section('title', 'Informe Quincenal de Cobro — ELITE URBAN STORE')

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
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.45);">
            <i class="bi bi-calendar2-check-fill me-1"></i> GESTIÓN QUINCENAL DE CARTERA
        </span>
        <span class="badge rounded-pill px-3 py-2 bg-dark border border-secondary text-info font-mono">
            <i class="bi bi-calendar-range me-1"></i> {{ $startDateFormatted }} — {{ $endDateFormatted }}
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Informe Quincenal: ¿A Quién Cobrar?</h1>
@endsection

@section('actions')
    <button type="button" class="btn btn-outline-info btn-touch no-print" onclick="window.print()">
        <i class="bi bi-printer-fill"></i> Imprimir Lista de Cobro
    </button>
    <a href="{{ route('credits.index') }}" class="btn btn-outline-light btn-touch no-print">
        <i class="bi bi-wallet2"></i> Volver a Cartera
    </a>
@endsection

@section('content')
    @if (session('payment_receipt_url'))
        <div class="elite-card p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3 no-print"
             style="border-left: 5px solid #10b981; background: rgba(16, 185, 129, 0.12);">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-printer-fill fs-3 text-success"></i>
                <div>
                    <div class="fw-bolder text-white">Tiquete de Abono {{ session('payment_receipt_number') }} listo para impresión (80mm)</div>
                    <small class="text-secondary">Se envió la orden ESC/POS a la impresora térmica T80A. También puedes abrir o reimprimir el comprobante.</small>
                </div>
            </div>
            <a href="{{ session('payment_receipt_url') }}" target="_blank" class="btn btn-success btn-touch fw-bold" style="background: #10b981; border: none; color: #042f2e;">
                <i class="bi bi-receipt"></i> Imprimir / Ver Tiquete 80mm
            </a>
        </div>
    @endif

    <!-- Filtros por Rango de Fechas + Atajos de Quincena -->
    <div class="elite-card p-3 p-md-4 mb-4 no-print" style="border-left: 5px solid #f59e0b;">
        <form action="{{ route('credits.collection-report') }}" method="GET" id="collectionFilterForm">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                <div class="fw-bold text-white">
                    <i class="bi bi-calendar3-range text-warning me-1"></i> Selecciona el rango de fechas o la quincena a cobrar:
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-bold"
                            onclick="setCollectionPreset('currentFortnight')">
                        Quincena Actual
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-bold"
                            onclick="setCollectionPreset('firstFortnight')">
                        1.ª Quincena (01 al 15)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-bold"
                            onclick="setCollectionPreset('secondFortnight')">
                        2.ª Quincena (16 al Fin de Mes)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setCollectionPreset('next15Days')">
                        Próximos 15 Días
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold"
                            onclick="setCollectionPreset('thisMonth')">
                        Todo Este Mes
                    </button>
                </div>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Fecha Desde</label>
                    <input type="date" name="start_date" id="colStartDate" value="{{ $startDate }}"
                           class="form-control form-control-touch font-mono" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Fecha Hasta</label>
                    <input type="date" name="end_date" id="colEndDate" value="{{ $endDate }}"
                           class="form-control form-control-touch font-mono" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Frecuencia</label>
                    <select name="billing_frequency" class="form-select form-select-touch">
                        <option value="">Quincenal + Mensual</option>
                        <option value="biweekly" @selected($frequency === 'biweekly')>📅 Solo Quincenal</option>
                        <option value="monthly" @selected($frequency === 'monthly')>🗓️ Solo Mensual</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Mora Anterior</label>
                    <select name="include_overdue" class="form-select form-select-touch">
                        <option value="1" @selected($includeOverdue)>Incluir Vencidas</option>
                        <option value="0" @selected(! $includeOverdue)>Solo del Rango</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small text-secondary fw-bold">Cliente / Cédula</label>
                    <input type="text" name="search" value="{{ $search }}"
                           class="form-control form-control-touch"
                           placeholder="Buscar cliente...">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-warning btn-touch flex-grow-1 text-dark fw-bolder">
                        <i class="bi bi-funnel-fill"></i> Generar
                    </button>
                    <a href="{{ route('credits.collection-report') }}" class="btn btn-outline-secondary btn-touch" title="Restablecer">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- KPIs de Recaudo Esperado en el Rango -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #f59e0b;">
                <span class="text-uppercase small fw-bold text-warning">Programado en el Rango</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">${{ number_format($totalScheduledInRange, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    <strong class="text-light">{{ $scheduledInstallments->count() }}</strong> cuota(s) entre {{ $startDateFormatted }} y {{ $endDateFormatted }}
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #e11d48;">
                <span class="text-uppercase small fw-bold text-danger">Mora de Quincenas Anteriores</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">${{ number_format($totalOverdueBeforeRange, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    <strong class="text-light">{{ $overdueInstallments->count() }}</strong> cuota(s) vencidas antes del {{ $startDateFormatted }}
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #10b981;">
                <span class="text-uppercase small fw-bold text-success">Total a Cobrar en Planilla</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">${{ number_format($totalExpectedCollection, 0, ',', '.') }}</h2>
                <div class="small text-secondary">
                    Suma de cuotas del período + mora incluida
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #8b5cf6;">
                <span class="text-uppercase small fw-bold" style="color: #c4b5fd;">Clientes por Contactar</span>
                <h2 class="fw-bolder text-white font-mono mt-1 mb-1">{{ $uniqueCustomersCount }} cliente(s)</h2>
                <div class="small text-secondary">
                    Con compromisos de pago activos en este corte
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla Principal: Cronograma Detallado de Cuotas a Cobrar -->
    <div class="elite-card p-4 mb-4" style="border-top: 4px solid #f59e0b;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-bolder text-white mb-0">
                    <i class="bi bi-list-check text-warning me-2"></i>Planilla Detallada de Cobro ({{ $allInstallmentsToCollect->count() }} cuotas)
                </h5>
                <small class="text-secondary">
                    Clientes y valores de cuota programados para cobrar entre el <strong>{{ $startDateFormatted }}</strong> y el <strong>{{ $endDateFormatted }}</strong>
                </small>
            </div>
            <span class="badge bg-warning text-dark fs-6 font-mono px-3 py-2 fw-bolder">
                Total Planilla: ${{ number_format($totalExpectedCollection, 0, ',', '.') }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small text-uppercase">
                        <th>Fecha Programada</th>
                        <th>Cliente & Contacto</th>
                        <th>Referencia Personal</th>
                        <th>Factura / Concepto</th>
                        <th>Cuota / Frecuencia</th>
                        <th class="text-end">Valor Cuota a Cobrar</th>
                        <th class="text-end">Saldo Total Cuenta</th>
                        <th class="text-end no-print">Acciones de Cobro</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($allInstallmentsToCollect as $installment)
                        @php
                            $account = $installment->creditAccount;
                            $customer = $installment->customer;
                            $isBeforeRange = $installment->due_date->lt(\Carbon\Carbon::parse($startDate)->startOfDay());
                            $isOverdueToday = $installment->due_date->lt(today());
                            $cleanPhone = preg_replace('/[^0-9]/', '', (string) ($customer?->phone ?? ''));
                            if (strlen($cleanPhone) === 10) {
                                $cleanPhone = '57'.$cleanPhone;
                            }
                            $waMessage = rawurlencode(
                                "Hola {$customer?->name}, te saludamos de *ELITE URBAN STORE*. Te recordamos tu cuota #{$installment->installment_number}/{$account?->installments_count} por valor de *$".number_format($installment->balance, 0, ',', '.')."* programada para el *{$installment->due_date->format('d/m/Y')}*. ¡Gracias por tu puntualidad!"
                            );
                        @endphp
                        <tr>
                            <td>
                                <div class="font-mono fw-bolder {{ $isOverdueToday ? 'text-danger' : 'text-info' }}">
                                    <i class="bi bi-calendar-event me-1"></i>{{ $installment->due_date->format('d/m/Y') }}
                                </div>
                                @if ($isBeforeRange)
                                    <span class="badge bg-danger font-mono">MORA ANTERIOR</span>
                                @elseif ($isOverdueToday)
                                    <span class="badge bg-danger bg-opacity-75 font-mono">VENCIDA</span>
                                @elseif ($installment->due_date->isToday())
                                    <span class="badge bg-warning text-dark font-mono">COBRAR HOY</span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-25 text-light font-mono">PROGRAMADA</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bolder text-white">{{ $customer?->name }}</div>
                                <div class="small text-secondary font-mono">
                                    {{ $customer?->document_type }} {{ $customer?->document_number }}
                                    @if ($customer?->phone)
                                        • <i class="bi bi-telephone text-success"></i> {{ $customer->phone }}
                                    @endif
                                </div>
                            </td>
                            <td class="small">
                                @if ($customer?->personal_reference_name || $customer?->personal_reference_phone)
                                    <div class="text-light">{{ $customer->personal_reference_name ?? 'Referencia' }}</div>
                                    <div class="font-mono text-secondary">{{ $customer->personal_reference_phone }}</div>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                @if ($account?->sale)
                                    <span class="font-mono fw-bold text-info">{{ $account->sale->invoice_number }}</span>
                                    <div class="small text-secondary">
                                        {{ $account->sale->items->pluck('product_name')->take(2)->join(', ') }}
                                    </div>
                                @else
                                    <span class="badge bg-secondary bg-opacity-25 text-light font-mono">CARTERA ANTERIOR</span>
                                    <div class="small text-secondary">{{ $account?->notes }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $account?->billing_frequency === 'biweekly' ? 'bg-warning text-dark' : 'bg-info text-dark' }} fw-bold">
                                    {{ strtoupper($account?->frequencyLabel() ?? 'Quincenal') }}
                                </span>
                                <div class="small font-mono text-light mt-1">
                                    Cuota <strong>#{{ $installment->installment_number }}</strong> de {{ $account?->installments_count }}
                                </div>
                            </td>
                            <td class="text-end">
                                <span class="fs-5 fw-bolder font-mono text-warning">
                                    ${{ number_format($installment->balance, 0, ',', '.') }}
                                </span>
                                @if ($installment->paid_amount > 0)
                                    <div class="small text-success font-mono">
                                        (Abonó ${{ number_format($installment->paid_amount, 0, ',', '.') }})
                                    </div>
                                @endif
                            </td>
                            <td class="text-end font-mono text-secondary">
                                ${{ number_format($account?->balance ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="text-end no-print">
                                <div class="d-flex justify-content-end gap-2">
                                    @if ($cleanPhone)
                                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ $waMessage }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-success rounded-3 px-2 py-2"
                                           title="Enviar recordatorio por WhatsApp">
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                    @endif
                                    @if ($account && $account->balance > 0)
                                        <button type="button"
                                                class="btn btn-sm btn-warning text-dark fw-bolder rounded-3 px-3 py-2"
                                                data-bs-toggle="modal"
                                                data-bs-target="#collectModal{{ $installment->id }}">
                                            <i class="bi bi-cash-coin"></i> Cobrar
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        <!-- Modal Rápido para Registrar el Cobro de la Cuota desde el Informe -->
                        @if ($account && $account->balance > 0)
                            <div class="modal fade no-print" id="collectModal{{ $installment->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <form action="{{ route('credits.payments.store', $account) }}" method="POST" class="modal-content elite-card border-warning">
                                        @csrf
                                        <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                                        <div class="modal-header border-secondary border-opacity-25">
                                            <h5 class="modal-title fw-bold text-white">
                                                <i class="bi bi-cash-coin text-warning me-2"></i>Cobrar Cuota #{{ $installment->installment_number }} — {{ $customer?->name }}
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <div class="p-3 rounded-4 text-center" style="background: rgba(245, 158, 11, 0.12);">
                                                        <small class="text-secondary d-block">VALOR CUOTA #{{ $installment->installment_number }}</small>
                                                        <span class="fs-4 fw-bolder text-warning font-mono">${{ number_format($installment->balance, 0, ',', '.') }}</span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="p-3 rounded-4 text-center" style="background: #111520;">
                                                        <small class="text-secondary d-block">DEUDA TOTAL CUENTA</small>
                                                        <span class="fs-4 fw-bolder text-light font-mono">${{ number_format($account->balance, 0, ',', '.') }}</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small text-secondary fw-bold">Valor Recibido ($)</label>
                                                <input type="number" name="amount"
                                                       class="form-control form-control-touch font-mono fs-4 fw-bolder text-success"
                                                       value="{{ round($installment->balance) }}"
                                                       min="100" max="{{ $account->balance }}" step="1" required>
                                            </div>

                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <label class="form-label small text-secondary fw-bold">Medio de Pago</label>
                                                    <select name="payment_method" class="form-select form-select-touch" required>
                                                        <option value="cash">💵 Efectivo</option>
                                                        <option value="nequi">📱 Nequi</option>
                                                        <option value="daviplata">📲 Daviplata</option>
                                                        <option value="transfer">🏦 Transferencia</option>
                                                        <option value="card">💳 Tarjeta</option>
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small text-secondary fw-bold">Referencia / Comprobante</label>
                                                    <input type="text" name="reference" class="form-control form-control-touch font-mono" placeholder="Opcional">
                                                </div>
                                            </div>

                                            <div>
                                                <label class="form-label small text-secondary fw-bold">Observación</label>
                                                <input type="text" name="notes" class="form-control form-control-touch"
                                                       value="Pago cuota #{{ $installment->installment_number }}/{{ $account->installments_count }} ({{ strtolower($account->frequencyLabel()) }})">
                                            </div>
                                        </div>
                                        <div class="modal-footer border-secondary border-opacity-25">
                                            <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                                            <button type="submit" class="btn btn-warning btn-touch text-dark fw-bolder">Confirmar Recibo de Caja</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">
                                <i class="bi bi-check2-all display-6 d-block mb-2 text-success"></i>
                                No hay cuotas pendientes programadas para cobrar en este rango de fechas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($allInstallmentsToCollect->isNotEmpty())
                    <tfoot>
                        <tr class="border-top border-secondary">
                            <th colspan="5" class="text-end text-secondary">TOTAL A RECAUDAR EN EL CORTE:</th>
                            <th class="text-end font-mono text-warning fs-5">${{ number_format($totalExpectedCollection, 0, ',', '.') }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- Resumen Consolidado por Cliente -->
    @if ($customersSummary->isNotEmpty())
        <div class="elite-card p-4" style="border-top: 4px solid #8b5cf6;">
            <h5 class="fw-bolder text-white mb-3">
                <i class="bi bi-people-fill me-2" style="color: #c4b5fd;"></i>Resumen Consolidado por Cliente ({{ $uniqueCustomersCount }})
            </h5>
            <div class="row g-3">
                @foreach ($customersSummary as $summary)
                    @php
                        $cust = $summary['customer'];
                        $maxUnifiedPay = max((float) $summary['total_to_collect'], (float) ($summary['customer_total_balance'] ?? $summary['total_to_collect']));
                    @endphp
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="p-3 rounded-4 h-100 d-flex flex-column justify-content-between" style="background: #111520; border: 1px solid rgba(255,255,255,0.08);">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong class="text-white">{{ $cust?->name }}</strong>
                                    <span class="badge bg-warning text-dark font-mono">{{ $summary['installments_count'] }} fecha(s)</span>
                                </div>
                                <div class="small text-secondary font-mono mb-2">
                                    {{ $cust?->document_type }} {{ $cust?->document_number }} • Tel: {{ $cust?->phone ?? 'N/A' }}
                                </div>
                            </div>
                            <div class="pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="small text-secondary d-block">Total a cobrarle:</span>
                                    <span class="fs-5 fw-bolder font-mono text-warning">${{ number_format($summary['total_to_collect'], 0, ',', '.') }}</span>
                                </div>
                                @if ($cust && $summary['total_to_collect'] > 0)
                                    <button type="button"
                                            class="btn btn-sm btn-warning text-dark fw-bolder rounded-3 px-3 py-2 no-print"
                                            data-bs-toggle="modal"
                                            data-bs-target="#unifiedCollectModal{{ $cust->id }}"
                                            title="Registrar un único abono FIFO para todas las cuotas del cliente">
                                        <i class="bi bi-cash-coin me-1"></i> Cobrar Unificado
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($cust && $summary['total_to_collect'] > 0)
                        <div class="modal fade no-print" id="unifiedCollectModal{{ $cust->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <form action="{{ route('credits.customers.payments.store', $cust) }}" method="POST" class="modal-content elite-card border-warning">
                                    @csrf
                                    <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                                    <div class="modal-header border-secondary border-opacity-25">
                                        <h5 class="modal-title fw-bold text-white">
                                            <i class="bi bi-cash-coin text-warning me-2"></i>Cobro Unificado — {{ $cust->name }}
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <div class="p-3 rounded-4 text-center" style="background: rgba(245, 158, 11, 0.12);">
                                                    <small class="text-secondary d-block">TOTAL DEL CORTE</small>
                                                    <span class="fs-4 fw-bolder text-warning font-mono">${{ number_format($summary['total_to_collect'], 0, ',', '.') }}</span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="p-3 rounded-4 text-center" style="background: #111520;">
                                                    <small class="text-secondary d-block">SALDO TOTAL CARTERA</small>
                                                    <span class="fs-4 fw-bolder text-light font-mono">${{ number_format($maxUnifiedPay, 0, ',', '.') }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small text-secondary fw-bold">Valor Recibido ($)</label>
                                            <input type="number" name="amount"
                                                   class="form-control form-control-touch font-mono fs-4 fw-bolder text-success"
                                                   value="{{ round($summary['total_to_collect']) }}"
                                                   min="100" max="{{ $maxUnifiedPay }}" step="1" required>
                                        </div>

                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <label class="form-label small text-secondary fw-bold">Medio de Pago</label>
                                                <select name="payment_method" class="form-select form-select-touch" required>
                                                    <option value="cash">💵 Efectivo</option>
                                                    <option value="nequi">📱 Nequi</option>
                                                    <option value="daviplata">📲 Daviplata</option>
                                                    <option value="transfer">🏦 Transferencia</option>
                                                    <option value="card">💳 Tarjeta</option>
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small text-secondary fw-bold">Referencia / Comprobante</label>
                                                <input type="text" name="reference" class="form-control form-control-touch font-mono" placeholder="Opcional">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="form-label small text-secondary fw-bold">Observación</label>
                                            <input type="text" name="notes" class="form-control form-control-touch"
                                                   value="Cobro unificado informe {{ $startDateFormatted }} - {{ $endDateFormatted }}">
                                        </div>
                                    </div>
                                    <div class="modal-footer border-secondary border-opacity-25">
                                        <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-warning btn-touch text-dark fw-bolder">Confirmar Recibo Unificado</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function setCollectionPreset(preset) {
        const now = new Date();
        const fmt = window.EliteClientClock
            ? window.EliteClientClock.formatDate
            : (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

        let start = new Date(now.getTime());
        let end = new Date(now.getTime());

        if (preset === 'currentFortnight') {
            if (now.getDate() <= 15) {
                start = new Date(now.getFullYear(), now.getMonth(), 1);
                end = new Date(now.getFullYear(), now.getMonth(), 15);
            } else {
                start = new Date(now.getFullYear(), now.getMonth(), 16);
                end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            }
        } else if (preset === 'firstFortnight') {
            start = new Date(now.getFullYear(), now.getMonth(), 1);
            end = new Date(now.getFullYear(), now.getMonth(), 15);
        } else if (preset === 'secondFortnight') {
            start = new Date(now.getFullYear(), now.getMonth(), 16);
            end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        } else if (preset === 'next15Days') {
            end.setDate(end.getDate() + 15);
        } else if (preset === 'thisMonth') {
            start = new Date(now.getFullYear(), now.getMonth(), 1);
            end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        }

        document.getElementById('colStartDate').value = fmt(start);
        document.getElementById('colEndDate').value = fmt(end);
        document.getElementById('collectionFilterForm').submit();
    }
</script>
@if (session('payment_receipt_url'))
    <script>
        window.addEventListener('load', function () {
            window.open(@json(session('payment_receipt_url')), '_blank', 'width=420,height=720');
        });
    </script>
@endif
@endpush
