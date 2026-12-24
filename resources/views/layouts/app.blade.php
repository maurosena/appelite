<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ELITE URBAN STORE — POS & Gestión')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-elite.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-elite.jpg') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0b0d13">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="ELITE POS">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">

    <!-- Preconnect & DNS Prefetch para carga rápida en redes móviles 4G/5G -->
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Google Fonts no bloqueante (evita retrasar el primer pintado en móvil) -->
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </noscript>

    <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            color-scheme: dark;
            --elite-bg: #0b0d13;
            --elite-surface: #131722;
            --elite-card: #181d2c;
            --elite-border: rgba(255, 255, 255, 0.08);
            --ctx-pos: #10b981;        /* Esmeralda: Ventas / Caja */
            --ctx-catalog: #e11d48;    /* Rojo Diesel: Catálogo / Ropa */
            --ctx-inventory: #06b6d4;  /* Cian Eléctrico: Kardex / Stock */
            --ctx-credit: #f59e0b;     /* Ámbar Oro: Cartera / Créditos */
            --ctx-customer: #8b5cf6;   /* Violeta Urbano: Clientes VIP */
            --sidebar-width: 272px;
            --safe-top: env(safe-area-inset-top, 0px);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
            --safe-left: env(safe-area-inset-left, 0px);
            --safe-right: env(safe-area-inset-right, 0px);
        }

        * {
            -webkit-tap-highlight-color: transparent;
        }

        html {
            max-width: 100%;
            overflow-x: clip;
            -webkit-text-size-adjust: 100%;
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Outfit', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--elite-bg);
            background-image:
                radial-gradient(circle at 12% 10%, rgba(225, 29, 72, 0.09), transparent 28%),
                radial-gradient(circle at 88% 85%, rgba(6, 182, 212, 0.08), transparent 30%);
            color: #f1f5f9;
            min-height: 100vh;
            min-height: 100dvh;
            max-width: 100%;
            overflow-x: clip;
            overscroll-behavior-y: contain;
        }

        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }

        /* =========================================================
           FLOATING LEFT NAVBAR (TOUCH-READY, SHOW/HIDE)
           ========================================================= */
        .floating-sidebar {
            position: fixed;
            top: calc(14px + var(--safe-top));
            left: calc(14px + var(--safe-left));
            bottom: calc(14px + var(--safe-bottom));
            width: min(var(--sidebar-width), calc(100vw - 28px));
            background: rgba(19, 23, 34, 0.96);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            z-index: 1045;
            display: flex;
            flex-direction: column;
            box-shadow: 0 22px 50px rgba(0, 0, 0, 0.65);
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease;
            will-change: transform;
        }

        body.sidebar-hidden .floating-sidebar {
            transform: translateX(calc(-100% - 28px));
            opacity: 0;
            pointer-events: none;
        }

        /* Botón flotante siempre accesible para mostrar/ocultar en pantalla táctil */
        .floating-nav-trigger {
            position: fixed;
            top: calc(18px + var(--safe-top));
            left: calc(18px + var(--safe-left));
            z-index: 1055;
            min-height: 48px;
            padding: 0 16px;
            border-radius: 14px;
            background: linear-gradient(135deg, #e11d48 0%, #be123c 100%);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: 0 10px 28px rgba(225, 29, 72, 0.45);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            letter-spacing: 0.4px;
            transition: all 0.2s ease;
        }

        body:not(.sidebar-hidden) .floating-nav-trigger {
            left: calc(var(--sidebar-width) + 26px + var(--safe-left));
            background: rgba(24, 29, 44, 0.92);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
        }

        .floating-nav-trigger:active {
            transform: scale(0.95);
        }

        /* Contenedor principal adaptable */
        .app-main-wrapper {
            padding: calc(22px + var(--safe-top)) calc(24px + var(--safe-right)) calc(40px + var(--safe-bottom)) calc(24px + var(--safe-left));
            margin-left: calc(var(--sidebar-width) + 28px);
            transition: margin-left 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }

        body.sidebar-hidden .app-main-wrapper {
            margin-left: 0;
        }

        /* Tablas con desplazamiento táctil fluido en Android e iOS */
        .table-responsive {
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-x: contain;
        }

        /* Barra de navegación inferior móvil (estilo App nativa en Android/iOS) */
        .mobile-bottom-nav {
            display: none;
        }

        @media (max-width: 991.98px) {
            body {
                background-image: none;
            }
            .floating-sidebar {
                backdrop-filter: none;
                -webkit-backdrop-filter: none;
                background: #131722;
            }
            .app-main-wrapper {
                margin-left: 0 !important;
                padding: calc(76px + var(--safe-top)) calc(12px + var(--safe-right)) calc(88px + var(--safe-bottom)) calc(12px + var(--safe-left));
            }
            body.no-mobile-bottom-nav .app-main-wrapper {
                padding-bottom: calc(28px + var(--safe-bottom));
            }
            .floating-nav-trigger {
                top: calc(12px + var(--safe-top));
                left: calc(12px + var(--safe-left));
                min-height: 44px;
                padding: 0 13px;
            }
            body:not(.sidebar-hidden) .floating-nav-trigger {
                left: auto;
                right: calc(12px + var(--safe-right));
            }
            .app-header-actions {
                width: 100%;
            }
            .app-header-actions .btn-touch {
                flex: 1 1 auto;
                min-height: 44px;
                padding: 8px 12px;
                font-size: 0.88rem;
            }
            .mobile-bottom-nav {
                position: fixed;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 1035;
                display: grid;
                grid-template-columns: repeat(5, 1fr);
                background: rgba(15, 19, 30, 0.98);
                border-top: 1px solid rgba(255, 255, 255, 0.12);
                padding: 6px calc(6px + var(--safe-right)) calc(6px + var(--safe-bottom)) calc(6px + var(--safe-left));
                box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.45);
            }
            .mobile-bottom-nav a,
            .mobile-bottom-nav button {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 2px;
                padding: 6px 4px;
                border: none;
                background: transparent;
                color: #94a3b8;
                text-decoration: none;
                font-size: 0.68rem;
                font-weight: 700;
                border-radius: 10px;
                min-height: 48px;
            }
            .mobile-bottom-nav a i,
            .mobile-bottom-nav button i {
                font-size: 1.2rem;
                line-height: 1;
            }
            .mobile-bottom-nav a.is-active {
                color: #34d399;
                background: rgba(16, 185, 129, 0.14);
            }
            .mobile-bottom-nav a.is-active-amber {
                color: #fbbf24;
                background: rgba(245, 158, 11, 0.14);
            }
        }

        /* Compatibilidad específica iOS Safari y pantallas compactas (< 768px) */
        @media (max-width: 767.98px) {
            /* Evitar zoom automático molesto de iOS Safari al enfocar inputs/selects */
            input, select, textarea, .form-control, .form-select {
                font-size: 16px !important;
            }
            input[type="date"] {
                min-height: 48px;
            }
            .elite-card.p-4 {
                padding: 1rem !important;
                border-radius: 16px;
            }
            .modal-dialog {
                margin: calc(0.5rem + var(--safe-top)) 0.5rem calc(0.5rem + var(--safe-bottom)) 0.5rem;
            }
            .modal-body {
                max-height: calc(100dvh - 175px);
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
            }
            .table {
                font-size: 0.86rem;
            }
            .table th, .table td {
                padding: 0.55rem 0.5rem;
            }
        }

        @media print {
            .mobile-bottom-nav {
                display: none !important;
            }
        }

        /* Enlaces de navegación Touch-Friendly (mínimo 54px alto) */
        .elite-nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            min-height: 54px;
            padding: 12px 16px;
            margin-bottom: 8px;
            border-radius: 16px;
            color: #94a3b8;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.02rem;
            border: 1px solid transparent;
            transition: all 0.18s ease;
        }

        .elite-nav-link .nav-icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.2s ease;
        }

        .elite-nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.05);
        }

        /* Colores contextuales de navegación activa */
        .elite-nav-link.active-pos {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border-color: rgba(16, 185, 129, 0.38);
        }
        .elite-nav-link.active-pos .nav-icon {
            background: #10b981;
            color: #052e16;
        }

        .elite-nav-link.active-catalog {
            background: rgba(225, 29, 72, 0.16);
            color: #fb7185;
            border-color: rgba(225, 29, 72, 0.4);
        }
        .elite-nav-link.active-catalog .nav-icon {
            background: #e11d48;
            color: #fff;
        }

        .elite-nav-link.active-inventory {
            background: rgba(6, 182, 212, 0.16);
            color: #22d3ee;
            border-color: rgba(6, 182, 212, 0.4);
        }
        .elite-nav-link.active-inventory .nav-icon {
            background: #06b6d4;
            color: #083344;
        }

        .elite-nav-link.active-credit {
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border-color: rgba(245, 158, 11, 0.4);
        }
        .elite-nav-link.active-credit .nav-icon {
            background: #f59e0b;
            color: #451a03;
        }

        .elite-nav-link.active-customer {
            background: rgba(139, 92, 246, 0.16);
            color: #c4b5fd;
            border-color: rgba(139, 92, 246, 0.4);
        }
        .elite-nav-link.active-customer .nav-icon {
            background: #8b5cf6;
            color: #fff;
        }

        /* Tarjetas y Controles Touch */
        .elite-card {
            background: var(--elite-card);
            border: 1px solid var(--elite-border);
            border-radius: 20px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
        }

        .btn-touch {
            min-height: 50px;
            padding: 10px 20px;
            border-radius: 14px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.12s ease, box-shadow 0.2s ease;
        }

        .btn-touch:active {
            transform: scale(0.96);
        }

        .form-control-touch, .form-select-touch {
            min-height: 50px;
            border-radius: 14px;
            font-size: 1.02rem;
            background-color: #111520;
            border-color: rgba(255, 255, 255, 0.14);
            color: #fff;
        }

        .form-control-touch:focus, .form-select-touch:focus {
            background-color: #151a28;
            border-color: #06b6d4;
            box-shadow: 0 0 0 0.25rem rgba(6, 182, 212, 0.2);
        }

        /* Badges de Marca Juvenil / Luxury Streetwear */
        .brand-pill {
            display: inline-block;
            padding: 4px 11px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .brand-pill-diesel {
            background: rgba(225, 29, 72, 0.2);
            color: #fda4af;
            border-color: rgba(225, 29, 72, 0.45);
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            backdrop-filter: blur(4px);
            z-index: 1040;
        }

        @media (max-width: 991.98px) {
            body:not(.sidebar-hidden) .sidebar-backdrop {
                display: block;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="{{ request()->routeIs('pos.mobile') ? 'no-mobile-bottom-nav' : '' }}">

    <!-- Botón Táctil Flotante para Mostrar / Ocultar Navbar Izquierda -->
    <button type="button" id="toggleSidebarBtn" class="floating-nav-trigger" title="Mostrar / Ocultar Menú">
        <i class="bi bi-layout-sidebar-inset fs-5" id="toggleSidebarIcon"></i>
        <span id="toggleSidebarText" class="d-none d-sm-inline">Menú</span>
    </button>

    <!-- Backdrop en tablets/móviles -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Navbar Flotante Izquierda -->
    <aside class="floating-sidebar p-3" id="floatingSidebar">
        <!-- Logo Tienda -->
        <div class="d-flex align-items-center justify-content-between px-2 pt-1 pb-3 mb-2 border-bottom border-secondary border-opacity-25">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-3 text-decoration-none">
                <img src="{{ asset('images/logo-elite.jpg') }}"
                     alt="Logo ELITE"
                     width="56"
                     height="56"
                     decoding="async"
                     class="rounded-4 shadow border border-secondary border-opacity-50"
                     style="width: 56px; height: 56px; object-fit: cover;">
                <div>
                    <div class="fw-bolder tracking-wider text-white fs-5 lh-1">ELITE STORE</div>
                    <small class="text-secondary" style="font-size: 0.72rem; letter-spacing: 1px;">DIESEL • BOSS • OAKLEY</small>
                </div>
            </a>
            <button type="button" class="btn btn-sm btn-outline-light rounded-3 d-lg-none" id="closeSidebarMobile" style="min-width: 42px; min-height: 42px;">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Menú Contextual por Colores (Filtrado por Rol: admin vs ventas) -->
        @php
            $currentUser = auth()->user();
            $isAdminUser = ! $currentUser || $currentUser->isAdmin();
        @endphp
        <div class="flex-grow-1 overflow-y-auto pe-1">
            <div class="text-uppercase text-secondary fw-bold px-3 mb-2" style="font-size: 0.7rem; letter-spacing: 1.2px;">
                Operación Touch
            </div>

            <a href="{{ route('pos.index') }}"
               class="elite-nav-link {{ request()->routeIs('pos.index') ? 'active-pos' : '' }}">
                <span class="nav-icon"><i class="bi bi-upc-scan"></i></span>
                <div>
                    <div class="lh-1">Terminal POS</div>
                    <small class="opacity-75" style="font-size: 0.75rem;">Caja & Escáner</small>
                </div>
            </a>

            <a href="{{ route('pos.mobile') }}"
               class="elite-nav-link {{ request()->routeIs('pos.mobile') ? 'active-pos' : '' }}">
                <span class="nav-icon"><i class="bi bi-phone-fill"></i></span>
                <div>
                    <div class="lh-1">POS Móvil</div>
                    <small class="opacity-75" style="font-size: 0.75rem;">Cámara & Domicilios</small>
                </div>
            </a>

            @if ($isAdminUser)
                <a href="{{ route('dashboard') }}"
                   class="elite-nav-link {{ request()->routeIs('dashboard') ? 'active-inventory' : '' }}">
                    <span class="nav-icon"><i class="bi bi-grid-1x2-fill"></i></span>
                    <div>
                        <div class="lh-1">Dashboard</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Resumen en vivo</small>
                    </div>
                </a>

                <div class="text-uppercase text-secondary fw-bold px-3 mt-3 mb-2" style="font-size: 0.7rem; letter-spacing: 1.2px;">
                    Catálogo & Bodega
                </div>

                <a href="{{ route('products.index') }}"
                   class="elite-nav-link {{ request()->routeIs('products.*') ? 'active-catalog' : '' }}">
                    <span class="nav-icon"><i class="bi bi-bag-heart-fill"></i></span>
                    <div>
                        <div class="lh-1">Productos</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Ropa, Tenis, Relojes</small>
                    </div>
                </a>

                <a href="{{ route('brands.index') }}"
                   class="elite-nav-link {{ request()->routeIs('brands.*') ? 'active-catalog' : '' }}">
                    <span class="nav-icon"><i class="bi bi-award-fill"></i></span>
                    <div>
                        <div class="lh-1">Marcas</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Diesel, Boss, Oakley+</small>
                    </div>
                </a>

                <a href="{{ route('promotions.index') }}"
                   class="elite-nav-link {{ request()->routeIs('promotions.*') ? 'active-catalog' : '' }}">
                    <span class="nav-icon"><i class="bi bi-percent"></i></span>
                    <div>
                        <div class="lh-1">Promociones</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Temporadas & % Dcto</small>
                    </div>
                </a>

                <a href="{{ route('inventory.index') }}"
                   class="elite-nav-link {{ request()->routeIs('inventory.*') ? 'active-inventory' : '' }}">
                    <span class="nav-icon"><i class="bi bi-boxes"></i></span>
                    <div>
                        <div class="lh-1">Inventario Kardex</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Entradas y Ajustes</small>
                    </div>
                </a>
            @endif

            <div class="text-uppercase text-secondary fw-bold px-3 mt-3 mb-2" style="font-size: 0.7rem; letter-spacing: 1.2px;">
                Finanzas & Clientes
            </div>

            <a href="{{ route('credits.index') }}"
               class="elite-nav-link {{ request()->routeIs('credits.index') ? 'active-credit' : '' }}">
                <span class="nav-icon"><i class="bi bi-wallet2"></i></span>
                <div>
                    <div class="lh-1">Cartera & Créditos</div>
                    <small class="opacity-75" style="font-size: 0.75rem;">Fiados y Plan Separe</small>
                </div>
            </a>

            <a href="{{ route('credits.collection-report') }}"
               class="elite-nav-link {{ request()->routeIs('credits.collection-report') ? 'active-credit' : '' }}">
                <span class="nav-icon"><i class="bi bi-calendar2-check-fill"></i></span>
                <div>
                    <div class="lh-1">Informe de Cobro</div>
                    <small class="opacity-75" style="font-size: 0.75rem;">Quincenal ¿A quién cobrar?</small>
                </div>
            </a>

            @if ($isAdminUser)
                <a href="{{ route('customers.index') }}"
                   class="elite-nav-link {{ request()->routeIs('customers.*') ? 'active-customer' : '' }}">
                    <span class="nav-icon"><i class="bi bi-people-fill"></i></span>
                    <div>
                        <div class="lh-1">Clientes VIP</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Cupos e Historial</small>
                    </div>
                </a>

                <a href="{{ route('sales.index') }}"
                   class="elite-nav-link {{ request()->routeIs('sales.*') ? 'active-pos' : '' }}">
                    <span class="nav-icon"><i class="bi bi-receipt-cutoff"></i></span>
                    <div>
                        <div class="lh-1">Historial Ventas</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Facturas emitidas</small>
                    </div>
                </a>

                <a href="{{ route('credits.payments.index') }}"
                   class="elite-nav-link {{ request()->routeIs('credits.payments.index') ? 'active-credit' : '' }}">
                    <span class="nav-icon"><i class="bi bi-cash-coin"></i></span>
                    <div>
                        <div class="lh-1">Historial Abonos</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Recibos de cartera</small>
                    </div>
                </a>

                <a href="{{ route('reports.index') }}"
                   class="elite-nav-link {{ request()->routeIs('reports.*') ? 'active-pos' : '' }}">
                    <span class="nav-icon"><i class="bi bi-bar-chart-line-fill"></i></span>
                    <div>
                        <div class="lh-1">Reporte por Fechas</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Ventas y Abonos Cartera</small>
                    </div>
                </a>

                <a href="{{ route('users.index') }}"
                   class="elite-nav-link {{ request()->routeIs('users.*') ? 'active-customer' : '' }}">
                    <span class="nav-icon"><i class="bi bi-shield-lock-fill"></i></span>
                    <div>
                        <div class="lh-1">Usuarios & Roles</div>
                        <small class="opacity-75" style="font-size: 0.75rem;">Admin y Ventas</small>
                    </div>
                </a>
            @endif
        </div>

        <!-- Usuario en Sesión y Botón Cerrar Sesión -->
        @auth
            <div class="p-2 px-3 rounded-4 mt-2 d-flex align-items-center justify-content-between gap-2"
                 style="background: #111520; border: 1px solid rgba(255,255,255,0.08);">
                <div class="overflow-hidden">
                    <div class="d-flex align-items-center gap-1">
                        <span class="badge {{ auth()->user()->isAdmin() ? 'bg-danger' : 'bg-success text-dark' }} font-mono" style="font-size: 0.65rem;">
                            {{ strtoupper(auth()->user()->role) }}
                        </span>
                        <small class="font-mono text-info text-truncate">{{ auth()->user()->username }}</small>
                    </div>
                    <div class="fw-bold text-white small text-truncate">{{ auth()->user()->name }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-2 py-1" title="Cerrar Sesión">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        @endauth

        <!-- Pie del Sidebar: Estado del Lector YHDAA YHD-9300D, Impresora T80A y Cajón Audiotek -->
        <div class="p-3 rounded-4 mt-2" style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.28);">
            <div class="d-flex align-items-center justify-content-between text-success fw-bold small">
                <span><i class="bi bi-upc-scan me-1"></i> YHDAA YHD-9300D</span>
                <span class="badge bg-success text-dark font-mono">USB 2D</span>
            </div>
            <div class="text-secondary mt-1" style="font-size: 0.72rem;">
                Escáner Manos Libres <strong>YHD-9300D</strong> + Impresora <strong>T80A</strong> + Cajón <strong>Audiotek</strong> activos.
            </div>
        </div>
    </aside>

    <!-- Contenido Principal -->
    <main class="app-main-wrapper">
        <!-- Cabecera Superior con Espaciado para el Botón Flotante -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 gap-md-3 mb-3 mb-md-4 ps-lg-5 ms-lg-4">
            <div class="flex-grow-1" style="min-width: 0;">
                @yield('header')
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap app-header-actions">
                @yield('actions')
                @if (! request()->routeIs('pos.mobile'))
                    <a href="{{ route('pos.index') }}" class="btn btn-success btn-touch shadow-sm d-none d-sm-inline-flex" style="background: #10b981; border: none; color: #042f2e;">
                        <i class="bi bi-lightning-charge-fill"></i> Ir a Caja POS
                    </a>
                @endif
            </div>
        </div>

        <!-- Alertas Contextuales -->
        @if (session('birthday_alerts'))
            @php
                $bdayAlerts = session('birthday_alerts');
                $todayBirthdays = $bdayAlerts['today'] ?? [];
                $upcomingBirthdays = $bdayAlerts['upcoming'] ?? [];
            @endphp
            @if (! empty($todayBirthdays) || ! empty($upcomingBirthdays))
                <div class="alert alert-dismissible fade show border-0 rounded-4 p-3 p-md-4 mb-4 shadow-sm"
                     role="alert"
                     style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.24), rgba(245, 158, 11, 0.2)); color: #fef3c7; border-left: 5px solid #f59e0b !important;">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                        <div class="d-flex align-items-start gap-3 flex-grow-1">
                            <span class="rounded-4 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                  style="width: 48px; height: 48px; background: rgba(245, 158, 11, 0.28); color: #fde68a; font-size: 1.5rem;">
                                <i class="bi bi-cake2-fill"></i>
                            </span>
                            <div class="flex-grow-1">
                                <div class="fw-bolder fs-6 text-white mb-1">
                                    🎉 Alerta de Cumpleaños — ¡Oportunidad de Promoción para tus Clientes!
                                </div>

                                @if (! empty($todayBirthdays))
                                    <div class="small fw-bold text-warning mb-1">
                                        🎂 CUMPLEN AÑOS HOY ({{ count($todayBirthdays) }}):
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        @foreach ($todayBirthdays as $bday)
                                            @php
                                                $waPromoText = rawurlencode("¡Feliz cumpleaños {$bday['name']}! 🎉🎂 De parte de *ELITE* queremos celebrar tu día especial ofreciéndote una promoción exclusiva en tu próxima compra. ¡Te esperamos en tienda!");
                                            @endphp
                                            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill"
                                                 style="background: rgba(17, 21, 32, 0.78); border: 1px solid rgba(245, 158, 11, 0.5);">
                                                <span class="fw-bold text-white">{{ $bday['name'] }}</span>
                                                <span class="font-mono small text-warning">({{ $bday['birth_date_formatted'] }})</span>
                                                @if (! empty($bday['whatsapp_phone']))
                                                    <a href="https://wa.me/{{ $bday['whatsapp_phone'] }}?text={{ $waPromoText }}"
                                                       target="_blank"
                                                       class="btn btn-sm btn-success rounded-pill py-0 px-2 fw-bold"
                                                       style="font-size: 0.72rem;"
                                                       title="Enviar felicitación y promoción por WhatsApp">
                                                        <i class="bi bi-whatsapp me-1"></i>Ofrecer Promo
                                                    </a>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if (! empty($upcomingBirthdays))
                                    <div class="small fw-bold text-info mb-1">
                                        🎈 PRÓXIMOS CUMPLEAÑOS (próximos días):
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($upcomingBirthdays as $bday)
                                            @php
                                                $daysLabel = $bday['days_until'] === 1 ? 'mañana' : "en {$bday['days_until']} días";
                                                $waSoonText = rawurlencode("¡Hola {$bday['name']}! 🎉 En *ELITE* sabemos que se acerca tu cumpleaños ({$bday['birth_date_formatted']}) y queremos celebrarlo contigo con una promoción especial en tienda. ¡Te esperamos!");
                                            @endphp
                                            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill"
                                                 style="background: rgba(17, 21, 32, 0.65); border: 1px solid rgba(139, 92, 246, 0.45);">
                                                <span class="text-white fw-semibold">{{ $bday['name'] }}</span>
                                                <span class="font-mono small text-info">{{ $bday['birth_date_formatted'] }} ({{ $daysLabel }})</span>
                                                @if (! empty($bday['whatsapp_phone']))
                                                    <a href="https://wa.me/{{ $bday['whatsapp_phone'] }}?text={{ $waSoonText }}"
                                                       target="_blank"
                                                       class="btn btn-sm btn-outline-success rounded-pill py-0 px-2 fw-bold"
                                                       style="font-size: 0.72rem;"
                                                       title="Enviar promoción anticipada por WhatsApp">
                                                        <i class="bi bi-whatsapp"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            @if ($isAdminUser)
                                <a href="{{ route('promotions.index') }}" class="btn btn-sm btn-warning text-dark fw-bolder rounded-3 px-3 py-2">
                                    <i class="bi bi-percent me-1"></i> Ver Promociones
                                </a>
                            @endif
                            <button type="button" class="btn-close btn-close-white position-static" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    </div>
                </div>
            @endif
        @endif

        @if (session('success'))
            <div class="alert alert-success border-0 rounded-4 d-flex align-items-center gap-3 p-3 mb-4 shadow-sm"
                 style="background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border-left: 5px solid #10b981 !important;">
                <i class="bi bi-check-circle-fill fs-3"></i>
                <div class="fw-semibold">{{ session('success') }}</div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger border-0 rounded-4 d-flex align-items-center gap-3 p-3 mb-4 shadow-sm"
                 style="background: rgba(225, 29, 72, 0.2); color: #fda4af; border-left: 5px solid #e11d48 !important;">
                <i class="bi bi-exclamation-Octagon-fill fs-3"></i>
                <div class="fw-semibold">{{ session('error') }}</div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger border-0 rounded-4 p-3 mb-4"
                 style="background: rgba(225, 29, 72, 0.18); color: #fda4af; border-left: 5px solid #e11d48 !important;">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Verifica los datos ingresados:</div>
                <ul class="mb-0 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @if (! request()->routeIs('pos.mobile'))
        <!-- Navegación Inferior Móvil para Android e iOS (oculto en escritorio y en POS Móvil) -->
        <nav class="mobile-bottom-nav no-print" aria-label="Navegación rápida móvil">
            <a href="{{ route('pos.mobile') }}" class="{{ request()->routeIs('pos.mobile') ? 'is-active' : '' }}">
                <i class="bi bi-camera-fill"></i>
                <span>POS Móvil</span>
            </a>
            <a href="{{ route('credits.index') }}" class="{{ request()->routeIs('credits.index') ? 'is-active-amber' : '' }}">
                <i class="bi bi-wallet2"></i>
                <span>Cartera</span>
            </a>
            <a href="{{ route('credits.collection-report') }}" class="{{ request()->routeIs('credits.collection-report') ? 'is-active-amber' : '' }}">
                <i class="bi bi-calendar2-check-fill"></i>
                <span>Cobros</span>
            </a>
            @if ($isAdminUser)
                <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'is-active' : '' }}">
                    <i class="bi bi-bar-chart-line-fill"></i>
                    <span>Reportes</span>
                </a>
            @else
                <a href="{{ route('pos.index') }}" class="{{ request()->routeIs('pos.index') ? 'is-active' : '' }}">
                    <i class="bi bi-upc-scan"></i>
                    <span>Caja POS</span>
                </a>
            @endif
            <button type="button" onclick="document.getElementById('toggleSidebarBtn')?.click()">
                <i class="bi bi-grid-fill"></i>
                <span>Menú</span>
            </button>
        </nav>
    @endif

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        /**
         * Sincronizador Global de Fecha y Hora del Equipo Cliente (ELITE Client Clock)
         * Garantiza que toda la aplicación (POS, Cartera, Reportes, Promociones y Tiquetes 80mm)
         * trabaje siempre con la fecha y hora local del computador/tablet del cliente y no del servidor.
         */
        window.EliteClientClock = (function () {
            function pad(n) {
                return String(n).padStart(2, '0');
            }

            function getTimezone() {
                try {
                    return Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Bogota';
                } catch (e) {
                    return 'America/Bogota';
                }
            }

            function formatDate(d = new Date()) {
                return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            }

            function formatDateTime(d = new Date()) {
                return `${formatDate(d)} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
            }

            function formatDisplay(d = new Date()) {
                return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
            }

            function addDays(days, baseDate = new Date()) {
                const copy = new Date(baseDate.getTime());
                copy.setDate(copy.getDate() + days);
                return copy;
            }

            function syncCookies() {
                const tz = getTimezone();
                const nowStr = formatDateTime(new Date());
                document.cookie = `elite_client_tz=${encodeURIComponent(tz)}; path=/; max-age=31536000; SameSite=Lax`;
                document.cookie = `elite_client_now=${encodeURIComponent(nowStr)}; path=/; max-age=86400; SameSite=Lax`;
            }

            function updateLiveClocks() {
                const now = new Date();
                const display = formatDisplay(now);
                document.querySelectorAll('[data-client-clock]').forEach(el => {
                    el.textContent = display;
                });
            }

            function syncDefaultDateInputs() {
                const now = new Date();
                document.querySelectorAll('input[data-client-date]').forEach(input => {
                    if (input.dataset.clientInitialized === '1') return;
                    const mode = input.getAttribute('data-client-date');
                    if (mode === 'today') {
                        input.value = formatDate(now);
                    } else if (mode === 'plus-30-days') {
                        input.value = formatDate(addDays(30, now));
                    }
                    input.dataset.clientInitialized = '1';
                });
            }

            // Interceptar envíos de formularios para adjuntar fecha/hora exacta del equipo cliente
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;

                syncCookies();

                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method === 'POST') {
                    let dtInput = form.querySelector('input[name="client_datetime"]');
                    if (!dtInput) {
                        dtInput = document.createElement('input');
                        dtInput.type = 'hidden';
                        dtInput.name = 'client_datetime';
                        form.appendChild(dtInput);
                    }
                    dtInput.value = formatDateTime(new Date());

                    let tzInput = form.querySelector('input[name="client_timezone"]');
                    if (!tzInput) {
                        tzInput = document.createElement('input');
                        tzInput.type = 'hidden';
                        tzInput.name = 'client_timezone';
                        form.appendChild(tzInput);
                    }
                    tzInput.value = getTimezone();
                }
            }, true);

            // Interceptar clicks en enlaces para refrescar la cookie con el segundo exacto del cliente antes de navegar
            document.addEventListener('click', function (e) {
                const link = e.target.closest('a');
                if (link) {
                    syncCookies();
                }
            }, true);

            // Interceptar fetch() para enviar siempre cabeceras X-Client-Datetime y X-Client-Timezone
            if (typeof window.fetch === 'function') {
                const originalFetch = window.fetch;
                window.fetch = function (input, init = {}) {
                    syncCookies();
                    const headers = new Headers(init.headers || {});
                    if (!headers.has('X-Client-Datetime')) {
                        headers.set('X-Client-Datetime', formatDateTime(new Date()));
                    }
                    if (!headers.has('X-Client-Timezone')) {
                        headers.set('X-Client-Timezone', getTimezone());
                    }
                    init.headers = headers;
                    return originalFetch.call(this, input, init);
                };
            }

            syncCookies();
            updateLiveClocks();
            syncDefaultDateInputs();
            setInterval(function () {
                syncCookies();
                updateLiveClocks();
            }, 15000);

            return {
                getTimezone,
                formatDate,
                formatDateTime,
                formatDisplay,
                addDays,
                syncCookies,
            };
        })();

        (function () {
            const body = document.body;
            const toggleBtn = document.getElementById('toggleSidebarBtn');
            const closeMobileBtn = document.getElementById('closeSidebarMobile');
            const backdrop = document.getElementById('sidebarBackdrop');
            const toggleText = document.getElementById('toggleSidebarText');

            // En pantallas pequeñas inicia oculto; en escritorio respeta preferencia guardada
            const savedState = localStorage.getItem('elite_sidebar_hidden');
            if (window.innerWidth < 992 || savedState === '1') {
                body.classList.add('sidebar-hidden');
            }

            function updateButtonLabel() {
                const isHidden = body.classList.contains('sidebar-hidden');
                if (toggleText) {
                    toggleText.textContent = isHidden ? 'Mostrar Menú' : 'Ocultar';
                }
            }

            function toggleSidebar() {
                body.classList.toggle('sidebar-hidden');
                localStorage.setItem('elite_sidebar_hidden', body.classList.contains('sidebar-hidden') ? '1' : '0');
                updateButtonLabel();
            }

            toggleBtn?.addEventListener('click', toggleSidebar);
            closeMobileBtn?.addEventListener('click', () => {
                body.classList.add('sidebar-hidden');
                updateButtonLabel();
            });
            backdrop?.addEventListener('click', () => {
                body.classList.add('sidebar-hidden');
                updateButtonLabel();
            });

            updateButtonLabel();
        })();

        /**
         * Motor Global de Captura Hands-Free para Escáner Omnidireccional YHDAA YHD-9300D (USB HID)
         * - Detecta ráfagas de alta velocidad (< 55ms entre teclas) propias del lector de mesa YHD-9300D
         * - Funciona aunque el cursor no esté dentro del campo de código de barras (ideal en monitor Touch)
         * - Incluye protección anti-doble lectura (debounce 450ms) para escaneo continuo de mostrador
         */
        window.EliteBarcodeScanner = (function () {
            const MAX_DELAY_MS = {{ (int) config('pos.scanner.max_keystroke_delay_ms', 55) }};
            const MIN_LENGTH = {{ (int) config('pos.scanner.min_length', 4) }};
            const DEBOUNCE_MS = {{ (int) config('pos.scanner.continuous_debounce_ms', 450) }};
            const AUDIO_BEEP = {{ config('pos.scanner.audio_beep', true) ? 'true' : 'false' }};

            let buffer = '';
            let lastKeyTime = 0;
            let lastScanCode = '';
            let lastScanTimestamp = 0;
            let listeners = [];

            function playBeep(success = true) {
                if (!AUDIO_BEEP || typeof window.AudioContext === 'undefined' && typeof window.webkitAudioContext === 'undefined') {
                    return;
                }
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    const ctx = new Ctx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = success ? 'sine' : 'sawtooth';
                    osc.frequency.setValueAtTime(success ? 1480 : 320, ctx.currentTime);
                    gain.gain.setValueAtTime(0.08, ctx.currentTime);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + (success ? 0.07 : 0.18));
                } catch (e) {}
            }

            function normalizeCode(raw) {
                return raw
                    .replace(/[\x00-\x1F\x7F]/g, '')
                    .replace(/^\][A-Za-z][0-9]/, '')
                    .replace(/['´?]/g, '-')
                    .trim();
            }

            function onScan(callback) {
                if (typeof callback === 'function') {
                    listeners.push(callback);
                }
            }

            function dispatchScan(rawCode, source = 'YHD-9300D') {
                const code = normalizeCode(rawCode);
                if (code.length < MIN_LENGTH) return false;

                const now = Date.now();
                if (code === lastScanCode && (now - lastScanTimestamp) < DEBOUNCE_MS) {
                    return false; // Evita lectura duplicada al dejar el producto frente al lente omnidireccional
                }

                lastScanCode = code;
                lastScanTimestamp = now;

                listeners.forEach(fn => fn(code, source));
                window.dispatchEvent(new CustomEvent('elite:barcode-scanned', {
                    detail: { code, source, timestamp: now }
                }));

                // Si no hay listener POS activo pero existe un campo de código de barras visible en la vista actual (Productos / Inventario)
                if (listeners.length === 0) {
                    const targetInput = document.querySelector(
                        '.modal.show input[name="barcode"], input[name="barcode_or_id"], input[name="search"]'
                    );
                    if (targetInput) {
                        targetInput.value = code;
                        targetInput.dispatchEvent(new Event('input', { bubbles: true }));
                        playBeep(true);
                    }
                }

                return true;
            }

            document.addEventListener('keydown', function (e) {
                if (e.ctrlKey || e.altKey || e.metaKey) return;

                const now = performance.now();
                const delta = now - lastKeyTime;
                const activeEl = document.activeElement;
                const isBarcodeField = activeEl && (
                    activeEl.id === 'barcodeInput' ||
                    activeEl.name === 'barcode' ||
                    activeEl.name === 'barcode_or_id'
                );
                const isOtherTypingField = activeEl && !isBarcodeField && (
                    activeEl.tagName === 'INPUT' ||
                    activeEl.tagName === 'TEXTAREA' ||
                    activeEl.tagName === 'SELECT' ||
                    activeEl.isContentEditable
                );

                if (delta > MAX_DELAY_MS) {
                    buffer = '';
                }

                if (e.key === 'Enter' || e.key === 'Tab') {
                    if (buffer.length >= MIN_LENGTH) {
                        // Se detectó una ráfaga rápida del lector YHDAA YHD-9300D
                        e.preventDefault();
                        e.stopPropagation();
                        const scanned = buffer;
                        buffer = '';

                        // Si estaba en otro input numérico/texto y el escáner disparó por error allí, limpiamos la ráfaga
                        if (isOtherTypingField && activeEl.value && activeEl.value.endsWith(scanned)) {
                            activeEl.value = activeEl.value.slice(0, -scanned.length);
                        }

                        dispatchScan(scanned, 'YHD-9300D-HID');
                        return;
                    }
                    buffer = '';
                    return;
                }

                if (e.key.length === 1) {
                    lastKeyTime = now;
                    buffer += e.key;
                }
            }, true);

            return { onScan, dispatchScan, playBeep, normalizeCode };
        })();
    </script>
    @stack('scripts')
</body>
</html>
