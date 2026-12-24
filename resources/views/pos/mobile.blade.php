@extends('layouts.app')

@section('title', 'POS Móvil Domicilios — ELITE')

@push('styles')
<style>
    .mpos-shell {
        max-width: 680px;
        margin: 0 auto;
        padding-bottom: 112px;
    }

    .mpos-step-pills {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        background: #111520;
        padding: 6px;
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .mpos-step-btn {
        border: none;
        border-radius: 12px;
        padding: 12px 10px;
        font-weight: 800;
        font-size: 0.92rem;
        background: transparent;
        color: #94a3b8;
        transition: all 0.18s ease;
    }

    .mpos-step-btn.active {
        background: linear-gradient(135deg, #10b981, #059669);
        color: #03221a;
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35);
    }

    .mpos-camera-box {
        position: relative;
        border-radius: 18px;
        overflow: hidden;
        background: #07090f;
        border: 2px solid rgba(16, 185, 129, 0.45);
        min-height: 220px;
    }

    #mposCameraReader {
        width: 100%;
    }

    #mposCameraReader video {
        width: 100% !important;
        border-radius: 14px;
        object-fit: cover;
    }

    .mpos-qty-btn {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        font-size: 1.25rem;
        font-weight: 800;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .mpos-mode-pill {
        flex: 1;
        min-height: 50px;
        border-radius: 14px;
        font-weight: 800;
        border: 1px solid rgba(255, 255, 255, 0.14);
        background: #111520;
        color: #cbd5e1;
        transition: all 0.15s ease;
    }

    .mpos-mode-pill.active-cash {
        background: rgba(16, 185, 129, 0.22);
        border-color: #10b981;
        color: #34d399;
    }

    .mpos-mode-pill.active-credit {
        background: rgba(245, 158, 11, 0.22);
        border-color: #f59e0b;
        color: #fbbf24;
    }

    .mpos-mode-pill.active-layaway {
        background: rgba(6, 182, 212, 0.22);
        border-color: #06b6d4;
        color: #22d3ee;
    }

    .mpos-sticky-bar {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1030;
        background: rgba(11, 13, 19, 0.97);
        border-top: 1px solid rgba(255, 255, 255, 0.12);
        padding: 12px calc(16px + env(safe-area-inset-right, 0px)) calc(12px + env(safe-area-inset-bottom, 0px)) calc(16px + env(safe-area-inset-left, 0px));
        box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.55);
    }

    .mpos-sticky-inner {
        max-width: 680px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .mpos-search-results {
        max-height: 260px;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }

    .mpos-customer-results {
        max-height: 220px;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }

    .mpos-scan-toast {
        position: fixed;
        top: calc(16px + env(safe-area-inset-top, 0px));
        left: 50%;
        transform: translateX(-50%);
        z-index: 1080;
        min-width: 260px;
        max-width: 92vw;
        border-radius: 16px;
        padding: 12px 18px;
        font-weight: 800;
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.6);
    }
</style>
@endpush

@section('header')
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(16, 185, 129, 0.22); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.48);">
            <i class="bi bi-phone-fill me-1"></i> POS MÓVIL • DOMICILIOS
        </span>
        <span class="badge rounded-pill px-3 py-2 bg-dark border border-secondary text-info font-mono">
            <i class="bi bi-camera-fill me-1"></i> CÁMARA TRASERA
        </span>
    </div>
    <h1 class="h4 fw-bolder text-white mb-0 mt-1">Venta Rápida desde Celular</h1>
@endsection

@section('actions')
    <button type="button" class="btn btn-outline-light btn-touch btn-sm"
            data-bs-toggle="modal" data-bs-target="#mobileQuickCustomerModal">
        <i class="bi bi-person-plus-fill text-info"></i> + Cliente
    </button>
    <a href="{{ route('pos.index') }}" class="btn btn-outline-secondary btn-touch btn-sm">
        <i class="bi bi-pc-display"></i> Vista PC
    </a>
@endsection

