<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\CashDrawerService;
use App\Services\CustomerScheduleService;
use App\Services\ThermalPrinterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class PosController extends Controller
{
    public function index(Request $request, CashDrawerService $cashDrawer): View
    {
        if (! $request->user() || $request->user()->isAdmin()) {
            $birthdayAlerts = Customer::buildBirthdayAlertsPayload(3);
            if ($birthdayAlerts !== null) {
                $request->session()->now('birthday_alerts', $birthdayAlerts);
            }
        }

        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $brands = Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $products = Product::with(['brand:id,name', 'category:id,name'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $customers = Customer::with([
            'pendingInstallments:id,customer_id,credit_account_id,due_date,balance,installment_number',
            'activeCreditAccounts:id,customer_id,due_date,next_due_date,balance,status',
        ])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'document_type', 'document_number', 'phone', 'birth_date', 'credit_limit', 'current_balance', 'is_active']);
        $activePromotions = Promotion::activeNow()->get();
        $drawerConfig = config('pos.cash_drawer');
        $printerConfig = config('pos.printer');
        $scannerConfig = config('pos.scanner');
        $drawerBytes = $cashDrawer->getKickCommandByteArray();

        return view('pos.index', compact(
            'categories',
            'brands',
            'products',
            'customers',
            'activePromotions',
            'drawerConfig',
            'printerConfig',
            'scannerConfig',
            'drawerBytes'
        ));
    }

    /**
     * Vista Terminal POS Móvil optimizada para ventas a domicilio desde celular
     * con lectura de códigos de barras y QR mediante la cámara trasera.
     */
    public function mobile(Request $request): View
    {
        if (! $request->user() || $request->user()->isAdmin()) {
            $birthdayAlerts = Customer::buildBirthdayAlertsPayload(3);
            if ($birthdayAlerts !== null) {
                $request->session()->now('birthday_alerts', $birthdayAlerts);
            }
        }

        $activePromotions = Promotion::activeNow()->get();

        $products = Product::with(['brand:id,name', 'category:id,name'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'brand_id',
                'category_id',
                'name',
                'sku',
                'barcode',
                'secondary_barcode',
                'supplier_reference',
                'size',
                'color',
                'sale_price',
                'is_on_promotion',
                'discount_percentage',
                'promotional_price',
                'promo_starts_at',
                'promo_ends_at',
                'stock',
                'is_active',
            ]);

        $customers = Customer::with([
            'pendingInstallments:id,customer_id,credit_account_id,due_date,balance,installment_number',
            'activeCreditAccounts:id,customer_id,due_date,next_due_date,balance,status',
        ])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'document_type', 'document_number', 'phone', 'birth_date', 'credit_limit', 'current_balance', 'is_active']);

        $mobileProductsPayload = $products->map(function (Product $product) use ($activePromotions): array {
            $pricing = $product->resolvePricing($activePromotions);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'brand' => $product->brand?->name ?? 'General',
                'category' => $product->category?->name ?? 'General',
                'barcode' => $product->barcode ?: $product->sku,
                'secondary_barcode' => $product->secondary_barcode,
                'supplier_reference' => $product->supplier_reference,
                'size' => $product->size,
                'color' => $product->color,
                'price' => (float) $pricing['final_price'],
                'original_price' => (float) $pricing['original_price'],
                'promo_badge' => $pricing['badge'],
                'stock' => (int) $product->stock,
            ];
        })->values();

        $mobileCustomersPayload = $customers->map(function (Customer $customer): array {
            $availableCredit = max(0, (float) $customer->credit_limit - (float) $customer->current_balance);
            $lastPendingDue = $customer->lastPendingInstallmentDueDate();

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'document_type' => $customer->document_type,
                'document_number' => $customer->document_number,
                'phone' => $customer->phone,
                'available_credit' => (float) $availableCredit,
                'current_balance' => (float) $customer->current_balance,
                'last_due' => $lastPendingDue?->toDateString() ?? '',
                'last_due_display' => $lastPendingDue?->format('d/m/Y') ?? '',
                'birthday_today' => $customer->isBirthdayToday(),
            ];
        })->values();

        return view('pos.mobile', [
            'productsPayload' => $mobileProductsPayload,
            'customersPayload' => $mobileCustomersPayload,
        ]);
    }

    public function openCashDrawer(Request $request, CashDrawerService $cashDrawer): JsonResponse
    {
        $reason = (string) $request->input('reason', 'Apertura manual desde Terminal POS');
        $result = $cashDrawer->openDrawer($reason);

        return response()->json([
            'success' => true,
            'drawer' => $result,
        ]);
    }

    public function showReceipt(Sale $sale): View
    {
        $sale->load(['customer', 'user', 'items', 'payments', 'creditAccount.installments']);

        return view('pos.receipt', compact('sale'));
    }

    public function printReceipt(Request $request, Sale $sale, ThermalPrinterService $printer): JsonResponse
    {
        $kickDrawer = $request->boolean('kick_drawer', false);
        $escPosBytes = $printer->buildSaleTicketEscPos($sale, $kickDrawer);
        $printResult = $printer->sendRawToPrinter($escPosBytes, "Factura {$sale->invoice_number}");

        return response()->json([
            'success' => true,
            'printer' => $printResult,
            'receipt_url' => route('pos.receipt.show', ['sale' => $sale->id, 'autoprint' => 1]),
        ]);
    }

    public function testPrinter(Request $request, ThermalPrinterService $printer): JsonResponse
    {
        $kickDrawer = $request->boolean('kick_drawer', true);
        $escPosBytes = $printer->buildTestTicketEscPos($kickDrawer);
        $printResult = $printer->sendRawToPrinter($escPosBytes, 'Test Impresora T80A 80mm');

        return response()->json([
            'success' => true,
            'printer' => $printResult,
        ]);
    }

    public function lookupBarcode(Request $request): JsonResponse
    {
        $rawCode = (string) $request->query('code', '');
        $code = $this->normalizeScannedCode($rawCode);

        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Código vacío'], 422);
        }

        $product = Product::with(['brand', 'category', 'variants'])
            ->where('is_active', true)
            ->byBarcode($rawCode)
            ->first();

        if (! $product) {
            return response()->json([
                'found' => false,
                'scanned_code' => $code,
                'message' => "No se encontró ningún artículo con el código [{$code}].",
            ], 404);
        }

        $pricing = $product->resolvePricing();

        return response()->json([
            'found' => true,
            'scanned_code' => $code,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode ?: $code,
                'secondary_barcode' => $product->secondary_barcode,
                'supplier_reference' => $product->supplier_reference,
                'size' => $product->size,
                'color' => $product->color,
                'brand' => $product->brand?->name ?? 'General',
                'category' => $product->category?->name ?? 'General',
                'original_price' => $pricing['original_price'],
                'sale_price' => $pricing['final_price'],
                'has_promotion' => $pricing['has_promotion'],
                'promo_badge' => $pricing['badge'],
                'stock' => (int) $product->stock,
            ],
        ]);
    }

    /**
     * Normaliza la trama enviada por el lector omnidireccional YHDAA YHD-9300D:
     * - Limpia caracteres invisibles de control (CR, LF, TAB, GS, AIM prefixes ]C1, ]E0, ]Q1)
     * - Si el teclado de Windows está en español y el lector envía ' o ¿ en lugar de -, los corrige.
     */
    protected function normalizeScannedCode(string $raw): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($raw)) ?? '';
        // Remover prefijos AIM estándar de lectores 2D si están habilitados (ej: ]E0, ]C1, ]Q1)
        $clean = preg_replace('/^\][A-Za-z][0-9]/', '', $clean) ?? $clean;
        // Normalizar separadores comunes cuando el layout de teclado ES-LA transforma '-' en "'"
        $clean = str_replace(["'", '´', '?'], '-', $clean);

        return trim($clean);
    }

    public function store(
        Request $request,
        CashDrawerService $cashDrawer,
        ThermalPrinterService $printer,
        CustomerScheduleService $scheduleService
    ): JsonResponse {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'source' => ['nullable', 'in:desktop,mobile'],
            'sale_type' => ['required', 'in:cash,credit,layaway'],
            'payment_method' => ['required', 'in:cash,card,transfer,nequi,daviplata,mixed'],
            'mixed_cash_amount' => ['nullable', 'numeric', 'min:0'],
            'mixed_second_method' => ['nullable', 'in:nequi,daviplata,transfer,card'],
            'mixed_second_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'manual_total' => ['nullable', 'numeric', 'min:1'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:'.CustomerScheduleService::MAX_INSTALLMENTS],
            'billing_frequency' => ['nullable', 'in:biweekly,monthly'],
            'first_due_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'unify_credit_schedule' => ['nullable', 'boolean'],
            'schedule_mode' => ['nullable', 'in:by_count,by_amount'],
            'installment_amount' => ['nullable', 'numeric', 'min:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        if (in_array($validated['sale_type'], ['credit', 'layaway'], true) && empty($validated['customer_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Para ventas a Crédito o Plan Separe debes seleccionar un cliente registrado.',
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request, $validated, $cashDrawer, $printer, $scheduleService) {
                $user = $request->user() ?? User::first() ?? User::factory()->create(['name' => 'Cajero POS']);

                $subtotal = 0;
                $preparedItems = [];

                foreach ($validated['items'] as $itemData) {
                    $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);

                    if ($product->track_inventory && $product->stock < $itemData['quantity']) {
                        return response()->json([
                            'success' => false,
                            'message' => "Stock insuficiente para {$product->name}. Disponible: {$product->stock} uds.",
                        ], 422);
                    }

                    $lineSubtotal = round($itemData['quantity'] * $itemData['unit_price'], 2);
                    $originalUnitPrice = (float) $product->sale_price;
                    $originalLineTotal = round($originalUnitPrice * (int) $itemData['quantity'], 2);
                    $unitDiscount = max(0, round($originalUnitPrice - (float) $itemData['unit_price'], 2));
                    $lineDiscount = round($unitDiscount * (int) $itemData['quantity'], 2);
                    $subtotal += $lineSubtotal;

                    $preparedItems[] = [
                        'product' => $product,
                        'quantity' => (int) $itemData['quantity'],
                        'unit_price' => (float) $itemData['unit_price'],
                        'original_line_total' => $originalLineTotal,
                        'discount_amount' => $lineDiscount,
                        'subtotal' => $lineSubtotal,
                    ];
                }

                $discount = (float) ($validated['discount_amount'] ?? 0);
                $total = max(0, $subtotal - $discount);

                // Si el vendedor ingresó manualmente el valor total de la compra (ej. limitar descuento en ventas a crédito),
                // distribuimos ese total proporcionalmente en las líneas para mantener cuadradas facturas, devoluciones y tiquetes.
                if (array_key_exists('manual_total', $validated) && $validated['manual_total'] !== null) {
                    $manualTotal = round((float) $validated['manual_total'], 2);
                    $itemsCount = count($preparedItems);
                    $weightBase = array_sum(array_map(
                        fn (array $line): float => $line['original_line_total'] > 0 ? $line['original_line_total'] : $line['subtotal'],
                        $preparedItems
                    ));

                    $allocatedSoFar = 0.0;
                    foreach ($preparedItems as $idx => &$line) {
                        if ($idx === $itemsCount - 1) {
                            $newLineSubtotal = round(max(0, $manualTotal - $allocatedSoFar), 2);
                        } else {
                            $lineWeight = $line['original_line_total'] > 0 ? $line['original_line_total'] : $line['subtotal'];
                            $ratio = $weightBase > 0 ? ($lineWeight / $weightBase) : (1 / max(1, $itemsCount));
                            $newLineSubtotal = round($manualTotal * $ratio, 2);
                            $allocatedSoFar = round($allocatedSoFar + $newLineSubtotal, 2);
                        }

                        $qty = max(1, (int) $line['quantity']);
                        $line['subtotal'] = $newLineSubtotal;
                        $line['unit_price'] = round($newLineSubtotal / $qty, 2);
                        $line['discount_amount'] = max(0, round($line['original_line_total'] - $newLineSubtotal, 2));
                    }
                    unset($line);

                    $subtotal = $manualTotal;
                    $discount = 0.0;
                    $total = $manualTotal;
                }

                $isMixedPayment = $validated['payment_method'] === 'mixed';
                $mixedCashRaw = (float) ($validated['mixed_cash_amount'] ?? 0);
                $mixedSecondRaw = (float) ($validated['mixed_second_amount'] ?? 0);
                $mixedSecondMethod = (string) ($validated['mixed_second_method'] ?? 'nequi');

                if ($isMixedPayment && ($mixedCashRaw + $mixedSecondRaw) > 0) {
                    $amountPaid = $mixedCashRaw + $mixedSecondRaw;
                } else {
                    $amountPaid = (float) $validated['amount_paid'];
                }

                if ($validated['sale_type'] === 'cash' && $amountPaid < $total) {
                    return response()->json([
                        'success' => false,
                        'message' => 'En ventas de contado el valor recibido debe cubrir el total de la compra.',
                    ], 422);
                }

                $changeAmount = $validated['sale_type'] === 'cash' ? max(0, $amountPaid - $total) : 0;
                $appliedPaid = $validated['sale_type'] === 'cash' ? $total : min($total, $amountPaid);
                $balanceDue = max(0, $total - $appliedPaid);

                if ($balanceDue > 0 && ! empty($validated['customer_id'])) {
                    $customer = Customer::lockForUpdate()->findOrFail($validated['customer_id']);
                    if (! $customer->hasAvailableCredit($balanceDue)) {
                        $available = max(0, (float) $customer->credit_limit - (float) $customer->current_balance);

                        return response()->json([
                            'success' => false,
                            'message' => 'El saldo a financiar ($'.number_format($balanceDue, 0, ',', '.').") supera el cupo disponible de {$customer->name} ($".number_format($available, 0, ',', '.').').',
                        ], 422);
                    }
                }

                $nextId = (Sale::withTrashed()->max('id') ?? 0) + 101;
                $invoiceNumber = 'FAC-'.str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);

                $paymentStatus = 'paid';
                if ($balanceDue > 0) {
                    $paymentStatus = $appliedPaid > 0 ? 'partial' : 'pending';
                }

                $sale = Sale::create([
                    'invoice_number' => $invoiceNumber,
                    'customer_id' => $validated['customer_id'] ?? null,
                    'user_id' => $user->id,
                    'sale_type' => $validated['sale_type'],
                    'status' => 'completed',
                    'payment_status' => $paymentStatus,
                    'payment_method' => $validated['payment_method'],
                    'subtotal' => $subtotal,
                    'tax_amount' => 0,
                    'discount_amount' => $discount,
                    'total' => $total,
                    'amount_paid' => $appliedPaid,
                    'change_amount' => $changeAmount,
                    'balance_due' => $balanceDue,
                    'notes' => $validated['notes'] ?? null,
                    'sold_at' => now(),
                ]);

                foreach ($preparedItems as $line) {
                    /** @var Product $product */
                    $product = $line['product'];
                    $qty = $line['quantity'];

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'barcode' => $product->barcode,
                        'quantity' => $qty,
                        'unit_cost' => $product->cost_price,
                        'unit_price' => $line['unit_price'],
                        'discount_amount' => $line['discount_amount'],
                        'tax_amount' => 0,
                        'subtotal' => $line['subtotal'],
                    ]);

                    if ($product->track_inventory) {
                        $prevStock = $product->stock;
                        $newStock = max(0, $prevStock - $qty);
                        $product->update(['stock' => $newStock]);

                        InventoryMovement::create([
                            'product_id' => $product->id,
                            'user_id' => $user->id,
                            'type' => 'sale',
                            'quantity' => $qty,
                            'previous_stock' => $prevStock,
                            'new_stock' => $newStock,
                            'unit_cost' => $product->cost_price,
                            'reference_type' => Sale::class,
                            'reference_id' => $sale->id,
                            'notes' => "Venta POS {$sale->invoice_number}",
                        ]);
                    }
                }

                $creditAccount = null;
                if (in_array($validated['sale_type'], ['credit', 'layaway'], true) && $balanceDue > 0) {
                    $installmentsCount = max(1, (int) ($validated['installments_count'] ?? 1));
                    $billingFrequency = (string) ($validated['billing_frequency'] ?? 'biweekly');
                    $creditCustomer = Customer::find($validated['customer_id']);
                    $shouldUnifySchedule = $request->boolean('unify_credit_schedule', false);
                    $scheduleMode = (string) ($validated['schedule_mode'] ?? 'by_count');
                    $requestedInstallmentAmount = isset($validated['installment_amount'])
                        ? (float) $validated['installment_amount']
                        : null;

                    $defaultStartDate = $creditCustomer
                        ? $creditCustomer->suggestedNextCreditStartDate($billingFrequency)->toDateString()
                        : ($billingFrequency === 'biweekly' ? now()->addDays(15)->toDateString() : now()->addMonthNoOverflow()->toDateString());

                    $firstDueDate = $validated['first_due_date']
                        ?? $validated['due_date']
                        ?? ($shouldUnifySchedule
                            ? ($billingFrequency === 'biweekly' ? now()->addDays(15)->toDateString() : now()->addMonthNoOverflow()->toDateString())
                            : $defaultStartDate);

                    $creditAccount = CreditAccount::create([
                        'customer_id' => $validated['customer_id'],
                        'sale_id' => $sale->id,
                        'user_id' => $user->id,
                        'type' => $validated['sale_type'],
                        'total_amount' => $total,
                        'paid_amount' => $appliedPaid,
                        'balance' => $balanceDue,
                        'installments_count' => $installmentsCount,
                        'billing_frequency' => $billingFrequency,
                        'installment_amount' => round($balanceDue / $installmentsCount, 2),
                        'next_due_date' => $shouldUnifySchedule ? null : $firstDueDate,
                        'due_date' => $shouldUnifySchedule ? null : $firstDueDate,
                        'status' => 'active',
                        'notes' => $validated['notes'] ?? "Generado desde POS ({$sale->invoice_number})",
                    ]);

                    Customer::whereKey($validated['customer_id'])->increment('current_balance', $balanceDue);

                    if ($shouldUnifySchedule && $creditCustomer) {
                        $scheduleService->reformulate(
                            $creditCustomer,
                            $billingFrequency,
                            $firstDueDate,
                            $scheduleMode,
                            $scheduleMode === 'by_count' ? $installmentsCount : null,
                            $scheduleMode === 'by_amount' ? $requestedInstallmentAmount : null
                        );
                        $creditAccount->refresh();
                    } else {
                        $creditAccount->generateInstallmentSchedule($firstDueDate);
                    }
                }

                $appliedCashPortion = 0.0;

                if ($appliedPaid > 0) {
                    $baseNote = $validated['sale_type'] === 'cash' ? 'Pago de contado POS' : 'Abono inicial POS';

                    if ($isMixedPayment) {
                        $appliedSecondPortion = min($appliedPaid, max(0, $mixedSecondRaw));
                        $appliedCashPortion = max(0, $appliedPaid - $appliedSecondPortion);

                        if ($appliedCashPortion > 0) {
                            $nextReceipt = (Payment::max('id') ?? 0) + 1;
                            Payment::create([
                                'receipt_number' => 'RC-'.str_pad((string) $nextReceipt, 6, '0', STR_PAD_LEFT),
                                'credit_account_id' => $creditAccount?->id,
                                'sale_id' => $sale->id,
                                'customer_id' => $validated['customer_id'] ?? null,
                                'user_id' => $user->id,
                                'amount' => $appliedCashPortion,
                                'payment_method' => 'cash',
                                'reference' => $sale->invoice_number,
                                'paid_at' => now(),
                                'notes' => "{$baseNote} (Mixto: Efectivo)",
                            ]);
                        }

                        if ($appliedSecondPortion > 0) {
                            $nextReceipt = (Payment::max('id') ?? 0) + 1;
                            Payment::create([
                                'receipt_number' => 'RC-'.str_pad((string) $nextReceipt, 6, '0', STR_PAD_LEFT),
                                'credit_account_id' => $creditAccount?->id,
                                'sale_id' => $sale->id,
                                'customer_id' => $validated['customer_id'] ?? null,
                                'user_id' => $user->id,
                                'amount' => $appliedSecondPortion,
                                'payment_method' => $mixedSecondMethod,
                                'reference' => $sale->invoice_number,
                                'paid_at' => now(),
                                'notes' => "{$baseNote} (Mixto: ".strtoupper($mixedSecondMethod).')',
                            ]);
                        }
                    } else {
                        $appliedCashPortion = $validated['payment_method'] === 'cash' ? $appliedPaid : 0.0;
                        $nextReceipt = (Payment::max('id') ?? 0) + 1;
                        Payment::create([
                            'receipt_number' => 'RC-'.str_pad((string) $nextReceipt, 6, '0', STR_PAD_LEFT),
                            'credit_account_id' => $creditAccount?->id,
                            'sale_id' => $sale->id,
                            'customer_id' => $validated['customer_id'] ?? null,
                            'user_id' => $user->id,
                            'amount' => $appliedPaid,
                            'payment_method' => $validated['payment_method'],
                            'reference' => $sale->invoice_number,
                            'paid_at' => now(),
                            'notes' => $baseNote,
                        ]);
                    }
                }

                $isMobileSource = ($validated['source'] ?? 'desktop') === 'mobile';
                $shouldOpenDrawer = ! $isMobileSource
                    && config('pos.cash_drawer.auto_open_on_cash', true)
                    && $appliedCashPortion > 0;

                if ($isMobileSource) {
                    $printResult = [
                        'dispatched_raw' => false,
                        'skipped' => true,
                        'message' => 'Impresión térmica omitida en modo POS Móvil.',
                    ];
                    $drawerResult = null;
                } else {
                    // Generar e imprimir automáticamente el ticket de 80mm en la impresora T80A (incluyendo el pulso RJ11 al cajón Audiotek)
                    $escPosBytes = $printer->buildSaleTicketEscPos($sale, $shouldOpenDrawer);
                    $printResult = $printer->sendRawToPrinter($escPosBytes, "Factura {$sale->invoice_number}");

                    $drawerResult = null;
                    if ($shouldOpenDrawer && ! ($printResult['dispatched_raw'] ?? false)) {
                        $drawerResult = $cashDrawer->openDrawer("Venta en efectivo {$sale->invoice_number}");
                    }
                }

                $whatsappPayload = $this->buildWhatsAppSaleReceiptPayload($sale);

                return response()->json([
                    'success' => true,
                    'message' => "Venta {$sale->invoice_number} registrada con éxito.",
                    'source' => $isMobileSource ? 'mobile' : 'desktop',
                    'open_cash_drawer' => $shouldOpenDrawer,
                    'drawer' => $drawerResult,
                    'printer' => $printResult,
                    'receipt_url' => route('pos.receipt.show', ['sale' => $sale->id, 'autoprint' => $isMobileSource ? 0 : 1]),
                    'whatsapp_url' => $whatsappPayload['url'],
                    'whatsapp_message' => $whatsappPayload['message'],
                    'whatsapp_phone' => $whatsappPayload['phone'],
                    'sale' => [
                        'id' => $sale->id,
                        'invoice_number' => $sale->invoice_number,
                        'total' => $sale->total,
                        'amount_paid' => $sale->amount_paid,
                        'change_amount' => $sale->change_amount,
                        'balance_due' => $sale->balance_due,
                    ],
                ]);
            });
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Construye el texto y enlace de WhatsApp con el comprobante completo de la venta
     * (artículos, descuentos, total, abono, saldo y próximas cuotas) para compartir desde celular.
     *
     * @return array{phone: ?string, message: string, url: string}
     */
    protected function buildWhatsAppSaleReceiptPayload(Sale $sale): array
    {
        $sale->loadMissing(['customer', 'user', 'items', 'creditAccount.installments']);

        $saleTypeLabel = match ($sale->sale_type) {
            'credit' => 'Crédito / Fiado',
            'layaway' => 'Plan Separe',
            default => 'Contado',
        };

        $lines = [
            '*ELITE* — Comprobante de Compra',
            "Factura: *{$sale->invoice_number}*",
            'Fecha: '.$sale->sold_at->format('d/m/Y H:i'),
            'Cliente: '.($sale->customer?->name ?? 'Cliente Mostrador'),
            "Modalidad: {$saleTypeLabel}",
            '',
            '*Detalle de artículos:*',
        ];

        foreach ($sale->items as $item) {
            $grossLine = (float) $item->subtotal + (float) $item->discount_amount;
            $lines[] = "• {$item->quantity}x {$item->product_name} — $".number_format($grossLine, 0, ',', '.');
        }

        $itemsDiscount = (float) $sale->items->sum('discount_amount');
        $generalDiscount = (float) $sale->discount_amount;
        $totalDiscount = $itemsDiscount + $generalDiscount;
        $grossTotal = (float) $sale->subtotal + $itemsDiscount;

        $lines[] = '';
        $lines[] = 'Venta bruta: $'.number_format($grossTotal, 0, ',', '.');
        if ($totalDiscount > 0) {
            $lines[] = 'Descuentos: -$'.number_format($totalDiscount, 0, ',', '.');
        }
        $lines[] = '*TOTAL A PAGAR: $'.number_format((float) $sale->total, 0, ',', '.').'*';

        if ((float) $sale->amount_paid > 0) {
            $lines[] = 'Recibido / Abono: $'.number_format((float) $sale->amount_paid, 0, ',', '.');
        }

        if ((float) $sale->change_amount > 0) {
            $lines[] = 'Cambio: $'.number_format((float) $sale->change_amount, 0, ',', '.');
        }

        if ((float) $sale->balance_due > 0) {
            $lines[] = '*Saldo pendiente cartera: $'.number_format((float) $sale->balance_due, 0, ',', '.').'*';

            $customer = $sale->customer;
            $planRows = ($customer && $customer->activeCreditAccounts()->count() > 1)
                ? $customer->consolidatedPendingSchedule()
                : ($sale->creditAccount ? $sale->creditAccount->pendingSchedule() : []);

            if ($planRows !== []) {
                $lines[] = '';
                $lines[] = '*Próximas cuotas:*';
                foreach ($planRows as $row) {
                    $lines[] = "• #{$row['number']} ({$row['due_date']->format('d/m/Y')}): $".number_format($row['amount'], 0, ',', '.');
                }
            }
        }

        $lines[] = '';
        $lines[] = '¡Gracias por tu compra en *ELITE*!';

        $message = implode("\n", $lines);
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) ($sale->customer?->phone ?? '')) ?: '';
        if (strlen($cleanPhone) === 10) {
            $cleanPhone = '57'.$cleanPhone;
        }

        $url = $cleanPhone !== ''
            ? 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($message)
            : 'https://wa.me/?text='.rawurlencode($message);

        return [
            'phone' => $cleanPhone !== '' ? $cleanPhone : null,
            'message' => $message,
            'url' => $url,
        ];
    }
}
