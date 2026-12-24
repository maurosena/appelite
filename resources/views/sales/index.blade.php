@extends('layouts.app')

@section('title', 'Historial de Ventas — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.45);">
            <i class="bi bi-receipt-cutoff me-1"></i> FACTURACIÓN & AUDITORÍA POS
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Historial de Ventas</h1>
@endsection

@section('actions')
    <a href="{{ route('reports.index') }}" class="btn btn-outline-info btn-touch">
        <i class="bi bi-bar-chart-line-fill"></i> Reporte por Rango de Fechas
    </a>
@endsection

@section('content')
    <div class="elite-card p-3 mb-4" style="border-left: 5px solid #10b981;">
        <form action="{{ route('sales.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small text-secondary fw-bold mb-1">Buscar Factura / Cliente</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control form-control-touch"
                       placeholder="FAC-..., cliente o vendedor...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-info fw-bold mb-1">Usuario / Vendedor</label>
                <select name="user_id" class="form-select form-select-touch fw-bold">
                    <option value="">Todos los usuarios</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) request('user_id') === $u->id)>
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
                <label class="form-label small text-secondary fw-bold mb-1">Tipo</label>
                <select name="sale_type" class="form-select form-select-touch">
                    <option value="">Todas</option>
                    <option value="cash" @selected(request('sale_type') === 'cash')>Contado</option>
                    <option value="credit" @selected(request('sale_type') === 'credit')>Crédito</option>
                    <option value="layaway" @selected(request('sale_type') === 'layaway')>Separe</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-success btn-touch flex-grow-1 fw-bold">
                    <i class="bi bi-funnel-fill"></i> Filtrar
                </button>
                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-touch" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top border-secondary border-opacity-25 small">
            <span class="text-secondary">
                Mostrando <strong class="text-white font-mono">{{ $filteredSalesCount }}</strong> factura(s) con los filtros actuales
            </span>
            <span class="badge bg-success bg-opacity-25 text-success border border-success fs-6 font-mono px-3 py-2">
                Valor Total Vendido: ${{ number_format($filteredSalesTotal, 0, ',', '.') }}
            </span>
        </div>
    </div>

    <div class="elite-card p-4">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-secondary small text-uppercase">
                        <th>Factura</th>
                        <th>Fecha</th>
                        <th>Vendedor</th>
                        <th>Cliente</th>
                        <th>Artículos</th>
                        <th>Tipo / Pago</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Pagado</th>
                        <th class="text-end">Saldo</th>
                        <th class="text-end">Acciones / Ticket</th>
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
                                        @if ($item->quantity > 0)
                                            <span class="badge bg-secondary font-mono">{{ $item->quantity }}x</span>
                                            {{ $item->product_name }}
                                            <span class="text-secondary font-mono">({{ $item->barcode }})</span>
                                        @else
                                            <span class="text-decoration-line-through text-secondary">{{ $item->product_name }}</span>
                                        @endif
                                        @if ($item->returned_quantity > 0)
                                            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger font-mono ms-1">
                                                Devuelto: {{ $item->returned_quantity }}x
                                            </span>
                                        @endif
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
                                <small class="text-secondary d-block text-uppercase mt-1">{{ $sale->payment_method }}</small>
                            </td>
                            <td class="text-end font-mono fw-bolder">${{ number_format($sale->total, 0, ',', '.') }}</td>
                            <td class="text-end font-mono text-success">${{ number_format($sale->amount_paid, 0, ',', '.') }}</td>
                            <td class="text-end font-mono">
                                @if ($sale->balance_due > 0)
                                    <span class="text-warning fw-bold">${{ number_format($sale->balance_due, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-secondary">$0</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @if ($sale->items->where('quantity', '>', 0)->isNotEmpty())
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger rounded-3 px-2 py-2 fw-bold"
                                                data-bs-toggle="modal"
                                                data-bs-target="#returnSaleModal{{ $sale->id }}"
                                                title="Devolver producto(s) y descontar de la factura/cartera">
                                            <i class="bi bi-arrow-return-left"></i> Devolver
                                        </button>
                                    @endif
                                    <button type="button"
                                            class="btn btn-sm btn-outline-warning rounded-3 px-2 py-2 fw-bold"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editSaleModal{{ $sale->id }}"
                                            title="Corregir cliente o pasar de Contado a Crédito / Plan Separe">
                                        <i class="bi bi-pencil-square"></i> Corregir
                                    </button>
                                    <a href="{{ route('pos.receipt.show', $sale) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-info rounded-3 px-2 py-2 fw-bold">
                                        <i class="bi bi-printer-fill"></i> 80mm
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-secondary py-4">No se encontraron facturas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $sales->links() }}
        </div>
    </div>

    <!-- Modales para Corregir Venta (Asignar Cliente, Pasar de Contado a Crédito / Plan Separe) -->
    @foreach ($sales as $sale)
        <div class="modal fade" id="editSaleModal{{ $sale->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <form action="{{ route('sales.update', $sale) }}" method="POST" class="modal-content elite-card border-warning">
                    @csrf
                    @method('PUT')
                    <div class="modal-header border-secondary border-opacity-25">
                        <h5 class="modal-title fw-bold text-white">
                            <i class="bi bi-pencil-square text-warning me-2"></i>Corregir Venta {{ $sale->invoice_number }}
                            <span class="badge bg-dark border border-secondary font-mono ms-2">Total: ${{ number_format($sale->total, 0, ',', '.') }}</span>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-3 rounded-4 mb-3 small" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3);">
                            <i class="bi bi-lightbulb-fill text-warning me-1"></i>
                            Si esta venta se registró por error como <strong>Contado / Cliente Mostrador</strong> y era a <strong>Crédito o Plan Separe</strong>, selecciona el cliente, cambia la modalidad e indica cuánto dejó de abono inicial (o <code>0</code> si no dejó abono). El sistema creará la cartera y ajustará la caja automáticamente.
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label class="form-label small text-secondary fw-bold">Cliente de la Factura</label>
                                <select name="customer_id" class="form-select form-select-touch">
                                    <option value="">Cliente Mostrador (Solo Contado)</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected($sale->customer_id === $customer->id)>
                                            {{ $customer->name }} ({{ $customer->document_type }} {{ $customer->document_number }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-5">
                                <label class="form-label small text-secondary fw-bold">Modalidad de Venta</label>
                                <select name="sale_type"
                                        class="form-select form-select-touch fw-bold sale-type-selector"
                                        data-sale-id="{{ $sale->id }}"
                                        data-sale-total="{{ (float) $sale->total }}"
                                        required>
                                    <option value="cash" @selected($sale->sale_type === 'cash')>🟢 Contado Inmediato</option>
                                    <option value="credit" @selected($sale->sale_type === 'credit')>🟡 Crédito / Fiado</option>
                                    <option value="layaway" @selected($sale->sale_type === 'layaway')>🔵 Plan Separe</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label small text-secondary fw-bold">Medio de Pago</label>
                                <select name="payment_method" class="form-select form-select-touch" required>
                                    @foreach (['cash' => '💵 Efectivo', 'nequi' => '📱 Nequi', 'daviplata' => '📲 Daviplata', 'transfer' => '🏦 Transferencia', 'card' => '💳 Tarjeta'] as $pmKey => $pmLabel)
                                        <option value="{{ $pmKey }}" @selected($sale->payment_method === $pmKey)>{{ $pmLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label small text-warning fw-bold">Abono Inicial Recibido ($)</label>
                                <input type="number"
                                       name="amount_paid"
                                       id="editSaleAmountPaid{{ $sale->id }}"
                                       value="{{ $sale->sale_type === 'cash' ? (float) $sale->total : (float) $sale->amount_paid }}"
                                       min="0"
                                       max="{{ (float) $sale->total }}"
                                       step="100"
                                       class="form-control form-control-touch font-mono fw-bolder text-success">
                                <small class="text-secondary">Pon <code>0</code> si fue fiado sin cuota inicial.</small>
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label small text-secondary fw-bold">Fecha 1.ª Cuota Cartera</label>
                                <input type="date"
                                       name="due_date"
                                       value="{{ $sale->creditAccount?->next_due_date?->toDateString() ?? $sale->creditAccount?->due_date?->toDateString() ?? now()->addDays(15)->toDateString() }}"
                                       class="form-control form-control-touch font-mono">
                            </div>

                            <div class="col-6 col-md-4">
                                <label class="form-label small text-secondary fw-bold">Frecuencia de Pago</label>
                                <select name="billing_frequency" class="form-select form-select-touch fw-bold">
                                    <option value="biweekly" @selected(($sale->creditAccount?->billing_frequency ?? 'biweekly') === 'biweekly')>📅 Quincenal (15 días)</option>
                                    <option value="monthly" @selected($sale->creditAccount?->billing_frequency === 'monthly')>🗓️ Mensual (Cada mes)</option>
                                </select>
                            </div>

                            <div class="col-6 col-md-2">
                                <label class="form-label small text-secondary fw-bold">N° Cuotas</label>
                                <input type="number"
                                       name="installments_count"
                                       value="{{ $sale->creditAccount?->installments_count ?? 2 }}"
                                       min="1"
                                       max="24"
                                       class="form-control form-control-touch font-mono">
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label small text-secondary fw-bold">Observación / Nota</label>
                                <input type="text"
                                       name="notes"
                                       value="{{ $sale->notes }}"
                                       class="form-control form-control-touch"
                                       placeholder="Ej: Corregido a crédito de cliente...">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary border-opacity-25">
                        <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning btn-touch text-dark fw-bolder">
                            <i class="bi bi-check2-circle"></i> Guardar Corrección
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if ($sale->items->where('quantity', '>', 0)->isNotEmpty())
            <!-- Modal Devolución de Productos (Descuenta Factura, Cartera, Cuotas y opcionalmente Reingresa Stock) -->
            <div class="modal fade" id="returnSaleModal{{ $sale->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <form action="{{ route('sales.return', $sale) }}" method="POST" class="modal-content elite-card border-danger">
                        @csrf
                        <div class="modal-header border-secondary border-opacity-25">
                            <h5 class="modal-title fw-bold text-white">
                                <i class="bi bi-arrow-return-left text-danger me-2"></i>Devolución de Productos — {{ $sale->invoice_number }}
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="p-3 rounded-4 mb-3 small" style="background: rgba(225, 29, 72, 0.12); border: 1px solid rgba(225, 29, 72, 0.35);">
                                <i class="bi bi-info-circle-fill text-danger me-1"></i>
                                Indica cuántas unidades devuelve el cliente de cada artículo. El sistema descontará el valor de la <strong>factura</strong>@if ($sale->creditAccount), reducirá el <strong>saldo de cartera</strong> (${{ number_format($sale->creditAccount->balance, 0, ',', '.') }}) y <strong>recalculará las cuotas pendientes</strong>@endif automáticamente.
                            </div>

                            <div class="table-responsive mb-3">
                                <table class="table table-dark align-middle mb-0">
                                    <thead>
                                        <tr class="text-secondary small text-uppercase">
                                            <th>Artículo Facturado</th>
                                            <th class="text-end">Precio Unit.</th>
                                            <th class="text-center">Facturado</th>
                                            <th class="text-center" style="width: 150px;">Cant. a Devolver</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($sale->items->where('quantity', '>', 0) as $item)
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
                                           id="restockSale{{ $sale->id }}" checked>
                                    <label class="form-check-label fw-bold text-white" for="restockSale{{ $sale->id }}">
                                        Reingresar producto(s) al inventario (+ Stock en Kardex)
                                    </label>
                                </div>
                                <small class="text-secondary d-block mt-1">
                                    Desmarca esta casilla únicamente si <strong>ya habías ingresado manualmente</strong> el producto por Inventario Kardex, para ajustar solo la factura/cartera sin duplicar el stock.
                                </small>
                            </div>

                            <div>
                                <label class="form-label small text-secondary fw-bold">Motivo de la Devolución</label>
                                <input type="text" name="reason" class="form-control form-control-touch"
                                       placeholder="Ej: Cambio de talla / Cliente devolvió prenda a los 2 días" required>
                            </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-25">
                            <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger btn-touch fw-bolder">
                                <i class="bi bi-check2-circle"></i> Confirmar Devolución y Ajustar Saldo
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.sale-type-selector').forEach(select => {
        select.addEventListener('change', function () {
            const saleId = this.dataset.saleId;
            const total = parseFloat(this.dataset.saleTotal || 0);
            const paidInput = document.getElementById('editSaleAmountPaid' + saleId);
            if (!paidInput) return;

            if (this.value === 'cash') {
                paidInput.value = total;
            } else if (parseFloat(paidInput.value || 0) >= total) {
                paidInput.value = 0;
            }
        });
    });
</script>
@endpush
