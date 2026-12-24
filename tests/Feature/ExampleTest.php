<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\CreditAccount;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Sale;
use App\Models\User;
use App\Services\ThermalPrinterService;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create([
        'username' => 'test_admin',
        'role' => 'admin',
        'is_active' => true,
    ]));
});

test('the application returns a successful response on main modules', function () {
    $this->get(route('dashboard'))->assertOk();
    $this->get(route('pos.index'))->assertOk();
    $this->get(route('products.index'))->assertOk();
    $this->get(route('brands.index'))->assertOk();
    $this->get(route('promotions.index'))->assertOk();
    $this->get(route('inventory.index'))->assertOk();
    $this->get(route('credits.index'))->assertOk();
    $this->get(route('customers.index'))->assertOk();
    $this->get(route('sales.index'))->assertOk();
});

test('a new brand can be created and updated', function () {
    $response = $this->post(route('brands.store'), [
        'name' => 'Armani Exchange',
        'description' => 'Ropa y relojería italiana',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('brands', [
        'name' => 'Armani Exchange',
        'slug' => 'armani-exchange',
        'is_active' => true,
    ]);
});

test('the audiotek 12v cash drawer endpoint dispatches the escpos kick pulse', function () {
    $response = $this->postJson(route('pos.cash-drawer.open'), [
        'reason' => 'Prueba unitaria cajón Audiotek',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('drawer.opened', true)
        ->assertJsonPath('drawer.command_hex', '1B70000AFA1B70010AFA');
});

test('the thermal printer t80a test endpoint builds escpos 80mm ticket', function () {
    $response = $this->postJson(route('pos.printer.test'), [
        'kick_drawer' => true,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('printer.printed', true)
        ->assertJsonPath('printer.share_name', 'T80A');
});

test('product resolves seasonal percentage promotion and direct product promotion', function () {
    $category = Category::factory()->create(['name' => 'Lociones']);
    $brand = Brand::factory()->create(['name' => 'Diesel']);

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sale_price' => 400000,
        'is_on_promotion' => true,
        'discount_percentage' => 10,
        'promotional_price' => 360000,
    ]);

    $directPricing = $product->resolvePricing(collect());
    expect($directPricing['has_promotion'])->toBeTrue()
        ->and($directPricing['final_price'])->toBe(360000.0);

    $seasonalPromo = Promotion::create([
        'name' => 'Temporada Diciembre Diesel',
        'discount_type' => 'percentage',
        'discount_value' => 25,
        'applies_to' => 'brand',
        'brand_id' => $brand->id,
        'is_active' => true,
    ]);

    $seasonPricing = $product->resolvePricing(collect([$seasonalPromo]));
    expect($seasonPricing['has_promotion'])->toBeTrue()
        ->and($seasonPricing['final_price'])->toBe(300000.0)
        ->and($seasonPricing['badge'])->toContain('Temporada Diciembre Diesel');
});

test('yhdaa yhd-9300d barcode scanner lookup normalizes aim prefixes and spanish keyboard separators', function () {
    $brand = Brand::factory()->create(['name' => 'Oakley']);
    $category = Category::factory()->create(['name' => 'Gafas']);

    Product::factory()->create([
        'name' => 'Gafas Oakley Sutro',
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'sku' => 'OAK-SUT-005',
        'barcode' => '7701001000056',
        'sale_price' => 620000,
        'stock' => 5,
    ]);

    // Simula lectura del YHD-9300D con prefijo AIM ]E0 o con apóstrofe por distribución de teclado español (OAK'SUT'005)
    $this->getJson(route('pos.barcode', ['code' => ']E07701001000056']))
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('scanned_code', '7701001000056');

    $this->getJson(route('pos.barcode', ['code' => "OAK'SUT'005"]))
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('product.sku', 'OAK-SUT-005');
});

test('all 5 real store label formats are recognized by the barcode lookup engine', function () {
    $category = Category::factory()->create(['name' => 'Accesorios y Ropa']);
    $brand = Brand::factory()->create(['name' => 'MultiBrand']);

    // 1. Etiqueta TechnoMarine (Code 128 FNSKU: X0058XRFQR)
    Product::factory()->create([
        'name' => 'TechnoMarine Racing Legend Blue Black dial PC21 Quartz',
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sku' => 'TM-PC21',
        'barcode' => 'X0058XRFQR',
        'sale_price' => 680000,
    ]);

    // 2. Etiqueta Doble Oakley Sutro (FNSKU: X004HRK4QD + Etiqueta Fábrica: 00200241185645 + Modelo: OO9462)
    Product::factory()->create([
        'name' => "Oakley Men's OO9462 Sutro Prizm Sapphire",
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sku' => 'OO9462',
        'barcode' => 'X004HRK4QD',
        'secondary_barcode' => '00200241185645',
        'supplier_reference' => '0009462-1328',
        'size' => '28 mm',
        'sale_price' => 620000,
    ]);

    // 3. Etiqueta Roja Diesel (EAN-13: 8059038626623 + Modelo: T-DIEGOR-L7 + Ref.Prov: A110690CATM100 + T: L)
    Product::factory()->create([
        'name' => 'Camiseta Diesel T-DIEGOR-L7',
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sku' => 'T-DIEGOR-L7',
        'barcode' => '8059038626623',
        'supplier_reference' => 'A110690CATM100',
        'size' => 'L',
        'color' => '100',
        'sale_price' => 549900,
    ]);

    // 4. Etiqueta Azul Columbia (UPC-A 12 dígitos: 194895692546 + Estilo: CU5552-907 + Código: 2010821907)
    Product::factory()->create([
        'name' => 'Columbia PHG Camo Mesh Ball Cap',
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sku' => 'CU5552-907',
        'barcode' => '194895692546',
        'secondary_barcode' => '2010821907',
        'supplier_reference' => 'CU5552907',
        'size' => 'S/M',
        'sale_price' => 145000,
    ]);

    // 5. Etiqueta Negra Marithé + François Girbaud (EAN-13: 7701344281887 + Modelo: LE-MONARQUE + Ref: GM1102761N000)
    Product::factory()->create([
        'name' => 'Camiseta Girbaud LE-MONARQUE',
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sku' => 'LE-MONARQUE',
        'barcode' => '7701344281887',
        'supplier_reference' => 'GM1102761N000',
        'size' => 'L',
        'color' => 'NE',
        'sale_price' => 189900,
    ]);

    // Verificar lectura de cada etiqueta en todas sus variantes reales de escaneo
    $this->getJson(route('pos.barcode', ['code' => 'X0058XRFQR']))->assertOk()->assertJsonPath('product.sku', 'TM-PC21');
    $this->getJson(route('pos.barcode', ['code' => 'X004HRK4QD']))->assertOk()->assertJsonPath('product.sku', 'OO9462');
    $this->getJson(route('pos.barcode', ['code' => 'A 00200241185645']))->assertOk()->assertJsonPath('product.sku', 'OO9462');
    $this->getJson(route('pos.barcode', ['code' => '8059038626623']))->assertOk()->assertJsonPath('product.sale_price', 549900);
    $this->getJson(route('pos.barcode', ['code' => 'A110690CATM100']))->assertOk()->assertJsonPath('product.sku', 'T-DIEGOR-L7');
    // UPC-A leído como 12 dígitos ('194895692546'), con espacios ('1 94895 69254 6') o como EAN-13 con cero inicial ('0194895692546')
    $this->getJson(route('pos.barcode', ['code' => '194895692546']))->assertOk()->assertJsonPath('product.sku', 'CU5552-907');
    $this->getJson(route('pos.barcode', ['code' => '0194895692546']))->assertOk()->assertJsonPath('product.sku', 'CU5552-907');
    $this->getJson(route('pos.barcode', ['code' => 'CU5552 - 907']))->assertOk()->assertJsonPath('product.sku', 'CU5552-907');
    $this->getJson(route('pos.barcode', ['code' => '7701344281887']))->assertOk()->assertJsonPath('product.sale_price', 189900);
    $this->getJson(route('pos.barcode', ['code' => 'GM1102761N000']))->assertOk()->assertJsonPath('product.sku', 'LE-MONARQUE');
});

test('registering a credit payment generates an 80mm receipt ticket and updates balances', function () {
    $customer = Customer::factory()->create([
        'name' => 'Carlos Perez',
        'document_type' => 'CC',
        'document_number' => '1020304050',
        'credit_limit' => 1000000,
        'current_balance' => 300000,
    ]);

    $sale = Sale::factory()->create([
        'invoice_number' => 'FAC-000500',
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_status' => 'partial',
        'total' => 500000,
        'amount_paid' => 200000,
        'balance_due' => 300000,
    ]);

    $creditAccount = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'sale_id' => $sale->id,
        'type' => 'credit',
        'total_amount' => 500000,
        'paid_amount' => 200000,
        'balance' => 300000,
        'status' => 'active',
    ]);

    $response = $this->post(route('credits.payments.store', $creditAccount), [
        'amount' => 120000,
        'payment_method' => 'cash',
        'reference' => 'EFE-01',
        'notes' => 'Abono quincenal en efectivo',
    ]);

    $payment = Payment::latest('id')->first();
    expect($payment)->not->toBeNull()
        ->and((float) $payment->amount)->toBe(120000.0);

    $response->assertRedirect(route('credits.index'))
        ->assertSessionHas('payment_receipt_number', $payment->receipt_number)
        ->assertSessionHas('payment_receipt_url', route('credits.payments.receipt', ['payment' => $payment->id, 'autoprint' => 1]));

    $creditAccount->refresh();
    expect((float) $creditAccount->paid_amount)->toBe(320000.0)
        ->and((float) $creditAccount->balance)->toBe(180000.0);

    $this->get(route('credits.payments.receipt', $payment))
        ->assertOk()
        ->assertSee('COMPROBANTE DE ABONO')
        ->assertSee($payment->receipt_number)
        ->assertSee('Carlos Perez')
        ->assertSee('FAC-000500')
        ->assertSee('$120.000')
        ->assertSee('$180.000');

    $this->postJson(route('credits.payments.print', $payment))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('printer.printed', true);
});

test('a customer can be registered with email, personal reference and reference phone', function () {
    $response = $this->post(route('customers.store'), [
        'document_type' => 'CC',
        'document_number' => '1088990011',
        'name' => 'Laura Restrepo',
        'phone' => '3101112233',
        'email' => 'laura.restrepo@correo.com',
        'address' => 'Calle 10 # 43A-20',
        'personal_reference_name' => 'Andres Restrepo (Hermano)',
        'personal_reference_phone' => '3154445566',
        'credit_limit' => 1500000,
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('customers', [
        'document_number' => '1088990011',
        'name' => 'Laura Restrepo',
        'email' => 'laura.restrepo@correo.com',
        'personal_reference_name' => 'Andres Restrepo (Hermano)',
        'personal_reference_phone' => '3154445566',
    ]);
});

test('the specialized date range report filters sales and credit account payments accurately', function () {
    $customer = Customer::factory()->create(['name' => 'Camila Zuluaga']);

    // Venta dentro del rango consultado (2026-11-10 al 2026-11-15)
    $saleInRange = Sale::factory()->create([
        'invoice_number' => 'FAC-009100',
        'customer_id' => $customer->id,
        'sale_type' => 'cash',
        'payment_method' => 'nequi',
        'total' => 420000,
        'amount_paid' => 420000,
        'balance_due' => 0,
        'sold_at' => '2026-11-12 14:30:00',
    ]);

    // Venta fuera del rango consultado (octubre)
    $oldSale = Sale::factory()->create([
        'invoice_number' => 'FAC-008050',
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'total' => 600000,
        'amount_paid' => 200000,
        'balance_due' => 400000,
        'sold_at' => '2026-10-05 11:00:00',
    ]);

    $creditAccount = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'sale_id' => $oldSale->id,
        'type' => 'credit',
        'total_amount' => 600000,
        'paid_amount' => 350000,
        'balance' => 250000,
    ]);

    // Abono de cartera realizado dentro del rango consultado
    Payment::create([
        'receipt_number' => 'RC-009501',
        'credit_account_id' => $creditAccount->id,
        'sale_id' => $oldSale->id,
        'customer_id' => $customer->id,
        'user_id' => $oldSale->user_id,
        'amount' => 150000,
        'payment_method' => 'cash',
        'paid_at' => '2026-11-14 16:00:00',
        'notes' => 'Abono en rango consultado',
    ]);

    $response = $this->get(route('reports.index', [
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-15',
    ]));

    $response->assertOk()
        ->assertSee('FAC-009100')
        ->assertSee('RC-009501')
        ->assertSee('$420.000')
        ->assertSee('+$150.000');
});

test('the application uses the client device datetime instead of the server clock', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sale_price' => 200000,
        'stock' => 10,
    ]);

    $response = $this->withHeaders([
        'X-Client-Timezone' => 'America/Bogota',
        'X-Client-Datetime' => '2026-08-15 09:42:00',
    ])->postJson(route('pos.store'), [
        'sale_type' => 'cash',
        'payment_method' => 'cash',
        'amount_paid' => 200000,
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 200000,
            ],
        ],
    ]);

    $response->assertOk()->assertJsonPath('success', true);

    $sale = Sale::latest('id')->first();
    expect($sale)->not->toBeNull()
        ->and($sale->sold_at->format('Y-m-d H:i:s'))->toBe('2026-08-15 09:42:00');
});

