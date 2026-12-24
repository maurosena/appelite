@extends('layouts.app')

@section('title', 'Cartera y Créditos — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.45);">
            <i class="bi bi-wallet2 me-1"></i> CARTERA UNIFICADA POR CLIENTE & PLAN SEPARE
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Gestión de Créditos y Abonos</h1>
@endsection

@section('actions')
    @if (! auth()->user() || auth()->user()->isAdmin())
        <a href="{{ route('credits.payments.index') }}" class="btn btn-outline-warning btn-touch fw-bold">
            <i class="bi bi-cash-coin"></i> Historial de Abonos
        </a>
    @endif
    <a href="{{ route('credits.collection-report') }}" class="btn btn-info btn-touch text-dark fw-bolder shadow">
        <i class="bi bi-calendar2-check-fill"></i> Informe Quincenal: ¿A Quién Cobrar?
    </a>
    <button type="button" class="btn btn-warning btn-touch text-dark fw-bolder shadow"
            data-bs-toggle="modal" data-bs-target="#createLegacyCreditModal">
        <i class="bi bi-folder-plus"></i> Cargar Cartera Anterior
    </button>
    <a href="{{ route('customers.index') }}" class="btn btn-outline-light btn-touch">
        <i class="bi bi-people-fill"></i> Ver Clientes & Cupos
    </a>
@endsection

@section('content')
    @if (session('payment_receipt_url'))
        <div class="elite-card p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3"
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

    <!-- Indicadores de Cartera (Contexto Ámbar / Esmeralda / Rojo) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #f59e0b;">
                <span class="text-uppercase small fw-bold text-warning">Total Cartera por Cobrar</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">${{ number_format($totalReceivable, 0, ',', '.') }}</h3>
                <small class="text-secondary">Saldo pendiente consolidado en créditos y separe</small>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #10b981;">
                <span class="text-uppercase small fw-bold text-success">Recaudos de Cartera (Mes)</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">${{ number_format($totalCollectedThisMonth, 0, ',', '.') }}</h3>
                <small class="text-secondary">Abonos recibidos este mes</small>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #e11d48;">
                <span class="text-uppercase small fw-bold text-danger">Clientes con Cuota Vencida</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">{{ $overdueCount }} cliente(s)</h3>
                <small class="text-secondary">Con próxima fecha de cuota superada</small>
            </div>
        </div>
    </div>

    <!-- Barra de Búsqueda Touch -->
    <div class="elite-card p-3 mb-4" style="border-left: 5px solid #f59e0b;">
        <form action="{{ route('credits.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control form-control-touch"
                       placeholder="Buscar por nombre o cédula del cliente...">
            </div>
            <div class="col-6 col-md-2">
                <select name="type" class="form-select form-select-touch">
                    <option value="">Crédito + Separe</option>
                    <option value="credit" @selected(request('type') === 'credit')>Solo Créditos (Fiado)</option>
                    <option value="layaway" @selected(request('type') === 'layaway')>Solo Plan Separe</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="frequency" class="form-select form-select-touch">
                    <option value="">Quincenal + Mensual</option>
                    <option value="biweekly" @selected(request('frequency') === 'biweekly')>📅 Quincenal</option>
                    <option value="monthly" @selected(request('frequency') === 'monthly')>🗓️ Mensual</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-touch">
                    <option value="">Todos los estados</option>
                    <option value="active" @selected(request('status') === 'active')>Activos con Saldo</option>
                    <option value="paid" @selected(request('status') === 'paid')>Pagados</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <button type="submit" class="btn btn-warning btn-touch w-100 text-dark fw-bold">
                    <i class="bi bi-search"></i> Buscar
                </button>
            </div>
        </form>
    </div>

    <!-- Tarjetas de Cartera Unificada por Cliente -->
    <div class="row g-3">
        @forelse ($customerPortfolios as $portfolio)
            @php
                $customer = $portfolio->customer;
                $activeAccounts = $portfolio->active_accounts;
                $scopeAccounts = $portfolio->accounts;
                $progress = $portfolio->total_amount > 0
                    ? min(100, round(($portfolio->paid_amount / $portfolio->total_amount) * 100))
                    : 100;
                $isOverdue = $portfolio->is_overdue;
                $activeCount = $activeAccounts->count();
                $timelineGrouped = $portfolio->timeline_grouped ?? collect();
                $totalInstallmentsInTimeline = $timelineGrouped->count();
                $nextInstallmentIndex = $portfolio->next_group
                    ? ($timelineGrouped->search(fn ($g) => $g->date_key === $portfolio->next_group->date_key) + 1)
                    : 1;
                $primaryFreq = $portfolio->frequencies->count() === 1
                    ? ($portfolio->frequencies->first() === 'biweekly' ? 'Quincenal' : 'Mensual')
                    : 'Mixta (Quincenal/Mensual)';
            @endphp
            <div class="col-12 col-lg-6">
                <div class="elite-card p-4 h-100 d-flex flex-column justify-content-between"
                     style="border-top: 4px solid {{ $portfolio->balance <= 0 ? '#10b981' : ($isOverdue ? '#e11d48' : '#f59e0b') }};">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    @if ($portfolio->types->contains('credit'))
                                        <span class="badge bg-warning bg-opacity-25 text-warning border border-warning">CRÉDITO / FIADO</span>
                                    @endif
                                    @if ($portfolio->types->contains('layaway'))
                                        <span class="badge bg-info bg-opacity-25 text-info border border-info">PLAN SEPARE</span>
                                    @endif
                                    @if ($activeCount > 1)
                                        <span class="badge bg-primary bg-opacity-25 text-info border border-info fw-bold">
                                            <i class="bi bi-layers-fill me-1"></i>{{ $activeCount }} COMPRAS UNIFICADAS
                                        </span>
                                    @elseif ($scopeAccounts->first()?->sale)
                                        <span class="font-mono small text-secondary">{{ $scopeAccounts->first()->sale->invoice_number }}</span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary font-mono">CARTERA ANTERIOR</span>
                                    @endif
                                    <span class="badge bg-dark border border-secondary text-light">
                                        <i class="bi bi-calendar2-week text-warning me-1"></i>{{ strtoupper($primaryFreq) }}
                                    </span>
                                </div>
                                <h5 class="fw-bolder text-white mb-0">{{ $customer?->name }}</h5>
                                <small class="text-secondary">
                                    <i class="bi bi-person-vcard"></i> {{ $customer?->document_number }}
                                    • <i class="bi bi-telephone"></i> {{ $customer?->phone ?? 'Sin teléfono' }}
                                </small>
                            </div>
                            <div class="text-end">
                                <span class="small text-secondary d-block">{{ $activeCount > 1 ? 'SALDO UNIFICADO' : 'SALDO PENDIENTE' }}</span>
                                <span class="fs-4 fw-bolder font-mono {{ $portfolio->balance > 0 ? 'text-warning' : 'text-success' }}">
                                    ${{ number_format($portfolio->balance, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <!-- Tarjeta de Próxima Cuota y Línea de Tiempo Unificada -->
                        @if ($portfolio->balance > 0)
                            <div class="p-3 rounded-4 mb-3"
                                 style="background: {{ $isOverdue ? 'rgba(225, 29, 72, 0.14)' : 'rgba(245, 158, 11, 0.12)' }}; border: 1px solid {{ $isOverdue ? 'rgba(225, 29, 72, 0.4)' : 'rgba(245, 158, 11, 0.35)' }};">
                                <div class="row g-2 align-items-center">
                                    <div class="col-6">
                                        <span class="small text-secondary d-block">
                                            PRÓXIMA FECHA DE COBRO
                                            @if ($totalInstallmentsInTimeline > 0)
                                                (Cuota #{{ $nextInstallmentIndex }}/{{ $totalInstallmentsInTimeline }})
                                            @endif
                                        </span>
                                        <span class="fs-5 fw-bolder font-mono {{ $isOverdue ? 'text-danger' : 'text-info' }}">
                                            <i class="bi bi-calendar-event me-1"></i>{{ $portfolio->next_due_date ? $portfolio->next_due_date->format('d/m/Y') : 'Sin fecha' }}
                                        </span>
                                        @if ($isOverdue)
                                            <span class="badge bg-danger ms-1">EN MORA</span>
                                        @endif
                                    </div>
                                    <div class="col-6 text-end">
                                        <span class="small text-secondary d-block">VALOR PRÓXIMA CUOTA</span>
                                        <span class="fs-4 fw-bolder font-mono text-warning">
                                            ${{ number_format($portfolio->next_installment_amount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>

                                @if ($timelineGrouped->isNotEmpty())
                                    <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                                        <div class="small text-secondary fw-bold mb-1">
                                            {{ $activeCount > 1 ? 'Cronograma Unificado de Cuotas:' : 'Proyección de Cuotas:' }}
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($timelineGrouped as $idx => $group)
                                                <span class="badge font-mono {{ $group->is_paid ? 'bg-success bg-opacity-25 text-success border border-success' : ($group->is_overdue ? 'bg-danger bg-opacity-25 text-danger border border-danger' : 'bg-dark text-light border border-secondary') }}"
                                                      title="{{ $group->breakdown }}">
                                                    #{{ $idx + 1 }}: {{ $group->due_date ? $group->due_date->format('d/m/y') : 'S/F' }}
                                                    (${{ number_format($group->amount, 0, ',', '.') }})
                                                    @if ($group->segments_count > 1)
                                                        <i class="bi bi-layers-fill text-info ms-1"></i>
                                                    @endif
                                                    @if ($group->is_paid)
                                                        ✓
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- Barra de Progreso Consolidada -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-secondary">Abonado: <strong class="text-success font-mono">${{ number_format($portfolio->paid_amount, 0, ',', '.') }}</strong></span>
                                <span class="text-secondary">Total: <strong class="text-white font-mono">${{ number_format($portfolio->total_amount, 0, ',', '.') }}</strong> ({{ $progress }}%)</span>
                            </div>
                            <div class="progress rounded-pill" style="height: 10px; background: #111520;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        <!-- Detalle de Compras / Facturas incluidas en la Cartera del Cliente -->
                        @if ($activeAccounts->isNotEmpty())
                            <div class="p-2 px-3 rounded-3 mb-3" style="background: #111520; border: 1px solid rgba(255,255,255,0.06);">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small text-secondary fw-bold">
                                        Compras activas en esta cartera ({{ $activeCount }}):
                                    </span>
                                    @if ($portfolio->paid_accounts->isNotEmpty())
                                        <span class="badge bg-success bg-opacity-25 text-success font-mono">
                                            +{{ $portfolio->paid_accounts->count() }} pagada(s)
                                        </span>
                                    @endif
                                </div>
                                @foreach ($activeAccounts as $acc)
                                    <div class="py-2 border-top border-secondary border-opacity-10 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="font-mono fw-bold text-info small">
                                                    {{ $acc->sale?->invoice_number ?? 'CARTERA ANTERIOR' }}
                                                </span>
                                                <span class="badge bg-dark border border-secondary text-light" style="font-size: 0.68rem;">
                                                    {{ strtoupper($acc->frequencyLabel()) }} • {{ $acc->installments_count }} ctas
                                                </span>
                                            </div>
                                            <div class="small text-secondary">
                                                Saldo: <strong class="text-warning font-mono">${{ number_format($acc->balance, 0, ',', '.') }}</strong>
                                                @if ($acc->sale && $acc->sale->items->where('quantity', '>', 0)->isNotEmpty())
                                                    • {{ $acc->sale->items->where('quantity', '>', 0)->pluck('product_name')->take(2)->join(', ') }}
                                                @elseif ($acc->notes)
                                                    • {{ \Illuminate\Support\Str::limit($acc->notes, 45) }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1">
                                            @if ($acc->sale && $acc->sale->items->where('quantity', '>', 0)->isNotEmpty())
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger rounded-2 py-1 px-2 fw-bold"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#creditReturnModal{{ $acc->id }}"
                                                        title="Devolver artículo de {{ $acc->sale->invoice_number }}">
                                                    <i class="bi bi-arrow-return-left"></i> Devolver
                                                </button>
                                            @endif
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-info rounded-2 py-1 px-2 fw-bold"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editScheduleModal{{ $acc->id }}"
                                                    title="Editar frecuencia, cuotas o fecha">
                                                <i class="bi bi-calendar2-week"></i> Plan
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <!-- Últimos Abonos Consolidados del Cliente -->
                        @if ($portfolio->payments->isNotEmpty())
                            <div class="p-2 px-3 rounded-3 mb-3" style="background: #111520;">
                                <div class="small text-secondary fw-bold mb-1">Historial de Abonos ({{ $portfolio->payments->count() }}):</div>
                                @foreach ($portfolio->payments->take(3) as $pay)
                                    <div class="d-flex flex-wrap justify-content-between align-items-center small py-1 border-bottom border-secondary border-opacity-10 gap-2">
                                        <div>
                                            <span class="font-mono text-info">{{ $pay->receipt_number }} ({{ strtoupper($pay->payment_method) }})</span>
                                            <span class="text-secondary ms-1">• {{ $pay->paid_at->format('d/m/Y') }}</span>
                                            <span class="badge bg-dark border border-secondary text-light ms-1" style="font-size: 0.68rem;">
                                                <i class="bi bi-person-fill text-warning me-1"></i>{{ $pay->user?->name ?? 'Sistema' }}
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="font-mono fw-bold text-success">+${{ number_format($pay->amount, 0, ',', '.') }}</span>
                                            <a href="{{ route('credits.payments.receipt', ['payment' => $pay->id, 'autoprint' => 1]) }}"
                                               target="_blank"
                                               class="btn btn-sm btn-outline-light py-0 px-2 rounded-2"
                                               title="Imprimir tiquete de abono {{ $pay->receipt_number }}">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-2 border-top border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="small">
                            <span class="text-secondary">Vencimiento final:</span>
                            <span class="fw-bold {{ $isOverdue ? 'text-danger' : 'text-light' }} font-mono">
                                {{ $portfolio->final_due_date ? $portfolio->final_due_date->format('d/m/Y') : 'Sin fecha' }}
                            </span>
                        </div>

                        @if ($portfolio->balance > 0 && $customer)
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button"
                                        class="btn btn-outline-info btn-touch btn-sm fw-bold"
                                        data-bs-toggle="modal"
                                        data-bs-target="#reformulateUnifiedModal{{ $customer->id }}"
                                        title="Reformular plan de pagos sobre todo el saldo unificado del cliente">
                                    <i class="bi bi-sliders2"></i> Reformular Plan Unificado
                                </button>
                                <button type="button"
                                        class="btn btn-warning btn-touch text-dark fw-bolder"
                                        data-bs-toggle="modal"
                                        data-bs-target="#customerPaymentModal{{ $customer->id }}">
                                    <i class="bi bi-cash-coin"></i> Registrar Abono
                                </button>
                            </div>
                        @else
                            <span class="badge bg-success px-3 py-2 fs-6"><i class="bi bi-check-circle-fill me-1"></i> PAZ Y SALVO</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Modal Unificado para Registrar Abono al Cliente (Cascada FIFO por antigüedad) -->
            @if ($portfolio->balance > 0 && $customer)
                <div class="modal fade" id="customerPaymentModal{{ $customer->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form action="{{ route('credits.customers.payments.store', $customer) }}" method="POST" class="modal-content elite-card border-warning">
                            @csrf
                            <div class="modal-header border-secondary border-opacity-25">
                                <h5 class="modal-title fw-bold text-white">
                                    <i class="bi bi-cash-coin text-warning me-2"></i>Abonar a Cartera — {{ $customer->name }}
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                @if ($activeCount > 1)
                                    <div class="p-2 px-3 rounded-3 mb-3 small" style="background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.3); color: #67e8f9;">
                                        <i class="bi bi-layers-fill me-1"></i>
                                        Cartera unificada (<strong>{{ $activeCount }} compras activas</strong>): el abono se aplicará automáticamente desde la cuota/factura más antigua hacia las siguientes con un solo recibo.
                                    </div>
                                @endif

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <div class="p-3 rounded-4 text-center h-100" style="background: rgba(245, 158, 11, 0.12);">
                                            <small class="text-secondary d-block">SALDO TOTAL UNIFICADO</small>
                                            <span class="fs-4 fw-bolder text-warning font-mono">${{ number_format($portfolio->balance, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-3 rounded-4 text-center h-100" style="background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.3);">
                                            <small class="text-secondary d-block">PRÓXIMA CUOTA</small>
                                            <span class="fs-4 fw-bolder text-info font-mono">${{ number_format($portfolio->next_installment_amount, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small text-secondary fw-bold">Valor del Abono ($)</label>
                                    <input type="number" name="amount" id="custPayAmount{{ $customer->id }}"
                                           class="form-control form-control-touch font-mono fs-4 fw-bolder text-success"
                                           value="{{ round(min($portfolio->balance, $portfolio->next_installment_amount > 0 ? $portfolio->next_installment_amount : $portfolio->balance)) }}"
                                           min="100" max="{{ $portfolio->balance }}" step="1" required>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        @if ($portfolio->next_installment_amount > 0 && $portfolio->next_installment_amount < $portfolio->balance)
                                            <button type="button" class="btn btn-sm btn-outline-info rounded-3 flex-grow-1 py-2 fw-bold"
                                                    onclick="document.getElementById('custPayAmount{{ $customer->id }}').value = {{ round($portfolio->next_installment_amount) }}">
                                                Valor Cuota (${{ number_format(round($portfolio->next_installment_amount), 0, ',', '.') }})
                                            </button>
                                        @endif
                                        <button type="button" class="btn btn-sm btn-outline-warning rounded-3 flex-grow-1 py-2 fw-bold"
                                                onclick="document.getElementById('custPayAmount{{ $customer->id }}').value = {{ round($portfolio->balance / 2) }}">
                                            50% (${{ number_format(round($portfolio->balance / 2), 0, ',', '.') }})
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success rounded-3 flex-grow-1 py-2 fw-bold"
                                                onclick="document.getElementById('custPayAmount{{ $customer->id }}').value = {{ round($portfolio->balance) }}">
                                            Pago Total (${{ number_format($portfolio->balance, 0, ',', '.') }})
                                        </button>
                                    </div>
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
                                           placeholder="Ej: Abono quincena en tienda">
                                </div>
                            </div>
                            <div class="modal-footer border-secondary border-opacity-25">
                                <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-warning btn-touch text-dark fw-bolder">Confirmar Recibo de Caja</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Modal de Reformulación Unificada de Plan de Pagos por Cliente -->
                @php
                    $unifiedFirstDate = $portfolio->next_due_date?->toDateString() ?? now()->addDays(15)->toDateString();
                    $unifiedDefaultFreq = $portfolio->frequencies->first() === 'monthly' ? 'monthly' : 'biweekly';
                    $unifiedDefaultCount = max(1, min(60, $timelineGrouped->where('is_paid', false)->count() ?: 2));
                    $unifiedDefaultAmount = max(100, (int) round($portfolio->balance / $unifiedDefaultCount));
                @endphp
                <div class="modal fade" id="reformulateUnifiedModal{{ $customer->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form action="{{ route('credits.customers.schedule.update', $customer) }}" method="POST"
                              class="modal-content elite-card border-info unified-schedule-form"
                              data-balance="{{ (float) $portfolio->balance }}">
                            @csrf
                            <div class="modal-header border-secondary border-opacity-25">
                                <h5 class="modal-title fw-bold text-white">
                                    <i class="bi bi-sliders2 text-info me-2"></i>Reformular Plan Unificado — {{ $customer->name }}
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="p-3 rounded-4 mb-3 d-flex justify-content-between align-items-center" style="background: rgba(6, 182, 212, 0.14); border: 1px solid rgba(6, 182, 212, 0.35);">
                                    <div>
                                        <span class="small text-secondary fw-bold d-block">SALDO UNIFICADO ACTUAL</span>
                                        <small class="text-info">{{ $activeCount }} compra(s) activa(s) • Historial de pagos intacto</small>
                                    </div>
                                    <span class="fs-3 fw-bolder text-warning font-mono">${{ number_format($portfolio->balance, 0, ',', '.') }}</span>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small text-secondary fw-bold">Frecuencia</label>
                                        <select name="billing_frequency" class="form-select form-select-touch fw-bold js-unified-freq" required>
                                            <option value="biweekly" @selected($unifiedDefaultFreq === 'biweekly')>📅 Quincenal (15 días)</option>
                                            <option value="monthly" @selected($unifiedDefaultFreq === 'monthly')>🗓️ Mensual (Cada mes)</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-secondary fw-bold">Fecha 1.ª Cuota</label>
                                        <input type="date" name="first_due_date"
                                               value="{{ $unifiedFirstDate }}"
                                               class="form-control form-control-touch font-mono js-unified-first-date" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small text-secondary fw-bold">Modo de Cálculo</label>
                                        <div class="btn-group w-100" role="group">
                                            <input type="radio" class="btn-check js-unified-mode" name="schedule_mode"
                                                   id="unifiedModeCount{{ $customer->id }}" value="by_count" checked>
                                            <label class="btn btn-outline-info btn-touch py-2" for="unifiedModeCount{{ $customer->id }}">
                                                <i class="bi bi-hash me-1"></i> Por N° de Cuotas
                                            </label>
                                            <input type="radio" class="btn-check js-unified-mode" name="schedule_mode"
                                                   id="unifiedModeAmount{{ $customer->id }}" value="by_amount">
                                            <label class="btn btn-outline-warning btn-touch py-2" for="unifiedModeAmount{{ $customer->id }}">
                                                <i class="bi bi-currency-dollar me-1"></i> Por Valor de Cuota
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 js-unified-count-wrap">
                                        <label class="form-label small text-secondary fw-bold">Cantidad de Cuotas (1 a 60)</label>
                                        <input type="number" name="installments_count"
                                               value="{{ $unifiedDefaultCount }}"
                                               min="1" max="60"
                                               class="form-control form-control-touch font-mono fw-bold js-unified-count">
                                    </div>
                                    <div class="col-12 js-unified-amount-wrap d-none">
                                        <label class="form-label small text-warning fw-bold">Valor Fijo por Cuota ($)</label>
                                        <input type="number" name="installment_amount"
                                               value="{{ $unifiedDefaultAmount }}"
                                               min="100" max="{{ $portfolio->balance }}" step="1"
                                               disabled
                                               class="form-control form-control-touch font-mono fs-5 fw-bolder text-warning js-unified-amount">
                                        <small class="text-secondary">Si hay residuo menor al valor de cuota, se asigna automáticamente a la última cuota (máx. 60 cuotas).</small>
                                    </div>
                                </div>

                                <div class="p-3 rounded-4" style="background: #111520; border: 1px solid rgba(245, 158, 11, 0.3);">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small text-secondary fw-bold">VISTA PREVIA DEL NUEVO PLAN:</span>
                                        <span class="font-mono fw-bolder text-warning js-unified-summary-badge">$0</span>
                                    </div>
                                    <div class="small font-mono js-unified-preview-list" style="max-height: 165px; overflow-y: auto;"></div>
                                </div>
                            </div>
                            <div class="modal-footer border-secondary border-opacity-25">
                                <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-info btn-touch text-dark fw-bolder js-unified-submit">
                                    <i class="bi bi-check2-circle"></i> Aplicar Plan Unificado
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Modales individuales por compra activa: Editar Plan de Cuotas y Devolver Producto -->
            @foreach ($activeAccounts as $account)
                @php
                    $nextPendingAccInst = $account->installments->where('balance', '>', 0)->sortBy('installment_number')->first();
                    $pendingCountForEdit = max(1, $account->installments->where('balance', '>', 0)->count() ?: (int) $account->installments_count);
                    $paidCountForEdit = $account->installments->where('balance', '<=', 0)->count();
                    $editFirstDate = ($nextPendingAccInst?->due_date ?? $account->next_due_date ?? $account->due_date)?->toDateString() ?? now()->addDays(15)->toDateString();
                @endphp
                <div class="modal fade" id="editScheduleModal{{ $account->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form action="{{ route('credits.schedule.update', $account) }}" method="POST"
                              class="modal-content elite-card border-info schedule-editor-form"
                              data-balance="{{ (float) $account->balance }}">
                            @csrf
                            @method('PUT')
                            <div class="modal-header border-secondary border-opacity-25">
                                <h5 class="modal-title fw-bold text-white">
                                    <i class="bi bi-calendar2-week text-info me-2"></i>Editar Plan — {{ $account->sale?->invoice_number ?? $customer?->name }}
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="p-3 rounded-4 mb-3 d-flex justify-content-between align-items-center" style="background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.3);">
                                    <span class="small text-secondary fw-bold">SALDO DE ESTA COMPRA:</span>
                                    <span class="fs-4 fw-bolder text-warning font-mono">${{ number_format($account->balance, 0, ',', '.') }}</span>
                                </div>

                                @if ($paidCountForEdit > 0)
                                    <div class="small text-info mb-3">
                                        <i class="bi bi-info-circle-fill me-1"></i>
                                        Esta compra ya tiene <strong>{{ $paidCountForEdit }} cuota(s) pagada(s)</strong> que se conservarán intactas.
                                    </div>
                                @endif

                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small text-secondary fw-bold">Frecuencia de Pago</label>
                                        <select name="billing_frequency" class="form-select form-select-touch fw-bold js-schedule-freq" required>
                                            <option value="biweekly" @selected($account->billing_frequency === 'biweekly')>📅 Quincenal (Cada 15 días)</option>
                                            <option value="monthly" @selected($account->billing_frequency === 'monthly')>🗓️ Mensual (Cada mes)</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small text-secondary fw-bold">
                                            {{ $paidCountForEdit > 0 ? 'Cuotas Pendientes' : 'Cantidad de Cuotas' }}
                                        </label>
                                        <input type="number" name="installments_count"
                                               value="{{ $pendingCountForEdit }}"
                                               min="1" max="24"
                                               class="form-control form-control-touch font-mono fw-bold js-schedule-count" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small text-secondary fw-bold">Fecha Próxima Cuota (1.ª del nuevo plan)</label>
                                        <input type="date" name="first_due_date"
                                               value="{{ $editFirstDate }}"
                                               class="form-control form-control-touch font-mono js-schedule-first-date" required>
                                    </div>
                                </div>

                                <div class="p-3 rounded-4" style="background: #111520; border: 1px solid rgba(245, 158, 11, 0.3);">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small text-secondary fw-bold">PROYECCIÓN DE FECHAS Y CUOTAS:</span>
                                        <span class="font-mono fw-bolder text-warning js-schedule-installment-val">$0</span>
                                    </div>
                                    <div class="small font-mono js-schedule-preview-list" style="max-height: 150px; overflow-y: auto;"></div>
                                </div>
                            </div>
                            <div class="modal-footer border-secondary border-opacity-25">
                                <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-info btn-touch text-dark fw-bolder">
                                    <i class="bi bi-check2-circle"></i> Guardar Plan de Cuotas
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($account->sale && $account->sale->items->where('quantity', '>', 0)->isNotEmpty())
                    <div class="modal fade" id="creditReturnModal{{ $account->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <form action="{{ route('sales.return', $account->sale) }}" method="POST" class="modal-content elite-card border-danger">
                                @csrf
                                <div class="modal-header border-secondary border-opacity-25">
                                    <h5 class="modal-title fw-bold text-white">
                                        <i class="bi bi-arrow-return-left text-danger me-2"></i>Devolver Producto — {{ $customer?->name }} ({{ $account->sale->invoice_number }})
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="p-3 rounded-4 mb-3 small" style="background: rgba(225, 29, 72, 0.12); border: 1px solid rgba(225, 29, 72, 0.35);">
                                        <i class="bi bi-info-circle-fill text-danger me-1"></i>
                                        El valor de los artículos devueltos se descontará automáticamente del <strong>saldo pendiente (${{ number_format($account->balance, 0, ',', '.') }})</strong>, liberará el cupo del cliente y <strong>recalculará las cuotas pendientes</strong>.
                                    </div>

                                    <div class="table-responsive mb-3">
                                        <table class="table table-dark align-middle mb-0">
                                            <thead>
                                                <tr class="text-secondary small text-uppercase">
                                                    <th>Artículo de la Cuenta</th>
                                                    <th class="text-end">Precio Unit.</th>
                                                    <th class="text-center">Facturado</th>
                                                    <th class="text-center" style="width: 150px;">Cant. a Devolver</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($account->sale->items->where('quantity', '>', 0) as $item)
                                                    <tr>
                                                        <td>
                                                            <div class="fw-bold text-white">{{ $item->product_name }}</div>
                                                            <small class="text-secondary font-mono">{{ $item->barcode }}</small>
                                                        </td>
                                                        <td class="text-end font-mono text-info">${{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                                        <td class="text-center font-mono fw-bold">{{ $item->quantity }} uds</td>
                                                        <td class="text-center">
                                                            <input type="number"
                                                                   name="returns[{{ $item->id }}]"
                                                                   value="0"
                                                                   min="0"
                                                                   max="{{ $item->quantity }}"
                                                                   class="form-control form-control-touch text-center font-mono fw-bolder text-danger">
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="p-3 rounded-4 mb-3" style="background: #111520; border: 1px solid rgba(255,255,255,0.08);">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="restock_inventory" value="0">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                   name="restock_inventory" value="1"
                                                   id="restockCredit{{ $account->id }}" checked>
                                            <label class="form-check-label fw-bold text-white" for="restockCredit{{ $account->id }}">
                                                Reingresar producto(s) al inventario (+ Stock en Kardex)
                                            </label>
                                        </div>
                                        <small class="text-secondary d-block mt-1">
                                            Desmarca esta casilla si <strong>ya ingresaste manualmente</strong> el producto por Inventario, así solo se descuenta la cartera y las cuotas sin duplicar el stock.
                                        </small>
                                    </div>

                                    <div>
                                        <label class="form-label small text-secondary fw-bold">Motivo de la Devolución</label>
                                        <input type="text" name="reason" class="form-control form-control-touch"
                                               placeholder="Ej: Cliente devolvió producto a los 2 días" required>
                                    </div>
                                </div>
                                <div class="modal-footer border-secondary border-opacity-25">
                                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" class="btn btn-danger btn-touch fw-bolder">
                                        <i class="bi bi-check2-circle"></i> Confirmar Devolución y Ajustar Cartera
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endforeach
        @empty
            <div class="col-12">
                <div class="elite-card p-5 text-center text-secondary">
                    No existen cuentas de crédito o plan separe con esos criterios.
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $customerPortfolios->links() }}
    </div>

    <!-- Modal para Cargar Cartera Anterior / Saldo Inicial sin Simular Venta -->
    <div class="modal fade" id="createLegacyCreditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="{{ route('credits.store') }}" method="POST" class="modal-content elite-card border-warning">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="bi bi-folder-plus text-warning me-2"></i>Cargar Cartera del Pasado / Saldo Anterior
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 rounded-4 mb-3 small" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3);">
                        <i class="bi bi-info-circle-fill text-warning me-1"></i>
                        Registra directamente una deuda o plan separe antiguo de un cliente <strong>sin tener que simular una venta ni descontar productos del inventario actual</strong>.
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label small text-secondary fw-bold">Cliente</label>
                            <select name="customer_id" class="form-select form-select-touch" required>
                                <option value="">-- Selecciona el Cliente --</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}">
                                        {{ $customer->name }} ({{ $customer->document_type }} {{ $customer->document_number }}) — Deuda actual: ${{ number_format($customer->current_balance, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-secondary">
                                ¿El cliente aún no está creado? <a href="{{ route('customers.index') }}" class="text-warning fw-bold">Regístralo aquí primero</a>.
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary fw-bold">Tipo de Cartera</label>
                            <select name="type" class="form-select form-select-touch fw-bold" required>
                                <option value="credit">🟡 Crédito / Fiado</option>
                                <option value="layaway">🔵 Plan Separe</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small text-warning fw-bold">Saldo Pendiente Actual por Cobrar ($)</label>
                            <input type="number" name="balance" id="legacyCreditBalance" class="form-control form-control-touch font-mono fs-5 fw-bolder text-warning"
                                   min="100" step="100" placeholder="Ej: 250000" required>
                            <small class="text-secondary">Lo que el cliente debe actualmente de esta cuenta.</small>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small text-secondary fw-bold">Valor Total Original de la Compra ($) (Opcional)</label>
                            <input type="number" name="total_amount" class="form-control form-control-touch font-mono"
                                   min="100" step="100" placeholder="Dejar vacío si es igual al saldo pendiente">
                            <small class="text-secondary">Si ya había dado abonos en el pasado, escribe cuánto costó originalmente.</small>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary fw-bold">Frecuencia de Pago</label>
                            <select name="billing_frequency" id="legacyBillingFrequency" class="form-select form-select-touch fw-bold">
                                <option value="biweekly" selected>📅 Quincenal (Cada 15 días)</option>
                                <option value="monthly">🗓️ Mensual (Cada mes)</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary fw-bold">Cantidad de Cuotas</label>
                            <input type="number" name="installments_count" id="legacyInstallmentsCount" value="2" min="1" max="24"
                                   class="form-control form-control-touch font-mono fw-bold">
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary fw-bold">Fecha Próxima Cuota (1.ª)</label>
                            <input type="date" name="first_due_date" id="legacyFirstDueDate"
                                   value="{{ now()->addDays(15)->toDateString() }}"
                                   class="form-control form-control-touch font-mono">
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded-4 d-flex justify-content-between align-items-center" style="background: #111520; border: 1px solid rgba(245, 158, 11, 0.3);">
                                <span class="small text-secondary fw-bold">VALOR PROYECTADO POR CUOTA:</span>
                                <span class="font-mono fw-bolder fs-4 text-warning" id="legacyInstallmentPreview">$0</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-secondary fw-bold">Concepto / Prendas o Referencia</label>
                            <input type="text" name="notes" class="form-control form-control-touch"
                                   placeholder="Ej: Saldo Jean Diesel + Tenis Nike (Octubre)">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-touch text-dark fw-bolder">
                        <i class="bi bi-check2-circle"></i> Guardar Cartera Anterior
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                const balanceEl = document.getElementById('legacyCreditBalance');
                const freqEl = document.getElementById('legacyBillingFrequency');
                const countEl = document.getElementById('legacyInstallmentsCount');
                const previewEl = document.getElementById('legacyInstallmentPreview');

                function updateLegacyPreview() {
                    if (!previewEl) return;
                    const bal = Math.max(0, parseFloat(balanceEl?.value || 0));
                    const cnt = Math.max(1, parseInt(countEl?.value || 1, 10));
                    const freq = freqEl?.value === 'monthly' ? 'Mes' : 'Quincena';
                    const perInstallment = Math.round(bal / cnt);
                    previewEl.textContent = `$${perInstallment.toLocaleString('es-CO')} / ${freq}`;
                }

                balanceEl?.addEventListener('input', updateLegacyPreview);
                freqEl?.addEventListener('change', updateLegacyPreview);
                countEl?.addEventListener('input', updateLegacyPreview);

                function addMonthsNoOverflow(baseDate, monthsToAdd) {
                    const targetMonthIndex = baseDate.getMonth() + monthsToAdd;
                    const year = baseDate.getFullYear() + Math.floor(targetMonthIndex / 12);
                    const month = ((targetMonthIndex % 12) + 12) % 12;
                    const maxDay = new Date(year, month + 1, 0).getDate();
                    const day = Math.min(baseDate.getDate(), maxDay);
                    return new Date(year, month, day);
                }

                function formatDisplay(dateObj) {
                    const d = String(dateObj.getDate()).padStart(2, '0');
                    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
                    const y = String(dateObj.getFullYear()).slice(-2);
                    return `${d}/${m}/${y}`;
                }

                document.querySelectorAll('.schedule-editor-form').forEach(form => {
                    const balance = Math.max(0, parseFloat(form.dataset.balance || 0));
                    const freqInput = form.querySelector('.js-schedule-freq');
                    const countInput = form.querySelector('.js-schedule-count');
                    const firstDateInput = form.querySelector('.js-schedule-first-date');
                    const valLabel = form.querySelector('.js-schedule-installment-val');
                    const listEl = form.querySelector('.js-schedule-preview-list');

                    function renderSchedulePreview() {
                        if (!listEl) return;
                        const freq = freqInput?.value || 'biweekly';
                        const count = Math.max(1, Math.min(24, parseInt(countInput?.value || 1, 10)));
                        let baseDate = new Date();
                        if (firstDateInput?.value) {
                            const [y, m, d] = firstDateInput.value.split('-').map(Number);
                            if (y && m && d) {
                                baseDate = new Date(y, m - 1, d);
                            }
                        }

                        const baseAmount = count > 1 ? Math.floor(balance / count) : balance;
                        let accumulated = 0;
                        const html = [];

                        for (let i = 1; i <= count; i++) {
                            let due;
                            if (i === 1) {
                                due = new Date(baseDate.getTime());
                            } else if (freq === 'biweekly') {
                                due = new Date(baseDate.getTime());
                                due.setDate(due.getDate() + (15 * (i - 1)));
                            } else {
                                due = addMonthsNoOverflow(baseDate, i - 1);
                            }
                            const amount = (i === count) ? Math.max(0, balance - accumulated) : baseAmount;
                            accumulated += amount;
                            if (i === 1 && valLabel) {
                                valLabel.textContent = `$${Math.round(amount).toLocaleString('es-CO')} / ${freq === 'biweekly' ? 'Quincena' : 'Mes'}`;
                            }
                            html.push(`
                                <div class="d-flex justify-content-between py-1 border-bottom border-secondary border-opacity-10">
                                    <span class="text-secondary">Cuota #${i}/${count} — <strong class="text-info">${formatDisplay(due)}</strong></span>
                                    <span class="text-warning fw-bold">$${Math.round(amount).toLocaleString('es-CO')}</span>
                                </div>
                            `);
                        }

                        listEl.innerHTML = html.join('');
                    }

                    freqInput?.addEventListener('change', renderSchedulePreview);
                    countInput?.addEventListener('input', renderSchedulePreview);
                    firstDateInput?.addEventListener('change', renderSchedulePreview);
                    renderSchedulePreview();
                });

                // Vista previa en vivo para el modal de Reformulación Unificada por Cliente
                document.querySelectorAll('.unified-schedule-form').forEach(form => {
                    const balance = Math.max(0, parseFloat(form.dataset.balance || 0));
                    const freqInput = form.querySelector('.js-unified-freq');
                    const firstDateInput = form.querySelector('.js-unified-first-date');
                    const modeInputs = form.querySelectorAll('.js-unified-mode');
                    const countWrap = form.querySelector('.js-unified-count-wrap');
                    const amountWrap = form.querySelector('.js-unified-amount-wrap');
                    const countInput = form.querySelector('.js-unified-count');
                    const amountInput = form.querySelector('.js-unified-amount');
                    const summaryBadge = form.querySelector('.js-unified-summary-badge');
                    const listEl = form.querySelector('.js-unified-preview-list');
                    const submitBtn = form.querySelector('.js-unified-submit');

                    function getMode() {
                        const checked = form.querySelector('.js-unified-mode:checked');
                        return checked ? checked.value : 'by_count';
                    }

                    function renderUnifiedPreview() {
                        if (!listEl) return;
                        const mode = getMode();
                        const freq = freqInput?.value || 'biweekly';
                        const freqUnit = freq === 'biweekly' ? 'Quincena' : 'Mes';

                        countWrap?.classList.toggle('d-none', mode !== 'by_count');
                        amountWrap?.classList.toggle('d-none', mode !== 'by_amount');
                        if (countInput) {
                            countInput.disabled = mode !== 'by_count';
                            countInput.required = mode === 'by_count';
                        }
                        if (amountInput) {
                            amountInput.disabled = mode !== 'by_amount';
                            amountInput.required = mode === 'by_amount';
                        }

                        let baseDate = new Date();
                        if (firstDateInput?.value) {
                            const [y, m, d] = firstDateInput.value.split('-').map(Number);
                            if (y && m && d) {
                                baseDate = new Date(y, m - 1, d);
                            }
                        }

                        const rows = [];
                        let errorMessage = '';

                        if (mode === 'by_count') {
                            const count = Math.max(1, Math.min(60, parseInt(countInput?.value || 1, 10)));
                            const baseAmount = count > 1 ? Math.floor(balance / count) : balance;
                            let acc = 0;
                            for (let i = 1; i <= count; i++) {
                                let due = new Date(baseDate.getTime());
                                if (i > 1) {
                                    due = freq === 'biweekly'
                                        ? new Date(baseDate.getFullYear(), baseDate.getMonth(), baseDate.getDate() + (15 * (i - 1)))
                                        : addMonthsNoOverflow(baseDate, i - 1);
                                }
                                const amt = (i === count) ? Math.max(0, balance - acc) : baseAmount;
                                acc += amt;
                                rows.push({ num: i, due, amt });
                            }
                        } else {
                            const fixedAmt = parseFloat(amountInput?.value || 0);
                            if (fixedAmt < 100) {
                                errorMessage = 'Ingresa un valor de cuota mínimo de $100.';
                            } else if (fixedAmt > balance) {
                                errorMessage = `El valor de cuota no puede superar el saldo ($${Math.round(balance).toLocaleString('es-CO')}).`;
                            } else {
                                const estCount = Math.ceil(balance / fixedAmt);
                                if (estCount > 60) {
                                    const minVal = Math.ceil(balance / 60);
                                    errorMessage = `Genera ${estCount} cuotas (máximo 60). Valor mínimo sugerido: $${minVal.toLocaleString('es-CO')}.`;
                                } else {
                                    let rem = balance;
                                    let i = 1;
                                    while (rem > 0.001 && i <= 60) {
                                        let due = new Date(baseDate.getTime());
                                        if (i > 1) {
                                            due = freq === 'biweekly'
                                                ? new Date(baseDate.getFullYear(), baseDate.getMonth(), baseDate.getDate() + (15 * (i - 1)))
                                                : addMonthsNoOverflow(baseDate, i - 1);
                                        }
                                        const amt = rem <= fixedAmt ? rem : fixedAmt;
                                        rows.push({ num: i, due, amt });
                                        rem = Math.round((rem - amt) * 100) / 100;
                                        i++;
                                    }
                                }
                            }
                        }

                        if (submitBtn) {
                            submitBtn.disabled = errorMessage !== '';
                        }

                        if (errorMessage) {
                            if (summaryBadge) summaryBadge.textContent = 'Revisar valor';
                            listEl.innerHTML = `<div class="text-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>${errorMessage}</div>`;
                            return;
                        }

                        if (summaryBadge && rows.length > 0) {
                            summaryBadge.textContent = `${rows.length} cuota(s) • $${Math.round(rows[0].amt).toLocaleString('es-CO')} / ${freqUnit}`;
                        }

                        listEl.innerHTML = rows.map(r => `
                            <div class="d-flex justify-content-between py-1 border-bottom border-secondary border-opacity-10">
                                <span class="text-secondary">Cuota #${r.num}/${rows.length} — <strong class="text-info">${formatDisplay(r.due)}</strong></span>
                                <span class="text-warning fw-bold">$${Math.round(r.amt).toLocaleString('es-CO')}</span>
                            </div>
                        `).join('');
                    }

                    freqInput?.addEventListener('change', renderUnifiedPreview);
                    firstDateInput?.addEventListener('change', renderUnifiedPreview);
                    countInput?.addEventListener('input', renderUnifiedPreview);
                    amountInput?.addEventListener('input', renderUnifiedPreview);
                    modeInputs.forEach(r => r.addEventListener('change', renderUnifiedPreview));
                    renderUnifiedPreview();
                });
            })();
        </script>
        @if (session('payment_receipt_url'))
            <script>
                window.addEventListener('load', function () {
                    window.open(@json(session('payment_receipt_url')), '_blank', 'width=420,height=720');
                });
            </script>
        @endif
    @endpush
@endsection
