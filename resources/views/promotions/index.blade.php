@extends('layouts.app')

@section('title', 'Promociones y Temporadas — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(225, 29, 72, 0.22); color: #fb7185; border: 1px solid rgba(225, 29, 72, 0.5);">
            <i class="bi bi-percent me-1"></i> CAMPAÑAS DE TEMPORADA & DESCUENTOS
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Promociones & Descuentos por Época</h1>
@endsection

@section('actions')
    <button type="button" class="btn btn-danger btn-touch shadow" style="background: #e11d48; border: none;"
            data-bs-toggle="modal" data-bs-target="#newPromotionModal">
        <i class="bi bi-lightning-charge-fill"></i> Nueva Campaña / Temporada
    </button>
@endsection

@section('content')
    <!-- Resumen de Promociones -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #e11d48;">
                <span class="text-uppercase small fw-bold" style="color: #fb7185;">Campañas de Temporada Vigentes</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">{{ $activeSeasonCount }} activas</h3>
                <small class="text-secondary">Aplican automáticamente en el Terminal POS</small>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #f59e0b;">
                <span class="text-uppercase small fw-bold text-warning">Productos en Promo Individual</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">{{ $promoProducts->count() }} artículos</h3>
                <small class="text-secondary">Marcados con precio u oferta especial</small>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="elite-card p-4" style="border-top: 4px solid #10b981;">
                <span class="text-uppercase small fw-bold text-success">Aplicación Automática</span>
                <h3 class="fw-bolder text-white font-mono mt-1 mb-0">POS + Barcode</h3>
                <small class="text-secondary">El lector aplica el mejor descuento vigente</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Lista de Campañas / Temporadas (% por Marca, Categoría o Toda la Tienda) -->
        <div class="col-12 col-xl-7">
            <div class="elite-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-white mb-0">
                            <i class="bi bi-calendar-range-fill text-danger me-2"></i>Descuentos por Época / Temporada
                        </h5>
                        <small class="text-secondary">Aplica un porcentaje (%) a toda la tienda, a una marca (Diesel, Boss, Oakley) o a una categoría</small>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse ($promotions as $promo)
                        @php
                            $isValid = $promo->isCurrentlyValid();
                        @endphp
                        <div class="p-3 rounded-4 d-flex flex-wrap align-items-center justify-content-between gap-3"
                             style="background: #131826; border: 1px solid {{ $isValid ? 'rgba(16, 185, 129, 0.4)' : 'rgba(255, 255, 255, 0.08)' }};">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    @if ($isValid)
                                        <span class="badge bg-success">ACTIVA EN POS</span>
                                    @elseif (! $promo->is_active)
                                        <span class="badge bg-secondary">PAUSADA</span>
                                    @else
                                        <span class="badge bg-warning text-dark">PROGRAMADA / VENCIDA</span>
                                    @endif

                                    <span class="badge bg-danger bg-opacity-25 text-danger border border-danger font-mono fs-6">
                                        @if ($promo->discount_type === 'percentage')
                                            -{{ rtrim(rtrim(number_format($promo->discount_value, 1), '0'), '.') }}%
                                        @else
                                            -${{ number_format($promo->discount_value, 0, ',', '.') }}
                                        @endif
                                    </span>

                                    <span class="small text-info fw-bold">
                                        @if ($promo->applies_to === 'all')
                                            • Toda la Tienda
                                        @elseif ($promo->applies_to === 'brand')
                                            • Marca: {{ $promo->brand?->name ?? 'Marca' }}
                                        @elseif ($promo->applies_to === 'category')
                                            • Categoría: {{ $promo->category?->name ?? 'Categoría' }}
                                        @else
                                            • Producto: {{ $promo->product?->name ?? 'Producto' }}
                                        @endif
                                    </span>
                                </div>

                                <h5 class="fw-bolder text-white mb-1">{{ $promo->name }}</h5>
                                @if ($promo->description)
                                    <div class="small text-secondary mb-1">{{ $promo->description }}</div>
                                @endif
                                <div class="small text-secondary font-mono">
                                    <i class="bi bi-clock-history me-1"></i>
                                    Desde: {{ $promo->starts_at ? $promo->starts_at->format('d/m/Y') : 'Inmediato' }}
                                    — Hasta: {{ $promo->ends_at ? $promo->ends_at->format('d/m/Y') : 'Indefinido' }}
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <form action="{{ route('promotions.toggle', $promo) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn {{ $promo->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} btn-touch btn-sm px-3">
                                        <i class="bi {{ $promo->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        {{ $promo->is_active ? 'Pausar' : 'Activar' }}
                                    </button>
                                </form>

                                <form action="{{ route('promotions.destroy', $promo) }}" method="POST"
                                      onsubmit="return confirm('¿Eliminar esta campaña promocional?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-touch btn-sm">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary py-5">
                            <i class="bi bi-tags display-5 d-block mb-2 opacity-50"></i>
                            No hay campañas de temporada creadas. Toca <strong>"Nueva Campaña / Temporada"</strong> para crear una (ej: 15% en toda la marca Diesel o Temporada Navideña).
                        </div>
                    @endforelse
                </div>

                <div class="mt-3">
                    {{ $promotions->links() }}
                </div>
            </div>
        </div>

        <!-- Productos Individuales en Promoción -->
        <div class="col-12 col-xl-5">
            <div class="elite-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold text-white mb-0">
                            <i class="bi bi-fire text-warning me-2"></i>Artículos en Promoción Directa
                        </h5>
                        <small class="text-secondary">Productos marcados individualmente en oferta desde el catálogo</small>
                    </div>
                    <a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-light rounded-3 px-3 py-2">
                        Ir a Productos
                    </a>
                </div>

                <div class="d-flex flex-column gap-2">
                    @forelse ($promoProducts as $prod)
                        @php
                            $pricing = $prod->resolvePricing();
                        @endphp
                        <div class="p-3 rounded-4 d-flex justify-content-between align-items-center"
                             style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3);">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="brand-pill">{{ $prod->brand?->name ?? 'ELITE' }}</span>
                                    <span class="badge bg-danger font-mono">{{ $pricing['badge'] ?? 'EN PROMO' }}</span>
                                </div>
                                <div class="fw-bold text-white mt-1">{{ $prod->name }}</div>
                                <small class="text-secondary font-mono"><i class="bi bi-upc"></i> {{ $prod->barcode }}</small>
                            </div>
                            <div class="text-end font-mono">
                                <div class="text-secondary text-decoration-line-through small">
                                    ${{ number_format($pricing['original_price'], 0, ',', '.') }}
                                </div>
                                <div class="fs-5 fw-bolder text-success">
                                    ${{ number_format($pricing['final_price'], 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary py-5">
                            <i class="bi bi-bag-check display-6 d-block mb-2 opacity-50"></i>
                            Puedes marcar cualquier producto en promoción al crearlo o editarlo en el módulo <strong>Productos</strong>.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nueva Campaña de Temporada / Descuento % -->
    <div class="modal fade" id="newPromotionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="{{ route('promotions.store') }}" method="POST" class="modal-content elite-card border-danger">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="bi bi-percent text-danger me-2"></i>Crear Campaña de Descuento / Temporada
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label small text-secondary fw-bold">Nombre de la Promoción / Época</label>
                            <input type="text" name="name" class="form-control form-control-touch"
                                   placeholder="Ej: Black Friday, Temporada Diciembre, Semana Diesel..." required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary fw-bold">Tipo de Descuento</label>
                            <select name="discount_type" class="form-select form-select-touch fw-bold" required>
                                <option value="percentage">% Porcentaje</option>
                                <option value="fixed">$ Valor Fijo (COP)</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary fw-bold">Valor del Descuento</label>
                            <input type="number" name="discount_value" class="form-control form-control-touch font-mono fs-5 fw-bolder text-danger"
                                   placeholder="Ej: 15" step="0.5" min="0.5" required>
                        </div>

                        <div class="col-12 col-md-8">
                            <label class="form-label small text-secondary fw-bold">¿A qué productos aplica?</label>
                            <select name="applies_to" id="promoAppliesTo" class="form-select form-select-touch fw-bold" required>
                                <option value="all">🔥 A Toda la Tienda (Todos los artículos)</option>
                                <option value="brand">🏷️ A una Marca específica (Ej: Todo Diesel, Todo Oakley...)</option>
                                <option value="category">👕 A una Categoría (Ej: Todos los Tenis, Todas las Lociones...)</option>
                                <option value="product">🎯 A un Producto específico</option>
                            </select>
                        </div>

                        <!-- Selectores condicionales según alcance -->
                        <div class="col-12 d-none" id="promoBrandBox">
                            <label class="form-label small text-secondary fw-bold">Selecciona la Marca en Promoción</label>
                            <select name="brand_id" class="form-select form-select-touch">
                                <option value="">-- Elegir Marca --</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 d-none" id="promoCategoryBox">
                            <label class="form-label small text-secondary fw-bold">Selecciona la Categoría en Promoción</label>
                            <select name="category_id" class="form-select form-select-touch">
                                <option value="">-- Elegir Categoría --</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 d-none" id="promoProductBox">
                            <label class="form-label small text-secondary fw-bold">Selecciona el Producto</label>
                            <select name="product_id" class="form-select form-select-touch">
                                <option value="">-- Elegir Producto --</option>
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->brand?->name }}) — ${{ number_format($prod->sale_price, 0, ',', '.') }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6">
                            <label class="form-label small text-secondary fw-bold">Fecha Inicio (Opcional)</label>
                            <input type="date" name="starts_at" data-client-date="today" class="form-control form-control-touch font-mono" value="{{ today()->toDateString() }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary fw-bold">Fecha Fin (Opcional)</label>
                            <input type="date" name="ends_at" class="form-control form-control-touch font-mono">
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-secondary fw-bold">Nota o Condición</label>
                            <input type="text" name="description" class="form-control form-control-touch"
                                   placeholder="Ej: Descuento especial fin de semana">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-touch fw-bolder" style="background: #e11d48; border: none;">
                        <i class="bi bi-check2-circle"></i> Activar Promoción
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const appliesSelect = document.getElementById('promoAppliesTo');
        const brandBox = document.getElementById('promoBrandBox');
        const categoryBox = document.getElementById('promoCategoryBox');
        const productBox = document.getElementById('promoProductBox');

        function toggleScopeBoxes() {
            const val = appliesSelect?.value;
            brandBox?.classList.toggle('d-none', val !== 'brand');
            categoryBox?.classList.toggle('d-none', val !== 'category');
            productBox?.classList.toggle('d-none', val !== 'product');
        }

        appliesSelect?.addEventListener('change', toggleScopeBoxes);
        toggleScopeBoxes();
    })();
</script>
@endpush