test('a legacy credit account from the past can be added directly without simulating a sale', function () {
    $customer = Customer::factory()->create([
        'name' => 'Jorge Mario Arbelaez',
        'credit_limit' => 500000,
        'current_balance' => 0,
    ]);

    $response = $this->post(route('credits.store'), [
        'customer_id' => $customer->id,
        'type' => 'credit',
        'balance' => 320000,
        'total_amount' => 450000,
        'installments_count' => 2,
        'due_date' => '2026-12-15',
        'notes' => 'Saldo pendiente Jean Diesel y Locion Boss',
    ]);

    $response->assertRedirect(route('credits.index'));

    $this->assertDatabaseHas('credit_accounts', [
        'customer_id' => $customer->id,
        'sale_id' => null,
        'type' => 'credit',
        'total_amount' => 450000,
        'paid_amount' => 130000,
        'balance' => 320000,
        'status' => 'active',
        'notes' => 'Saldo pendiente Jean Diesel y Locion Boss',
    ]);

    $customer->refresh();
    expect((float) $customer->current_balance)->toBe(320000.0);
});

test('a mistaken cash sale without customer can be corrected to a credit sale with a customer and creates the credit account', function () {
    $customer = Customer::factory()->create([
        'name' => 'rescatado cliente credito',
        'credit_limit' => 800000,
        'current_balance' => 0,
    ]);

    $sale = Sale::factory()->create([
        'invoice_number' => 'FAC-007777',
        'customer_id' => null,
        'sale_type' => 'cash',
        'payment_status' => 'paid',
        'payment_method' => 'cash',
        'total' => 380000,
        'amount_paid' => 380000,
        'balance_due' => 0,
    ]);

    Payment::create([
        'receipt_number' => 'RC-007777',
        'sale_id' => $sale->id,
        'user_id' => $sale->user_id,
        'amount' => 380000,
        'payment_method' => 'cash',
        'paid_at' => now(),
        'notes' => 'Pago de contado POS',
    ]);

    $response = $this->put(route('sales.update', $sale), [
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'nequi',
        'amount_paid' => 80000,
        'installments_count' => 2,
        'due_date' => '2026-12-30',
        'notes' => 'Corregida: era credito con inicial de 80 mil',
    ]);

    $response->assertRedirect(route('sales.index'));

    $sale->refresh();
    expect($sale->customer_id)->toBe($customer->id)
        ->and($sale->sale_type)->toBe('credit')
        ->and($sale->payment_status)->toBe('partial')
        ->and((float) $sale->amount_paid)->toBe(80000.0)
        ->and((float) $sale->balance_due)->toBe(300000.0);

    $this->assertDatabaseHas('credit_accounts', [
        'sale_id' => $sale->id,
        'customer_id' => $customer->id,
        'total_amount' => 380000,
        'paid_amount' => 80000,
        'balance' => 300000,
        'status' => 'active',
    ]);

    $this->assertDatabaseHas('payments', [
        'sale_id' => $sale->id,
        'customer_id' => $customer->id,
        'amount' => 80000,
        'payment_method' => 'nequi',
        'notes' => 'Abono inicial POS',
    ]);

    $customer->refresh();
    expect((float) $customer->current_balance)->toBe(300000.0);
});

