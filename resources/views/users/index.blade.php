@extends('layouts.app')

@section('title', 'Gestión de Usuarios y Roles — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(139, 92, 246, 0.2); color: #c4b5fd; border: 1px solid rgba(139, 92, 246, 0.45);">
            <i class="bi bi-shield-lock-fill me-1"></i> SEGURIDAD & ACCESOS LOCALES
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Usuarios y Roles del Sistema</h1>
@endsection

@section('actions')
    <button type="button" class="btn btn-touch text-white shadow" style="background: #8b5cf6;"
            data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="bi bi-person-plus-fill"></i> Nuevo Usuario
    </button>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="elite-card p-3 h-100" style="border-left: 4px solid #e11d48;">
                <div class="fw-bolder text-white"><i class="bi bi-award-fill text-danger me-1"></i> Rol: ADMIN (Administrador)</div>
                <small class="text-secondary">
                    Acceso total a todos los módulos: Dashboard, Terminal POS, Productos, Marcas, Promociones, Inventario Kardex, Cartera, Clientes, Historial/Corrección de Ventas, Reportes por Fechas y Gestión de Usuarios.
                </small>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="elite-card p-3 h-100" style="border-left: 4px solid #10b981;">
                <div class="fw-bolder text-white"><i class="bi bi-shop text-success me-1"></i> Rol: VENTAS (Cajero / Vendedor)</div>
                <small class="text-secondary">
                    Acceso enfocado en operación de mostrador: <strong>Terminal POS</strong> (facturar, escanear, abrir cajón, crear cliente rápido e imprimir tiquetes) y <strong>Cartera & Créditos</strong> (registrar abonos e imprimir comprobantes).
                </small>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @foreach ($users as $userItem)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="elite-card p-4 h-100 d-flex flex-column justify-content-between"
                     style="border-top: 4px solid {{ ! $userItem->is_active ? '#64748b' : ($userItem->isAdmin() ? '#e11d48' : '#10b981') }};">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            @if ($userItem->isAdmin())
                                <span class="badge bg-danger bg-opacity-25 text-danger border border-danger font-mono">
                                    <i class="bi bi-shield-fill-check me-1"></i> ADMIN
                                </span>
                            @else
                                <span class="badge bg-success bg-opacity-25 text-success border border-success font-mono">
                                    <i class="bi bi-cart-check-fill me-1"></i> VENTAS
                                </span>
                            @endif

                            @if ($userItem->is_active)
                                <span class="badge bg-success">Activo</span>
                            @else
                                <span class="badge bg-secondary">Inactivo</span>
                            @endif
                        </div>

                        <h5 class="fw-bolder text-white mb-1">{{ $userItem->name }}</h5>
                        <div class="p-2 px-3 rounded-3 mb-3 font-mono small" style="background: #111520;">
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Login:</span>
                                <strong class="text-info">{{ $userItem->username ?? $userItem->email }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <span class="text-secondary">Ventas registradas:</span>
                                <span class="text-white">{{ $userItem->sales_count }}</span>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <span class="text-secondary">Recibos / Abonos:</span>
                                <span class="text-white">{{ $userItem->payments_count }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between gap-2 pt-2 border-top border-secondary border-opacity-25">
                        <button type="button"
                                class="btn btn-outline-light btn-touch btn-sm flex-grow-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editUserModal{{ $userItem->id }}">
                            <i class="bi bi-pencil-square"></i> Editar / Clave
                        </button>

                        @if (auth()->id() !== $userItem->id)
                            <form action="{{ route('users.toggle', $userItem) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="btn btn-sm btn-touch {{ $userItem->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                    <i class="bi {{ $userItem->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                    {{ $userItem->is_active ? 'Desactivar' : 'Activar' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Modal Editar Usuario -->
            <div class="modal fade" id="editUserModal{{ $userItem->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('users.update', $userItem) }}" method="POST" class="modal-content elite-card border-secondary">
                        @csrf
                        @method('PUT')
                        <div class="modal-header border-secondary border-opacity-25">
                            <h5 class="modal-title fw-bold text-white">Editar Usuario: {{ $userItem->username }}</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small text-secondary fw-bold">Nombre Completo</label>
                                    <input type="text" name="name" value="{{ $userItem->name }}" class="form-control form-control-touch" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary fw-bold">Login / Usuario</label>
                                    <input type="text" name="username" value="{{ $userItem->username }}" class="form-control form-control-touch font-mono" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary fw-bold">Rol de Acceso</label>
                                    <select name="role" class="form-select form-select-touch fw-bold" required>
                                        <option value="ventas" @selected($userItem->role === 'ventas')>🟢 Ventas (POS + Abonos)</option>
                                        <option value="admin" @selected($userItem->role === 'admin')>🔴 Admin (Acceso Total)</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary fw-bold">Nueva Contraseña (dejar en blanco para no cambiar)</label>
                                    <input type="password" name="password" class="form-control form-control-touch font-mono" minlength="6" placeholder="Nueva contraseña opcional...">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-25">
                            <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-touch text-white" style="background: #8b5cf6;">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Modal Crear Nuevo Usuario -->
    <div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('users.store') }}" method="POST" class="modal-content elite-card border-secondary">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white">
                        <i class="bi bi-person-plus-fill text-info me-2"></i>Registrar Nuevo Usuario
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small text-secondary fw-bold">Nombre Completo</label>
                            <input type="text" name="name" class="form-control form-control-touch" placeholder="Ej: Santiago Cajero" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary fw-bold">Login (Usuario para ingresar)</label>
                            <input type="text" name="username" class="form-control form-control-touch font-mono" placeholder="Ej: ventas1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary fw-bold">Rol</label>
                            <select name="role" class="form-select form-select-touch fw-bold" required>
                                <option value="ventas">🟢 Ventas (POS y Abonos)</option>
                                <option value="admin">🔴 Admin (Control Total)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small text-secondary fw-bold">Contraseña</label>
                            <input type="password" name="password" class="form-control form-control-touch font-mono" minlength="6" placeholder="Mínimo 6 caracteres" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-touch text-white" style="background: #8b5cf6;">Crear Usuario</button>
                </div>
            </form>
        </div>
    </div>
@endsection
