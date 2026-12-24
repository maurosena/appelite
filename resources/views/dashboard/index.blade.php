@extends('layouts.app')

@section('title', 'Dashboard — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(225, 29, 72, 0.2); color: #fb7185; border: 1px solid rgba(225, 29, 72, 0.4);">
            <i class="bi bi-stars me-1"></i> URBAN LUXURY STORE
        </span>
        <span class="text-secondary small font-mono" data-client-clock>{{ now()->format('d/m/Y H:i') }}</span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Centro de Control ELITE</h1>
@endsection

@section('actions')
    <a href="{{ route('products.index') }}" class="btn btn-outline-light btn-touch">
        <i class="bi bi-plus-circle"></i> Nuevo Producto
    </a>
    <a href="{{ route('credits.index') }}" class="btn btn-warning btn-touch text-dark">
        <i class="bi bi-wallet2"></i> Cobrar Cartera
    </a>
@endsection

@section('content')
    <!-- Marcas Insignia -->
    <div class="elite-card p-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3"
         style="background: linear-gradient(90deg, rgba(225,29,72,0.16) 0%, rgba(19,23,34,0.95) 55%, rgba(6,182,212,0.14) 100%);">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('images/logo-elite.jpg') }}"
                 alt="Logo ELITE"
                 width="64"
                 height="64"
                 decoding="async"
                 class="rounded-4 shadow border border-light border-opacity-25"
                 style="width: 64px; height: 64px; object-fit: cover;">
            <div>
                <div class="fw-bolder text-white fs-5">ELITE — Marcas Top en Tienda</div>
                <small class="text-secondary">Ropa, Sneakers, Lociones y Relojería con lectura rápida de código de barras</small>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @foreach ($topBrands as $brand)
                <span class="brand-pill {{ strtolower($brand->name) === 'diesel' ? 'brand-pill-diesel' : '' }}">
                    {{ $brand->name }} <span class="text-info ms-1">({{ $brand->products_count }})</span>
                </span>
            @endforeach
        </div>
    </div>

    <!-- Tarjetas KPI con Colores por Contexto -->
    <div class="row g-3 mb-4">
        <!-- Contexto POS / Ventas Hoy (Esmeralda) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #10b981;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-uppercase small fw-bold" style="color: #34d399; letter-spacing: 0.8px;">Ventas de Hoy</span>
                        <h2 class="fw-bolder text-white mt-2 mb-1 font-mono">${{ number_format($todaySales, 0, ',', '.') }}</h2>
                        <small class="text-secondary">Acumulado mes: ${{ number_format($monthSales, 0, ',', '.') }}</small>
                    </div>
                    <div class="rounded-4 p-3" style="background: rgba(16, 185, 129, 0.16); color: #34d399;">
                        <i class="bi bi-cash-Register fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contexto Cartera / Créditos (Ámbar) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #f59e0b;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-uppercase small fw-bold" style="color: #fbbf24; letter-spacing: 0.8px;">Cartera por Cobrar</span>
                        <h2 class="fw-bolder text-white mt-2 mb-1 font-mono">${{ number_format($totalPortfolio, 0, ',', '.') }}</h2>
                        <small class="text-secondary">{{ $activeCreditsCount }} créditos / separe activos</small>
                    </div>
                    <div class="rounded-4 p-3" style="background: rgba(245, 158, 11, 0.16); color: #fbbf24;">
                        <i class="bi bi-wallet2 fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contexto Inventario / Stock (Cian) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #06b6d4;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-uppercase small fw-bold" style="color: #22d3ee; letter-spacing: 0.8px;">Unidades en Stock</span>
                        <h2 class="fw-bolder text-white mt-2 mb-1 font-mono">{{ number_format($totalUnitsInStock, 0, ',', '.') }}</h2>
                        <small class="text-secondary">{{ $totalProducts }} referencias activas</small>
                    </div>
                    <div class="rounded-4 p-3" style="background: rgba(6, 182, 212, 0.16); color: #22d3ee;">
                        <i class="bi bi-box-seam-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contexto Alertas / Catálogo (Rojo Diesel) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #e11d48;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-uppercase small fw-bold" style="color: #fb7185; letter-spacing: 0.8px;">Alerta Bajo Stock</span>
                        <h2 class="fw-bolder text-white mt-2 mb-1 font-mono">{{ $lowStockProducts->count() }}</h2>
                        <small class="text-secondary">{{ $totalCustomers }} clientes VIP registrados</small>
                    </div>
                    <div class="rounded-4 p-3" style="background: rgba(225, 29, 72, 0.16); color: #fb7185;">
                        <i class="bi bi-exclamation-diamond-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Últimas Ventas Realizadas -->
        <div class="col-12 col-xl-7">
            <div class="elite-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-white mb-0"><i class="bi bi-receipt text-success me-2"></i>Movimientos Recientes de Caja</h5>
                        <small class="text-secondary">Ventas de contado, créditos y plan separe</small>
                    </div>
                    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-light rounded-3 px-3 py-2">Ver todas</a>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-secondary small text-uppercase">
                                <th>Factura</th>
                                <th>Cliente</th>
                                <th>Modalidad</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSales as $sale)
                                <tr>
                                    <td class="font-mono fw-bold text-info">{{ $sale->invoice_number }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $sale->customer?->name ?? 'Cliente Mostrador' }}</div>
                                        <small class="text-secondary">{{ $sale->sold_at->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td>
                                        @if ($sale->sale_type === 'cash')
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-2 py-1">Contado</span>
                                        @elseif ($sale->sale_type === 'credit')
                                            <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-2 py-1">Crédito</span>
                                        @else
                                            <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50 px-2 py-1">Plan Separe</span>
                                        @endif
                                    </td>
                                    <td class="text-end font-mono fw-bold">${{ number_format($sale->total, 0, ',', '.') }}</td>
                                    <td class="text-end font-mono">
                                        @if ($sale->balance_due > 0)
                                            <span class="text-warning fw-bold">${{ number_format($sale->balance_due, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-success"><i class="bi bi-check2-all"></i> Pagado</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">Aún no hay ventas registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Productos con Stock Crítico -->
        <div class="col-12 col-xl-5">
            <div class="elite-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-white mb-0"><i class="bi bi-bell-fill text-danger me-2"></i>Reposición Urgente</h5>
                        <small class="text-secondary">Artículos en o por debajo del stock mínimo</small>
                    </div>
                    <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-info rounded-3 px-3 py-2">Abastecer</a>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse ($lowStockProducts as $prod)
                        <div class="p-3 rounded-4 d-flex align-items-center justify-content-between gap-2"
                             style="background: rgba(225, 29, 72, 0.08); border: 1px solid rgba(225, 29, 72, 0.25);">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="brand-pill brand-pill-diesel">{{ $prod->brand?->name ?? 'Marca' }}</span>
                                    <span class="font-mono small text-secondary"><i class="bi bi-upc"></i> {{ $prod->barcode }}</span>
                                </div>
                                <div class="fw-bold text-white mt-1">{{ $prod->name }}</div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-danger fs-6 font-mono">{{ $prod->stock }} uds</span>
                                <div class="small text-secondary mt-1">Mín: {{ $prod->min_stock }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary py-4">
                            <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                            Todo el inventario se encuentra en niveles óptimos.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