test('admin user seeder plants admin with Elit3_gr0up password and allows creating ventas users with role restrictions', function () {
    auth()->logout();

    $this->seed(AdminUserSeeder::class);

    $loginResponse = $this->post(route('login.attempt'), [
        'login' => 'admin',
        'password' => 'Elit3_gr0up',
    ]);

    $loginResponse->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
    expect(auth()->user()->username)->toBe('admin')
        ->and(auth()->user()->role)->toBe('admin');

    // El usuario admin puede crear un nuevo usuario con rol ventas
    $this->post(route('users.store'), [
        'name' => 'Vendedor Mostrador',
        'username' => 'vendedor1',
        'role' => 'ventas',
        'password' => 'Ventas123',
    ])->assertRedirect(route('users.index'));

    $ventasUser = User::where('username', 'vendedor1')->first();
    expect($ventasUser)->not->toBeNull()
        ->and($ventasUser->role)->toBe('ventas');

    // Al iniciar sesión con el usuario de ventas, puede acceder a POS y Cartera, pero no a Reportes ni Gestión de Usuarios
    $this->actingAs($ventasUser);

    $this->get(route('pos.index'))->assertOk();
    $this->get(route('credits.index'))->assertOk();
    $this->get(route('reports.index'))->assertRedirect(route('pos.index'));
    $this->get(route('users.index'))->assertRedirect(route('pos.index'));
});

test('a mixed payment sale in POS splits cash and nequi into two payment records for accurate cash reconciliation', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sale_price' => 350000,
        'stock' => 10,
    ]);

    $response = $this->postJson(route('pos.store'), [
        'sale_type' => 'cash',
        'payment_method' => 'mixed',
        'mixed_cash_amount' => 150000,
        'mixed_second_method' => 'nequi',
        'mixed_second_amount' => 200000,
        'amount_paid' => 350000,
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 350000,
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('open_cash_drawer', true);

    $sale = Sale::latest('id')->first();
    expect($sale)->not->toBeNull()
        ->and($sale->payment_method)->toBe('mixed')
        ->and((float) $sale->total)->toBe(350000.0)
        ->and((float) $sale->amount_paid)->toBe(350000.0);

    $this->assertDatabaseHas('payments', [
        'sale_id' => $sale->id,
        'payment_method' => 'cash',
        'amount' => 150000,
    ]);

    $this->assertDatabaseHas('payments', [
        'sale_id' => $sale->id,
        'payment_method' => 'nequi',
        'amount' => 200000,
    ]);

    $this->get(route('pos.receipt.show', $sale))
        ->assertOk()
        ->assertSee('DESGLOSE PAGO MIXTO')
        ->assertSee('$150.000')
        ->assertSee('$200.000');
});

test('a credit sale projects biweekly or monthly installments, displays on customer card, and populates the collection report by date range', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sale_price' => 300000,
        'stock' => 10,
    ]);

    $customer = Customer::factory()->create([
        'name' => 'Camila Quincenal',
        'document_number' => '1088999000',
        'credit_limit' => 1000000,
        'current_balance' => 0,
    ]);

    $response = $this->postJson(route('pos.store'), [
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'amount_paid' => 0,
        'installments_count' => 3,
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2026-12-15',
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 300000,
            ],
        ],
    ]);

    $response->assertOk()->assertJsonPath('success', true);

    $creditAccount = CreditAccount::where('customer_id', $customer->id)->first();
    expect($creditAccount)->not->toBeNull()
        ->and($creditAccount->billing_frequency)->toBe('biweekly')
        ->and($creditAccount->installments_count)->toBe(3)
        ->and((float) $creditAccount->installment_amount)->toBe(100000.0)
        ->and($creditAccount->next_due_date->toDateString())->toBe('2026-12-15')
        ->and($creditAccount->due_date->toDateString())->toBe('2027-01-14');

    $installments = $creditAccount->installments()->orderBy('installment_number')->get();
    expect($installments)->toHaveCount(3)
        ->and($installments[0]->due_date->toDateString())->toBe('2026-12-15')
        ->and((float) $installments[0]->amount)->toBe(100000.0)
        ->and($installments[1]->due_date->toDateString())->toBe('2026-12-30')
        ->and((float) $installments[1]->amount)->toBe(100000.0)
        ->and($installments[2]->due_date->toDateString())->toBe('2027-01-14')
        ->and((float) $installments[2]->amount)->toBe(100000.0);

    // 1. La tarjeta de cliente muestra la fecha proyectada y el valor de la cuota
    $this->get(route('customers.index'))
        ->assertOk()
        ->assertSee('Camila Quincenal')
        ->assertSee('QUINCENAL')
        ->assertSee('Cuota #1 de 3')
        ->assertSee('15/12/2026')
        ->assertSee('$100.000');

    // 2. El informe quincenal de cobro para el rango 2026-12-01 al 2026-12-20 muestra la Cuota #1 de Camila
    $this->get(route('credits.collection-report', [
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-20',
        'include_overdue' => 0,
    ]))
        ->assertOk()
        ->assertSee('Camila Quincenal')
        ->assertSee('15/12/2026')
        ->assertSee('$100.000');

    // 3. Al registrar un abono de $120.000, cubre la cuota #1 ($100.000) y abona $20.000 a la cuota #2, dejando la próxima fecha en 2026-12-30 por $80.000
    $this->post(route('credits.payments.store', $creditAccount), [
        'amount' => 120000,
        'payment_method' => 'nequi',
        'notes' => 'Pago primera quincena + adelanto',
    ])->assertRedirect(route('credits.index'));

    $creditAccount->refresh();
    expect((float) $creditAccount->balance)->toBe(180000.0)
        ->and($creditAccount->next_due_date->toDateString())->toBe('2026-12-30')
        ->and((float) $creditAccount->installment_amount)->toBe(80000.0);
});

test('a 6-installment credit account can be rescheduled between biweekly (every 15 days / 3 months) and monthly', function () {
    $customer = Customer::factory()->create([
        'name' => 'Cliente 6 Quincenas',
        'credit_limit' => 3000000,
        'current_balance' => 2490000,
    ]);

    $account = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'total_amount' => 2490000,
        'paid_amount' => 0,
        'balance' => 2490000,
        'installments_count' => 6,
        'billing_frequency' => 'monthly',
        'next_due_date' => '2027-03-30',
        'due_date' => '2027-08-30',
    ]);
    $account->generateInstallmentSchedule('2027-03-30');

    // Reprogramar a 6 cuotas quincenales (cada 15 días = 3 meses)
    $this->put(route('credits.schedule.update', $account), [
        'billing_frequency' => 'biweekly',
        'installments_count' => 6,
        'first_due_date' => '2027-03-30',
    ])->assertRedirect();

    $account->refresh();
    $installments = $account->installments()->orderBy('installment_number')->get();

    expect($account->billing_frequency)->toBe('biweekly')
        ->and($account->installments_count)->toBe(6)
        ->and((float) $account->installment_amount)->toBe(415000.0)
        ->and($installments)->toHaveCount(6)
        ->and($installments->pluck('due_date')->map->toDateString()->all())->toBe([
            '2027-03-30',
            '2027-04-14',
            '2027-04-29',
            '2027-05-14',
            '2027-05-29',
            '2027-06-13',
        ]);
});

