@extends('layouts.app')

@section('title', 'Clientes VIP — ELITE URBAN STORE')

@section('header')
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2" style="background: rgba(139, 92, 246, 0.2); color: #c4b5fd; border: 1px solid rgba(139, 92, 246, 0.45);">
            <i class="bi bi-people-fill me-1"></i> DIRECTORIO DE CLIENTES & CUPOS
        </span>
    </div>
    <h1 class="h3 fw-bolder text-white mb-0 mt-1">Clientes & Cupos de Crédito</h1>
@endsection

@section('actions')
    <a href="{{ route('credits.collection-report') }}" class="btn btn-warning btn-touch text-dark fw-bolder shadow">
        <i class="bi bi-calendar2-check-fill"></i> Informe Quincenal de Cobro
    </a>
    <button type="button" class="btn btn-touch text-white shadow" style="background: #8b5cf6;"
            data-bs-toggle="modal" data-bs-target="#newCustomerModal">
        <i class="bi bi-person-plus-fill"></i> Nuevo Cliente
    </button>
@endsection

@section('content')
    <div class="elite-card p-3 mb-4" style="border-left: 5px solid #8b5cf6;">
        <form action="{{ route('customers.index') }}" method="GET" class="row g-2">
            <div class="col-12 col-md-9">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control form-control-touch"
                       placeholder="Buscar cliente por nombre, cédula/NIT o celular...">
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-touch w-100 text-white" style="background: #8b5cf6;">
                    <i class="bi bi-search"></i> Buscar Cliente
                </button>
            </div>
        </form>
    </div>

    <div class="row g-3">
        @forelse ($customers as $customer)
            @php
                $available = max(0, (float) $customer->credit_limit - (float) $customer->current_balance);
                $allTimelineGroups = $customer->activeCreditAccounts
                    ->flatMap(fn ($acc) => $acc->installments)
                    ->groupBy(fn ($inst) => $inst->due_date?->toDateString() ?? 'sin-fecha')
                    ->sortKeys()
                    ->map(function ($groupItems, string $dateKey) {
                        $first = $groupItems->first();
                        $dueDate = $first?->due_date;
                        $pendingSum = round((float) $groupItems->sum('balance'), 2);
                        $originalSum = round((float) $groupItems->sum('amount'), 2);
                        $isPaid = $pendingSum <= 0;

                        return (object) [
                            'date_key' => $dateKey,
                            'due_date' => $dueDate,
                            'amount' => $isPaid ? $originalSum : $pendingSum,
                            'balance' => $pendingSum,
                            'is_paid' => $isPaid,
                            'is_overdue' => ! $isPaid && $dueDate && $dueDate->lt(today()),
                        ];
                    })
                    ->values();

                $pendingGroups = $allTimelineGroups
                    ->filter(fn (object $g): bool => ! $g->is_paid && $g->balance > 0)
                    ->values();

                $nextGroup = $pendingGroups->first();
                $nextGroupPosition = $nextGroup
                    ? ($allTimelineGroups->search(fn (object $g): bool => $g->date_key === $nextGroup->date_key) + 1)
                    : 1;
                $nextInstallment = $customer->pendingInstallments->first();
                $primaryCreditAccount = $nextInstallment?->creditAccount ?? $customer->activeCreditAccounts->first();
                $projectedDueDate = $nextGroup?->due_date ?? $primaryCreditAccount?->next_due_date ?? $primaryCreditAccount?->due_date;
                $projectedInstallmentAmount = $nextGroup
                    ? (float) $nextGroup->amount
                    : (float) ($primaryCreditAccount?->installment_amount ?: ($primaryCreditAccount ? $primaryCreditAccount->balance / max(1, $primaryCreditAccount->installments_count) : 0));
                $isCustomerOverdue = $projectedDueDate && $projectedDueDate->lt(today()) && $customer->current_balance > 0;
                $activeFrequencies = $customer->activeCreditAccounts->pluck('billing_frequency')->filter()->unique()->values();
                $customerFreqLabel = $activeFrequencies->count() > 1
                    ? 'Mixta'
                    : ($activeFrequencies->first() === 'monthly' ? 'Mensual' : ($primaryCreditAccount?->frequencyLabel() ?? 'Quincenal'));
                $customerIsBiweekly = $activeFrequencies->count() === 1 && $activeFrequencies->first() === 'biweekly';
            @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <div class="elite-card p-4 h-100 d-flex flex-column justify-content-between"
                     style="border-top: 3px solid {{ $isCustomerOverdue ? '#e11d48' : ($customer->current_balance > 0 ? '#f59e0b' : '#8b5cf6') }};">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-secondary bg-opacity-25 text-info font-mono">
                                {{ $customer->document_type }} {{ $customer->document_number }}
                            </span>
                            <span class="badge bg-dark border border-secondary font-mono">
                                {{ $customer->sales_count }} compras
                            </span>
                        </div>

                        <h5 class="fw-bolder text-white mb-1">{{ $customer->name }}</h5>
                        <div class="small text-secondary mb-3">
                            <div><i class="bi bi-whatsapp text-success me-1"></i> {{ $customer->phone ?? 'No registrado' }}</div>
                            @if ($customer->birth_date)
                                @php
                                    $daysToBday = $customer->daysUntilNextBirthday();
                                @endphp
                                <div class="d-flex align-items-center flex-wrap gap-1">
                                    <span><i class="bi bi-cake2-fill text-warning me-1"></i> Cumpleaños: <strong class="text-light font-mono">{{ $customer->birth_date->format('d/m/Y') }}</strong></span>
                                    @if ($daysToBday === 0)
                                        <span class="badge bg-warning text-dark fw-bolder">🎉 ¡HOY CUMPLE AÑOS!</span>
                                    @elseif ($daysToBday !== null && $daysToBday <= 7)
                                        <span class="badge bg-info bg-opacity-25 text-info border border-info">🎂 En {{ $daysToBday }} día(s)</span>
                                    @endif
                                </div>
                            @endif
                            @if ($customer->email)
                                <div><i class="bi bi-envelope text-info me-1"></i> {{ $customer->email }}</div>
                            @endif
                            <div><i class="bi bi-geo-alt text-danger me-1"></i> {{ $customer->address ?? 'Sin dirección' }}</div>
                            @if ($customer->personal_reference_name || $customer->personal_reference_phone)
                                <div class="mt-1 pt-1 border-top border-secondary border-opacity-25">
                                    <i class="bi bi-person-check text-warning me-1"></i>
                                    Ref: <span class="text-light">{{ $customer->personal_reference_name ?? 'Sin nombre' }}</span>
                                    @if ($customer->personal_reference_phone)
                                        <span class="font-mono text-secondary">({{ $customer->personal_reference_phone }})</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="p-3 rounded-4 mb-3" style="background: #111520;">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-secondary">Cupo Aprobado:</span>
                                <span class="font-mono fw-bold text-white">${{ number_format($customer->credit_limit, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-secondary">Deuda Actual:</span>
                                <span class="font-mono fw-bold {{ $customer->current_balance > 0 ? 'text-warning' : 'text-secondary' }}">
                                    ${{ number_format($customer->current_balance, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between small pt-1 border-top border-secondary border-opacity-25">
                                <span class="text-secondary">Cupo Disponible:</span>
                                <span class="font-mono fw-bolder text-success">${{ number_format($available, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <!-- Proyección de Fecha y Valor de Cuota en la Tarjeta de Usuario -->
                        @if ($customer->current_balance > 0 && $primaryCreditAccount)
                            <div class="p-3 rounded-4 mb-3"
                                 style="background: {{ $isCustomerOverdue ? 'rgba(225, 29, 72, 0.14)' : 'rgba(245, 158, 11, 0.12)' }}; border: 1px solid {{ $isCustomerOverdue ? 'rgba(225, 29, 72, 0.4)' : 'rgba(245, 158, 11, 0.35)' }};">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge {{ $customerIsBiweekly ? 'bg-warning text-dark' : 'bg-info text-dark' }} fw-bold">
                                        <i class="bi bi-calendar2-week me-1"></i>{{ strtoupper($customerFreqLabel) }}
                                    </span>
                                    <span class="small font-mono text-light fw-bold">
                                        @if ($allTimelineGroups->isNotEmpty() && $nextGroup)
                                            Cuota #{{ $nextGroupPosition }} de {{ $allTimelineGroups->count() }}
                                        @else
                                            {{ $primaryCreditAccount->installments_count }} cuota(s)
                                        @endif
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center small mt-2">
                                    <span class="text-secondary">Próxima Fecha Cobro:</span>
                                    <span class="font-mono fw-bolder {{ $isCustomerOverdue ? 'text-danger' : 'text-info' }}">
                                        {{ $projectedDueDate ? $projectedDueDate->format('d/m/Y') : 'Por definir' }}
                                        @if ($isCustomerOverdue)
                                            <span class="badge bg-danger ms-1">VENCIDA</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center small mt-1">
                                    <span class="text-secondary">Valor de la Cuota:</span>
                                    <span class="font-mono fw-bolder fs-6 text-warning">
                                        ${{ number_format($projectedInstallmentAmount, 0, ',', '.') }}
                                    </span>
                                </div>
                                @if ($pendingGroups->isNotEmpty())
                                    <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                                        <div class="small text-secondary fw-bold mb-1">
                                            {{ $customer->activeCreditAccounts->count() > 1 ? 'Proyección Unificada:' : 'Proyección de Cuotas:' }}
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($pendingGroups as $pIdx => $pGroup)
                                                <span class="badge font-mono {{ $pGroup->is_overdue ? 'bg-danger bg-opacity-25 text-danger border border-danger' : 'bg-dark text-light border border-secondary' }}">
                                                    #{{ $pIdx + 1 }}: {{ $pGroup->due_date ? $pGroup->due_date->format('d/m/y') : 'S/F' }}
                                                    (${{ number_format($pGroup->amount, 0, ',', '.') }})
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-between gap-2">
                        <a href="{{ route('credits.index', ['search' => $customer->document_number]) }}"
                           class="btn btn-outline-warning btn-touch btn-sm flex-grow-1">
                            <i class="bi bi-wallet2"></i> Cartera
                        </a>
                        <button type="button" class="btn btn-outline-light btn-touch btn-sm"
                                data-bs-toggle="modal" data-bs-target="#editCustomerModal{{ $customer->id }}">
                            <i class="bi bi-pencil"></i> Editar
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Editar Cliente -->
            <div class="modal fade" id="editCustomerModal{{ $customer->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('customers.update', $customer) }}" method="POST" class="modal-content elite-card border-secondary">
                        @csrf
                        @method('PUT')
                        <div class="modal-header border-secondary border-opacity-25">
                            <h5 class="modal-title fw-bold text-white">Editar Cliente</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-4">
                                    <label class="form-label small text-secondary">Tipo</label>
                                    <select name="document_type" class="form-select form-select-touch" required>
                                        @foreach (['CC', 'NIT', 'CE', 'TI', 'PAS'] as $type)
                                            <option value="{{ $type }}" @selected($customer->document_type === $type)>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-8">
                                    <label class="form-label small text-secondary">Documento</label>
                                    <input type="text" name="document_number" value="{{ $customer->document_number }}" class="form-control form-control-touch font-mono" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">Nombre Completo</label>
                                    <input type="text" name="name" value="{{ $customer->name }}" class="form-control form-control-touch" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Celular</label>
                                    <input type="text" name="phone" value="{{ $customer->phone }}" class="form-control form-control-touch">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-warning fw-bold">🎂 Fecha de Cumpleaños</label>
                                    <input type="date" name="birth_date" value="{{ $customer->birth_date?->toDateString() }}" class="form-control form-control-touch font-mono">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small text-secondary">Correo Electrónico</label>
                                    <input type="email" name="email" value="{{ $customer->email }}" class="form-control form-control-touch" placeholder="cliente@correo.com">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Referencia Personal</label>
                                    <input type="text" name="personal_reference_name" value="{{ $customer->personal_reference_name }}" class="form-control form-control-touch" placeholder="Nombre de referencia">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Teléfono Referencia</label>
                                    <input type="text" name="personal_reference_phone" value="{{ $customer->personal_reference_phone }}" class="form-control form-control-touch font-mono" placeholder="Celular referencia">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Cupo Crédito ($)</label>
                                    <input type="number" name="credit_limit" value="{{ $customer->credit_limit }}" class="form-control form-control-touch font-mono" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Dirección</label>
                                    <input type="text" name="address" value="{{ $customer->address }}" class="form-control form-control-touch">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-secondary border-opacity-25">
                            <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-touch text-white" style="background: #8b5cf6;">Actualizar</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="elite-card p-5 text-center text-secondary">No hay clientes registrados.</div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $customers->links() }}
    </div>

    <!-- Modal Crear Cliente -->
    <div class="modal fade" id="newCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('customers.store') }}" method="POST" class="modal-content elite-card border-secondary">
                @csrf
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold text-white">Registrar Cliente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-4">
                            <label class="form-label small text-secondary">Tipo</label>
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
                            <input type="text" name="personal_reference_name" class="form-control form-control-touch" placeholder="Nombre y parentesco">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Teléfono Referencia</label>
                            <input type="text" name="personal_reference_phone" class="form-control form-control-touch font-mono" placeholder="Celular de referencia">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Cupo de Crédito ($)</label>
                            <input type="number" name="credit_limit" value="1000000" class="form-control form-control-touch font-mono" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Dirección</label>
                            <input type="text" name="address" class="form-control form-control-touch">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-touch" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-touch text-white" style="background: #8b5cf6;">Guardar Cliente</button>
                </div>
            </form>
        </div>
    </div>
@endsection