@section('content')
    <!-- Toast Flotante de Escaneo -->
    <div id="mposScanToast" class="mpos-scan-toast d-none"></div>

    <div class="mpos-shell">
        <!-- Navegación en 2 Pasos -->
        <div class="mpos-step-pills mb-3">
            <button type="button" id="mposTabStep1" class="mpos-step-btn active" onclick="window.mobilePos.goToStep(1)">
                <i class="bi bi-upc-scan me-1"></i> 1. Escanear (<span id="mposTabCount">0</span>)
            </button>
            <button type="button" id="mposTabStep2" class="mpos-step-btn" onclick="window.mobilePos.goToStep(2)">
                <i class="bi bi-cash-coin me-1"></i> 2. Cobrar (<span id="mposTabTotal">$0</span>)
            </button>
        </div>

        <!-- =========================================================
             PASO 1: ESCÁNER DE CÁMARA TRASERA + BUSCADOR + CARRITO
             ========================================================= -->
        <div id="mposStep1">
            <!-- Tarjeta de Escáner con Cámara Trasera -->
            <div class="elite-card p-3 mb-3" style="border-top: 4px solid #10b981;">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <div class="fw-bolder text-white">
                            <i class="bi bi-camera-video-fill text-success me-1"></i> Escáner Código de Barras / QR
                        </div>
                        <small class="text-secondary">Usa la cámara trasera para leer etiquetas al instante</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" id="mposTorchBtn" class="btn btn-sm btn-outline-warning rounded-3 fw-bold d-none"
                                onclick="window.mobilePos.toggleTorch()" title="Encender/apagar linterna">
                            <i class="bi bi-lightbulb-fill"></i>
                        </button>
                        <button type="button" id="mposCameraToggleBtn" class="btn btn-success btn-sm rounded-3 fw-bolder px-3 py-2"
                                style="background: #10b981; border: none; color: #03221a;"
                                onclick="window.mobilePos.toggleCamera()">
                            <i class="bi bi-camera-fill me-1"></i> Activar Cámara
                        </button>
                    </div>
                </div>

                <div id="mposCameraContainer" class="mpos-camera-box d-none mb-2">
                    <div id="mposCameraReader"></div>
                </div>

                <div id="mposCameraStatus" class="small text-secondary">
                    Toca <strong>Activar Cámara</strong> para escanear códigos de barras (EAN, Code 128) o QR con la cámara trasera.
                </div>
            </div>

            <!-- Buscador Manual / Código de Barras -->
            <div class="elite-card p-3 mb-3" style="border-left: 4px solid #06b6d4;">
                <form id="mposBarcodeSearchForm" class="d-flex gap-2">
                    <input type="text" id="mposProductSearchInput"
                           class="form-control form-control-touch font-mono"
                           placeholder="Buscar prenda, marca o escribir código..."
                           autocomplete="off">
                    <button type="submit" class="btn btn-info btn-touch text-dark fw-bolder px-3">
                        <i class="bi bi-search"></i>
                    </button>
                </form>

                <div id="mposProductResults" class="mpos-search-results mt-2 d-none"></div>
            </div>

            <!-- Carrito de Prendas Escaneadas -->
            <div class="elite-card p-3" style="border-top: 4px solid #f59e0b;">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
                    <div>
                        <span class="fw-bolder text-white">Prendas en la Venta</span>
                        <span class="badge bg-dark border border-secondary font-mono ms-1" id="mposCartQtyBadge">0 uds</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3" onclick="window.mobilePos.clearCart()">
                        <i class="bi bi-trash3"></i> Vaciar
                    </button>
                </div>

                <div id="mposCartList">
                    <div class="text-center text-secondary py-4">
                        <i class="bi bi-camera display-5 d-block mb-2 opacity-50"></i>
                        Activa la cámara trasera o busca una prenda para iniciar la venta.
                    </div>
                </div>
            </div>
        </div>

        <!-- =========================================================
             PASO 2: CLIENTE, MODALIDAD, VALOR MANUAL, CUOTAS Y CIERRE
             ========================================================= -->
        <div id="mposStep2" class="d-none">
            <!-- Selección de Cliente con Buscador Instantáneo -->
            <div class="elite-card p-3 mb-3" style="border-top: 4px solid #8b5cf6;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label small fw-bold text-white mb-0">
                        <i class="bi bi-person-badge-fill me-1" style="color: #c4b5fd;"></i> Cliente de la Compra
                    </label>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-3 py-1 px-2 fw-bold"
                            data-bs-toggle="modal" data-bs-target="#mobileQuickCustomerModal">
                        <i class="bi bi-person-plus"></i> Nuevo
                    </button>
                </div>

                <input type="text" id="mposCustomerSearchInput"
                       class="form-control form-control-touch mb-2"
                       placeholder="Buscar cliente por nombre, cédula o celular..."
                       autocomplete="off">

                <div id="mposSelectedCustomerCard" class="p-2 px-3 rounded-4 mb-2"
                     style="background: #111520; border: 1px solid rgba(139, 92, 246, 0.4);">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-bolder text-white" id="mposSelectedCustomerName">Cliente Mostrador (Contado)</div>
                            <div class="small text-secondary font-mono" id="mposSelectedCustomerMeta">Sin cliente asignado</div>
                        </div>
                        <button type="button" id="mposClearCustomerBtn"
                                class="btn btn-sm btn-outline-secondary rounded-3 d-none"
                                onclick="window.mobilePos.selectCustomer(null)">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <div id="mposBirthdayBanner" class="p-2 px-3 rounded-3 mb-2 d-none small"
                     style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.25), rgba(245, 158, 11, 0.22)); border: 1px solid rgba(245, 158, 11, 0.55); color: #fef3c7;">
                </div>

                <div id="mposCustomerResults" class="mpos-customer-results d-none"></div>
            </div>

            <!-- Modalidad de Venta (Botones Táctiles Grandes) -->
            <div class="elite-card p-3 mb-3">
                <label class="form-label small fw-bold text-secondary mb-2">Modalidad de Venta</label>
                <div class="d-flex gap-2">
                    <button type="button" id="mposModeCash" class="mpos-mode-pill active-cash" onclick="window.mobilePos.setSaleType('cash')">
                        🟢 Contado
                    </button>
                    <button type="button" id="mposModeCredit" class="mpos-mode-pill" onclick="window.mobilePos.setSaleType('credit')">
                        🟡 Crédito
                    </button>
                    <button type="button" id="mposModeLayaway" class="mpos-mode-pill" onclick="window.mobilePos.setSaleType('layaway')">
                        🔵 Separe
                    </button>
                </div>
            </div>

            <!-- Resumen de Totales, Descuento y Valor Manual -->
            <div class="elite-card p-3 mb-3" style="border-left: 4px solid #10b981;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-secondary">Subtotal artículos</span>
                    <span class="font-mono fw-bold fs-5 text-white" id="mposSubtotalLabel">$0</span>
                </div>

                <div id="mposListPriceRow" class="d-flex justify-content-between align-items-center mb-2 small d-none">
                    <span class="text-secondary">Precio lista: <strong class="text-light font-mono" id="mposListPriceLabel">$0</strong></span>
                    <button type="button" class="btn btn-sm btn-outline-warning rounded-3 py-1 px-2 fw-bold"
                            onclick="window.mobilePos.useListPrice()">
                        Usar Precio Lista
                    </button>
                </div>

                <div class="mb-2 pt-2 border-top border-secondary border-opacity-25">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-secondary fw-bold">Descuento ($)</span>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.mobilePos.applyPercentDiscount(5)">-5%</button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.mobilePos.applyPercentDiscount(10)">-10%</button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.mobilePos.applyPercentDiscount(15)">-15%</button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 py-0 px-2 font-mono fw-bold" onclick="window.mobilePos.applyPercentDiscount(20)">-20%</button>
                        </div>
                    </div>
                    <input type="number" id="mposDiscountInput" class="form-control form-control-touch text-end font-mono fw-bold text-danger"
                           value="0" min="0" step="1">
                </div>

                <div class="mb-2 pt-2 border-top border-secondary border-opacity-25">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div>
                            <span class="small text-warning fw-bold d-block">Valor Manual Compra ($)</span>
                            <small class="text-secondary" style="font-size: 0.72rem;">Opcional: fija el total exacto acordado</small>
                        </div>
                        <button type="button" id="mposClearManualTotalBtn"
                                class="btn btn-sm btn-outline-secondary rounded-3 d-none"
                                onclick="window.mobilePos.clearManualTotal()">
                            Automático
                        </button>
                    </div>
                    <input type="number" id="mposManualTotalInput"
                           class="form-control form-control-touch text-end font-mono fw-bolder text-warning"
                           style="border-color: rgba(245, 158, 11, 0.45);"
                           placeholder="Automático" min="1" step="1">
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bolder fs-5 text-white">TOTAL A PAGAR</span>
                        <span id="mposManualBadge" class="badge bg-warning text-dark font-mono d-none">MANUAL</span>
                    </div>
                    <span class="font-mono fw-bolder fs-2 text-success" id="mposTotalLabel">$0</span>
                </div>
            </div>

            <!-- Configuración de Cartera / Cuotas (solo Crédito o Plan Separe) -->
            <div id="mposCreditBox" class="elite-card p-3 mb-3 d-none"
                 style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.42);">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-warning small text-uppercase">
                        <i class="bi bi-wallet2 me-1"></i> Plan de Cuotas
                    </span>
                    <span class="badge bg-warning text-dark font-mono" id="mposInstallmentBadge">2 cuotas</span>
                </div>

                <div id="mposUnifyBox" class="p-2 px-3 rounded-3 mb-2 d-none"
                     style="background: rgba(139, 92, 246, 0.18); border: 1px solid rgba(139, 92, 246, 0.45);">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="mposUnifyToggle">
                        <label class="form-check-label small fw-bold text-white" for="mposUnifyToggle" id="mposUnifyLabel">
                            Unificar con saldo pendiente y reformular plan
                        </label>
                    </div>
                    <div id="mposUnifiedSummary" class="small font-mono text-info mt-1 d-none"></div>
                </div>

                <div id="mposChainedNotice" class="p-2 px-3 rounded-3 mb-2 small d-none"
                     style="background: rgba(6, 182, 212, 0.14); border: 1px solid rgba(6, 182, 212, 0.35); color: #67e8f9;">
                </div>

                <div id="mposScheduleModeRow" class="mb-2 d-none">
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="mpos_schedule_mode" id="mposModeByCount" value="by_count" checked>
                        <label class="btn btn-sm btn-outline-info py-2 fw-bold" for="mposModeByCount">Por N° Cuotas</label>
                        <input type="radio" class="btn-check" name="mpos_schedule_mode" id="mposModeByAmount" value="by_amount">
                        <label class="btn btn-sm btn-outline-warning py-2 fw-bold" for="mposModeByAmount">Por Valor Cuota</label>
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small text-secondary mb-1">Frecuencia</label>
                        <select id="mposBillingFrequency" class="form-select form-select-touch fw-bold">
                            <option value="biweekly" selected>📅 Quincenal (15d)</option>
                            <option value="monthly">🗓️ Mensual (30d)</option>
                        </select>
                    </div>
                    <div class="col-6" id="mposInstallmentsCountCol">
                        <label class="form-label small text-secondary mb-1">N° Cuotas</label>
                        <input type="number" id="mposInstallments" class="form-control form-control-touch font-mono fw-bold" value="2" min="1" max="60">
                    </div>
                    <div class="col-6 d-none" id="mposInstallmentAmountCol">
                        <label class="form-label small text-warning mb-1">Valor Cuota ($)</label>
                        <input type="number" id="mposInstallmentAmountInput" class="form-control form-control-touch font-mono fw-bold text-warning" value="200000" min="100" step="1">
                    </div>
                    <div class="col-12">
                        <label class="form-label small text-secondary mb-1">Fecha 1.ª Cuota</label>
                        <input type="date" id="mposFirstDueDate" class="form-control form-control-touch font-mono" value="{{ now()->addDays(15)->toDateString() }}">
                        <input type="hidden" id="mposDueDate" value="{{ now()->addDays(30)->toDateString() }}">
                    </div>
                </div>

                <div class="p-2 px-3 rounded-3" style="background: #111520; border: 1px solid rgba(245, 158, 11, 0.3);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-secondary fw-bold">CUOTA PROYECTADA:</span>
                        <span class="font-mono fw-bolder fs-5 text-warning" id="mposInstallmentAmountLabel">$0</span>
                    </div>
                    <div id="mposSchedulePreviewList" class="small font-mono text-light" style="max-height: 130px; overflow-y: auto;"></div>
                </div>
            </div>

            <!-- Medio de Pago y Abono / Recibido -->
            <div class="elite-card p-3 mb-3">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small text-secondary fw-bold mb-1">Medio de Pago</label>
                        <select id="mposPaymentMethod" class="form-select form-select-touch fw-bold">
                            <option value="cash">💵 Efectivo</option>
                            <option value="nequi">📱 Nequi</option>
                            <option value="daviplata">📲 Daviplata</option>
                            <option value="transfer">🏦 Transferencia</option>
                            <option value="card">💳 Tarjeta</option>
                            <option value="mixed">🔀 Pago Mixto</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-secondary fw-bold mb-1" id="mposAmountPaidTitle">Valor Recibido ($)</label>
                        <input type="number" id="mposAmountPaid" class="form-control form-control-touch font-mono fw-bolder text-info" value="0" min="0" step="1">
                    </div>
                </div>

                <!-- Desglose Pago Mixto -->
                <div id="mposMixedBox" class="p-2 px-3 rounded-3 mb-2 d-none"
                     style="background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.35);">
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small text-secondary mb-1">Efectivo ($)</label>
                            <input type="number" id="mposMixedCash" class="form-control form-control-touch font-mono fw-bold text-success" value="0" min="0" step="1">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary mb-1">2.º Medio</label>
                            <select id="mposMixedSecondMethod" class="form-select form-select-touch">
                                <option value="nequi">Nequi</option>
                                <option value="daviplata">Daviplata</option>
                                <option value="transfer">Transferencia</option>
                                <option value="card">Tarjeta</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary mb-1">Valor 2.º Medio ($)</label>
                            <input type="number" id="mposMixedSecondAmount" class="form-control form-control-touch font-mono fw-bold text-info" value="0" min="0" step="1">
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-bold font-mono" onclick="window.mobilePos.setExactCash()">Exacto</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-bold font-mono" onclick="window.mobilePos.setPaidAmount(0)">$0 (Fiado)</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-bold font-mono" onclick="window.mobilePos.addCash(50000)">+$50k</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-bold font-mono" onclick="window.mobilePos.addCash(100000)">+$100k</button>
                </div>

                <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3"
                     style="background: rgba(255, 255, 255, 0.04);">
                    <span class="small fw-bold text-secondary" id="mposBalanceCaption">Cambio a devolver:</span>
                    <span class="font-mono fw-bolder fs-5 text-success" id="mposBalanceValue">$0</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Barra Inferior Fija en Zona del Pulgar -->
    <div class="mpos-sticky-bar">
        <div class="mpos-sticky-inner">
            <div>
                <div class="small text-secondary fw-bold" id="mposStickySummary">0 prenda(s)</div>
                <div class="fs-4 fw-bolder font-mono text-success lh-1" id="mposStickyTotal">$0</div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" id="mposBackToStep1Btn" class="btn btn-outline-light btn-touch px-3 d-none"
                        onclick="window.mobilePos.goToStep(1)">
                    <i class="bi bi-arrow-left"></i>
                </button>
                <button type="button" id="mposPrimaryActionBtn"
                        class="btn btn-success btn-touch fw-bolder px-4 shadow"
                        style="background: linear-gradient(135deg, #10b981, #059669); border: none; color: #03221a;"
                        onclick="window.mobilePos.handlePrimaryAction()">
                    Continuar <i class="bi bi-arrow-right-circle-fill ms-1"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Éxito Domicilio (WhatsApp + Tiquete + Nueva Venta) -->
    <div class="modal fade" id="mposSuccessModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content elite-card border-success">
                <div class="modal-body text-center p-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                         style="width: 70px; height: 70px; background: rgba(16, 185, 129, 0.2); color: #34d399; font-size: 2.2rem;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h4 class="fw-bolder text-white mb-1" id="mposSuccessTitle">¡Venta Registrada!</h4>
                    <div class="font-mono text-info fw-bold mb-3" id="mposSuccessInvoice">FAC-000000</div>

                    <div class="p-3 rounded-4 mb-3 text-start font-mono small" style="background: #111520;">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-secondary">TOTAL VENTA:</span>
                            <span class="text-white fw-bolder" id="mposSuccessTotal">$0</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-secondary">RECIBIDO / ABONO:</span>
                            <span class="text-success fw-bold" id="mposSuccessPaid">$0</span>
                        </div>
                        <div class="d-flex justify-content-between py-1 d-none" id="mposSuccessBalanceRow">
                            <span class="text-secondary">SALDO CARTERA:</span>
                            <span class="text-warning fw-bolder" id="mposSuccessBalance">$0</span>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="#" id="mposWhatsappBtn" target="_blank"
                           class="btn btn-success btn-touch fw-bolder fs-6"
                           style="background: #25d366; border: none; color: #052e16;">
                            <i class="bi bi-whatsapp fs-5"></i> Enviar Comprobante por WhatsApp
                        </a>
                        <a href="#" id="mposReceiptBtn" target="_blank" class="btn btn-outline-info btn-touch fw-bold">
                            <i class="bi bi-receipt"></i> Ver Tiquete 80mm
                        </a>
                        <button type="button" class="btn btn-outline-light btn-touch fw-bold" onclick="window.location.reload()">
                            <i class="bi bi-plus-circle-fill"></i> Nueva Venta Móvil
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Rápido para Registrar Nuevo Cliente -->
    <div class="modal fade" id="mobileQuickCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('customers.store') }}" method="POST" class="modal-content elite-card border-info">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="bi bi-person-plus-fill text-info me-2"></i>Registrar Cliente Rápido
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="form-label small text-secondary">Tipo Doc.</label>
                            <select name="document_type" class="form-select form-select-touch" required>
                                <option value="CC">CC</option>
                                <option value="NIT">NIT</option>
                                <option value="CE">CE</option>
                                <option value="TI">TI</option>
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
                            <label class="form-label small text-secondary">Celular / WhatsApp</label>
                            <input type="text" name="phone" class="form-control form-control-touch">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-warning fw-bold">🎂 Cumpleaños</label>
                            <input type="date" name="birth_date" class="form-control form-control-touch font-mono">
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary">Dirección</label>
                            <input type="text" name="address" class="form-control form-control-touch">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Referencia Personal</label>
                            <input type="text" name="personal_reference_name" class="form-control form-control-touch">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Tel. Referencia</label>
                            <input type="text" name="personal_reference_phone" class="form-control form-control-touch font-mono">
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary">Cupo de Crédito ($)</label>
                            <input type="number" name="credit_limit" class="form-control form-control-touch font-mono" value="1000000" min="0" step="50000" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info btn-touch text-dark fw-bolder">Guardar Cliente</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