test('returning a product from a credit sale adjusts stock, sale total, credit balance, customer debt, and recalculates pending installments', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();

    $productA = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'Jean Diesel',
        'barcode' => '7709990001111',
        'sale_price' => 600000,
        'stock' => 5,
    ]);

    $productB = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'Gorra Oakley',
        'barcode' => '7709990002222',
        'sale_price' => 400000,
        'stock' => 4,
    ]);

    $customer = Customer::factory()->create([
        'name' => 'Cliente Devolucion Cartera',
        'credit_limit' => 2000000,
        'current_balance' => 0,
    ]);

    // Venta a crédito de $1.000.000 en 4 cuotas quincenales de $250.000
    $this->postJson(route('pos.store'), [
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'amount_paid' => 0,
        'installments_count' => 4,
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2026-12-15',
        'items' => [
            ['product_id' => $productA->id, 'quantity' => 1, 'unit_price' => 600000],
            ['product_id' => $productB->id, 'quantity' => 1, 'unit_price' => 400000],
        ],
    ])->assertOk();

    $sale = Sale::with('items')->latest('id')->first();
    $creditAccount = $sale->creditAccount;
    $itemB = $sale->items->firstWhere('product_id', $productB->id);

    // 1. Devolver productB ($400.000) SIN reingresar stock (caso ya ingresado previamente en Kardex)
    $this->post(route('sales.return', $sale), [
        'returns' => [$itemB->id => 1],
        'restock_inventory' => 0,
        'reason' => 'Ya se habia ingresado por inventario hace 2 dias',
    ])->assertRedirect();

    $sale->refresh();
    $creditAccount->refresh();
    $customer->refresh();
    $productB->refresh();

    // Stock no se duplicó (siguió en 3 tras la venta)
    expect((int) $productB->stock)->toBe(3)
        ->and((float) $sale->total)->toBe(600000.0)
        ->and((float) $sale->balance_due)->toBe(600000.0)
        ->and((float) $creditAccount->total_amount)->toBe(600000.0)
        ->and((float) $creditAccount->balance)->toBe(600000.0)
        ->and((float) $creditAccount->installment_amount)->toBe(150000.0)
        ->and((float) $customer->current_balance)->toBe(600000.0);

    // Las 4 cuotas quincenales conservan las fechas y pasan de $250.000 a $150.000 cada una
    $installments = $creditAccount->installments()->orderBy('installment_number')->get();
    expect($installments)->toHaveCount(4)
        ->and($installments->pluck('due_date')->map->toDateString()->all())->toBe([
            '2026-12-15',
            '2026-12-30',
            '2027-01-14',
            '2027-01-29',
        ])
        ->and($installments->every(fn ($i) => (float) $i->balance === 150000.0))->toBeTrue();

    // 2. Devolver productA ($600.000) desde Inventario Kardex asociado a la factura (reingresa stock + salda cartera)
    $this->post(route('inventory.movements.store'), [
        'barcode_or_id' => '7709990001111',
        'type' => 'return',
        'quantity' => 1,
        'sale_id' => $sale->id,
        'notes' => 'Devolucion completa de Jean Diesel',
    ])->assertRedirect(route('inventory.index'));

    $sale->refresh();
    $creditAccount->refresh();
    $customer->refresh();
    $productA->refresh();

    expect((int) $productA->stock)->toBe(5)
        ->and((float) $sale->total)->toBe(0.0)
        ->and($sale->status)->toBe('returned')
        ->and((float) $creditAccount->balance)->toBe(0.0)
        ->and($creditAccount->status)->toBe('cancelled')
        ->and((float) $customer->current_balance)->toBe(0.0);
});

test('a second credit purchase chains its first installment 15 days (or 1 month) after the customer last active installment due date', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sale_price' => 300000,
        'stock' => 20,
    ]);

    $customer = Customer::factory()->create([
        'name' => 'Cliente Encadenado',
        'credit_limit' => 3000000,
        'current_balance' => 300000,
    ]);

    // Compra fiada anterior cuya última cuota vence el 15/01/2027
    $existingAccount = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'total_amount' => 300000,
        'paid_amount' => 0,
        'balance' => 300000,
        'installments_count' => 2,
        'billing_frequency' => 'biweekly',
        'next_due_date' => '2026-12-31',
        'due_date' => '2027-01-15',
        'status' => 'active',
    ]);
    $existingAccount->generateInstallmentSchedule('2026-12-31');
    expect($existingAccount->fresh()->due_date->toDateString())->toBe('2027-01-15');

    // El POS expone data-last-due="2027-01-15" para encadenamiento en vivo en pantalla
    $this->get(route('pos.index'))
        ->assertOk()
        ->assertSee('data-last-due="2027-01-15"', false);

    // Nueva compra fiada quincenal (sin fecha manual): debe iniciar el 30/01/2027 (15 días después del 15/01/2027)
    $this->postJson(route('pos.store'), [
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'amount_paid' => 0,
        'installments_count' => 2,
        'billing_frequency' => 'biweekly',
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 300000],
        ],
    ])->assertOk()->assertJsonPath('success', true);

    $secondAccount = CreditAccount::where('customer_id', $customer->id)->latest('id')->first();
    expect($secondAccount->id)->not->toBe($existingAccount->id)
        ->and($secondAccount->next_due_date->toDateString())->toBe('2027-01-30')
        ->and($secondAccount->due_date->toDateString())->toBe('2027-02-14')
        ->and($secondAccount->installments()->pluck('due_date')->map->toDateString()->all())->toBe([
            '2027-01-30',
            '2027-02-14',
        ]);

    // Tercera compra fiada mensual: debe encadenar +1 mes después del 14/02/2027 => 14/03/2027 y 14/04/2027
    $this->postJson(route('pos.store'), [
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'amount_paid' => 0,
        'installments_count' => 2,
        'billing_frequency' => 'monthly',
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 300000],
        ],
    ])->assertOk()->assertJsonPath('success', true);

    $thirdAccount = CreditAccount::where('customer_id', $customer->id)->latest('id')->first();
    expect($thirdAccount->next_due_date->toDateString())->toBe('2027-03-14')
        ->and($thirdAccount->due_date->toDateString())->toBe('2027-04-14');
});

test('multiple credit purchases for the same customer unify into one portfolio card and cascade a single payment across accounts', function () {
    $customer = Customer::factory()->create([
        'name' => 'Cliente Cartera Unificada',
        'credit_limit' => 2000000,
        'current_balance' => 700000,
    ]);

    $sale1 = Sale::factory()->create([
        'invoice_number' => 'FAC-008001',
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'total' => 300000,
        'amount_paid' => 0,
        'balance_due' => 300000,
        'payment_status' => 'pending',
    ]);

    $account1 = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'sale_id' => $sale1->id,
        'total_amount' => 300000,
        'paid_amount' => 0,
        'balance' => 300000,
        'installments_count' => 2,
        'billing_frequency' => 'biweekly',
        'status' => 'active',
    ]);
    $account1->generateInstallmentSchedule('2026-12-15');

    $sale2 = Sale::factory()->create([
        'invoice_number' => 'FAC-008002',
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'total' => 400000,
        'amount_paid' => 0,
        'balance_due' => 400000,
        'payment_status' => 'pending',
    ]);

    $account2 = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'sale_id' => $sale2->id,
        'total_amount' => 400000,
        'paid_amount' => 0,
        'balance' => 400000,
        'installments_count' => 2,
        'billing_frequency' => 'biweekly',
        'status' => 'active',
    ]);
    $account2->generateInstallmentSchedule('2027-01-14');

    // 1. La vista de cartera muestra una única tarjeta consolidada con saldo $700.000 y 2 compras unificadas
    $this->get(route('credits.index'))
        ->assertOk()
        ->assertSee('Cliente Cartera Unificada')
        ->assertSee('2 COMPRAS UNIFICADAS')
        ->assertSee('$700.000')
        ->assertSee('FAC-008001')
        ->assertSee('FAC-008002');

    // 2. Un único abono de $500.000 cancela FAC-008001 ($300.000) y abona $200.000 a FAC-008002 en cascada
    $this->post(route('credits.customers.payments.store', $customer), [
        'amount' => 500000,
        'payment_method' => 'nequi',
        'notes' => 'Abono quincena consolidado',
    ])->assertRedirect(route('credits.index'));

    $account1->refresh();
    $account2->refresh();
    $sale1->refresh();
    $sale2->refresh();
    $customer->refresh();

    expect((float) $account1->balance)->toBe(0.0)
        ->and($account1->status)->toBe('paid')
        ->and($sale1->payment_status)->toBe('paid')
        ->and((float) $account2->paid_amount)->toBe(200000.0)
        ->and((float) $account2->balance)->toBe(200000.0)
        ->and($account2->status)->toBe('active')
        ->and($sale2->payment_status)->toBe('partial')
        ->and((float) $customer->current_balance)->toBe(200000.0);

    // 3. Se generó 1 solo recibo de caja por $500.000 que muestra el saldo real restante de $200.000
    $payments = Payment::where('customer_id', $customer->id)->get();
    expect($payments)->toHaveCount(1)
        ->and((float) $payments->first()->amount)->toBe(500000.0);

    $this->get(route('credits.payments.receipt', $payments->first()))
        ->assertOk()
        ->assertSee('CARTERA UNIFICADA')
        ->assertSee('$500.000')
        ->assertSee('$200.000')
        ->assertDontSee('CUENTA A PAZ Y SALVO');
});

