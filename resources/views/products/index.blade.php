@extends('layouts.app')

@section('title', 'Catálogo de Productos — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(225, 29, 72, 0.2); color: #fb7185; border: 1px solid rgba(225, 29, 72, 0.45);">
            <i class="bi bi-bag-heart-fill me-1"></i> DIESEL • HUGO BOSS • OAKLEY
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Catálogo & Códigos de Barras</h1>
@endsection

@section('actions')
    <a href="{{ route('brands.index') }}" class="btn btn-outline-light btn-touch">
        <i class="bi bi-award-fill text-danger"></i> Gestionar Marcas
    </a>
    <a href="{{ route('promotions.index') }}" class="btn btn-outline-warning btn-touch">
        <i class="bi bi-percent"></i> Campañas Temporada
    </a>
    <button type="button" class="btn btn-danger btn-touch shadow" style="background: #e11d48; border: none;"
            data-bs-toggle="modal" data-bs-target="#createProductModal">
        <i class="bi bi-plus-lg"></i> Nuevo Producto
    </button>
@endsection

@section('content')
    <!-- Barra de Filtros Touch -->
    <div class="elite-card p-3 mb-4" style="border-left: 5px solid #e11d48;">
        <form action="{{ route('products.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-danger">
                        <i class="bi bi-upc-scan"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="form-control form-control-touch"
                           placeholder="Escanear código de barras, SKU o nombre...">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <select name="category_id" class="form-select form-select-touch">
                    <option value="">Categorías</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="brand_id" class="form-select form-select-touch">
                    <option value="">Marcas</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="promo_filter" class="form-select form-select-touch">
                    <option value="">Todos</option>
                    <option value="active" @selected(request('promo_filter') === 'active')>🔥 En Promoción</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger btn-touch flex-grow-1" style="background: #e11d48; border: none;">
                    <i class="bi bi-funnel-fill"></i> Filtrar
                </button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-touch">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Grilla Responsiva de Productos -->
    <div class="row g-3">
        @forelse ($products as $product)
            @php
                $pricing = $product->resolvePricing($activePromotions);
            @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <div class="elite-card p-4 h-100 d-flex flex-column justify-content-between"
                     style="border-top: 3px solid {{ $pricing['has_promotion'] ? '#f59e0b' : ($product->stock <= $product->min_stock ? '#e11d48' : '#10b981') }};">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex flex-wrap gap-2">
                                <span class="brand-pill {{ strtolower($product->brand?->name ?? '') === 'diesel' ? 'brand-pill-diesel' : '' }}">
                                    {{ $product->brand?->name ?? 'ELITE' }}
                                </span>
                                <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary border-opacity-50">
                                    {{ $product->category?->name ?? 'General' }}
                                </span>
                                @if ($pricing['has_promotion'])
                                    <span class="badge bg-danger font-mono">
                                        <i class="bi bi-fire"></i> {{ $pricing['badge'] }}
                                    </span>
                                @endif
                            </div>
                            <span class="badge {{ $product->stock <= $product->min_stock ? 'bg-danger' : 'bg-success bg-opacity-25 text-success border border-success' }} fs-6 font-mono">
                                {{ $product->stock }} uds
                            </span>
                        </div>

                        <h5 class="fw-bolder text-white mb-1">{{ $product->name }}</h5>
                        <p class="text-secondary small mb-3">{{ $product->description ?? 'Sin descripción adicional.' }}</p>

                        <!-- Bloque visual de Código de Barras (EAN / UPC / FNSKU) y Referencias de Etiqueta -->
                        <div class="p-2 px-3 rounded-3 mb-3"
                             style="background: #111520; border: 1px dashed rgba(255,255,255,0.16);">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="small text-secondary" style="font-size: 0.68rem;">BARCODE PRINCIPAL (EAN / UPC / FNSKU)</div>
                                    <div class="font-mono fw-bold text-info fs-6"><i class="bi bi-upc me-1"></i>{{ $product->barcode }}</div>
                                </div>
                                <div class="text-end">
                                    <div class="small text-secondary" style="font-size: 0.68rem;">MODELO / SKU</div>
                                    <div class="font-mono fw-semibold text-white small">{{ $product->sku }}</div>
                                </div>
                            </div>
                            @if ($product->secondary_barcode || $product->supplier_reference || $product->size || $product->color)
                                <div class="pt-2 mt-2 border-top border-secondary border-opacity-25 d-flex flex-wrap justify-content-between gap-1 small font-mono">
                                    @if ($product->secondary_barcode)
                                        <span class="text-warning"><i class="bi bi-upc-scan"></i> 2°: {{ $product->secondary_barcode }}</span>
                                    @endif
                                    @if ($product->supplier_reference)
                                        <span class="text-secondary">Ref.Prov: {{ $product->supplier_reference }}</span>
                                    @endif
                                    @if ($product->size || $product->color)
                                        <span class="badge bg-dark border border-secondary">
                                            {{ $product->size ? 'T: '.$product->size : '' }} {{ $product->color ? '• C: '.$product->color : '' }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="pt-3 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-secondary d-block">Costo: ${{ number_format($product->cost_price, 0, ',', '.') }}</small>
                            @if ($pricing['has_promotion'])
                                <span class="text-secondary text-decoration-line-through font-mono small me-1">
                                    ${{ number_format($pricing['original_price'], 0, ',', '.') }}
                                </span>
                                <span class="fs-4 fw-bolder text-warning font-mono">
                                    ${{ number_format($pricing['final_price'], 0, ',', '.') }}
                                </span>
                            @else
                                <span class="fs-4 fw-bolder text-success font-mono">${{ number_format($product->sale_price, 0, ',', '.') }}</span>
                            @endif
                        </div>
                        <button type="button"
                                class="btn btn-outline-light btn-touch btn-sm px-3"
                                data-bs-toggle="modal"
                                data-bs-target="#editProductModal{{ $product->id }}">
                            <i class="bi bi-pencil-square"></i> Editar / Promo
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Editar Producto y Configurar Promoción Individual -->
            <div class="modal fade" id="editProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <form action="{{ route('products.update', $product) }}" method="POST" class="modal-content elite-card border-secondary">
                        @csrf
                        @method('PUT')
                        <div class="modal-header border-secondary border-opacity-25">
                            <h5 class="modal-title fw-bold text-white"><i class="bi bi-pencil-square text-danger me-2"></i>Editar: {{ $product->name }}</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12 col-md-8">
                                    <label class="form-label small text-secondary">Nombre del Producto</label>
                                    <input type="text" name="name" value="{{ $product->name }}" class="form-control form-control-touch" required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small text-secondary">Marca</label>
                                    <select name="brand_id" class="form-select form-select-touch" required>
                                        @foreach ($brands as $brand)
                                            <option value="{{ $brand->id }}" @selected($product->brand_id == $brand->id)>{{ $brand->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small text-secondary">Categoría</label>
                                    <select name="category_id" class="form-select form-select-touch" required>
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat->id }}" @selected($product->category_id == $cat->id)>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small text-secondary">Barcode Principal (EAN/UPC/FNSKU)</label>
                                    <input type="text" name="barcode" value="{{ $product->barcode }}" class="form-control form-control-touch font-mono"
                                           placeholder="Ej: 8059038626623 o X0058XRFQR">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small text-secondary">2° Código de Barras (Opcional)</label>
                                    <input type="text" name="secondary_barcode" value="{{ $product->secondary_barcode }}" class="form-control form-control-touch font-mono"
                                           placeholder="Ej: X004HRK4QD o serial">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small text-secondary">Modelo / SKU</label>
                                    <input type="text" name="sku" value="{{ $product->sku }}" class="form-control form-control-touch font-mono" required>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small text-secondary">Ref. Proveedor (Etiqueta)</label>
                                    <input type="text" name="supplier_reference" value="{{ $product->supplier_reference }}" class="form-control form-control-touch font-mono"
                                           placeholder="Ej: A110690CATM100 / CU5552-907">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small text-secondary">Talla (T:)</label>
                                    <input type="text" name="size" value="{{ $product->size }}" class="form-control form-control-touch font-mono" placeholder="L, S/M">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small text-secondary">Color</label>
                                    <input type="text" name="color" value="{{ $product->color }}" class="form-control form-control-touch font-mono" placeholder="100, NE">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small text-secondary">Precio Costo ($)</label>
                                    <input type="number" name="cost_price" value="{{ $product->cost_price }}" class="form-control form-control-touch font-mono" required>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small text-secondary">Precio Venta Normal ($)</label>
                                    <input type="number" name="sale_price" value="{{ $product->sale_price }}" class="form-control form-control-touch font-mono" required>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small text-secondary">Alerta Stock Mínimo</label>
                                    <input type="number" name="min_stock" value="{{ $product->min_stock }}" class="form-control form-control-touch font-mono" required>
                                </div>

                                <!-- Bloque de Promoción Directa del Producto -->
                                <div class="col-12">
                                    <div class="p-3 rounded-4" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35);">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                   name="is_on_promotion" value="1" id="promoSwitch{{ $product->id }}"
                                                   @checked($product->is_on_promotion)>
                                            <label class="form-check-label fw-bold text-warning" for="promoSwitch{{ $product->id }}">
                                                <i class="bi bi-fire me-1"></i> Sacar este producto en Promoción / Oferta
                                            </label>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-6 col-md-3">
                                                <label class="form-label small text-secondary mb-1">% Descuento</label>
                                                <input type="number" name="discount_percentage" value="{{ $product->discount_percentage }}"
                                                       class="form-control form-control-touch font-mono" step="0.5" min="0" max="100" placeholder="Ej: 20">
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label small text-secondary mb-1">O Precio Promo ($)</label>
                                                <input type="number" name="promotional_price" value="{{ $product->promotional_price }}"
                                                       class="form-control form-control-touch font-mono" step="100" min="0" placeholder="Automático">
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label small text-secondary mb-1">Desde (Opcional)</label>
                                                <input type="date" name="promo_starts_at" value="{{ $product->promo_starts_at?->toDateString() }}"
                                                       class="form-control form-control-touch font-mono">
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label small text-secondary mb-1">Hasta (Opcional)</label>
                                                <input type="date" name="promo_ends_at" value="{{ $product->promo_ends_at?->toDateString() }}"
                                                       class="form-control form-control-touch font-mono">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-25">
                            <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-danger btn-touch">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="elite-card p-5 text-center text-secondary">
                    No se encontraron productos con los filtros seleccionados.
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $products->links() }}
    </div>

    <!-- Modal Crear Nuevo Producto -->
    <div class="modal fade" id="createProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form action="{{ route('products.store') }}" method="POST" class="modal-content elite-card border-secondary">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white"><i class="bi bi-bag-plus-fill text-danger me-2"></i>Registrar Nuevo Artículo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label small text-secondary">Nombre del Producto (Ej: Gafas Oakley Sutro, Reloj Diesel...)</label>
                            <input type="text" name="name" class="form-control form-control-touch" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary">Marca</label>
                            <select name="brand_id" class="form-select form-select-touch" required>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary">Categoría</label>
                            <select name="category_id" class="form-select form-select-touch" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary">Código de Barras Principal (EAN / UPC / FNSKU)</label>
                            <input type="text" name="barcode" class="form-control form-control-touch font-mono"
                                   placeholder="Ej: 8059038626623, 194895692546, X0058XRFQR...">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small text-secondary">2° Código de Barras (Si tiene 2 etiquetas)</label>
                            <input type="text" name="secondary_barcode" class="form-control form-control-touch font-mono"
                                   placeholder="Ej: X004HRK4QD o A 00200241185645">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary">Modelo / SKU</label>
                            <input type="text" name="sku" class="form-control form-control-touch font-mono"
                                   placeholder="Ej: T-DIEGOR-L7, OO9462, LE-MONARQUE" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label small text-secondary">Ref. Proveedor (Ref.Prov / Estilo)</label>
                            <input type="text" name="supplier_reference" class="form-control form-control-touch font-mono"
                                   placeholder="Ej: A110690CATM100, CU5552-907, GM1102761N000">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small text-secondary">Talla (T:)</label>
                            <input type="text" name="size" class="form-control form-control-touch font-mono" placeholder="Ej: L, S/M">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small text-secondary">Color / Cód.</label>
                            <input type="text" name="color" class="form-control form-control-touch font-mono" placeholder="Ej: 100, NE">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-secondary">Precio Costo ($)</label>
                            <input type="number" name="cost_price" class="form-control form-control-touch font-mono" min="0" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-secondary">Precio Venta ($)</label>
                            <input type="number" name="sale_price" class="form-control form-control-touch font-mono" min="0" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-secondary">Stock Inicial</label>
                            <input type="number" name="stock" class="form-control form-control-touch font-mono" min="0" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-secondary">Stock Mínimo</label>
                            <input type="number" name="min_stock" class="form-control form-control-touch font-mono" min="0" required>
                        </div>

                        <!-- Opcional: Crear directamente en promoción -->
                        <div class="col-12">
                            <div class="p-3 rounded-4" style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.3);">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_on_promotion" value="1" id="createPromoSwitch">
                                    <label class="form-check-label fw-bold text-warning" for="createPromoSwitch">
                                        <i class="bi bi-percent me-1"></i> Activar promoción inmediata en este artículo
                                    </label>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="discount_percentage" class="form-control form-control-touch font-mono"
                                               placeholder="% Descuento (ej: 15)" min="0" max="100" step="0.5">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="promotional_price" class="form-control form-control-touch font-mono"
                                               placeholder="O precio promo fijo ($)" min="0" step="100">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small text-secondary">Descripción / Talla / Presentación</label>
                            <input type="text" name="description" class="form-control form-control-touch" placeholder="Ej: Talla L, Presentación 100ml Eau de Parfum...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-touch" style="background: #e11d48; border: none;">Guardar Producto</button>
                </div>
            </form>
        </div>
    </div>
@endsection
