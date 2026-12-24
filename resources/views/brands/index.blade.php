@extends('layouts.app')

@section('title', 'Marcas del Almacén — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(225, 29, 72, 0.22); color: #fb7185; border: 1px solid rgba(225, 29, 72, 0.5);">
            <i class="bi bi-award-fill me-1"></i> DIESEL • HUGO BOSS • OAKLEY • URBAN BRANDS
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Gestión de Marcas Oficiales</h1>
@endsection

@section('actions')
    <a href="{{ route('products.index') }}" class="btn btn-outline-light btn-touch">
        <i class="bi bi-bag-heart-fill"></i> Ir a Productos
    </a>
    <button type="button" class="btn btn-danger btn-touch shadow" style="background: #e11d48; border: none;"
            data-bs-toggle="modal" data-bs-target="#createBrandModal">
        <i class="bi bi-plus-lg"></i> Nueva Marca
    </button>
@endsection

@section('content')
    <!-- Resumen y Registro Rápido Touch -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-4">
            <div class="elite-card p-4 h-100 d-flex flex-column justify-content-between" style="border-top: 4px solid #e11d48;">
                <div>
                    <span class="text-uppercase small fw-bold" style="color: #fb7185;">Marcas Registradas</span>
                    <div class="d-flex align-items-baseline gap-3 mt-1">
                        <h2 class="fw-bolder text-white font-mono mb-0">{{ $totalBrands }}</h2>
                        <span class="badge bg-success bg-opacity-25 text-success border border-success">
                            {{ $activeBrandsCount }} activas en POS
                        </span>
                    </div>
                    <small class="text-secondary d-block mt-1">
                        Disponibles para clasificar ropa, tenis, lociones, relojes y lanzar promociones por marca.
                    </small>
                </div>
            </div>
        </div>

        <!-- Formulario Touch Rápido para Agregar Marca en 1 Paso -->
        <div class="col-12 col-xl-8">
            <div class="elite-card p-4 h-100" style="border-top: 4px solid #10b981;">
                <div class="fw-bold text-white mb-2">
                    <i class="bi bi-lightning-charge-fill text-success me-1"></i> Agregar Marca Rápida
                </div>
                <form action="{{ route('brands.store') }}" method="POST" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-12 col-md-4">
                        <input type="text" name="name" class="form-control form-control-touch fw-bold"
                               placeholder="Nombre (Ej: Adidas, Armani, Ray-Ban...)" required>
                    </div>
                    <div class="col-12 col-md-5">
                        <input type="text" name="description" class="form-control form-control-touch"
                               placeholder="Descripción opcional (Ej: Línea urbana / Perfumería)">
                    </div>
                    <div class="col-12 col-md-3">
                        <button type="submit" class="btn btn-success btn-touch w-100 fw-bolder"
                                style="background: #10b981; border: none; color: #022c22;">
                            <i class="bi bi-plus-circle-fill"></i> Guardar Marca
                        </button>
                    </div>
                </form>

                <!-- Sugerencias Touch de Marcas Juveniles / Streetwear para agregar con 1 toque -->
                <div class="mt-3 pt-2 border-top border-secondary border-opacity-25 d-flex align-items-center flex-wrap gap-2">
                    <small class="text-secondary fw-bold me-1"><i class="bi bi-hand-index-thumb me-1"></i>Sugerencias Touch:</small>
                    @foreach (['Adidas Originals', 'Puma', 'New Balance', 'Armani Exchange', 'Versace', 'Carolina Herrera', 'Jordan', 'Ray-Ban', 'Guess', 'Vans'] as $suggested)
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold text-light"
                                onclick="window.fillQuickBrand(@js($suggested))">
                            + {{ $suggested }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Barra de Búsqueda y Filtro -->
    <div class="elite-card p-3 mb-4" style="border-left: 5px solid #e11d48;">
        <form action="{{ route('brands.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-danger">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="form-control form-control-touch"
                           placeholder="Buscar marca por nombre o descripción...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select form-select-touch">
                    <option value="">Todos los estados</option>
                    <option value="active" @selected(request('status') === 'active')>🟢 Solo Activas</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>⚪ Inactivas</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger btn-touch flex-grow-1" style="background: #e11d48; border: none;">
                    <i class="bi bi-funnel-fill"></i> Filtrar
                </button>
                <a href="{{ route('brands.index') }}" class="btn btn-outline-secondary btn-touch">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Grilla Responsiva Touch de Marcas -->
    <div class="row g-3">
        @forelse ($brands as $brand)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="elite-card p-4 h-100 d-flex flex-column justify-content-between"
                     style="border-top: 3px solid {{ $brand->is_active ? '#e11d48' : '#64748b' }};">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="brand-pill {{ strtolower($brand->name) === 'diesel' ? 'brand-pill-diesel' : '' }} fs-6">
                                {{ $brand->name }}
                            </span>
                            @if ($brand->is_active)
                                <span class="badge bg-success bg-opacity-25 text-success border border-success">ACTIVA</span>
                            @else
                                <span class="badge bg-secondary">INACTIVA</span>
                            @endif
                        </div>

                        <p class="text-secondary small mb-3">
                            {{ $brand->description ?: 'Marca oficial registrada en ELITE STORE.' }}
                        </p>
                    </div>

                    <div class="pt-3 border-top border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-dark border border-secondary font-mono fs-6">
                                <i class="bi bi-box-seam text-info me-1"></i>{{ $brand->products_count }} productos
                            </span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            @if ($brand->products_count > 0)
                                <a href="{{ route('products.index', ['brand_id' => $brand->id]) }}"
                                   class="btn btn-outline-info btn-touch btn-sm px-2"
                                   title="Ver productos de {{ $brand->name }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                            @endif

                            <button type="button"
                                    class="btn btn-outline-light btn-touch btn-sm px-3"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editBrandModal{{ $brand->id }}">
                                <i class="bi bi-pencil-square"></i> Editar
                            </button>

                            <form action="{{ route('brands.toggle', $brand) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="btn {{ $brand->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} btn-touch btn-sm px-2"
                                        title="{{ $brand->is_active ? 'Desactivar marca' : 'Activar marca' }}">
                                    <i class="bi {{ $brand->is_active ? 'bi-pause-fill' : 'bi-play-fill' }}"></i>
                                </button>
                            </form>

                            @if ($brand->products_count === 0)
                                <form action="{{ route('brands.destroy', $brand) }}" method="POST"
                                      onsubmit="return confirm('¿Eliminar la marca {{ $brand->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-touch btn-sm px-2" title="Eliminar marca">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Editar Marca -->
            <div class="modal fade" id="editBrandModal{{ $brand->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('brands.update', $brand) }}" method="POST" class="modal-content elite-card border-secondary">
                        @csrf
                        @method('PUT')
                        <div class="modal-header border-secondary border-opacity-25">
                            <h5 class="modal-title fw-bold text-white">
                                <i class="bi bi-award-fill text-danger me-2"></i>Editar Marca: {{ $brand->name }}
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small text-secondary fw-bold">Nombre de la Marca</label>
                                <input type="text" name="name" value="{{ $brand->name }}" class="form-control form-control-touch fw-bold" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small text-secondary fw-bold">Descripción / Categoría Principal</label>
                                <input type="text" name="description" value="{{ $brand->description }}" class="form-control form-control-touch">
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch"
                                       name="is_active" value="1" id="activeBrandSwitch{{ $brand->id }}"
                                       @checked($brand->is_active)>
                                <label class="form-check-label text-white fw-semibold" for="activeBrandSwitch{{ $brand->id }}">
                                    Marca activa (visible en POS y filtros de productos)
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-25">
                            <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger btn-touch" style="background: #e11d48; border: none;">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="elite-card p-5 text-center text-secondary">
                    No se encontraron marcas con el criterio buscado.
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $brands->links() }}
    </div>

    <!-- Modal Crear Nueva Marca -->
    <div class="modal fade" id="createBrandModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('brands.store') }}" method="POST" class="modal-content elite-card border-danger">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="bi bi-plus-circle-fill text-danger me-2"></i>Registrar Nueva Marca
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-secondary fw-bold">Nombre de la Marca</label>
                        <input type="text" name="name" id="modalBrandNameInput" class="form-control form-control-touch fw-bold"
                               placeholder="Ej: Diesel, Hugo Boss, Oakley, Adidas..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary fw-bold">Descripción (Opcional)</label>
                        <input type="text" name="description" id="modalBrandDescInput" class="form-control form-control-touch"
                               placeholder="Ej: Ropa urbana importada, Relojería, Lociones...">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="newBrandActive" checked>
                        <label class="form-check-label text-white fw-semibold" for="newBrandActive">
                            Activar inmediatamente en POS y Catálogo
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-touch fw-bolder" style="background: #e11d48; border: none;">
                        <i class="bi bi-check2-circle"></i> Crear Marca
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    window.fillQuickBrand = function (brandName) {
        const quickInput = document.querySelector('form[action="{{ route('brands.store') }}"] input[name="name"]');
        const quickDesc = document.querySelector('form[action="{{ route('brands.store') }}"] input[name="description"]');
        if (quickInput) {
            quickInput.value = brandName;
            if (quickDesc && !quickDesc.value) {
                quickDesc.value = 'Colección oficial ' + brandName;
            }
            quickInput.focus();
        }
    };
</script>
@endpush