test('pos receipt shows only ELITE header without NIT or Tel and details applied discounts', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'Chaqueta Diesel',
        'sale_price' => 500000,
        'stock' => 10,
    ]);

    // Venta con descuento de artículo ($50.000 promo: $500k -> $450k) + descuento general del 10% ($45.000)
    $this->postJson(route('pos.store'), [
        'sale_type' => 'cash',
        'payment_method' => 'cash',
        'discount_amount' => 45000,
        'amount_paid' => 405000,
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 450000],
        ],
    ])->assertOk()->assertJsonPath('success', true);

    $sale = Sale::latest('id')->first();

    $this->get(route('pos.receipt.show', $sale))
        ->assertOk()
        ->assertSee('ELITE')
        ->assertDontSee('ELITE URBAN STORE')
        ->assertDontSee('NIT:')
        ->assertDontSee('Tel:')
        ->assertSee('TOTAL ITEMS')
        ->assertSee('VENTA BRUTA')
        ->assertSee('$500.000')
        ->assertSee('DESCUENTOS')
        ->assertSee('-$95.000')
        ->assertSee('Promo artículos')
        ->assertSee('Dcto factura (10%)')
        ->assertSee('TOTAL A PAGAR')
        ->assertSee('$405.000');

    $escPos = app(ThermalPrinterService::class)->buildSaleTicketEscPos($sale);
    expect($escPos)->toContain('ELITE')
        ->not->toContain('ELITE URBAN STORE')
        ->not->toContain('NIT:')
        ->not->toContain('Tel:')
        ->toContain('TOTAL ITEMS')
        ->toContain('VENTA BRUTA')
        ->toContain('$500.000')
        ->toContain('DESCUENTOS')
        ->toContain('-$95.000')
        ->toContain('TOTAL A PAGAR')
        ->toContain('$405.000');
});

test('registering a customer with birth_date saves it and displays birthday flash alerts to the owner', function () {
    $todayBirthDate = now()->subYears(26)->toDateString();
    $upcomingBirthDate = now()->addDays(2)->subYears(30)->toDateString();

    $response = $this->post(route('customers.store'), [
        'document_type' => 'CC',
        'document_number' => '1099888777',
        'name' => 'Laura Cumpleanera',
        'phone' => '3105554433',
        'birth_date' => $todayBirthDate,
        'credit_limit' => 1000000,
    ]);

    $response->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHas('birthday_alerts');

    $createdCustomer = Customer::where('document_number', '1099888777')->first();
    expect($createdCustomer)->not->toBeNull()
        ->and($createdCustomer->name)->toBe('Laura Cumpleanera')
        ->and($createdCustomer->birth_date?->toDateString())->toBe($todayBirthDate);

    Customer::factory()->create([
        'name' => 'Andres Proximo Cumple',
        'phone' => '3129998877',
        'birth_date' => $upcomingBirthDate,
    ]);

    // Al visitar Dashboard, Clientes VIP o POS, el propietario recibe el mensaje flash de cumpleaños
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Alerta de Cumpleaños')
        ->assertSee('CUMPLEN AÑOS HOY')
        ->assertSee('Laura Cumpleanera')
        ->assertSee('Ofrecer Promo')
        ->assertSee('Andres Proximo Cumple');

    $this->get(route('customers.index'))
        ->assertOk()
        ->assertSee('Laura Cumpleanera')
        ->assertSee('¡HOY CUMPLE AÑOS!')
        ->assertSee(now()->subYears(26)->format('d/m/Y'));

    $this->get(route('pos.index'))
        ->assertOk()
        ->assertSee('data-birthday-today="1"', false)
        ->assertSee('¡CUMPLEAÑOS HOY!');
});

