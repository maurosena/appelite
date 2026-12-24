@extends('layouts.app')

@section('title', 'Historial de Abonos de Cartera — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.45);">
            <i class="bi bi-cash-coin me-1"></i> RECIBOS DE CAJA & AUDITORÍA DE ABONOS
        </span>
        @if ($selectedUser)
            <span class="badge rounded-pill px-3 py-2" style="background: rgba(139, 92, 246, 0.22); color: #c4b5fd; border: 1px solid rgba(139, 92, 246, 0.5);">
                <i class="bi bi-person-badge-fill me-1"></i> Usuario: {{ $selectedUser->name }} ({{ $selectedUser->username }})
            </span>
        @endif
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Historial de Abonos de Cartera</h1>
@endsection

@section('actions')
    <a href="{{ route('credits.index') }}" class="btn btn-outline-warning btn-touch">
        <i class="bi bi-wallet2"></i> Volver a Cartera
    </a>
    <a href="{{ route('reports.index') }}" class="btn btn-outline-info btn-touch">
        <i class="bi bi-bar-chart-line-fill"></i> Reporte por Fechas
    </a>
@endsection

@section('content')
    <div class="elite-card p-3 p-md-4 mb-4" style="border-left: 5px solid #f59e0b;">
        <form action="{{ route('credits.payments.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small text-secondary fw-bold mb-1">Buscar Recibo / Cliente</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control form-control-touch"
                       placeholder="RC-..., cliente, factura o usuario...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-info fw-bold mb-1">Usuario / Registró</label>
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
                <label class="form-label small text-secondary fw-bold mb-1">Desde</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}"
                       class="form-control form-control-touch font-mono">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-secondary fw-bold mb-1">Hasta</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}"
                       class="form-control form-control-touch font-mono">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small text-secondary fw-bold mb-1">Medio</label>
                <select name="payment_method" class="form-select form-select-touch">
                    <option value="">Todos</option>
                    <option value="cash" @selected(request('payment_method') === 'cash')>Efectivo</option>
                    <option value="nequi" @selected(request('payment_method') === 'nequi')>Nequi</option>
                    <option value="daviplata" @selected(request('payment_method') === 'daviplata')>Daviplata</option>
                    <option value="transfer" @selected(request('payment_method') === 'transfer')>Transfer.</option>
                    <option value="card" @selected(request('payment_method') === 'card')>Tarjeta</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-warning btn-touch flex-grow-1 text-dark fw-bolder">
                    <i class="bi bi-funnel-fill"></i> Filtrar
                </button>
                <a href="{{ route('credits.payments.index') }}" class="btn btn-outline-secondary btn-touch" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top border-secondary border-opacity-25 small">
            <span class="text-secondary">
                Mostrando <strong class="text-white font-mono">{{ $filteredPaymentsCount }}</strong> abono(s) con los filtros actuales
            </span>
            <span class="badge bg-warning bg-opacity-25 text-warning border border-warning fs-6 font-mono px-3 py-2">
                Valor Total Abonado: ${{ number_format($filteredPaymentsTotal, 0, ',', '.') }}
            </span>
        </div>
    </div>

    @if ($paymentsByUser->isNotEmpty())
        <div class="elite-card p-3 p-md-4 mb-4" style="border-top: 4px solid #8b5cf6;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bolder text-white mb-0">
                        <i class="bi bi-person-badge-fill me-2" style="color: #c4b5fd;"></i>Abonos Registrados por Usuario
                    </h5>
                    <small class="text-secondary">Total recaudado en cartera y cantidad de recibos por cada usuario</small>
                </div>
                @if ($selectedUser)
                    <a href="{{ route('credits.payments.index', request()->except('user_id', 'page')) }}"
                       class="btn btn-sm btn-outline-light rounded-pill px-3 fw-bold">
                        <i class="bi bi-people me-1"></i> Ver todos los usuarios
                    </a>
                @endif
            </div>
            <div class="row g-3">
                @foreach ($paymentsByUser as $collectorStat)
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="p-3 rounded-4 h-100 d-flex flex-column justify-content-between"
                             style="background: #111520; border: 1px solid {{ $selectedUserId === $collectorStat['user_id'] ? 'rgba(245, 158, 11, 0.7)' : 'rgba(255,255,255,0.08)' }};">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <div class="fw-bolder text-white">{{ $collectorStat['name'] }}</div>
                                        <div class="small text-secondary font-mono">
                                            <span class="badge {{ $collectorStat['role'] === 'admin' ? 'bg-danger' : 'bg-success text-dark' }}" style="font-size: 0.65rem;">
                                                {{ strtoupper($collectorStat['role']) }}
                                            </span>
                                            @if ($collectorStat['username'])
                                                {{ '@'.$collectorStat['username'] }}
                                            @endif
                                        </div>
                                    </div>
                                    <span class="badge bg-dark border border-secondary font-mono">{{ $collectorStat['payments_count'] }} abono(s)</span>
                                </div>
                                <div class="fs-4 fw-bolder text-warning font-mono my-2">
                                    ${{ number_format($collectorStat['total_amount'], 0, ',', '.') }}
                                </div>
                            </div>
                            @if ($selectedUserId !== $collectorStat['user_id'] && $collectorStat['user_id'] > 0)
                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                                    <a href="{{ route('credits.payments.index', array_merge(request()->except('page'), ['user_id' => $collectorStat['user_id']])) }}"
                                       class="btn btn-sm btn-outline-warning w-100 rounded-3 fw-bold">
                                        <i class="bi bi-funnel me-1"></i> Ver abonos de {{ $collectorStat['name'] }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="elite-card p-4" style="border-top: 4px solid #f59e0b;">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small text-uppercase">
                        <th>Recibo N°</th>
                        <th>Fecha / Hora</th>
                        <th>Usuario / Registró</th>
                        <th>Cliente</th>
                        <th>Factura Origen</th>
                        <th>Tipo Cuenta</th>
                        <th>Medio / Nota</th>
                        <th class="text-end">Valor Abonado</th>
                        <th class="text-end">Saldo Restante</th>
                        <th class="text-end">Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="font-mono fw-bolder text-warning">{{ $payment->receipt_number }}</td>
                            <td class="small text-secondary font-mono">{{ ($payment->paid_at ?? $payment->created_at)->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="fw-bold text-white small">{{ $payment->user?->name ?? 'Sistema' }}</div>
                                @if ($payment->user?->username)
                                    <small class="font-mono text-info" style="font-size: 0.72rem;">{{ '@'.$payment->user->username }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-white">{{ $payment->customer?->name ?? 'Cliente Cartera' }}</div>
                                @if ($payment->customer?->document_number)
                                    <small class="text-secondary font-mono">{{ $payment->customer->document_number }}</small>
                                @endif
                            </td>
                            <td class="font-mono text-info">
                                {{ $payment->sale?->invoice_number ?? $payment->creditAccount?->sale?->invoice_number ?? 'CARTERA ANT.' }}
                            </td>
                            <td>
                                @if ($payment->creditAccount?->type === 'layaway')
                                    <span class="badge bg-info bg-opacity-25 text-info border border-info">Plan Separe</span>
                                @else
                                    <span class="badge bg-warning bg-opacity-25 text-warning border border-warning">Crédito / Fiado</span>
                                @endif
                            </td>
                            <td class="small">
                                <span class="badge bg-dark border border-secondary font-mono text-uppercase">{{ $payment->payment_method }}</span>
                                @if ($payment->reference)
                                    <span class="font-mono text-info ms-1">[{{ $payment->reference }}]</span>
                                @endif
                                @if ($payment->notes)
                                    <div class="text-secondary mt-1">{{ $payment->notes }}</div>
                                @endif
                            </td>
                            <td class="text-end font-mono fw-bolder text-success">+${{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td class="text-end font-mono">
                                @if (($payment->creditAccount?->balance ?? 0) > 0)
                                    <span class="text-warning">${{ number_format($payment->creditAccount->balance, 0, ',', '.') }}</span>
                                @else
                                    <span class="badge bg-success">PAZ Y SALVO</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('credits.payments.receipt', ['payment' => $payment->id, 'autoprint' => 1]) }}"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-warning rounded-3 px-2 py-2 fw-bold">
                                    <i class="bi bi-printer-fill"></i> 80mm
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-secondary py-4">
                                No se encontraron abonos de cartera con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $payments->links() }}
        </div>
    </div>
@endsection
