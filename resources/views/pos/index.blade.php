@extends('layouts.app')

@section('title', 'Terminal POS Touch — ELITE URBAN STORE')

@push('styles')
<style>
    .pos-product-card {
        background: #171c2b;
        border: 2px solid rgba(255, 255, 255, 0.08);
        border-radius: 18px;
        padding: 14px;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .pos-product-card:hover {
        border-color: #10b981;
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(16, 185, 129, 0.18);
    }

    .pos-product-card:active {
        transform: scale(0.96);
        background: rgba(16, 185, 129, 0.15);
    }

    .pos-filter-pill {
        min-height: 48px;
        padding: 8px 18px;
        border-radius: 14px;
        font-weight: 700;
        border: 1px solid rgba(255, 255, 255, 0.12);
        background: #141926;
        color: #cbd5e1;
        white-space: nowrap;
        transition: all 0.15s ease;
    }

    .pos-filter-pill.active {
        background: linear-gradient(135deg, #e11d48, #be123c);
        color: #fff;
        border-color: transparent;
        box-shadow: 0 6px 18px rgba(225, 29, 72, 0.35);
    }

    .pos-qty-btn {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        font-size: 1.2rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .barcode-scanner-box {
        background: rgba(16, 185, 129, 0.1);
        border: 2px solid rgba(16, 185, 129, 0.45);
        border-radius: 18px;
        padding: 10px 14px;
    }

    @media (max-width: 575.98px) {
        .pos-product-card {
            padding: 10px;
            border-radius: 14px;
        }
    }
</style>
@endpush

@section('header')
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.45);">
            <i class="bi bi-upc-scan me-1"></i> ESCÁNER YHDAA YHD-9300D (MANOS LIBRES)
        </span>
        <span class="badge rounded-pill px-3 py-2 bg-dark border border-secondary text-info font-mono">
            S/N: {{ $scannerConfig['serial_number'] ?? '9324080038' }} • USB 1D/2D
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Terminal Punto de Venta (POS)</h1>
@endsection

@section('actions')
    <a href="{{ route('pos.mobile') }}" class="btn btn-outline-success btn-touch fw-bold">
        <i class="bi bi-phone-fill"></i> POS Móvil (Cámara)
    </a>
    <button type="button" class="btn btn-warning btn-touch text-dark fw-bolder" onclick="window.posCart.openCashDrawer('Apertura manual en barra superior')">
        <i class="bi bi-inbox-fill"></i> Abrir Cajón (F8)
    </button>
    <button type="button" class="btn btn-outline-light btn-touch" data-bs-toggle="modal" data-bs-target="#cashDrawerConfigModal">
        <i class="bi bi-cpu-fill text-info"></i> Hardware POS (YHD-9300D / T80A)
    </button>
    <button type="button" class="btn btn-outline-info btn-touch" data-bs-toggle="modal" data-bs-target="#quickCustomerModal">
        <i class="bi bi-person-plus-fill"></i> Crear Cliente Rápido
    </button>
@endsection

@section('content')
    <div class="elite-card p-3 mb-3 d-flex d-lg-none align-items-center justify-content-between gap-2"
         style="border-left: 5px solid #10b981; background: rgba(16, 185, 129, 0.14);">
        <div>
            <div class="fw-bolder text-white small">¿Vendiendo desde el celular o a domicilio?</div>
            <small class="text-secondary">Usa la cámara trasera para escanear códigos y enviar comprobante por WhatsApp.</small>
        </div>
        <a href="{{ route('pos.mobile') }}" class="btn btn-success btn-sm rounded-3 fw-bolder text-dark flex-shrink-0 px-3 py-2" style="background: #10b981; border: none;">
            <i class="bi bi-camera-fill me-1"></i> Abrir Móvil
        </a>
    </div>

    <div class="row g-4">
        <!-- COLUMNA IZQUIERDA: ESCÁNER BARCODE + CATÁLOGO TÁCTIL -->
        <div class="col-12 col-xl-7">
            <!-- Barra de Escaneo de Código de Barras (Siempre enfocada) -->
            <div class="barcode-scanner-box mb-3">
                <form id="barcodeForm" class="row g-2 align-items-center">
                    <div class="col-12 col-md-7">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0 text-success fs-4">
                                <i class="bi bi-upc-scan"></i>
                            </span>
                            <input type="text"
                                   id="barcodeInput"
                                   class="form-control form-control-touch border-0 bg-transparent text-white fw-bold font-mono fs-5"
                                   placeholder="Escanear código de barras o SKU + Enter..."
                                   autocomplete="off"
                                   autofocus>
                        </div>
                    </div>
                    <div class="col-12 col-md-5 d-flex gap-2">
                        <input type="search"
                               id="searchCatalogInput"
                               class="form-control form-control-touch"
                               placeholder="Buscar Diesel, Boss, Oakley...">
                        <button type="submit" class="btn btn-success btn-touch px-3" title="Buscar código">
                            <i class="bi bi-arrow-return-left fs-5"></i>
                        </button>
                    </div>
                </form>
                <div id="scannerFeedback" class="small text-success px-2 mt-1 d-none"></div>
            </div>

            <!-- Filtros Táctiles por Categoría -->
            <div class="d-flex gap-2 overflow-x-auto pb-2 mb-2">
                <button type="button" class="pos-filter-pill active" data-category="all">
                    <i class="bi bi-grid-fill me-1"></i> Todo ({{ $products->count() }})
                </button>
                @foreach ($categories as $category)
                    <button type="button" class="pos-filter-pill" data-category="{{ $category->id }}">
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>

            <!-- Filtros Rápidos por Marca (Juvenil / Luxury) -->
            <div class="d-flex gap-2 overflow-x-auto pb-3 mb-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-2 fw-bold brand-filter active" data-brand="all">
                    Todas las Marcas
                </button>
                @foreach ($brands as $brand)
                    <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3 py-2 fw-bold brand-filter" data-brand="{{ $brand->id }}">
                        {{ $brand->name }}
                    </button>
                @endforeach
            </div>

            <!-- Grilla Touch de Productos -->
            <div class="row g-3" id="posProductsGrid" style="max-height: 62vh; overflow-y: auto; padding-right: 4px;">
                @foreach ($products as $product)
                    @php
                        $pricing = $product->resolvePricing($activePromotions);
                    @endphp
                    <div class="col-6 col-md-4 pos-product-item"
                         data-id="{{ $product->id }}"
                         data-name="{{ strtolower($product->name.' '.$product->brand?->name.' '.$product->barcode.' '.$product->sku) }}"
                         data-category="{{ $product->category_id }}"
                         data-brand="{{ $product->brand_id }}">
                        <div class="pos-product-card"
                             style="{{ $pricing['has_promotion'] ? 'border-color: rgba(245, 158, 11, 0.55);' : '' }}"
                             onclick="window.posCart.addItem({
                                 id: {{ $product->id }},
                                 name: @js($product->name),
                                 brand: @js($product->brand?->name ?? 'General'),
                                 barcode: @js($product->barcode ?? $product->sku),
                                 price: {{ (float) $pricing['final_price'] }},
                                 original_price: {{ (float) $pricing['original_price'] }},
                                 promo_badge: @js($pricing['badge']),
                                 stock: {{ (int) $product->stock }}
                             })">
                            <div>
                                <div class="d-flex justify-content-between align-items-center gap-1 mb-2">
                                    <span class="brand-pill {{ strtolower($product->brand?->name ?? '') === 'diesel' ? 'brand-pill-diesel' : '' }}">
                                        {{ $product->brand?->name ?? 'ELITE' }}
                                    </span>
                                    <span class="badge {{ $product->stock <= $product->min_stock ? 'bg-danger' : 'bg-secondary bg-opacity-50' }} font-mono">
                                        {{ $product->stock }} uds
                                    </span>
                                </div>
                                @if ($pricing['has_promotion'])
                                    <div class="mb-1">
                                        <span class="badge bg-danger font-mono"><i class="bi bi-fire"></i> {{ $pricing['badge'] }}</span>
                                    </div>
                                @endif
                                <div class="fw-bold text-white lh-sm mb-2" style="font-size: 0.98rem;">
                                    {{ $product->name }}
                                </div>
                            </div>

                            <div class="pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-end">
                                <div>
                                    <small class="text-secondary d-block font-mono" style="font-size: 0.72rem;">
                                        <i class="bi bi-upc"></i> {{ $product->barcode }}
                                    </small>
                                    @if ($pricing['has_promotion'])
                                        <small class="text-secondary text-decoration-line-through font-mono d-block" style="font-size: 0.75rem;">
                                            ${{ number_format($pricing['original_price'], 0, ',', '.') }}
                                        </small>
                                        <span class="fs-5 fw-bolder text-warning font-mono">
                                            ${{ number_format($pricing['final_price'], 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="fs-5 fw-bolder text-success font-mono">
                                            ${{ number_format($product->sale_price, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                                <span class="rounded-3 d-inline-flex align-items-center justify-content-center"
                                      style="width: 36px; height: 36px; background: rgba(16, 185, 129, 0.2); color: #34d399;">
                                    <i class="bi bi-plus-lg fw-bold"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- COLUMNA DERECHA: TICKET DE VENTA / CRÉDITO / COBRO TOUCH -->
        <div class="col-12 col-xl-5">
            <div class="elite-card p-3 p-md-4 d-flex flex-column" style="border-top: 5px solid #10b981;">
                <!-- Encabezado del Ticket -->
                <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('images/logo-elite.jpg') }}"
                             alt="ELITE"
                             class="rounded-3 border border-secondary border-opacity-50"
                             style="width: 42px; height: 42px; object-fit: cover;">
                        <div>
                            <h5 class="fw-bolder text-white mb-0">Ticket de Venta ELITE</h5>
                            <small class="text-secondary" id="cartCountLabel">0 artículos seleccionados</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-3 px-3 py-2 fw-bold" onclick="window.posCart.clearCart()">
                        <i class="bi bi-trash3"></i> Vaciar
                    </button>
                </div>

                <!-- Selección de Cliente y Modalidad (Contado / Crédito / Plan Separe) -->
                <div class="row g-2 mb-3">
                    <div class="col-12 col-md-7">
                        <label class="form-label small text-secondary fw-bold mb-1">Cliente</label>
                        <select id="posCustomerId" class="form-select form-select-touch">
                            <option value="">Cliente Mostrador (Contado)</option>
                            @foreach ($customers as $customer)
                                @php
                                    $availableCredit = max(0, (float) $customer->credit_limit - (float) $customer->current_balance);
                                    $lastPendingDue = $customer->lastPendingInstallmentDueDate();
                                    $isBdayToday = $customer->isBirthdayToday();
                                @endphp
                                <option value="{{ $customer->id }}"
                                        data-available="{{ $availableCredit }}"
                                        data-current-balance="{{ (float) $customer->current_balance }}"
                                        data-last-due="{{ $lastPendingDue?->toDateString() ?? '' }}"
                                        data-last-due-display="{{ $lastPendingDue?->format('d/m/Y') ?? '' }}"
                                        data-birthday-today="{{ $isBdayToday ? '1' : '0' }}"
                                        data-customer-name="{{ $customer->name }}">
                                    {{ $customer->name }} ({{ $customer->document_number }}) — Cupo Disp: ${{ number_format($availableCredit, 0, ',', '.') }}
                                    @if ($isBdayToday)
                                        🎂 ¡CUMPLEAÑOS HOY!
                                    @endif
                                    @if ($lastPendingDue && $lastPendingDue->gte(today()))
                                        • Últ. cuota: {{ $lastPendingDue->format('d/m/Y') }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label small text-secondary fw-bold mb-1">Modalidad de Venta</label>
                        <select id="posSaleType" class="form-select form-select-touch fw-bold">
                            <option value="cash">🟢 Contado Inmediato</option>
                            <option value="credit">🟡 Crédito / Fiado</option>
                            <option value="layaway">🔵 Plan Separe</option>
                        </select>
                    </div>
                </div>

                <!-- Alerta en vivo si el cliente seleccionado cumple años hoy -->
                <div id="posBirthdayBanner" class="p-2 px-3 rounded-4 mb-3 d-none small"
                     style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.25), rgba(245, 158, 11, 0.22)); border: 1px solid rgba(245, 158, 11, 0.55); color: #fef3c7;">
                </div>

                <!-- Lista de Ítems en el Carrito -->
                <div id="posCartItems" class="flex-grow-1 overflow-y-auto mb-3 pe-1" style="max-height: 290px; min-height: 180px;">
                    <div class="text-center text-secondary py-5">
                        <i class="bi bi-upc-scan display-5 d-block mb-2 opacity-50"></i>
                        Toca un producto o escanea su código de barras para agregarlo.
                    </div>
                </div>

                <!-- Totales y Descuento -->
                <div class="p-3 rounded-4 mb-3" style="background: #111520; border: 1px solid rgba(255,255,255,0.07);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-secondary">Subtotal</span>
                        <span class="font-mono fw-bold fs-5" id="posSubtotalLabel">$0</span>
                    </div>
                    <div id="posListPriceRow" class="d-flex justify-content-between align-items-center mb-2 small d-none">
                        <span class="text-secondary">Precio lista (sin promo): <strong class="text-light font-mono" id="posListPriceLabel">$0</strong></span>
                        <button type="button" class="btn btn-sm btn-outline-warning rounded-2 py-0 px-2 fw-bold"
                                onclick="window.posCart.useListPrice()"
                                title="Cobrar sin descuento promocional (ideal para crédito)">
                            Usar Precio Lista
                        </button>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="text-secondary">Descuento ($)</span>
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.posCart.applyPercentDiscount(5)">-5%</button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.posCart.applyPercentDiscount(10)">-10%</button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.posCart.applyPercentDiscount(15)">-15%</button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.posCart.applyPercentDiscount(20)">-20%</button>
                            <input type="number" id="posDiscountInput" class="form-control form-control-sm text-end font-mono fw-bold ms-1"
                                   style="max-width: 115px; background: #181d2c; color: #fb7185;" value="0" min="0" step="1">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top border-secondary border-opacity-25">
                        <div>
                            <span class="text-warning fw-bold small d-block">Valor Manual Compra ($)</span>
                            <small class="text-secondary" style="font-size: 0.72rem;">Opcional: define el total acordado</small>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <input type="number" id="posManualTotalInput"
                                   class="form-control form-control-sm text-end font-mono fw-bolder"
                                   style="max-width: 145px; background: #181d2c; color: #fbbf24; border-color: rgba(245, 158, 11, 0.45);"
                                   placeholder="Automático" min="1" step="1">
                            <button type="button" id="posClearManualTotalBtn"
                                    class="btn btn-sm btn-outline-secondary rounded-2 py-1 px-2 d-none"
                                    title="Volver al cálculo automático"
                                    onclick="window.posCart.clearManualTotal()">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bolder fs-5 text-white">TOTAL A PAGAR</span>
                            <span id="posManualTotalBadge" class="badge bg-warning text-dark font-mono d-none" style="font-size: 0.68rem;">MANUAL</span>
                        </div>
                        <span class="font-mono fw-bolder fs-2 text-success" id="posTotalLabel">$0</span>
                    </div>
                </div>

                <!-- Opciones Adicionales para Crédito / Plan Separe -->
                <div id="posCreditOptions" class="p-3 rounded-4 mb-3 d-none"
                     style="background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.4);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold text-warning small text-uppercase">
                            <i class="bi bi-wallet2 me-1"></i> Configuración de Cartera / Cuotas
                        </div>
                        <span class="badge bg-warning text-dark font-mono" id="posInstallmentBadge">2 cuotas quincenales</span>
                    </div>
                    <div id="posUnifyToggleBox" class="p-2 px-3 rounded-3 mb-2 d-none"
                         style="background: rgba(139, 92, 246, 0.16); border: 1px solid rgba(139, 92, 246, 0.45);">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="posUnifyScheduleToggle">
                            <label class="form-check-label small fw-bold text-white" for="posUnifyScheduleToggle" id="posUnifyScheduleLabel">
                                Unificar con saldo pendiente y reformular plan
                            </label>
                        </div>
                        <div id="posUnifiedBalanceSummary" class="small font-mono text-info mt-1 d-none"></div>
                    </div>

                    <div id="posChainedDueNotice" class="p-2 px-3 rounded-3 mb-2 small d-none"
                         style="background: rgba(6, 182, 212, 0.14); border: 1px solid rgba(6, 182, 212, 0.35); color: #67e8f9;">
                        <!-- Aviso automático de encadenamiento de cuotas -->
                    </div>

                    <div id="posScheduleModeRow" class="mb-2 d-none">
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="pos_schedule_mode" id="posModeByCount" value="by_count" checked>
                            <label class="btn btn-sm btn-outline-info py-2 fw-bold" for="posModeByCount">
                                <i class="bi bi-hash me-1"></i> Por N° de Cuotas
                            </label>
                            <input type="radio" class="btn-check" name="pos_schedule_mode" id="posModeByAmount" value="by_amount">
                            <label class="btn btn-sm btn-outline-warning py-2 fw-bold" for="posModeByAmount">
                                <i class="bi bi-currency-dollar me-1"></i> Por Valor de Cuota
                            </label>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary mb-1">Frecuencia</label>
                            <select id="posBillingFrequency" class="form-select form-select-touch fw-bold">
                                <option value="biweekly" selected>📅 Quincenal (15d)</option>
                                <option value="monthly">🗓️ Mensual (30d)</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3" id="posInstallmentsCountCol">
                            <label class="form-label small text-secondary mb-1">N° de Cuotas</label>
                            <input type="number" id="posInstallments" class="form-control form-control-touch font-mono fw-bold" value="2" min="1" max="60">
                        </div>
                        <div class="col-6 col-md-3 d-none" id="posInstallmentAmountCol">
                            <label class="form-label small text-warning mb-1">Valor Cuota ($)</label>
                            <input type="number" id="posInstallmentAmountInput" class="form-control form-control-touch font-mono fw-bold text-warning" value="200000" min="100" step="1">
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label small text-secondary mb-1">Fecha 1.ª Cuota</label>
                            <input type="date" id="posFirstDueDate" class="form-control form-control-touch font-mono" value="{{ now()->addDays(15)->toDateString() }}">
                            <input type="hidden" id="posDueDate" value="{{ now()->addDays(30)->toDateString() }}">
                        </div>
                    </div>

                    <!-- Proyección Automática de Cuotas y Fechas -->
                    <div class="p-2 px-3 rounded-3 mt-2" style="background: #111520; border: 1px solid rgba(245, 158, 11, 0.3);">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-secondary fw-bold">VALOR CUOTA PROYECTADA:</span>
                            <span class="font-mono fw-bolder fs-5 text-warning" id="posInstallmentAmountLabel">$0</span>
                        </div>
                        <div id="posSchedulePreviewList" class="small font-mono text-light" style="max-height: 110px; overflow-y: auto;">
                            <!-- Cronograma proyectado en vivo -->
                        </div>
                    </div>
                </div>

                <!-- Método de Pago y Botones Rápidos de Billetes (Touch) -->
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small text-secondary fw-bold mb-1">Medio de Pago</label>
                        <select id="posPaymentMethod" class="form-select form-select-touch fw-bold">
                            <option value="cash">💵 Efectivo</option>
                            <option value="nequi">📱 Nequi</option>
                            <option value="daviplata">📲 Daviplata</option>
                            <option value="card">💳 Datáfono / Tarjeta</option>
                            <option value="transfer">🏦 Transferencia Bancolombia</option>
                            <option value="mixed">🔀 Pago Mixto (Efectivo + Otro)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-secondary fw-bold mb-1" id="posAmountPaidTitle">Valor Recibido / Abono ($)</label>
                        <input type="number" id="posAmountPaid" class="form-control form-control-touch font-mono fw-bolder fs-5 text-info" value="0" min="0" step="1000">
                    </div>
                </div>

                <!-- Bloque Desglose Pago Mixto (Efectivo + Transferencia/Nequi/Tarjeta) -->
                <div id="posMixedPaymentBox" class="p-3 rounded-4 mb-3 d-none"
                     style="background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.4);">
                    <div class="fw-bold text-info mb-2 small text-uppercase">
                        <i class="bi bi-arrows-angle-expand me-1"></i> Desglose de Pago Mixto (Efectivo + Medio Digital)
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary mb-1">1. Parte en Efectivo ($)</label>
                            <input type="number" id="posMixedCashAmount" class="form-control form-control-touch font-mono fw-bold text-success" value="0" min="0" step="1000">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary mb-1">2. Segundo Medio</label>
                            <select id="posMixedSecondMethod" class="form-select form-select-touch">
                                <option value="nequi">📱 Nequi</option>
                                <option value="daviplata">📲 Daviplata</option>
                                <option value="transfer">🏦 Transferencia</option>
                                <option value="card">💳 Tarjeta</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary mb-1">Valor 2° Medio ($)</label>
                            <input type="number" id="posMixedSecondAmount" class="form-control form-control-touch font-mono fw-bold text-info" value="0" min="0" step="1000">
                        </div>
                    </div>
                </div>

                <!-- Botonera Touch de Efectivo Rápido -->
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 py-2 px-3 fw-bold font-mono" onclick="window.posCart.setExactCash()">
                        Valor Exacto
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 py-2 px-3 fw-bold font-mono" onclick="window.posCart.addCash(50000)">
                        +$50.000
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 py-2 px-3 fw-bold font-mono" onclick="window.posCart.addCash(100000)">
                        +$100.000
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 py-2 px-3 fw-bold font-mono" onclick="window.posCart.addCash(200000)">
                        +$200.000
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 py-2 px-3 fw-bold font-mono" onclick="window.posCart.addCash(500000)">
                        +$500.000
                    </button>
                </div>

                <!-- Resumen de Cambio o Saldo a Cartera -->
                <div class="d-flex justify-content-between align-items-center px-3 py-2 rounded-3 mb-3"
                     style="background: rgba(255, 255, 255, 0.04);">
                    <span class="small fw-bold text-secondary" id="posBalanceCaption">Cambio a devolver:</span>
                    <span class="font-mono fw-bolder fs-5 text-warning" id="posBalanceValue">$0</span>
                </div>

                <!-- Botón Principal de Facturación Touch y Apertura Cajón -->
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-warning btn-touch px-3"
                            title="Abrir Cajón Monedero Audiotek 12V (F8)"
                            onclick="window.posCart.openCashDrawer('Botón rápido en ticket POS')">
                        <i class="bi bi-inbox-fill fs-4"></i>
                    </button>
                    <button type="button" id="posSubmitBtn" class="btn btn-success btn-touch flex-grow-1 fs-5 py-3 shadow"
                            style="background: linear-gradient(135deg, #10b981, #059669); border: none; color: #022c22;"
                            onclick="window.posCart.checkout()">
                        <i class="bi bi-check2-circle fs-4"></i> COMPLETAR VENTA (F9)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Configuración y Prueba de Hardware POS: Lector YHDAA YHD-9300D + Impresora T80A + Cajón Audiotek -->
    <div class="modal fade" id="cashDrawerConfigModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content elite-card border-info">
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="bi bi-cpu-fill text-info me-2"></i>Periféricos POS: Escáner YHDAA YHD-9300D + Impresora T80A + Cajón
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-4 h-100" style="background: #111520; border: 1px solid rgba(16,185,129,0.35);">
                                <small class="text-secondary d-block">LECTOR BARCODE 2D</small>
                                <strong class="text-success fs-5 font-mono">{{ $scannerConfig['model'] ?? 'YHD-9300D' }}</strong>
                                <span class="font-mono small text-secondary d-block">{{ $scannerConfig['brand'] ?? 'YHDAA' }} • S/N {{ $scannerConfig['serial_number'] ?? '9324080038' }}</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-4 h-100" style="background: #111520;">
                                <small class="text-secondary d-block">IMPRESORA POS</small>
                                <strong class="text-info fs-5 font-mono">{{ $printerConfig['model'] ?? 'T80A' }}</strong>
                                <span class="font-mono small text-secondary d-block">80mm • 160mm/s • USB</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-4 h-100" style="background: #111520;">
                                <small class="text-secondary d-block">CAJÓN MONEDERO</small>
                                <strong class="text-warning d-block">{{ $drawerConfig['brand'] ?? 'Audiotek' }}</strong>
                                <span class="font-mono small text-secondary">{{ $drawerConfig['model'] ?? 'mkz-cajondineneg' }} (RJ11)</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-4 h-100" style="background: #111520;">
                                <small class="text-secondary d-block">CAPTURA GLOBAL</small>
                                <strong class="text-success font-mono">HANDS-FREE</strong>
                                <span class="small text-secondary d-block">Anti-rebote {{ $scannerConfig['continuous_debounce_ms'] ?? 450 }}ms</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-4 mb-3" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.35);">
                        <div class="fw-bold text-success mb-1">
                            <i class="bi bi-upc-scan me-1"></i> Optimización activa para el lector de mesa YHDAA YHD-9300D (USB):
                        </div>
                        <ul class="small text-light mb-2 ps-3">
                            <li><strong>Escaneo Manos Libres Sin Foco:</strong> Puedes tocar botones del monitor Touch (cambiar cliente, método de pago, descuentos) y pasar el producto frente a la esfera del <strong>YHD-9300D</strong> en cualquier momento; el sistema intercepta la ráfaga USB HID automáticamente sin necesidad de tocar la barra de código de barras.</li>
                            <li><strong>Filtro Anti-Doble Lectura ({{ $scannerConfig['continuous_debounce_ms'] ?? 450 }}ms):</strong> Evita que el sensor omnidireccional continuo agregue 2 veces el mismo artículo por accidente mientras lo pasas frente al lente.</li>
                            <li><strong>Normalización de Teclado ES/US:</strong> Corrige automáticamente caracteres como <code>'</code> por <code>-</code> en códigos SKU y limpia prefijos de control 1D/2D.</li>
                        </ul>
                        <div class="p-2 px-3 rounded-3 d-flex align-items-center justify-content-between" style="background: #0b0d13;">
                            <span class="small text-secondary">Última lectura detectada del YHD-9300D:</span>
                            <span id="scannerLiveTestOutput" class="font-mono fw-bolder text-info">Pasa un código frente al lector...</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 rounded-4" style="background: #111520;">
                        <div>
                            <div class="small text-secondary">Recurso Impresora Windows: <code class="text-info">\\localhost\{{ $printerConfig['share_name'] ?? 'T80A' }}</code></div>
                            <code class="text-success font-mono fw-bold">ESC @ | GS k 73 (Barcode) | GS V 66 3 (Cut) | ESC p (Drawer Kick)</code>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-info btn-touch btn-sm" onclick="window.posCart.testThermalPrinter()">
                                <i class="bi bi-printer-fill"></i> Imprimir Ticket Prueba 80mm
                            </button>
                            <button type="button" class="btn btn-warning btn-touch btn-sm text-dark fw-bolder" onclick="window.posCart.openCashDrawer('Prueba desde modal T80A')">
                                <i class="bi bi-lightning-charge-fill"></i> Solo Abrir Cajón (F8)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Crear Cliente Rápido desde POS -->
    <div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('customers.store') }}" method="POST" class="modal-content elite-card border-secondary">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white"><i class="bi bi-person-plus-fill text-info me-2"></i>Nuevo Cliente VIP / Crédito</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-4">
                            <label class="form-label small text-secondary">Tipo Doc.</label>
                            <select name="document_type" class="form-select form-select-touch" required>
                                <option value="CC">CC</option>
                                <option value="NIT">NIT</option>
                                <option value="CE">CE</option>
                            </select>
                        </div>
                        <div class="col-8">
                            <label class="form-label small text-secondary">N° Documento</label>
                            <input type="text" name="document_number" class="form-control form-control-touch font-mono" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary">Nombre Completo</label>
                            <input type="text" name="name" class="form-control form-control-touch" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Teléfono / WhatsApp</label>
                            <input type="text" name="phone" class="form-control form-control-touch">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-warning fw-bold">🎂 Fecha de Cumpleaños</label>
                            <input type="date" name="birth_date" class="form-control form-control-touch font-mono">
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary">Correo Electrónico</label>
                            <input type="email" name="email" class="form-control form-control-touch" placeholder="cliente@correo.com">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Referencia Personal</label>
                            <input type="text" name="personal_reference_name" class="form-control form-control-touch" placeholder="Nombre de referencia">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Teléfono Referencia</label>
                            <input type="text" name="personal_reference_phone" class="form-control form-control-touch font-mono" placeholder="Celular referencia">
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary">Cupo de Crédito ($)</label>
                            <input type="number" name="credit_limit" class="form-control form-control-touch font-mono" value="1000000" min="0" step="50000" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info btn-touch text-dark fw-bold">Guardar Cliente</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    window.posCart = (function () {
        let items = [];
        let activeCategory = 'all';
        let activeBrand = 'all';

        const cartContainer = document.getElementById('posCartItems');
        const countLabel = document.getElementById('cartCountLabel');
        const subtotalLabel = document.getElementById('posSubtotalLabel');
        const totalLabel = document.getElementById('posTotalLabel');
        const discountInput = document.getElementById('posDiscountInput');
        const manualTotalInput = document.getElementById('posManualTotalInput');
        const clearManualTotalBtn = document.getElementById('posClearManualTotalBtn');
        const manualTotalBadge = document.getElementById('posManualTotalBadge');
        const listPriceRow = document.getElementById('posListPriceRow');
        const listPriceLabel = document.getElementById('posListPriceLabel');
        const amountPaidInput = document.getElementById('posAmountPaid');
        const saleTypeSelect = document.getElementById('posSaleType');
        const paymentMethodSelect = document.getElementById('posPaymentMethod');
        const mixedPaymentBox = document.getElementById('posMixedPaymentBox');
        const mixedCashInput = document.getElementById('posMixedCashAmount');
        const mixedSecondMethodSelect = document.getElementById('posMixedSecondMethod');
        const mixedSecondInput = document.getElementById('posMixedSecondAmount');
        const creditOptionsBox = document.getElementById('posCreditOptions');
        const customerSelect = document.getElementById('posCustomerId');
        const birthdayBanner = document.getElementById('posBirthdayBanner');
        const unifyToggleBox = document.getElementById('posUnifyToggleBox');
        const unifyScheduleToggle = document.getElementById('posUnifyScheduleToggle');
        const unifyScheduleLabel = document.getElementById('posUnifyScheduleLabel');
        const unifiedBalanceSummary = document.getElementById('posUnifiedBalanceSummary');
        const scheduleModeRow = document.getElementById('posScheduleModeRow');
        const installmentsCountCol = document.getElementById('posInstallmentsCountCol');
        const installmentAmountCol = document.getElementById('posInstallmentAmountCol');
        const installmentAmountInput = document.getElementById('posInstallmentAmountInput');
        const chainedDueNotice = document.getElementById('posChainedDueNotice');
        const billingFrequencySelect = document.getElementById('posBillingFrequency');
        const installmentsInput = document.getElementById('posInstallments');
        const firstDueDateInput = document.getElementById('posFirstDueDate');
        const dueDateHiddenInput = document.getElementById('posDueDate');
        const installmentAmountLabel = document.getElementById('posInstallmentAmountLabel');
        const installmentBadge = document.getElementById('posInstallmentBadge');
        const schedulePreviewList = document.getElementById('posSchedulePreviewList');
        const balanceCaption = document.getElementById('posBalanceCaption');
        const balanceValue = document.getElementById('posBalanceValue');
        const barcodeForm = document.getElementById('barcodeForm');
        const barcodeInput = document.getElementById('barcodeInput');
        const scannerFeedback = document.getElementById('scannerFeedback');

        function formatCOP(value) {
            return '$' + Math.round(value).toLocaleString('es-CO');
        }

        function formatIsoDate(dateObj) {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function formatDisplayDate(isoStr) {
            if (!isoStr) return '';
            const parts = isoStr.split('-');
            if (parts.length !== 3) return isoStr;
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }

        function addMonthsNoOverflow(baseDate, monthsToAdd) {
            const targetMonthIndex = baseDate.getMonth() + monthsToAdd;
            const year = baseDate.getFullYear() + Math.floor(targetMonthIndex / 12);
            const month = ((targetMonthIndex % 12) + 12) % 12;
            const maxDay = new Date(year, month + 1, 0).getDate();
            const day = Math.min(baseDate.getDate(), maxDay);
            return new Date(year, month, day);
        }

        function getSelectedCustomerCurrentBalance() {
            const selectedOpt = customerSelect?.options?.[customerSelect.selectedIndex];
            return Math.max(0, parseFloat(selectedOpt?.dataset?.currentBalance || 0));
        }

        function getPosScheduleMode() {
            if (!unifyScheduleToggle?.checked) return 'by_count';
            const checked = document.querySelector('input[name="pos_schedule_mode"]:checked');
            return checked ? checked.value : 'by_count';
        }

        function syncUnifyControlsVisibility() {
            const existingBalance = getSelectedCustomerCurrentBalance();
            const hasExistingDebt = existingBalance > 0 && saleTypeSelect?.value !== 'cash';

            if (!hasExistingDebt && unifyScheduleToggle) {
                unifyScheduleToggle.checked = false;
            }

            unifyToggleBox?.classList.toggle('d-none', !hasExistingDebt);

            if (hasExistingDebt && unifyScheduleLabel) {
                unifyScheduleLabel.textContent = `Unificar con saldo pendiente (${formatCOP(existingBalance)}) y reformular plan`;
            }

            const isUnifying = Boolean(unifyScheduleToggle?.checked && hasExistingDebt);
            scheduleModeRow?.classList.toggle('d-none', !isUnifying);
            unifiedBalanceSummary?.classList.toggle('d-none', !isUnifying);

            const mode = getPosScheduleMode();
            installmentsCountCol?.classList.toggle('d-none', isUnifying && mode === 'by_amount');
            installmentAmountCol?.classList.toggle('d-none', !(isUnifying && mode === 'by_amount'));
        }

        function syncDefaultFirstDueDate() {
            if (!firstDueDateInput) return;
            const freq = billingFrequencySelect?.value || 'biweekly';
            const now = new Date();
            const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const isUnifying = Boolean(unifyScheduleToggle?.checked && getSelectedCustomerCurrentBalance() > 0);

            let anchorDate = new Date(todayStart.getTime());
            let chainedFromDisplay = '';

            if (!isUnifying) {
                const selectedOpt = customerSelect?.options?.[customerSelect.selectedIndex];
                const lastDueIso = selectedOpt?.dataset?.lastDue || '';
                const lastDueDisplay = selectedOpt?.dataset?.lastDueDisplay || '';

                if (lastDueIso) {
                    const [y, m, d] = lastDueIso.split('-').map(Number);
                    if (y && m && d) {
                        const lastDueDate = new Date(y, m - 1, d);
                        if (lastDueDate >= todayStart) {
                            anchorDate = lastDueDate;
                            chainedFromDisplay = lastDueDisplay || formatDisplayDate(lastDueIso);
                        }
                    }
                }
            }

            let suggestedDate;
            if (freq === 'biweekly') {
                suggestedDate = new Date(anchorDate.getTime());
                suggestedDate.setDate(suggestedDate.getDate() + 15);
            } else {
                suggestedDate = addMonthsNoOverflow(anchorDate, 1);
            }

            const suggestedIso = formatIsoDate(suggestedDate);
            firstDueDateInput.value = suggestedIso;

            if (chainedDueNotice) {
                if (!isUnifying && chainedFromDisplay) {
                    const stepLabel = freq === 'biweekly' ? '+15 días' : '+1 mes';
                    chainedDueNotice.innerHTML = `<i class="bi bi-link-45deg me-1"></i><strong>Cuotas encadenadas:</strong> El cliente tiene cartera activa hasta el <span class="font-mono fw-bold">${chainedFromDisplay}</span>. Su nueva 1.ª cuota inicia el <span class="font-mono fw-bold">${formatDisplayDate(suggestedIso)}</span> (${stepLabel}).`;
                    chainedDueNotice.classList.remove('d-none');
                } else {
                    chainedDueNotice.classList.add('d-none');
                }
            }
        }

        function updateInstallmentProjection(pendingBalance) {
            if (!installmentAmountLabel || !schedulePreviewList) return;
            syncUnifyControlsVisibility();

            const existingBalance = getSelectedCustomerCurrentBalance();
            const isUnifying = Boolean(unifyScheduleToggle?.checked && existingBalance > 0);
            const effectiveBalance = isUnifying ? (existingBalance + pendingBalance) : pendingBalance;
            const mode = getPosScheduleMode();
            const freq = billingFrequencySelect?.value || 'biweekly';
            const freqText = freq === 'biweekly' ? 'quincenal(es)' : 'mensual(es)';

            if (isUnifying && unifiedBalanceSummary) {
                unifiedBalanceSummary.innerHTML = `Saldo anterior: <strong>${formatCOP(existingBalance)}</strong> + Nueva compra: <strong>${formatCOP(pendingBalance)}</strong> = <strong class="text-warning">Nuevo saldo unificado: ${formatCOP(effectiveBalance)}</strong>`;
            }

            let baseDate = new Date();
            if (firstDueDateInput?.value) {
                const [y, m, d] = firstDueDateInput.value.split('-').map(Number);
                if (y && m && d) {
                    baseDate = new Date(y, m - 1, d);
                }
            } else {
                baseDate.setDate(baseDate.getDate() + (freq === 'biweekly' ? 15 : 30));
            }

            const rows = [];
            let errorMsg = '';

            if (isUnifying && mode === 'by_amount') {
                const fixedAmt = parseFloat(installmentAmountInput?.value || 0);
                if (effectiveBalance <= 0) {
                    // Sin saldo todavía
                } else if (fixedAmt < 100) {
                    errorMsg = 'Ingresa un valor de cuota mínimo de $100.';
                } else if (fixedAmt > effectiveBalance) {
                    errorMsg = `El valor de cuota no puede superar el saldo unificado (${formatCOP(effectiveBalance)}).`;
                } else {
                    const estCount = Math.ceil(effectiveBalance / fixedAmt);
                    if (estCount > 60) {
                        const minVal = Math.ceil(effectiveBalance / 60);
                        errorMsg = `Genera ${estCount} cuotas (máximo 60). Valor mínimo sugerido: ${formatCOP(minVal)}.`;
                    } else {
                        let rem = effectiveBalance;
                        let i = 1;
                        while (rem > 0.001 && i <= 60) {
                            let due = new Date(baseDate.getTime());
                            if (i > 1) {
                                due = freq === 'biweekly'
                                    ? new Date(baseDate.getFullYear(), baseDate.getMonth(), baseDate.getDate() + (15 * (i - 1)))
                                    : addMonthsNoOverflow(baseDate, i - 1);
                            }
                            const amount = rem <= fixedAmt ? rem : fixedAmt;
                            rows.push({
                                number: i,
                                dueIso: formatIsoDate(due),
                                dueDisplay: formatDisplayDate(formatIsoDate(due)),
                                amount,
                            });
                            rem = Math.round((rem - amount) * 100) / 100;
                            i++;
                        }
                    }
                }
            } else {
                const count = Math.max(1, Math.min(60, parseInt(installmentsInput?.value || 1, 10)));
                const baseAmount = count > 1 ? Math.floor(effectiveBalance / count) : effectiveBalance;
                let accumulated = 0;

                for (let i = 1; i <= count; i++) {
                    let due = new Date(baseDate.getTime());
                    if (i > 1) {
                        if (freq === 'biweekly') {
                            due.setDate(due.getDate() + (15 * (i - 1)));
                        } else {
                            due = addMonthsNoOverflow(baseDate, i - 1);
                        }
                    }
                    const amount = (i === count) ? Math.max(0, effectiveBalance - accumulated) : baseAmount;
                    accumulated += amount;
                    rows.push({
                        number: i,
                        dueIso: formatIsoDate(due),
                        dueDisplay: formatDisplayDate(formatIsoDate(due)),
                        amount,
                    });
                }
            }

            if (errorMsg) {
                if (installmentBadge) installmentBadge.textContent = 'Revisar cuota';
                installmentAmountLabel.textContent = '—';
                schedulePreviewList.innerHTML = `<div class="text-danger py-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>${errorMsg}</div>`;
                return;
            }

            const totalRows = rows.length;
            if (installmentBadge) {
                installmentBadge.textContent = `${totalRows} cuota(s) ${freqText}${isUnifying ? ' (Unificado)' : ''}`;
            }

            const firstRow = rows[0];
            const lastRow = rows[totalRows - 1];
            installmentAmountLabel.textContent = `${formatCOP(firstRow ? firstRow.amount : 0)} / ${freq === 'biweekly' ? 'Quincena' : 'Mes'}`;
            if (dueDateHiddenInput && lastRow) {
                dueDateHiddenInput.value = lastRow.dueIso;
            }

            schedulePreviewList.innerHTML = rows.map(r => `
                <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-10">
                    <span class="text-secondary">Cuota #${r.number}/${totalRows} — <strong class="text-info">${r.dueDisplay}</strong></span>
                    <span class="fw-bold text-warning">${formatCOP(r.amount)}</span>
                </div>
            `).join('');
        }

        function getTotals() {
            const subtotal = items.reduce((acc, item) => acc + (item.price * item.quantity), 0);
            const listPriceTotal = items.reduce((acc, item) => acc + ((item.original_price || item.price) * item.quantity), 0);
            const discount = Math.max(0, parseFloat(discountInput.value || 0));
            const rawManual = manualTotalInput ? manualTotalInput.value.trim() : '';
            const hasManualTotal = rawManual !== '' && !Number.isNaN(parseFloat(rawManual));
            const manualTotal = hasManualTotal ? Math.max(0, parseFloat(rawManual)) : null;
            const total = hasManualTotal ? manualTotal : Math.max(0, subtotal - discount);
            const paid = Math.max(0, parseFloat(amountPaidInput.value || 0));
            return { subtotal, listPriceTotal, discount, hasManualTotal, manualTotal, total, paid };
        }

        function render() {
            const { subtotal, listPriceTotal, hasManualTotal, total, paid } = getTotals();
            const totalQty = items.reduce((acc, item) => acc + item.quantity, 0);

            countLabel.textContent = `${totalQty} artículo(s) en ticket`;
            subtotalLabel.textContent = formatCOP(subtotal);
            totalLabel.textContent = formatCOP(total);

            if (listPriceRow && listPriceLabel) {
                const hasPromoDiscount = items.length > 0 && listPriceTotal > subtotal;
                listPriceRow.classList.toggle('d-none', !hasPromoDiscount);
                listPriceLabel.textContent = formatCOP(listPriceTotal);
            }
            if (manualTotalBadge) {
                manualTotalBadge.classList.toggle('d-none', !hasManualTotal);
            }
            if (clearManualTotalBtn) {
                clearManualTotalBtn.classList.toggle('d-none', !hasManualTotal);
            }

            if (saleTypeSelect.value === 'cash') {
                creditOptionsBox.classList.add('d-none');
                balanceCaption.textContent = 'Cambio / Vueltas a entregar:';
                const change = Math.max(0, paid - total);
                balanceValue.textContent = formatCOP(change);
                balanceValue.className = 'font-mono fw-bolder fs-5 text-success';
            } else {
                creditOptionsBox.classList.remove('d-none');
                balanceCaption.textContent = 'Saldo pendiente a Cartera:';
                const pending = Math.max(0, total - paid);
                balanceValue.textContent = formatCOP(pending);
                balanceValue.className = 'font-mono fw-bolder fs-5 text-warning';
                updateInstallmentProjection(pending);
            }

            if (items.length === 0) {
                cartContainer.innerHTML = `
                    <div class="text-center text-secondary py-5">
                        <i class="bi bi-upc-scan display-5 d-block mb-2 opacity-50"></i>
                        Toca un producto o escanea su código de barras para agregarlo.
                    </div>`;
                return;
            }

            cartContainer.innerHTML = items.map((item, idx) => `
                <div class="p-2 px-3 mb-2 rounded-4 d-flex align-items-center justify-content-between gap-2"
                     style="background: #141926; border: 1px solid rgba(255,255,255,0.08);">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary bg-opacity-25 text-info font-mono">${item.brand}</span>
                            <small class="text-secondary font-mono">${item.barcode}</small>
                            ${item.promo_badge ? `<span class="badge bg-danger font-mono">${item.promo_badge}</span>` : ''}
                        </div>
                        <div class="fw-bold text-white">${item.name}</div>
                        <div class="small text-success font-mono fw-bold">
                            ${item.original_price && item.original_price > item.price ? `<span class="text-secondary text-decoration-line-through me-1">${formatCOP(item.original_price)}</span>` : ''}
                            ${formatCOP(item.price)} c/u
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-light pos-qty-btn" onclick="window.posCart.changeQty(${idx}, -1)">-</button>
                        <span class="font-mono fw-bolder fs-5 px-2">${item.quantity}</span>
                        <button type="button" class="btn btn-outline-info pos-qty-btn" onclick="window.posCart.changeQty(${idx}, 1)">+</button>
                    </div>
                </div>
            `).join('');
        }

        function addItem(product) {
            const existing = items.find(i => i.id === product.id);
            if (existing) {
                if (existing.quantity + 1 > product.stock) {
                    alert(`Solo hay ${product.stock} unidades disponibles de ${product.name}.`);
                    return;
                }
                existing.quantity += 1;
            } else {
                if (product.stock <= 0) {
                    alert(`El artículo ${product.name} está agotado.`);
                    return;
                }
                items.push({ ...product, quantity: 1 });
            }

            if (manualTotalInput) {
                manualTotalInput.value = '';
            }

            if (saleTypeSelect.value === 'cash') {
                const { total } = getTotals();
                amountPaidInput.value = total;
            }

            render();
        }

        function changeQty(index, delta) {
            if (!items[index]) return;
            const target = items[index];
            const nextQty = target.quantity + delta;
            if (nextQty <= 0) {
                items.splice(index, 1);
            } else if (nextQty > target.stock) {
                alert(`Stock máximo disponible: ${target.stock} uds.`);
                return;
            } else {
                target.quantity = nextQty;
            }

            if (manualTotalInput) {
                manualTotalInput.value = '';
            }

            if (saleTypeSelect.value === 'cash') {
                const { total } = getTotals();
                amountPaidInput.value = total;
            }
            render();
        }

        function clearCart() {
            items = [];
            discountInput.value = 0;
            if (manualTotalInput) {
                manualTotalInput.value = '';
            }
            amountPaidInput.value = 0;
            render();
        }

        function useListPrice() {
            const { listPriceTotal } = getTotals();
            if (listPriceTotal <= 0 || !manualTotalInput) return;
            manualTotalInput.value = Math.round(listPriceTotal);
            discountInput.value = 0;
            if (saleTypeSelect.value === 'cash') {
                amountPaidInput.value = Math.round(listPriceTotal);
            }
            render();
        }

        function clearManualTotal() {
            if (!manualTotalInput) return;
            manualTotalInput.value = '';
            if (saleTypeSelect.value === 'cash') {
                const { total } = getTotals();
                amountPaidInput.value = total;
            }
            render();
        }

        function setExactCash() {
            const { total } = getTotals();
            amountPaidInput.value = total;
            render();
        }

        function addCash(amount) {
            const current = parseFloat(amountPaidInput.value || 0);
            amountPaidInput.value = current + amount;
            render();
        }

        function applyPercentDiscount(percent) {
            const subtotal = items.reduce((acc, item) => acc + (item.price * item.quantity), 0);
            const discountVal = Math.round(subtotal * (percent / 100));
            if (manualTotalInput) {
                manualTotalInput.value = '';
            }
            discountInput.value = discountVal;
            if (saleTypeSelect.value === 'cash') {
                amountPaidInput.value = Math.max(0, subtotal - discountVal);
            }
            render();
        }

        async function checkout() {
            if (items.length === 0) {
                alert('Agrega al menos un artículo al ticket antes de facturar.');
                return;
            }

            const { hasManualTotal, manualTotal } = getTotals();
            if (hasManualTotal && manualTotal <= 0) {
                alert('El valor manual de la compra debe ser mayor a $0.');
                manualTotalInput?.focus();
                return;
            }

            const submitBtn = document.getElementById('posSubmitBtn');
            submitBtn.disabled = true;

            try {
                const response = await fetch(@js(route('pos.store')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        customer_id: document.getElementById('posCustomerId').value || null,
                        sale_type: saleTypeSelect.value,
                        payment_method: paymentMethodSelect.value,
                        mixed_cash_amount: paymentMethodSelect.value === 'mixed' ? parseFloat(mixedCashInput?.value || 0) : null,
                        mixed_second_method: paymentMethodSelect.value === 'mixed' ? (mixedSecondMethodSelect?.value || 'nequi') : null,
                        mixed_second_amount: paymentMethodSelect.value === 'mixed' ? parseFloat(mixedSecondInput?.value || 0) : null,
                        discount_amount: hasManualTotal ? 0 : parseFloat(discountInput.value || 0),
                        manual_total: hasManualTotal ? manualTotal : null,
                        amount_paid: parseFloat(amountPaidInput.value || 0),
                        installments_count: parseInt(document.getElementById('posInstallments').value || 1, 10),
                        billing_frequency: billingFrequencySelect?.value || 'biweekly',
                        first_due_date: firstDueDateInput?.value || null,
                        due_date: document.getElementById('posDueDate').value || null,
                        unify_credit_schedule: Boolean(unifyScheduleToggle?.checked && getSelectedCustomerCurrentBalance() > 0),
                        schedule_mode: getPosScheduleMode(),
                        installment_amount: (unifyScheduleToggle?.checked && getPosScheduleMode() === 'by_amount')
                            ? parseFloat(installmentAmountInput?.value || 0)
                            : null,
                        items: items.map(i => ({
                            product_id: i.id,
                            quantity: i.quantity,
                            unit_price: i.price,
                        })),
                    }),
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    alert(data.message || 'No se pudo procesar la venta.');
                    submitBtn.disabled = false;
                    return;
                }

                if (data.open_cash_drawer) {
                    await triggerBrowserDrawerPulse(data.drawer?.command_bytes);
                }

                // Si el envío directo RAW a \\localhost\T80A no estuvo disponible, abre la tirilla térmica de 80mm para impresión inmediata
                if (data.receipt_url && !data.printer?.dispatched_raw) {
                    window.open(data.receipt_url, '_blank', 'width=420,height=680');
                }

                alert(`✅ ${data.message}\nTotal: ${formatCOP(data.sale.total)}\nCambio: ${formatCOP(data.sale.change_amount)}\n🖨️ Ticket enviado a Impresora T80A (80mm)${data.open_cash_drawer ? '\n🔓 Cajón Monedero Audiotek Abierto' : ''}`);
                window.location.reload();
            } catch (err) {
                alert('Error de red al procesar la venta.');
                submitBtn.disabled = false;
            }
        }

        let serialDrawerPort = null;
        const defaultDrawerBytes = @js($drawerBytes ?? [27, 112, 0, 25, 250, 27, 112, 1, 25, 250]);

        async function connectWebSerialDrawer() {
            if (!('serial' in navigator)) {
                alert('Tu navegador no soporta WebSerial directo. El sistema usará el envío por servidor Windows / Impresora compartida.');
                return;
            }
            try {
                serialDrawerPort = await navigator.serial.requestPort();
                await serialDrawerPort.open({ baudRate: {{ (int) ($drawerConfig['serial_baud'] ?? 9600) }} });
                alert('✅ Adaptador USB/RJ11 vinculado correctamente para el cajón Audiotek 12V.');
            } catch (e) {
                console.warn('No se seleccionó puerto serial:', e);
            }
        }

        async function triggerBrowserDrawerPulse(bytesArray) {
            const payload = new Uint8Array(bytesArray || defaultDrawerBytes);
            if (serialDrawerPort && serialDrawerPort.writable) {
                try {
                    const writer = serialDrawerPort.writable.getWriter();
                    await writer.write(payload);
                    writer.releaseLock();
                } catch (e) {
                    console.warn('Error enviando pulso WebSerial:', e);
                }
            }
        }

        async function openCashDrawer(reason = 'Apertura manual') {
            try {
                const response = await fetch(@js(route('pos.cash-drawer.open')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ reason }),
                });

                const data = await response.json();
                await triggerBrowserDrawerPulse(data.drawer?.command_bytes);

                if (scannerFeedback) {
                    scannerFeedback.textContent = `🔓 ${data.drawer?.message || 'Pulso 12V enviado al cajón Audiotek'}`;
                    scannerFeedback.className = 'small text-warning fw-bold px-2 mt-1';
                    scannerFeedback.classList.remove('d-none');
                }
            } catch (err) {
                console.error('Error al abrir cajón:', err);
            }
        }

        async function testThermalPrinter() {
            try {
                const response = await fetch(@js(route('pos.printer.test')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ kick_drawer: true }),
                });

                const data = await response.json();
                await triggerBrowserDrawerPulse(data.printer?.command_bytes);
                alert(`🖨️ ${data.printer?.message || 'Prueba enviada a la impresora T80A (80mm).'}`);
            } catch (err) {
                alert('Error al ejecutar la prueba de impresión T80A.');
            }
        }

        // Procesador central de código de barras (tanto por formulario como por captura global Hands-Free del YHDAA YHD-9300D)
        async function processScannedBarcode(rawCode, source = 'YHD-9300D') {
            const code = (window.EliteBarcodeScanner ? window.EliteBarcodeScanner.normalizeCode(rawCode) : rawCode.trim());
            if (!code) return;

            const liveOutput = document.getElementById('scannerLiveTestOutput');
            if (liveOutput) {
                liveOutput.textContent = `${code} (${source})`;
            }

            try {
                const res = await fetch(`${@js(route('pos.barcode'))}?code=${encodeURIComponent(code)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const result = await res.json();
                if (res.ok && result.found) {
                    addItem({
                        id: result.product.id,
                        name: result.product.name,
                        brand: result.product.brand,
                        barcode: result.product.barcode || result.product.sku,
                        price: result.product.sale_price,
                        original_price: result.product.original_price,
                        promo_badge: result.product.promo_badge,
                        stock: result.product.stock,
                    });
                    window.EliteBarcodeScanner?.playBeep(true);
                    scannerFeedback.textContent = `✔ [YHD-9300D] Agregado: ${result.product.name} (${code})`;
                    scannerFeedback.className = 'small text-success fw-bold px-2 mt-1';
                    barcodeInput.value = '';
                } else {
                    window.EliteBarcodeScanner?.playBeep(false);
                    scannerFeedback.textContent = result.message || `Código [${code}] no encontrado`;
                    scannerFeedback.className = 'small text-danger fw-bold px-2 mt-1';
                    barcodeInput.value = '';
                }
                scannerFeedback.classList.remove('d-none');
            } catch (error) {
                console.error(error);
            }
        }

        barcodeForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            await processScannedBarcode(barcodeInput.value, 'Manual/Input');
        });

        // Suscribir la Terminal POS al motor global Hands-Free del lector omnidireccional YHDAA YHD-9300D
        window.EliteBarcodeScanner?.onScan((scannedCode, source) => {
            processScannedBarcode(scannedCode, source);
        });

        function filterCatalog() {
            const term = document.getElementById('searchCatalogInput').value.toLowerCase().trim();
            document.querySelectorAll('.pos-product-item').forEach(card => {
                const matchTerm = !term || card.dataset.name.includes(term);
                const matchCat = activeCategory === 'all' || card.dataset.category === activeCategory;
                const matchBrand = activeBrand === 'all' || card.dataset.brand === activeBrand;
                card.classList.toggle('d-none', !(matchTerm && matchCat && matchBrand));
            });
        }

        document.getElementById('searchCatalogInput')?.addEventListener('input', filterCatalog);

        document.querySelectorAll('.pos-filter-pill').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.pos-filter-pill').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeCategory = btn.dataset.category;
                filterCatalog();
            });
        });

        document.querySelectorAll('.brand-filter').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.brand-filter').forEach(b => b.classList.remove('active', 'btn-light', 'text-dark'));
                btn.classList.add('active', 'btn-light', 'text-dark');
                activeBrand = btn.dataset.brand;
                filterCatalog();
            });
        });

        discountInput?.addEventListener('input', () => {
            if (manualTotalInput) {
                manualTotalInput.value = '';
            }
            render();
        });
        manualTotalInput?.addEventListener('input', () => {
            if (manualTotalInput.value.trim() !== '') {
                discountInput.value = 0;
                if (saleTypeSelect.value === 'cash') {
                    amountPaidInput.value = Math.max(0, parseFloat(manualTotalInput.value || 0));
                }
            }
            render();
        });
        amountPaidInput?.addEventListener('input', render);
        installmentsInput?.addEventListener('input', render);
        installmentAmountInput?.addEventListener('input', render);
        firstDueDateInput?.addEventListener('change', render);
        billingFrequencySelect?.addEventListener('change', () => {
            syncDefaultFirstDueDate();
            render();
        });
        unifyScheduleToggle?.addEventListener('change', () => {
            syncDefaultFirstDueDate();
            render();
        });
        document.querySelectorAll('input[name="pos_schedule_mode"]').forEach(radio => {
            radio.addEventListener('change', render);
        });
        function syncBirthdayBanner() {
            if (!birthdayBanner || !customerSelect) return;
            const selectedOpt = customerSelect.options?.[customerSelect.selectedIndex];
            const isBdayToday = selectedOpt?.dataset?.birthdayToday === '1';
            const customerName = selectedOpt?.dataset?.customerName || '';

            if (isBdayToday && customerName) {
                birthdayBanner.innerHTML = `<i class="bi bi-cake2-fill text-warning me-1"></i><strong>🎉 ¡Hoy es el cumpleaños de ${customerName}!</strong> Ofrécele un descuento o promoción especial de cumpleaños en esta compra.`;
                birthdayBanner.classList.remove('d-none');
            } else {
                birthdayBanner.classList.add('d-none');
            }
        }

        customerSelect?.addEventListener('change', () => {
            syncBirthdayBanner();
            if (saleTypeSelect && saleTypeSelect.value !== 'cash') {
                syncDefaultFirstDueDate();
                render();
            }
        });

        function syncMixedPaymentVisibility() {
            const isMixed = paymentMethodSelect?.value === 'mixed';
            mixedPaymentBox?.classList.toggle('d-none', !isMixed);
            if (isMixed) {
                const { total } = getTotals();
                const half = Math.round(total / 2);
                mixedCashInput.value = half;
                mixedSecondInput.value = Math.max(0, total - half);
                amountPaidInput.value = total;
                render();
            }
        }

        paymentMethodSelect?.addEventListener('change', syncMixedPaymentVisibility);

        mixedCashInput?.addEventListener('input', () => {
            const { total } = getTotals();
            const cashVal = Math.max(0, parseFloat(mixedCashInput.value || 0));
            if (saleTypeSelect.value === 'cash') {
                mixedSecondInput.value = Math.max(0, total - cashVal);
            }
            const secondVal = Math.max(0, parseFloat(mixedSecondInput.value || 0));
            amountPaidInput.value = cashVal + secondVal;
            render();
        });

        mixedSecondInput?.addEventListener('input', () => {
            const cashVal = Math.max(0, parseFloat(mixedCashInput.value || 0));
            const secondVal = Math.max(0, parseFloat(mixedSecondInput.value || 0));
            amountPaidInput.value = cashVal + secondVal;
            render();
        });

        saleTypeSelect?.addEventListener('change', () => {
            if (saleTypeSelect.value === 'cash') {
                setExactCash();
            } else {
                amountPaidInput.value = 0;
                syncDefaultFirstDueDate();
                render();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'F9') {
                e.preventDefault();
                checkout();
            }
            if (e.key === 'F8') {
                e.preventDefault();
                openCashDrawer('Atajo de teclado F8');
            }
        });

        return { addItem, changeQty, clearCart, useListPrice, clearManualTotal, setExactCash, addCash, applyPercentDiscount, checkout, openCashDrawer, connectWebSerialDrawer, testThermalPrinter };
    })();
</script>
@endpush