test('unified customer schedule reformulation works in by_amount and by_count modes, preserves paid/partial installments, enforces 60 max, and integrates with POS and collection report', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'Combo Premium ELITE',
        'sale_price' => 3000000,
        'stock' => 10,
    ]);

    $cristian = Customer::factory()->create([
        'name' => 'Cristian Unificado',
        'credit_limit' => 6000000,
        'current_balance' => 2000000,
    ]);

    // Venta 1: $2.000.000 a 5 quincenas ($400.000 c/u) desde 15/10/2026
    $sale1 = Sale::factory()->create([
        'invoice_number' => 'FAC-009001',
        'customer_id' => $cristian->id,
        'sale_type' => 'credit',
        'total' => 2000000,
        'amount_paid' => 0,
        'balance_due' => 2000000,
        'payment_status' => 'pending',
    ]);

    $account1 = CreditAccount::factory()->create([
        'customer_id' => $cristian->id,
        'sale_id' => $sale1->id,
        'total_amount' => 2000000,
        'paid_amount' => 0,
        'balance' => 2000000,
        'installments_count' => 5,
        'billing_frequency' => 'biweekly',
        'status' => 'active',
    ]);
    $account1->generateInstallmentSchedule('2026-10-15');

    // Cristian paga 3 cuotas ($1.200.000) -> saldo Cuenta 1 = $800.000
    $this->post(route('credits.customers.payments.store', $cristian), [
        'amount' => 1200000,
        'payment_method' => 'transfer',
        'notes' => 'Pago 3 primeras cuotas',
    ])->assertRedirect(route('credits.index'));

    $account1->refresh();
    $cristian->refresh();
    expect((float) $account1->balance)->toBe(800000.0)
        ->and((float) $cristian->current_balance)->toBe(800000.0)
        ->and($account1->installments()->where('status', 'paid')->count())->toBe(3);

    // Prueba límite de 60 cuotas en modo by_amount (no debe crear venta ni dañar datos)
    $this->postJson(route('pos.store'), [
        'customer_id' => $cristian->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'amount_paid' => 0,
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2026-11-30',
        'unify_credit_schedule' => true,
        'schedule_mode' => 'by_amount',
        'installment_amount' => 50000, // $3.800.000 / $50.000 = 76 cuotas (> 60)
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 3000000],
        ],
    ])->assertStatus(422)->assertJsonPath('success', false);

    expect(CreditAccount::where('customer_id', $cristian->id)->count())->toBe(1);

    // Venta 2 en POS: $3.000.000 unificando con saldo pendiente ($3.800.000) en Modo Por Valor ($500.000/quincena) desde 30/11/2026
    $this->postJson(route('pos.store'), [
        'customer_id' => $cristian->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'amount_paid' => 0,
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2026-11-30',
        'unify_credit_schedule' => true,
        'schedule_mode' => 'by_amount',
        'installment_amount' => 500000,
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 3000000],
        ],
    ])->assertOk()->assertJsonPath('success', true);

    $accounts = CreditAccount::where('customer_id', $cristian->id)->orderBy('id')->get();
    expect($accounts)->toHaveCount(2);

    [$acc1, $acc2] = [$accounts[0], $accounts[1]];

    // Integridad contable exacta por cuenta y preservación de las 3 cuotas pagadas
    expect((float) $acc1->balance)->toBe(800000.0)
        ->and((float) $acc2->balance)->toBe(3000000.0)
        ->and((float) $acc1->installments()->where('balance', '>', 0)->sum('balance'))->toBe(800000.0)
        ->and((float) $acc2->installments()->where('balance', '>', 0)->sum('balance'))->toBe(3000000.0)
        ->and($acc1->installments()->where('status', 'paid')->count())->toBe(3)
        ->and((float) $acc1->installments()->where('status', 'paid')->sum('paid_amount'))->toBe(1200000.0);

    // Cuenta 1 pendientes: 30/11 ($500k) y 15/12 ($300k)
    $acc1Pending = $acc1->installments()->where('balance', '>', 0)->orderBy('installment_number')->get();
    expect($acc1Pending)->toHaveCount(2)
        ->and($acc1Pending[0]->due_date->toDateString())->toBe('2026-11-30')
        ->and((float) $acc1Pending[0]->balance)->toBe(500000.0)
        ->and($acc1Pending[1]->due_date->toDateString())->toBe('2026-12-15')
        ->and((float) $acc1Pending[1]->balance)->toBe(300000.0);

    // Cuenta 2 pendientes: 15/12 ($200k), 30/12..28/02 (5 × $500k), 15/03 ($300k) => 7 filas
    $acc2Pending = $acc2->installments()->where('balance', '>', 0)->orderBy('installment_number')->get();
    expect($acc2Pending)->toHaveCount(7)
        ->and($acc2Pending[0]->due_date->toDateString())->toBe('2026-12-15')
        ->and((float) $acc2Pending[0]->balance)->toBe(200000.0)
        ->and((float) $acc2Pending->last()->balance)->toBe(300000.0);

    // Total en fecha 2026-12-15 = $300.000 (Cuenta 1) + $200.000 (Cuenta 2) = $500.000 exactos
    $dec15Total = (float) $cristian->pendingInstallments()->whereDate('due_date', '2026-12-15')->sum('balance');
    expect($dec15Total)->toBe(500000.0);

    // Informe de cobros para 10/12/2026 - 20/12/2026 (sin mora previa) muestra los $500.000 consolidados y botón Cobrar Unificado
    $reportUrl = route('credits.collection-report', [
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-20',
        'include_overdue' => 0,
    ]);

    $this->get($reportUrl)
        ->assertOk()
        ->assertSee('Cristian Unificado')
        ->assertSee('$500.000')
        ->assertSee('Cobrar Unificado');

    // Al pagar la cuota del 30/11 ($500.000) desde el informe con redirect_to, el recibo 80mm muestra próxima cuota consolidada de $500.000 (15/12/2026)
    $this->post(route('credits.customers.payments.store', $cristian), [
        'amount' => 500000,
        'payment_method' => 'nequi',
        'redirect_to' => $reportUrl,
    ])->assertRedirect($reportUrl);

    $latestPayment = Payment::where('customer_id', $cristian->id)->latest('id')->first();
    $this->get(route('credits.payments.receipt', $latestPayment))
        ->assertOk()
        ->assertSee('PROXIMAS CUOTAS PENDIENTES (7):')
        ->assertSee('#1 — 15/12/2026')
        ->assertSee('#7 — 15/03/2027')
        ->assertSee('$500.000')
        ->assertSee('$300.000');

    $escPos = app(ThermalPrinterService::class)->buildPaymentTicketEscPos($latestPayment);
    expect($escPos)->toContain('PROXIMAS CUOTAS PENDIENTES (7):')
        ->toContain('#1 - 15/12/2026')
        ->toContain('#7 - 15/03/2027')
        ->toContain('$500.000');

    // También el tiquete POS de la venta 2 muestra el plan completo de cuotas con fechas y valores
    $sale2 = Sale::where('customer_id', $cristian->id)->latest('id')->first();
    $this->get(route('pos.receipt.show', $sale2))
        ->assertOk()
        ->assertSee('PLAN DE PAGOS UNIFICADO')
        ->assertSee('15/12/2026')
        ->assertSee('15/03/2027')
        ->assertSee('$500.000');

    $saleEscPos = app(ThermalPrinterService::class)->buildSaleTicketEscPos($sale2);
    expect($saleEscPos)->toContain('PLAN DE PAGOS UNIFICADO')
        ->toContain('15/12/2026')
        ->toContain('15/03/2027');

    // Ahora probar Modo Por Cuotas (8 quincenas) y manejo seguro de cuota en estado 'partial':
    // Hacer un abono parcial de $100.000 (deja la cuota del 15/12 de Cuenta 1 en estado 'partial' con paid=100k, balance=200k)
    $this->post(route('credits.customers.payments.store', $cristian), [
        'amount' => 100000,
        'payment_method' => 'cash',
    ])->assertRedirect(route('credits.index'));

    // Saldo actual tras $500k + $100k: Cuenta 1 = $200k (paid = $1.800k), Cuenta 2 = $3.000k => Total unificado = $3.200.000
    expect($acc1->installments()->where('status', 'partial')->count())->toBe(1);

    // Reformular $3.200.000 a 8 cuotas quincenales ($400.000 c/u) desde 15/12/2026
    $this->post(route('credits.customers.schedule.update', $cristian), [
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2026-12-15',
        'schedule_mode' => 'by_count',
        'installments_count' => 8,
    ])->assertRedirect();

    $acc1->refresh();
    $acc2->refresh();

    // La cuota parcial fue cerrada con amount=100k, balance=0, status='paid', cuadrando SUM(paid_amount) == credit_accounts.paid_amount ($1.800.000)
    expect($acc1->installments()->where('status', 'partial')->count())->toBe(0)
        ->and((float) $acc1->installments()->sum('paid_amount'))->toBe(1800000.0)
        ->and((float) $acc1->installments()->where('balance', '>', 0)->sum('balance'))->toBe(200000.0)
        ->and((float) $acc2->installments()->where('balance', '>', 0)->sum('balance'))->toBe(3000000.0);

    // En la 1.ª fecha (15/12/2026): $200.000 (Cuenta 1) + $200.000 (Cuenta 2) = $400.000 exactos
    $dec15AfterByCount = (float) $cristian->pendingInstallments()->whereDate('due_date', '2026-12-15')->sum('balance');
    expect($dec15AfterByCount)->toBe(400000.0);
});

