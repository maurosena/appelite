@extends('layouts.app')

@section('title', 'Inventario Kardex — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(6, 182, 212, 0.2); color: #22d3ee; border: 1px solid rgba(6, 182, 212, 0.45);">
            <i class="bi bi-boxes me-1"></i> CONTROL DE BODEGA & KARDEX
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Movimientos de Inventario</h1>
@endsection

@section('content')
    <!-- Resumen de Valoración de Inventario (Contexto Cian) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #06b6d4;">
                <span class="text-uppercase small fw-bold text-info">Costo Total en Bodega</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">${{ number_format($totalInventoryCost, 0, ',', '.') }}</h3>
                <small class="text-secondary">Capital invertido en mercancía</small>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #10b981;">
                <span class="text-uppercase small fw-bold text-success">Valor Comercial Estimado</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">${{ number_format($totalInventorySale, 0, ',', '.') }}</h3>
                <small class="text-secondary">Proyección a precio de venta</small>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #e11d48;">
                <span class="text-uppercase small fw-bold text-danger">Referencias en Alerta</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">{{ $lowStockCount }} productos</h3>
                <small class="text-secondary">Requieren reabastecimiento</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Formulario Táctil de Entrada / Salida por Código de Barras -->
        <div class="col-12 col-xl-4">
            <div class="elite-card p-4" style="border-top: 4px solid #06b6d4;">
                <h5 class="fw-bold text-white mb-1"><i class="bi bi-upc-scan text-info me-2"></i>Registrar Movimiento</h5>
                <p class="text-secondary small mb-3">Escanea el código de barras o selecciona el artículo para ingresar mercancía o ajustar stock.</p>

                <form action="{{ route('inventory.movements.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small text-secondary fw-bold">Código de Barras / Producto</label>
                        <input type="text" name="barcode_or_id" list="productsDatalist"
                               class="form-control form-control-touch font-mono"
                               placeholder="Escanear código EAN o elegir..." required autofocus>
                        <datalist id="productsDatalist">
                            @foreach ($products as $prod)
                                <option value="{{ $prod->barcode }}">{{ $prod->name }} ({{ $prod->brand?->name }}) — Stock: {{ $prod->stock }}</option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-secondary fw-bold">Tipo de Operación</label>
                        <select name="type" id="inventoryMovementType" class="form-select form-select-touch fw-bold" required>
                            <option value="in">🟢 Entrada de Mercancía (+ Suma)</option>
                            <option value="out">🔴 Salida por Avería / Muestra (- Resta)</option>
                            <option value="return">🔵 Devolución de Cliente (+ Suma)</option>
                            <option value="adjustment">🟡 Ajuste Físico Exacto (= Fija Stock)</option>
                        </select>
                    </div>

                    <div id="inventoryReturnSaleBox" class="p-3 rounded-4 mb-3 d-none"
                         style="background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.4);">
                        <label class="form-label small text-warning fw-bold mb-1">
                            <i class="bi bi-wallet2 me-1"></i> Asociar a Factura / Cartera (Recomendado)
                        </label>
                        <select name="sale_id" class="form-select form-select-touch">
                            <option value="">-- Solo sumar al inventario (sin afectar cartera) --</option>
                            @foreach ($returnableSales as $rSale)
                                <option value="{{ $rSale->id }}">
                                    {{ $rSale->invoice_number }} — {{ $rSale->customer?->name ?? 'Mostrador' }}
                                    ({{ $rSale->sale_type === 'cash' ? 'Contado' : 'Saldo: $'.number_format($rSale->balance_due, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-secondary d-block mt-1">
                            Si eliges la factura, el sistema además <strong>descontará el producto de la cartera del cliente y recalculará sus cuotas</strong>.
                        </small>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-secondary fw-bold">Cantidad</label>
                            <input type="number" name="quantity" class="form-control form-control-touch font-mono fw-bold" value="1" min="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary fw-bold">Costo Unit. (Opcional)</label>
                            <input type="number" name="unit_cost" class="form-control form-control-touch font-mono" placeholder="Ej: 180000" min="0">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-secondary fw-bold">Motivo / N° Remisión Proveedor</label>
                        <input type="text" name="notes" class="form-control form-control-touch" placeholder="Ej: Llegada importación Diesel #405" required>
                    </div>

                    <button type="submit" class="btn btn-info btn-touch w-100 text-dark fw-bolder">
                        <i class="bi bi-check2-circle fs-5"></i> Aplicar Movimiento al Kardex
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabla de Auditoría Kardex -->
        <div class="col-12 col-xl-8">
            <div class="elite-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-white mb-0">Historial Kardex en Tiempo Real</h5>
                        <small class="text-secondary">Trazabilidad completa de entradas, ventas POS y ajustes</small>
                    </div>
                    <form action="{{ route('inventory.index') }}" method="GET" class="d-flex gap-2">
                        <select name="type" class="form-select form-select-sm bg-dark text-white border-secondary rounded-3" onchange="this.form.submit()">
                            <option value="">Todos los tipos</option>
                            <option value="in" @selected(request('type') === 'in')>Entradas</option>
                            <option value="sale" @selected(request('type') === 'sale')>Ventas POS</option>
                            <option value="return" @selected(request('type') === 'return')>Devoluciones</option>
                            <option value="out" @selected(request('type') === 'out')>Salidas</option>
                            <option value="adjustment" @selected(request('type') === 'adjustment')>Ajustes</option>
                        </select>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-secondary small text-uppercase">
                                <th>Fecha</th>
                                <th>Producto / Código</th>
                                <th>Tipo</th>
                                <th class="text-center">Cant.</th>
                                <th class="text-center">Stock Ant. ➔ Nuevo</th>
                                <th>Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movements as $mov)
                                <tr>
                                    <td class="small text-secondary font-mono">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <div class="fw-bold text-white">{{ $mov->product?->name ?? 'Producto eliminado' }}</div>
                                        <small class="text-info font-mono"><i class="bi bi-upc"></i> {{ $mov->product?->barcode }}</small>
                                    </td>
                                    <td>
                                        @if ($mov->type === 'in')
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success">Entrada</span>
                                        @elseif ($mov->type === 'sale')
                                            <span class="badge bg-info bg-opacity-25 text-info border border-info">Venta POS</span>
                                        @elseif ($mov->type === 'out')
                                            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger">Salida</span>
                                        @elseif ($mov->type === 'return')
                                            <span class="badge bg-primary bg-opacity-25 text-primary border border-primary">Devolución</span>
                                        @else
                                            <span class="badge bg-warning bg-opacity-25 text-warning border border-warning">Ajuste</span>
                                        @endif
                                    </td>
                                    <td class="text-center font-mono fw-bolder">{{ $mov->quantity }}</td>
                                    <td class="text-center font-mono">
                                        <span class="text-secondary">{{ $mov->previous_stock }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-info"></i>
                                        <span class="fw-bold text-white">{{ $mov->new_stock }}</span>
                                    </td>
                                    <td class="small text-secondary">{{ $mov->notes }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-secondary py-4">Sin movimientos registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $movements->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const typeSelect = document.getElementById('inventoryMovementType');
        const returnSaleBox = document.getElementById('inventoryReturnSaleBox');

        function toggleReturnSaleBox() {
            if (!typeSelect || !returnSaleBox) return;
            returnSaleBox.classList.toggle('d-none', typeSelect.value !== 'return');
        }

        typeSelect?.addEventListener('change', toggleReturnSaleBox);
        toggleReturnSaleBox();
    })();
</script>
@endpush