window.mobilePos = (function () {
    let qrLibraryPromise = null;

    function loadQrScannerLibrary() {
        if (typeof Html5Qrcode !== 'undefined') {
            return Promise.resolve();
        }
        if (qrLibraryPromise) {
            return qrLibraryPromise;
        }
        qrLibraryPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
            script.async = true;
            script.onload = () => resolve();
            script.onerror = () => {
                qrLibraryPromise = null;
                reject(new Error('No se pudo descargar el lector de cámara.'));
            };
            document.head.appendChild(script);
        });
        return qrLibraryPromise;
    }

    const catalog = @js($productsPayload);
    const customers = @js($customersPayload);

    let items = [];
    let currentStep = 1;
    let saleType = 'cash';
    let selectedCustomer = null;

    // Estado de cámara trasera
    let html5Qr = null;
    let cameraRunning = false;
    let torchOn = false;
    let lastDecodedCode = '';
    let lastDecodedAt = 0;

    // Elementos DOM
    const step1El = document.getElementById('mposStep1');
    const step2El = document.getElementById('mposStep2');
    const tabStep1 = document.getElementById('mposTabStep1');
    const tabStep2 = document.getElementById('mposTabStep2');
    const tabCount = document.getElementById('mposTabCount');
    const tabTotal = document.getElementById('mposTabTotal');
    const cartQtyBadge = document.getElementById('mposCartQtyBadge');
    const cartListEl = document.getElementById('mposCartList');

    const cameraContainer = document.getElementById('mposCameraContainer');
    const cameraToggleBtn = document.getElementById('mposCameraToggleBtn');
    const torchBtn = document.getElementById('mposTorchBtn');
    const cameraStatus = document.getElementById('mposCameraStatus');
    const scanToast = document.getElementById('mposScanToast');

    const productSearchInput = document.getElementById('mposProductSearchInput');
    const productResultsEl = document.getElementById('mposProductResults');
    const barcodeSearchForm = document.getElementById('mposBarcodeSearchForm');

    const customerSearchInput = document.getElementById('mposCustomerSearchInput');
    const customerResultsEl = document.getElementById('mposCustomerResults');
    const selectedCustomerName = document.getElementById('mposSelectedCustomerName');
    const selectedCustomerMeta = document.getElementById('mposSelectedCustomerMeta');
    const clearCustomerBtn = document.getElementById('mposClearCustomerBtn');
    const birthdayBanner = document.getElementById('mposBirthdayBanner');

    const modeCashBtn = document.getElementById('mposModeCash');
    const modeCreditBtn = document.getElementById('mposModeCredit');
    const modeLayawayBtn = document.getElementById('mposModeLayaway');

    const subtotalLabel = document.getElementById('mposSubtotalLabel');
    const listPriceRow = document.getElementById('mposListPriceRow');
    const listPriceLabel = document.getElementById('mposListPriceLabel');
    const discountInput = document.getElementById('mposDiscountInput');
    const manualTotalInput = document.getElementById('mposManualTotalInput');
    const clearManualTotalBtn = document.getElementById('mposClearManualTotalBtn');
    const manualBadge = document.getElementById('mposManualBadge');
    const totalLabel = document.getElementById('mposTotalLabel');

    const creditBox = document.getElementById('mposCreditBox');
    const installmentBadge = document.getElementById('mposInstallmentBadge');
    const unifyBox = document.getElementById('mposUnifyBox');
    const unifyToggle = document.getElementById('mposUnifyToggle');
    const unifyLabel = document.getElementById('mposUnifyLabel');
    const unifiedSummary = document.getElementById('mposUnifiedSummary');
    const chainedNotice = document.getElementById('mposChainedNotice');
    const scheduleModeRow = document.getElementById('mposScheduleModeRow');
    const installmentsCountCol = document.getElementById('mposInstallmentsCountCol');
    const installmentAmountCol = document.getElementById('mposInstallmentAmountCol');
    const billingFrequencySelect = document.getElementById('mposBillingFrequency');
    const installmentsInput = document.getElementById('mposInstallments');
    const installmentAmountInput = document.getElementById('mposInstallmentAmountInput');
    const firstDueDateInput = document.getElementById('mposFirstDueDate');
    const dueDateHiddenInput = document.getElementById('mposDueDate');
    const installmentAmountLabel = document.getElementById('mposInstallmentAmountLabel');
    const schedulePreviewList = document.getElementById('mposSchedulePreviewList');

    const paymentMethodSelect = document.getElementById('mposPaymentMethod');
    const amountPaidInput = document.getElementById('mposAmountPaid');
    const amountPaidTitle = document.getElementById('mposAmountPaidTitle');
    const mixedBox = document.getElementById('mposMixedBox');
    const mixedCashInput = document.getElementById('mposMixedCash');
    const mixedSecondMethodSelect = document.getElementById('mposMixedSecondMethod');
    const mixedSecondAmountInput = document.getElementById('mposMixedSecondAmount');
    const balanceCaption = document.getElementById('mposBalanceCaption');
    const balanceValue = document.getElementById('mposBalanceValue');

    const stickySummary = document.getElementById('mposStickySummary');
    const stickyTotal = document.getElementById('mposStickyTotal');
    const backToStep1Btn = document.getElementById('mposBackToStep1Btn');
    const primaryActionBtn = document.getElementById('mposPrimaryActionBtn');

    function formatCOP(value) {
        return '$' + Math.round(Number(value) || 0).toLocaleString('es-CO');
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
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
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : isoStr;
    }

    function addMonthsNoOverflow(baseDate, monthsToAdd) {
        const targetMonthIndex = baseDate.getMonth() + monthsToAdd;
        const year = baseDate.getFullYear() + Math.floor(targetMonthIndex / 12);
        const month = ((targetMonthIndex % 12) + 12) % 12;
        const maxDay = new Date(year, month + 1, 0).getDate();
        const day = Math.min(baseDate.getDate(), maxDay);
        return new Date(year, month, day);
    }

    let toastTimer = null;
    function showToast(message, isError = false) {
        if (!scanToast) return;
        scanToast.textContent = message;
        scanToast.style.background = isError ? 'rgba(225, 29, 72, 0.96)' : 'rgba(16, 185, 129, 0.96)';
        scanToast.style.color = isError ? '#fff' : '#03221a';
        scanToast.classList.remove('d-none');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => scanToast.classList.add('d-none'), 2400);
    }

    function playFeedback(success = true) {
        if (navigator.vibrate) {
            navigator.vibrate(success ? 80 : [70, 50, 70]);
        }
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = success ? 'sine' : 'sawtooth';
            osc.frequency.setValueAtTime(success ? 1520 : 300, ctx.currentTime);
            gain.gain.setValueAtTime(0.1, ctx.currentTime);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (success ? 0.08 : 0.18));
        } catch (e) {}
    }

    // =====================================================
    // CÁMARA TRASERA (HTML5-QRCODE)
    // =====================================================
    async function startCamera() {
        if (cameraRunning) return;

        if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
            cameraStatus.innerHTML = '<span class="text-warning"><i class="bi bi-shield-exclamation me-1"></i>La cámara trasera requiere conexión segura <strong>HTTPS</strong> (en Vercel funciona automáticamente). Mientras tanto puedes usar el buscador de abajo.</span>';
            showToast('La cámara requiere HTTPS (Vercel)', true);
            return;
        }

        if (typeof Html5Qrcode === 'undefined') {
            cameraStatus.innerHTML = '<span class="text-info"><i class="bi bi-cloud-arrow-down me-1"></i>Cargando motor de escáner para cámara trasera...</span>';
            try {
                await loadQrScannerLibrary();
            } catch (loadErr) {
                cameraStatus.innerHTML = '<span class="text-danger">No se pudo cargar la librería del escáner de cámara. Verifica tu conexión a internet.</span>';
                return;
            }
        }

        cameraContainer.classList.remove('d-none');
        cameraStatus.innerHTML = '<span class="text-info"><i class="bi bi-hourglass-split me-1"></i>Iniciando cámara trasera...</span>';

        try {
            const formats = typeof Html5QrcodeSupportedFormats !== 'undefined'
                ? [
                    Html5QrcodeSupportedFormats.EAN_13,
                    Html5QrcodeSupportedFormats.EAN_8,
                    Html5QrcodeSupportedFormats.CODE_128,
                    Html5QrcodeSupportedFormats.CODE_39,
                    Html5QrcodeSupportedFormats.UPC_A,
                    Html5QrcodeSupportedFormats.UPC_E,
                    Html5QrcodeSupportedFormats.ITF,
                    Html5QrcodeSupportedFormats.QR_CODE,
                ]
                : undefined;

            const qrInitConfig = {
                verbose: false,
                experimentalFeatures: {
                    useBarCodeDetectorIfSupported: true,
                },
            };
            if (formats) {
                qrInitConfig.formatsToSupport = formats;
            }

            html5Qr = new Html5Qrcode('mposCameraReader', qrInitConfig);

            const baseScanConfig = {
                fps: 15,
                qrbox: (vw, vh) => ({
                    width: Math.min(Math.floor(vw * 0.88), 340),
                    height: Math.min(Math.floor(vh * 0.5), 160),
                }),
                aspectRatio: 1.5,
            };

            const hdScanConfig = {
                ...baseScanConfig,
                videoConstraints: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                },
            };

            try {
                await html5Qr.start(
                    { facingMode: 'environment' },
                    hdScanConfig,
                    (decodedText) => handleCameraDecode(decodedText),
                    () => {}
                );
            } catch (hdErr) {
                await html5Qr.start(
                    { facingMode: 'environment' },
                    baseScanConfig,
                    (decodedText) => handleCameraDecode(decodedText),
                    () => {}
                );
            }

            // Garantizar reproducción inline en iOS Safari (evita que iPhone abra reproductor en pantalla completa)
            const videoEl = document.querySelector('#mposCameraReader video');
            if (videoEl) {
                videoEl.setAttribute('playsinline', 'true');
                videoEl.setAttribute('webkit-playsinline', 'true');
                videoEl.muted = true;
            }

            // Intentar activar enfoque continuo (autofocus) en dispositivos compatibles sin fallar en iOS/modelos básicos
            try {
                const trackSettings = html5Qr.getRunningTrackCapabilities?.();
                if (trackSettings?.focusMode && trackSettings.focusMode.includes('continuous')) {
                    await html5Qr.applyVideoConstraints({
                        advanced: [{ focusMode: 'continuous' }],
                    });
                }
            } catch (e) {}

            cameraRunning = true;
            torchOn = false;
            cameraToggleBtn.innerHTML = '<i class="bi bi-pause-circle-fill me-1"></i> Pausar';
            cameraToggleBtn.className = 'btn btn-outline-warning btn-sm rounded-3 fw-bolder px-3 py-2';
            cameraToggleBtn.style.cssText = '';
            const hasNativeDetector = typeof window.BarcodeDetector !== 'undefined';
            cameraStatus.innerHTML = `<span class="text-success fw-bold"><i class="bi bi-broadcast me-1"></i>Cámara trasera HD activa${hasNativeDetector ? ' (Aceleración nativa)' : ''} — apunta al código de barras o QR.</span>`;

            // Detectar si el dispositivo soporta linterna (torch)
            try {
                const capabilities = html5Qr.getRunningTrackCameraCapabilities();
                if (capabilities && capabilities.torchFeature && capabilities.torchFeature().isSupported()) {
                    torchBtn.classList.remove('d-none');
                }
            } catch (e) {
                torchBtn.classList.add('d-none');
            }
        } catch (err) {
            cameraContainer.classList.add('d-none');
            cameraStatus.innerHTML = `<span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>No se pudo abrir la cámara trasera (${escapeHtml(err?.message || err)}). Revisa los permisos de cámara del navegador.</span>`;
            cameraRunning = false;
        }
    }

    async function stopCamera() {
        if (!cameraRunning || !html5Qr) return;
        try {
            await html5Qr.stop();
            await html5Qr.clear();
        } catch (e) {}
        html5Qr = null;
        cameraRunning = false;
        torchOn = false;
        torchBtn.classList.add('d-none');
        cameraContainer.classList.add('d-none');
        cameraToggleBtn.innerHTML = '<i class="bi bi-camera-fill me-1"></i> Activar Cámara';
        cameraToggleBtn.className = 'btn btn-success btn-sm rounded-3 fw-bolder px-3 py-2';
        cameraToggleBtn.style.cssText = 'background: #10b981; border: none; color: #03221a;';
        cameraStatus.textContent = 'Cámara en pausa. Toca Activar Cámara para seguir escaneando.';
    }

    async function toggleCamera() {
        if (cameraRunning) {
            await stopCamera();
        } else {
            await startCamera();
        }
    }

    async function toggleTorch() {
        if (!cameraRunning || !html5Qr) return;
        try {
            const capabilities = html5Qr.getRunningTrackCameraCapabilities();
            if (capabilities && capabilities.torchFeature && capabilities.torchFeature().isSupported()) {
                torchOn = !torchOn;
                await capabilities.torchFeature().apply(torchOn);
                torchBtn.classList.toggle('btn-warning', torchOn);
                torchBtn.classList.toggle('text-dark', torchOn);
                torchBtn.classList.toggle('btn-outline-warning', !torchOn);
            }
        } catch (e) {}
    }

    async function handleCameraDecode(rawCode) {
        const clean = (rawCode || '').trim();
        const now = Date.now();
        if (!clean) return;
        if (clean === lastDecodedCode && (now - lastDecodedAt) < 1600) {
            return;
        }
        lastDecodedCode = clean;
        lastDecodedAt = now;

        await lookupAndAddBarcode(clean);
    }

    async function lookupAndAddBarcode(code) {
        const trimmed = (code || '').trim();
        if (!trimmed) return;

        // 1. Buscar primero en catálogo precargado (respuesta instantánea en 0ms)
        const lower = trimmed.toLowerCase();
        const localMatch = catalog.find(p =>
            (p.barcode && p.barcode.toLowerCase() === lower) ||
            (p.secondary_barcode && p.secondary_barcode.toLowerCase() === lower) ||
            (p.supplier_reference && p.supplier_reference.toLowerCase() === lower)
        );

        if (localMatch) {
            addItem(localMatch);
            playFeedback(true);
            showToast(`✔ Agregado: ${localMatch.name} (${formatCOP(localMatch.price)})`);
            return;
        }

        // 2. Fallback al endpoint pos.barcode (soporta variantes EAN y normalización)
        try {
            const res = await fetch(`${@js(route('pos.barcode'))}?code=${encodeURIComponent(trimmed)}`, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (res.ok && data.found && data.product) {
                addItem({
                    id: data.product.id,
                    name: data.product.name,
                    brand: data.product.brand,
                    barcode: data.product.barcode || data.product.sku,
                    size: data.product.size,
                    price: Number(data.product.sale_price),
                    original_price: Number(data.product.original_price),
                    promo_badge: data.product.promo_badge,
                    stock: Number(data.product.stock),
                });
                playFeedback(true);
                showToast(`✔ Agregado: ${data.product.name}`);
            } else {
                playFeedback(false);
                showToast(data.message || `Código [${trimmed}] no encontrado`, true);
            }
        } catch (e) {
            playFeedback(false);
            showToast('Error de conexión buscando código', true);
        }
    }

    // =====================================================
    // CARRITO Y TOTALES
    // =====================================================
    function addItem(product) {
        const existing = items.find(i => i.id === product.id);
        if (existing) {
            if (existing.quantity + 1 > product.stock) {
                playFeedback(false);
                showToast(`Stock máximo: ${product.stock} uds de ${product.name}`, true);
                return;
            }
            existing.quantity += 1;
        } else {
            if (product.stock <= 0) {
                playFeedback(false);
                showToast(`${product.name} está agotado`, true);
                return;
            }
            items.push({ ...product, quantity: 1 });
        }

        manualTotalInput.value = '';
        if (saleType === 'cash') {
            amountPaidInput.value = getTotals().total;
        }
        render();
    }

    function changeQty(idx, delta) {
        const target = items[idx];
        if (!target) return;
        const nextQty = target.quantity + delta;
        if (nextQty <= 0) {
            items.splice(idx, 1);
        } else if (nextQty > target.stock) {
            showToast(`Solo hay ${target.stock} uds disponibles`, true);
            return;
        } else {
            target.quantity = nextQty;
        }

        manualTotalInput.value = '';
        if (saleType === 'cash') {
            amountPaidInput.value = getTotals().total;
        }
        render();
    }

    function clearCart() {
        items = [];
        discountInput.value = 0;
        manualTotalInput.value = '';
        amountPaidInput.value = 0;
        render();
    }

    function getTotals() {
        const subtotal = items.reduce((acc, item) => acc + (item.price * item.quantity), 0);
        const listPriceTotal = items.reduce((acc, item) => acc + ((item.original_price || item.price) * item.quantity), 0);
        const discount = Math.max(0, parseFloat(discountInput.value || 0));
        const rawManual = manualTotalInput.value.trim();
        const hasManualTotal = rawManual !== '' && !Number.isNaN(parseFloat(rawManual));
        const manualTotal = hasManualTotal ? Math.max(0, parseFloat(rawManual)) : null;
        const total = hasManualTotal ? manualTotal : Math.max(0, subtotal - discount);
        const paid = Math.max(0, parseFloat(amountPaidInput.value || 0));
        return { subtotal, listPriceTotal, discount, hasManualTotal, manualTotal, total, paid };
    }

    function useListPrice() {
        const { listPriceTotal } = getTotals();
        if (listPriceTotal <= 0) return;
        manualTotalInput.value = Math.round(listPriceTotal);
        discountInput.value = 0;
        if (saleType === 'cash') {
            amountPaidInput.value = Math.round(listPriceTotal);
        }
        render();
    }

    function clearManualTotal() {
        manualTotalInput.value = '';
        if (saleType === 'cash') {
            amountPaidInput.value = getTotals().total;
        }
        render();
    }

    function applyPercentDiscount(pct) {
        const subtotal = items.reduce((acc, item) => acc + (item.price * item.quantity), 0);
        const disc = Math.round(subtotal * (pct / 100));
        manualTotalInput.value = '';
        discountInput.value = disc;
        if (saleType === 'cash') {
            amountPaidInput.value = Math.max(0, subtotal - disc);
        }
        render();
    }

    function setExactCash() {
        amountPaidInput.value = Math.round(getTotals().total);
        render();
    }

    function setPaidAmount(val) {
        amountPaidInput.value = Math.max(0, val);
        render();
    }

    function addCash(val) {
        amountPaidInput.value = Math.max(0, parseFloat(amountPaidInput.value || 0)) + val;
        render();
    }

    // =====================================================
    // CLIENTES & MODALIDAD & PROYECCIÓN DE CUOTAS
    // =====================================================
    function selectCustomer(customerObj) {
        selectedCustomer = customerObj;
        customerResultsEl.classList.add('d-none');
        customerSearchInput.value = '';

        if (!customerObj) {
            selectedCustomerName.textContent = 'Cliente Mostrador (Contado)';
            selectedCustomerMeta.textContent = 'Sin cliente asignado';
            clearCustomerBtn.classList.add('d-none');
            birthdayBanner.classList.add('d-none');
        } else {
            selectedCustomerName.textContent = customerObj.name;
            selectedCustomerMeta.textContent = `${customerObj.document_type} ${customerObj.document_number} • Cupo Disp: ${formatCOP(customerObj.available_credit)}${customerObj.current_balance > 0 ? ' • Deuda: ' + formatCOP(customerObj.current_balance) : ''}`;
            clearCustomerBtn.classList.remove('d-none');
            if (customerObj.birthday_today) {
                birthdayBanner.innerHTML = `<i class="bi bi-cake2-fill text-warning me-1"></i><strong>🎉 ¡Hoy es el cumpleaños de ${escapeHtml(customerObj.name)}!</strong>`;
                birthdayBanner.classList.remove('d-none');
            } else {
                birthdayBanner.classList.add('d-none');
            }
        }

        syncDefaultFirstDueDate();
        render();
    }

    function setSaleType(nextType) {
        saleType = nextType;
        modeCashBtn.className = 'mpos-mode-pill' + (saleType === 'cash' ? ' active-cash' : '');
        modeCreditBtn.className = 'mpos-mode-pill' + (saleType === 'credit' ? ' active-credit' : '');
        modeLayawayBtn.className = 'mpos-mode-pill' + (saleType === 'layaway' ? ' active-layaway' : '');

        if (saleType === 'cash') {
            amountPaidTitle.textContent = 'Valor Recibido ($)';
            setExactCash();
        } else {
            amountPaidTitle.textContent = 'Abono Inicial ($)';
            amountPaidInput.value = 0;
            syncDefaultFirstDueDate();
            render();
        }
    }

    function getScheduleMode() {
        if (!unifyToggle?.checked) return 'by_count';
        const checked = document.querySelector('input[name="mpos_schedule_mode"]:checked');
        return checked ? checked.value : 'by_count';
    }

    function syncDefaultFirstDueDate() {
        const freq = billingFrequencySelect.value || 'biweekly';
        const now = new Date();
        const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const existingBalance = selectedCustomer ? Number(selectedCustomer.current_balance || 0) : 0;
        const isUnifying = Boolean(unifyToggle.checked && existingBalance > 0);

        let anchor = new Date(todayStart.getTime());
        let chainedFrom = '';

        if (!isUnifying && selectedCustomer && selectedCustomer.last_due) {
            const [y, m, d] = selectedCustomer.last_due.split('-').map(Number);
            if (y && m && d) {
                const lastDate = new Date(y, m - 1, d);
                if (lastDate >= todayStart) {
                    anchor = lastDate;
                    chainedFrom = selectedCustomer.last_due_display || formatDisplayDate(selectedCustomer.last_due);
                }
            }
        }

        const suggested = freq === 'biweekly'
            ? new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate() + 15)
            : addMonthsNoOverflow(anchor, 1);

        const iso = formatIsoDate(suggested);
        firstDueDateInput.value = iso;

        if (!isUnifying && chainedFrom) {
            chainedNotice.innerHTML = `<i class="bi bi-link-45deg me-1"></i><strong>Encadenado:</strong> Cartera vigente hasta <strong>${chainedFrom}</strong>. 1.ª cuota sugerida: <strong>${formatDisplayDate(iso)}</strong>.`;
            chainedNotice.classList.remove('d-none');
        } else {
            chainedNotice.classList.add('d-none');
        }
    }

    function updateCreditProjection(pendingBalance) {
        const existingBalance = selectedCustomer ? Number(selectedCustomer.current_balance || 0) : 0;
        const hasDebt = existingBalance > 0 && saleType !== 'cash';
        if (!hasDebt) {
            unifyToggle.checked = false;
        }
        unifyBox.classList.toggle('d-none', !hasDebt);
        if (hasDebt) {
            unifyLabel.textContent = `Unificar con saldo pendiente (${formatCOP(existingBalance)}) y reformular plan`;
        }

        const isUnifying = Boolean(unifyToggle.checked && hasDebt);
        scheduleModeRow.classList.toggle('d-none', !isUnifying);
        unifiedSummary.classList.toggle('d-none', !isUnifying);

        const mode = getScheduleMode();
        installmentsCountCol.classList.toggle('d-none', isUnifying && mode === 'by_amount');
        installmentAmountCol.classList.toggle('d-none', !(isUnifying && mode === 'by_amount'));

        const effectiveBalance = isUnifying ? (existingBalance + pendingBalance) : pendingBalance;
        const freq = billingFrequencySelect.value || 'biweekly';
        const freqText = freq === 'biweekly' ? 'quincenal(es)' : 'mensual(es)';

        if (isUnifying) {
            unifiedSummary.innerHTML = `Anterior: <strong>${formatCOP(existingBalance)}</strong> + Nueva: <strong>${formatCOP(pendingBalance)}</strong> = <strong class="text-warning">${formatCOP(effectiveBalance)}</strong>`;
        }

        let baseDate = new Date();
        if (firstDueDateInput.value) {
            const [y, m, d] = firstDueDateInput.value.split('-').map(Number);
            if (y && m && d) baseDate = new Date(y, m - 1, d);
        }

        const rows = [];
        let err = '';

        if (isUnifying && mode === 'by_amount') {
            const fixedAmt = parseFloat(installmentAmountInput.value || 0);
            if (effectiveBalance > 0) {
                if (fixedAmt < 100) {
                    err = 'Ingresa un valor mínimo de $100.';
                } else if (fixedAmt > effectiveBalance) {
                    err = `No puede superar el saldo (${formatCOP(effectiveBalance)}).`;
                } else if (Math.ceil(effectiveBalance / fixedAmt) > 60) {
                    err = `Supera el máximo de 60 cuotas. Mínimo: ${formatCOP(Math.ceil(effectiveBalance / 60))}.`;
                } else {
                    let rem = effectiveBalance;
                    let i = 1;
                    while (rem > 0.001 && i <= 60) {
                        const due = i === 1
                            ? new Date(baseDate.getTime())
                            : (freq === 'biweekly'
                                ? new Date(baseDate.getFullYear(), baseDate.getMonth(), baseDate.getDate() + (15 * (i - 1)))
                                : addMonthsNoOverflow(baseDate, i - 1));
                        const amt = rem <= fixedAmt ? rem : fixedAmt;
                        rows.push({ num: i, dueIso: formatIsoDate(due), dueDisplay: formatDisplayDate(formatIsoDate(due)), amt });
                        rem = Math.round((rem - amt) * 100) / 100;
                        i++;
                    }
                }
            }
        } else {
            const cnt = Math.max(1, Math.min(60, parseInt(installmentsInput.value || 1, 10)));
            const baseAmt = cnt > 1 ? Math.floor(effectiveBalance / cnt) : effectiveBalance;
            let acc = 0;
            for (let i = 1; i <= cnt; i++) {
                const due = i === 1
                    ? new Date(baseDate.getTime())
                    : (freq === 'biweekly'
                        ? new Date(baseDate.getFullYear(), baseDate.getMonth(), baseDate.getDate() + (15 * (i - 1)))
                        : addMonthsNoOverflow(baseDate, i - 1));
                const amt = i === cnt ? Math.max(0, effectiveBalance - acc) : baseAmt;
                acc += amt;
                rows.push({ num: i, dueIso: formatIsoDate(due), dueDisplay: formatDisplayDate(formatIsoDate(due)), amt });
            }
        }

        if (err) {
            installmentBadge.textContent = 'Revisar';
            installmentAmountLabel.textContent = '—';
            schedulePreviewList.innerHTML = `<div class="text-danger">${err}</div>`;
            return;
        }

        installmentBadge.textContent = `${rows.length} cuota(s) ${freqText}`;
        installmentAmountLabel.textContent = `${formatCOP(rows[0]?.amt || 0)} / ${freq === 'biweekly' ? 'Quincena' : 'Mes'}`;
        if (rows.length > 0) {
            dueDateHiddenInput.value = rows[rows.length - 1].dueIso;
        }

        schedulePreviewList.innerHTML = rows.map(r => `
            <div class="d-flex justify-content-between py-1 border-bottom border-secondary border-opacity-10">
                <span class="text-secondary">#${r.num}/${rows.length} — <strong class="text-info">${r.dueDisplay}</strong></span>
                <span class="text-warning fw-bold">${formatCOP(r.amt)}</span>
            </div>
        `).join('');
    }

    // =====================================================
    // NAVEGACIÓN DE PASOS Y RENDER
    // =====================================================
    async function goToStep(step) {
        if (step === 2 && items.length === 0) {
            showToast('Agrega al menos una prenda primero', true);
            return;
        }
        currentStep = step;
        if (step === 2 && cameraRunning) {
            await stopCamera();
        }
        step1El.classList.toggle('d-none', step !== 1);
        step2El.classList.toggle('d-none', step !== 2);
        tabStep1.classList.toggle('active', step === 1);
        tabStep2.classList.toggle('active', step === 2);
        backToStep1Btn.classList.toggle('d-none', step !== 2);
        window.scrollTo({ top: 0, behavior: 'smooth' });
        render();
    }

    function handlePrimaryAction() {
        if (currentStep === 1) {
            goToStep(2);
        } else {
            checkout();
        }
    }

    function render() {
        const { subtotal, listPriceTotal, hasManualTotal, total, paid } = getTotals();
        const totalQty = items.reduce((acc, i) => acc + i.quantity, 0);

        tabCount.textContent = totalQty;
        tabTotal.textContent = formatCOP(total);
        cartQtyBadge.textContent = `${totalQty} uds`;
        stickySummary.textContent = `${totalQty} prenda(s)`;
        stickyTotal.textContent = formatCOP(total);

        subtotalLabel.textContent = formatCOP(subtotal);
        totalLabel.textContent = formatCOP(total);
        manualBadge.classList.toggle('d-none', !hasManualTotal);
        clearManualTotalBtn.classList.toggle('d-none', !hasManualTotal);

        const hasPromo = items.length > 0 && listPriceTotal > subtotal;
        listPriceRow.classList.toggle('d-none', !hasPromo);
        listPriceLabel.textContent = formatCOP(listPriceTotal);

        if (currentStep === 1) {
            primaryActionBtn.innerHTML = 'Continuar <i class="bi bi-arrow-right-circle-fill ms-1"></i>';
            primaryActionBtn.disabled = items.length === 0;
        } else {
            primaryActionBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Confirmar Venta';
            primaryActionBtn.disabled = items.length === 0;
        }

        if (saleType === 'cash') {
            creditBox.classList.add('d-none');
            balanceCaption.textContent = 'Cambio a devolver:';
            balanceValue.textContent = formatCOP(Math.max(0, paid - total));
            balanceValue.className = 'font-mono fw-bolder fs-5 text-success';
        } else {
            creditBox.classList.remove('d-none');
            balanceCaption.textContent = 'Saldo pendiente Cartera:';
            const pending = Math.max(0, total - paid);
            balanceValue.textContent = formatCOP(pending);
            balanceValue.className = 'font-mono fw-bolder fs-5 text-warning';
            updateCreditProjection(pending);
        }

        if (items.length === 0) {
            cartListEl.innerHTML = `
                <div class="text-center text-secondary py-4">
                    <i class="bi bi-camera display-5 d-block mb-2 opacity-50"></i>
                    Activa la cámara trasera o busca una prenda para iniciar la venta.
                </div>`;
            return;
        }

        cartListEl.innerHTML = items.map((item, idx) => `
            <div class="p-2 px-3 mb-2 rounded-4 d-flex align-items-center justify-content-between gap-2"
                 style="background: #111520; border: 1px solid rgba(255,255,255,0.08);">
                <div class="flex-grow-1 overflow-hidden">
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        <span class="badge bg-secondary bg-opacity-25 text-info font-mono" style="font-size: 0.68rem;">${escapeHtml(item.brand)}</span>
                        ${item.size ? `<span class="badge bg-dark border border-secondary font-mono" style="font-size: 0.68rem;">${escapeHtml(item.size)}</span>` : ''}
                        ${item.promo_badge ? `<span class="badge bg-danger font-mono" style="font-size: 0.68rem;">${escapeHtml(item.promo_badge)}</span>` : ''}
                    </div>
                    <div class="fw-bold text-white text-truncate">${escapeHtml(item.name)}</div>
                    <div class="small font-mono fw-bold text-success">
                        ${item.original_price && item.original_price > item.price ? `<span class="text-secondary text-decoration-line-through me-1">${formatCOP(item.original_price)}</span>` : ''}
                        ${formatCOP(item.price)} c/u
                    </div>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-outline-light mpos-qty-btn" onclick="window.mobilePos.changeQty(${idx}, -1)">-</button>
                    <span class="font-mono fw-bolder fs-5 px-2">${item.quantity}</span>
                    <button type="button" class="btn btn-outline-info mpos-qty-btn" onclick="window.mobilePos.changeQty(${idx}, 1)">+</button>
                </div>
            </div>
        `).join('');
    }

    // =====================================================
    // CHECKOUT MÓVIL (source: 'mobile')
    // =====================================================
    async function checkout() {
        if (items.length === 0) {
            showToast('Agrega al menos una prenda', true);
            return;
        }
        if (saleType !== 'cash' && !selectedCustomer) {
            showToast('Selecciona un cliente para ventas a Crédito o Separe', true);
            customerSearchInput.focus();
            return;
        }

        const { hasManualTotal, manualTotal } = getTotals();
        if (hasManualTotal && manualTotal <= 0) {
            showToast('El valor manual debe ser mayor a $0', true);
            manualTotalInput.focus();
            return;
        }

        primaryActionBtn.disabled = true;
        primaryActionBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

        try {
            const response = await fetch(@js(route('pos.store')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    source: 'mobile',
                    customer_id: selectedCustomer ? selectedCustomer.id : null,
                    sale_type: saleType,
                    payment_method: paymentMethodSelect.value,
                    mixed_cash_amount: paymentMethodSelect.value === 'mixed' ? parseFloat(mixedCashInput.value || 0) : null,
                    mixed_second_method: paymentMethodSelect.value === 'mixed' ? (mixedSecondMethodSelect.value || 'nequi') : null,
                    mixed_second_amount: paymentMethodSelect.value === 'mixed' ? parseFloat(mixedSecondAmountInput.value || 0) : null,
                    discount_amount: hasManualTotal ? 0 : parseFloat(discountInput.value || 0),
                    manual_total: hasManualTotal ? manualTotal : null,
                    amount_paid: parseFloat(amountPaidInput.value || 0),
                    installments_count: parseInt(installmentsInput.value || 1, 10),
                    billing_frequency: billingFrequencySelect.value || 'biweekly',
                    first_due_date: firstDueDateInput.value || null,
                    due_date: dueDateHiddenInput.value || null,
                    unify_credit_schedule: Boolean(unifyToggle.checked && selectedCustomer && selectedCustomer.current_balance > 0),
                    schedule_mode: getScheduleMode(),
                    installment_amount: (unifyToggle.checked && getScheduleMode() === 'by_amount')
                        ? parseFloat(installmentAmountInput.value || 0)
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
                playFeedback(false);
                showToast(data.message || 'No se pudo procesar la venta', true);
                primaryActionBtn.disabled = false;
                render();
                return;
            }

            playFeedback(true);
            document.getElementById('mposSuccessTitle').textContent = '¡Venta Confirmada!';
            document.getElementById('mposSuccessInvoice').textContent = data.sale.invoice_number;
            document.getElementById('mposSuccessTotal').textContent = formatCOP(data.sale.total);
            document.getElementById('mposSuccessPaid').textContent = formatCOP(data.sale.amount_paid);

            const balRow = document.getElementById('mposSuccessBalanceRow');
            if (Number(data.sale.balance_due) > 0) {
                document.getElementById('mposSuccessBalance').textContent = formatCOP(data.sale.balance_due);
                balRow.classList.remove('d-none');
            } else {
                balRow.classList.add('d-none');
            }

            document.getElementById('mposWhatsappBtn').href = data.whatsapp_url || '#';
            document.getElementById('mposReceiptBtn').href = data.receipt_url || '#';

            const modal = new bootstrap.Modal(document.getElementById('mposSuccessModal'));
            modal.show();
        } catch (err) {
            playFeedback(false);
            showToast('Error de red al guardar la venta', true);
            primaryActionBtn.disabled = false;
            render();
        }
    }

    // =====================================================
    // BUSCADORES INSTANTÁNEOS (PRODUCTOS Y CLIENTES)
    // =====================================================
    function renderProductSearch() {
        const term = productSearchInput.value.trim().toLowerCase();
        if (!term) {
            productResultsEl.classList.add('d-none');
            productResultsEl.innerHTML = '';
            return;
        }

        const matches = catalog.filter(p =>
            p.name.toLowerCase().includes(term) ||
            p.brand.toLowerCase().includes(term) ||
            (p.barcode && p.barcode.toLowerCase().includes(term)) ||
            (p.secondary_barcode && p.secondary_barcode.toLowerCase().includes(term)) ||
            (p.supplier_reference && p.supplier_reference.toLowerCase().includes(term))
        ).slice(0, 12);

        if (matches.length === 0) {
            productResultsEl.innerHTML = '<div class="small text-secondary p-2">Sin coincidencias locales. Presiona la lupa para buscar por código exacto.</div>';
            productResultsEl.classList.remove('d-none');
            return;
        }

        productResultsEl.innerHTML = matches.map(p => `
            <div class="p-2 px-3 mb-1 rounded-3 d-flex justify-content-between align-items-center gap-2"
                 style="background: #111520; border: 1px solid rgba(255,255,255,0.08);">
                <div class="overflow-hidden">
                    <div class="fw-bold text-white small text-truncate">${escapeHtml(p.name)}</div>
                    <div class="small text-secondary font-mono" style="font-size: 0.72rem;">
                        ${escapeHtml(p.brand)} ${p.size ? '• ' + escapeHtml(p.size) : ''} • Stock: ${p.stock}
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span class="font-mono fw-bold text-success small">${formatCOP(p.price)}</span>
                    <button type="button" class="btn btn-sm btn-success rounded-3 fw-bold px-2 py-1"
                            style="background: #10b981; border: none; color: #03221a;"
                            onclick="window.mobilePos.addById(${p.id})">
                        + Agregar
                    </button>
                </div>
            </div>
        `).join('');
        productResultsEl.classList.remove('d-none');
    }

    function addById(productId) {
        const prod = catalog.find(p => p.id === productId);
        if (!prod) return;
        addItem(prod);
        playFeedback(true);
        showToast(`✔ Agregado: ${prod.name}`);
        productSearchInput.value = '';
        productResultsEl.classList.add('d-none');
    }

    function renderCustomerSearch() {
        const term = customerSearchInput.value.trim().toLowerCase();
        const matches = term === ''
            ? customers.slice(0, 8)
            : customers.filter(c =>
                c.name.toLowerCase().includes(term) ||
                (c.document_number && c.document_number.toLowerCase().includes(term)) ||
                (c.phone && c.phone.toLowerCase().includes(term))
            ).slice(0, 10);

        if (matches.length === 0) {
            customerResultsEl.innerHTML = '<div class="small text-secondary p-2">No se encontraron clientes. Usa el botón + Nuevo.</div>';
            customerResultsEl.classList.remove('d-none');
            return;
        }

        customerResultsEl.innerHTML = matches.map(c => `
            <button type="button"
                    class="btn btn-dark text-start w-100 mb-1 p-2 px-3 rounded-3 border border-secondary border-opacity-25"
                    onclick="window.mobilePos.selectCustomerById(${c.id})">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-white">${escapeHtml(c.name)} ${c.birthday_today ? '🎂' : ''}</span>
                    <span class="small font-mono text-success">Disp: ${formatCOP(c.available_credit)}</span>
                </div>
                <div class="small text-secondary font-mono">
                    ${escapeHtml(c.document_type)} ${escapeHtml(c.document_number)}
                    ${c.current_balance > 0 ? ' • Saldo: ' + formatCOP(c.current_balance) : ''}
                </div>
            </button>
        `).join('');
        customerResultsEl.classList.remove('d-none');
    }

    function selectCustomerById(customerId) {
        const found = customers.find(c => c.id === customerId) || null;
        selectCustomer(found);
    }

    // Event Listeners
    productSearchInput.addEventListener('input', renderProductSearch);
    barcodeSearchForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const val = productSearchInput.value.trim();
        if (!val) return;
        await lookupAndAddBarcode(val);
        productSearchInput.value = '';
        productResultsEl.classList.add('d-none');
    });

    customerSearchInput.addEventListener('focus', renderCustomerSearch);
    customerSearchInput.addEventListener('input', renderCustomerSearch);

    discountInput.addEventListener('input', () => {
        manualTotalInput.value = '';
        if (saleType === 'cash') {
            amountPaidInput.value = getTotals().total;
        }
        render();
    });

    manualTotalInput.addEventListener('input', () => {
        if (manualTotalInput.value.trim() !== '') {
            discountInput.value = 0;
            if (saleType === 'cash') {
                amountPaidInput.value = Math.max(0, parseFloat(manualTotalInput.value || 0));
            }
        }
        render();
    });

    amountPaidInput.addEventListener('input', render);
    installmentsInput.addEventListener('input', render);
    installmentAmountInput.addEventListener('input', render);
    firstDueDateInput.addEventListener('change', render);
    billingFrequencySelect.addEventListener('change', () => {
        syncDefaultFirstDueDate();
        render();
    });
    unifyToggle.addEventListener('change', () => {
        syncDefaultFirstDueDate();
        render();
    });
    document.querySelectorAll('input[name="mpos_schedule_mode"]').forEach(r => {
        r.addEventListener('change', render);
    });

    paymentMethodSelect.addEventListener('change', () => {
        const isMixed = paymentMethodSelect.value === 'mixed';
        mixedBox.classList.toggle('d-none', !isMixed);
        if (isMixed) {
            const { total } = getTotals();
            const half = Math.round(total / 2);
            mixedCashInput.value = half;
            mixedSecondAmountInput.value = Math.max(0, total - half);
            amountPaidInput.value = total;
            render();
        }
    });

    mixedCashInput.addEventListener('input', () => {
        const { total } = getTotals();
        const cashVal = Math.max(0, parseFloat(mixedCashInput.value || 0));
        if (saleType === 'cash') {
            mixedSecondAmountInput.value = Math.max(0, total - cashVal);
        }
        amountPaidInput.value = cashVal + Math.max(0, parseFloat(mixedSecondAmountInput.value || 0));
        render();
    });

    mixedSecondAmountInput.addEventListener('input', () => {
        amountPaidInput.value = Math.max(0, parseFloat(mixedCashInput.value || 0)) + Math.max(0, parseFloat(mixedSecondAmountInput.value || 0));
        render();
    });

    render();

    return {
        toggleCamera,
        toggleTorch,
        goToStep,
        handlePrimaryAction,
        addById,
        changeQty,
        clearCart,
        selectCustomer,
        selectCustomerById,
        setSaleType,
        useListPrice,
        clearManualTotal,
        applyPercentDiscount,
        setExactCash,
        setPaidAmount,
        addCash,
    };
})();
</script>
@endpush