test('sales report and sales history show the seller per sale and filter accurately by user, date range, and sold value', function () {
    $ana = User::factory()->create([
        'name' => 'Ana Ventas',
        'username' => 'vendedor_ana',
        'role' => 'ventas',
        'is_active' => true,
    ]);

    $luis = User::factory()->create([
        'name' => 'Luis Ventas',
        'username' => 'vendedor_luis',
        'role' => 'ventas',
        'is_active' => true,
    ]);

    Sale::factory()->create([
        'invoice_number' => 'FAC-ANA-01',
        'user_id' => $ana->id,
        'sale_type' => 'cash',
        'status' => 'completed',
        'total' => 250000,
        'amount_paid' => 250000,
        'balance_due' => 0,
        'sold_at' => '2026-12-20 10:30:00',
    ]);

    Sale::factory()->create([
        'invoice_number' => 'FAC-LUIS-01',
        'user_id' => $luis->id,
        'sale_type' => 'cash',
        'status' => 'completed',
        'total' => 420000,
        'amount_paid' => 420000,
        'balance_due' => 0,
        'sold_at' => '2026-12-21 15:00:00',
    ]);

    // 1. Reporte por fechas sin filtro de usuario muestra ambos vendedores y sus totales
    $this->get(route('reports.index', [
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
    ]))
        ->assertOk()
        ->assertSee('Ana Ventas')
        ->assertSee('@vendedor_ana')
        ->assertSee('Luis Ventas')
        ->assertSee('@vendedor_luis')
        ->assertSee('FAC-ANA-01')
        ->assertSee('FAC-LUIS-01')
        ->assertSee('$670.000');

    // 2. Reporte filtrado solo por Ana Ventas
    $this->get(route('reports.index', [
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'user_id' => $ana->id,
    ]))
        ->assertOk()
        ->assertSee('FAC-ANA-01')
        ->assertSee('$250.000')
        ->assertDontSee('FAC-LUIS-01');

    // 3. Historial de Ventas muestra el vendedor en cada venta y filtra por usuario y fechas
    $this->get(route('sales.index', [
        'user_id' => $luis->id,
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-21',
    ]))
        ->assertOk()
        ->assertSee('FAC-LUIS-01')
        ->assertSee('Luis Ventas')
        ->assertSee('@vendedor_luis')
        ->assertSee('Valor Total Vendido: $420.000')
        ->assertDontSee('FAC-ANA-01');
});

test('payments history, reports, and credits show the user per abono and filter accurately by user, date range, and amount', function () {
    $maria = User::factory()->create([
        'name' => 'María Cobros',
        'username' => 'cobros_maria',
        'role' => 'ventas',
        'is_active' => true,
    ]);

    $carlos = User::factory()->create([
        'name' => 'Carlos Caja',
        'username' => 'caja_carlos',
        'role' => 'ventas',
        'is_active' => true,
    ]);

    $customer = Customer::factory()->create([
        'name' => 'Cliente Abonos Test',
        'current_balance' => 300000,
    ]);

    $account = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'type' => 'credit',
        'total_amount' => 600000,
        'paid_amount' => 300000,
        'balance' => 300000,
        'status' => 'active',
    ]);

    Payment::factory()->create([
        'receipt_number' => 'RC-MARIA-01',
        'credit_account_id' => $account->id,
        'customer_id' => $customer->id,
        'user_id' => $maria->id,
        'amount' => 120000,
        'payment_method' => 'cash',
        'paid_at' => '2026-12-18 11:00:00',
        'notes' => 'Abono quincenal en efectivo',
    ]);

    Payment::factory()->create([
        'receipt_number' => 'RC-CARLOS-01',
        'credit_account_id' => $account->id,
        'customer_id' => $customer->id,
        'user_id' => $carlos->id,
        'amount' => 180000,
        'payment_method' => 'nequi',
        'paid_at' => '2026-12-22 16:30:00',
        'notes' => 'Abono por Nequi',
    ]);

    // 1. Historial de Abonos muestra ambos usuarios y el total combinado
    $this->get(route('credits.payments.index', [
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
    ]))
        ->assertOk()
        ->assertSee('RC-MARIA-01')
        ->assertSee('María Cobros')
        ->assertSee('@cobros_maria')
        ->assertSee('RC-CARLOS-01')
        ->assertSee('Carlos Caja')
        ->assertSee('@caja_carlos')
        ->assertSee('Valor Total Abonado: $300.000');

    // 2. Historial de Abonos filtrado por usuario y rango de fechas
    $this->get(route('credits.payments.index', [
        'user_id' => $maria->id,
        'start_date' => '2026-12-18',
        'end_date' => '2026-12-18',
    ]))
        ->assertOk()
        ->assertSee('RC-MARIA-01')
        ->assertSee('María Cobros')
        ->assertSee('Valor Total Abonado: $120.000')
        ->assertDontSee('RC-CARLOS-01');

    // 3. Reporte por fechas incluye usuarios que solo registraron abonos (sin ventas), el valor total de la cartera y filtra por usuario
    $this->get(route('reports.index', [
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
    ]))
        ->assertOk()
        ->assertSee('Valor Total de Cartera')
        ->assertSee('María Cobros')
        ->assertSee('Carlos Caja')
        ->assertSee('RC-MARIA-01')
        ->assertSee('RC-CARLOS-01')
        ->assertSee('$300.000');

    $this->get(route('reports.index', [
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'user_id' => $carlos->id,
    ]))
        ->assertOk()
        ->assertSee('RC-CARLOS-01')
        ->assertSee('$180.000')
        ->assertDontSee('RC-MARIA-01');

    // 4. Tarjeta de Cartera muestra qué usuario registró cada abono
    $this->get(route('credits.index'))
        ->assertOk()
        ->assertSee('RC-MARIA-01')
        ->assertSee('María Cobros')
        ->assertSee('RC-CARLOS-01')
        ->assertSee('Carlos Caja');
});

test('after unified schedule reformulation both credits card and customer card display the full projected distribution', function () {
    $customer = Customer::factory()->create([
        'name' => 'Cliente Plan Unificado',
        'document_number' => '1053999888',
        'credit_limit' => 5000000,
        'current_balance' => 1400000,
    ]);

    $acc1 = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'type' => 'credit',
        'total_amount' => 600000,
        'paid_amount' => 0,
        'balance' => 600000,
        'billing_frequency' => 'biweekly',
        'installments_count' => 2,
        'installment_amount' => 300000,
        'next_due_date' => '2027-01-15',
        'due_date' => '2027-01-30',
        'status' => 'active',
    ]);
    $acc1->generateInstallmentSchedule('2027-01-15');

    $acc2 = CreditAccount::factory()->create([
        'customer_id' => $customer->id,
        'type' => 'credit',
        'total_amount' => 800000,
        'paid_amount' => 0,
        'balance' => 800000,
        'billing_frequency' => 'biweekly',
        'installments_count' => 2,
        'installment_amount' => 400000,
        'next_due_date' => '2027-02-14',
        'due_date' => '2027-03-01',
        'status' => 'active',
    ]);
    $acc2->generateInstallmentSchedule('2027-02-14');

    // Reformular $1.400.000 por valor fijo de $500.000 quincenal iniciando el 2027-01-10:
    // Cuota 1 (10/01/27): $500.000 (acc1)
    // Cuota 2 (25/01/27): $100.000 (acc1) + $400.000 (acc2) = $500.000 consolidados
    // Cuota 3 (09/02/27): $400.000 (acc2)
    $this->post(route('credits.customers.schedule.update', $customer), [
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2027-01-10',
        'schedule_mode' => 'by_amount',
        'installment_amount' => 500000,
    ])->assertRedirect();

    // 1. Tarjeta en Cartera (/credits) refleja la nueva distribución consolidada y sin step="1000" bloqueante
    $this->get(route('credits.index', ['search' => '1053999888']))
        ->assertOk()
        ->assertSee('10/01/2027')
        ->assertSee('$500.000')
        ->assertSee('10/01/27')
        ->assertSee('25/01/27')
        ->assertSee('09/02/27')
        ->assertSee('$400.000')
        ->assertDontSee('step="1000"');

    // 2. Tarjeta del Cliente (/customers) refleja las 3 cuotas unificadas y la proyección completa
    $this->get(route('customers.index', ['search' => '1053999888']))
        ->assertOk()
        ->assertSee('Cuota #1 de 3')
        ->assertSee('10/01/2027')
        ->assertSee('$500.000')
        ->assertSee('10/01/27')
        ->assertSee('25/01/27')
        ->assertSee('09/02/27')
        ->assertSee('$400.000');
});

test('pos checkout accepts a manual purchase total to limit promotional discounts on credit sales and reconciles items, credit, and receipt', function () {
    $customer = Customer::factory()->create([
        'name' => 'Cliente Precio Manual',
        'credit_limit' => 3000000,
        'current_balance' => 0,
    ]);

    $p1 = Product::factory()->create([
        'name' => 'PARIS MANUAL',
        'sale_price' => 579000,
        'cost_price' => 250000,
        'stock' => 5,
    ]);

    $p2 = Product::factory()->create([
        'name' => 'MONARQUE MANUAL',
        'sale_price' => 189900,
        'cost_price' => 80000,
        'stock' => 5,
    ]);

    // 1. La vista del Terminal POS incluye el input de Valor Manual Compra
    $this->get(route('pos.index'))
        ->assertOk()
        ->assertSee('posManualTotalInput')
        ->assertSee('Valor Manual Compra ($)');

    // 2. Venta a crédito de productos con promo ($479.000 + $149.900 = $628.900),
    // pero el vendedor fija un valor manual acordado de $700.000 (solo $68.900 de descuento en vez de $140.000)
    $response = $this->postJson(route('pos.store'), [
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'discount_amount' => 0,
        'manual_total' => 700000,
        'amount_paid' => 0,
        'installments_count' => 2,
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2027-01-15',
        'items' => [
            ['product_id' => $p1->id, 'quantity' => 1, 'unit_price' => 479000],
            ['product_id' => $p2->id, 'quantity' => 1, 'unit_price' => 149900],
        ],
    ])->assertOk();

    $saleId = $response->json('sale.id');
    $sale = Sale::with(['items', 'creditAccount.installments'])->findOrFail($saleId);

    expect((float) $sale->total)->toBe(700000.0)
        ->and((float) $sale->subtotal)->toBe(700000.0)
        ->and((float) $sale->discount_amount)->toBe(0.0)
        ->and((float) $sale->balance_due)->toBe(700000.0)
        ->and(round((float) $sale->items->sum('subtotal'), 2))->toBe(700000.0)
        ->and(round((float) $sale->items->sum('discount_amount'), 2))->toBe(68900.0)
        ->and((float) $sale->creditAccount->balance)->toBe(700000.0)
        ->and(round((float) $sale->creditAccount->installments->sum('balance'), 2))->toBe(700000.0);

    // Tiquete 80mm cuadra al peso: VENTA BRUTA $768.900 - DESCUENTOS $68.900 = TOTAL A PAGAR $700.000
    $this->get(route('pos.receipt.show', $sale))
        ->assertOk()
        ->assertSee('VENTA BRUTA')
        ->assertSee('$768.900')
        ->assertSee('DESCUENTOS')
        ->assertSee('-$68.900')
        ->assertSee('TOTAL A PAGAR')
        ->assertSee('$700.000')
        ->assertSee('$350.000');

    $escPos = app(ThermalPrinterService::class)->buildSaleTicketEscPos($sale, false);
    expect($escPos)->toContain('VENTA BRUTA')
        ->and($escPos)->toContain('$768.900')
        ->and($escPos)->toContain('-$68.900')
        ->and($escPos)->toContain('$700.000');

    // 3. Venta a crédito fijando precio lista completo ($768.900 -> $0 de descuento)
    $fullPriceResponse = $this->postJson(route('pos.store'), [
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'discount_amount' => 0,
        'manual_total' => 768900,
        'amount_paid' => 0,
        'installments_count' => 2,
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2027-02-15',
        'items' => [
            ['product_id' => $p1->id, 'quantity' => 1, 'unit_price' => 479000],
            ['product_id' => $p2->id, 'quantity' => 1, 'unit_price' => 149900],
        ],
    ])->assertOk();

    $fullSale = Sale::with(['items', 'creditAccount'])->findOrFail($fullPriceResponse->json('sale.id'));
    expect((float) $fullSale->total)->toBe(768900.0)
        ->and(round((float) $fullSale->items->sum('discount_amount'), 2))->toBe(0.0)
        ->and((float) $fullSale->creditAccount->balance)->toBe(768900.0);
});

test('mobile pos view loads with rear camera scanner and mobile checkout skips physical printer while building a whatsapp receipt link', function () {
    $customer = Customer::factory()->create([
        'name' => 'Cliente Domicilio Móvil',
        'phone' => '3105559988',
        'credit_limit' => 2000000,
        'current_balance' => 0,
    ]);

    $product = Product::factory()->create([
        'name' => 'TENIS DOMICILIO',
        'barcode' => '7709998887771',
        'sale_price' => 360000,
        'cost_price' => 180000,
        'stock' => 4,
    ]);

    // 1. Vista POS Móvil accesible y con escáner de cámara trasera + valor manual + compatibilidad iOS/Android
    $this->get(route('pos.mobile'))
        ->assertOk()
        ->assertSee('viewport-fit=cover')
        ->assertSee('apple-mobile-web-app-capable')
        ->assertSee('mobile-web-app-capable')
        ->assertSee('POS MÓVIL')
        ->assertSee('mposCameraReader')
        ->assertSee('Activar Cámara')
        ->assertSee('mposManualTotalInput')
        ->assertSee('TENIS DOMICILIO')
        ->assertSee('Cliente Domicilio Móvil');

    // 2. Vista POS escritorio enlaza a POS Móvil sin regresión y muestra barra inferior móvil
    $this->get(route('pos.index'))
        ->assertOk()
        ->assertSee('mobile-bottom-nav')
        ->assertSee(route('pos.mobile'));

    // 3. Checkout desde POS Móvil omite impresión térmica física y retorna enlace de comprobante por WhatsApp
    $response = $this->postJson(route('pos.store'), [
        'source' => 'mobile',
        'customer_id' => $customer->id,
        'sale_type' => 'credit',
        'payment_method' => 'cash',
        'discount_amount' => 0,
        'amount_paid' => 60000,
        'installments_count' => 2,
        'billing_frequency' => 'biweekly',
        'first_due_date' => '2027-01-15',
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 360000],
        ],
    ])->assertOk();

    $response->assertJsonPath('source', 'mobile')
        ->assertJsonPath('open_cash_drawer', false)
        ->assertJsonPath('printer.skipped', true)
        ->assertJsonPath('whatsapp_phone', '573105559988');

    $whatsappUrl = (string) $response->json('whatsapp_url');
    $whatsappMessage = (string) $response->json('whatsapp_message');
    $invoiceNumber = (string) $response->json('sale.invoice_number');

    expect($whatsappUrl)->toStartWith('https://wa.me/573105559988?text=')
        ->and($whatsappMessage)->toContain($invoiceNumber)
        ->and($whatsappMessage)->toContain('TENIS DOMICILIO')
        ->and($whatsappMessage)->toContain('$360.000')
        ->and($whatsappMessage)->toContain('$300.000')
        ->and($whatsappMessage)->toContain('15/01/2027')
        ->and($whatsappMessage)->toContain('30/01/2027')
        ->and($product->fresh()->stock)->toBe(3);
});

test('supabase export command generates valid postgresql inserts with boolean casting and sequence resets', function () {
    $customer = Customer::factory()->create([
        'name' => "Cliente O'Connor",
        'is_active' => true,
    ]);

    $product = Product::factory()->create([
        'name' => 'CHAQUETA SUPABASE',
        'is_active' => true,
        'is_on_promotion' => false,
        'track_inventory' => true,
    ]);

    $outputPath = storage_path('app/test_supabase_export.sql');
    @unlink($outputPath);

    $this->artisan('supabase:export-sql', ['--output' => $outputPath])
        ->assertSuccessful();

    expect(file_exists($outputPath))->toBeTrue();
    $sql = (string) file_get_contents($outputPath);

    expect($sql)->toContain('BEGIN;')
        ->and($sql)->toContain('INSERT INTO "public"."customers"')
        ->and($sql)->toContain("Cliente O''Connor")
        ->and($sql)->toContain('TRUE')
        ->and($sql)->toContain('FALSE')
        ->and($sql)->toContain('ON CONFLICT ("id") DO NOTHING;')
        ->and($sql)->toContain("pg_get_serial_sequence('public.customers', 'id')")
        ->and($sql)->toContain("pg_get_serial_sequence('public.products', 'id')")
        ->and($sql)->toContain('COMMIT;');

    @unlink($outputPath);
});
