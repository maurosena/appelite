<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datos Comerciales del Almacén para Tirilla POS 80mm
    |--------------------------------------------------------------------------
    */

    'store' => [
        'name' => env('POS_STORE_NAME', 'ELITE'),
        'tagline' => env('POS_STORE_TAGLINE', 'DIESEL • HUGO BOSS • OAKLEY • SNEAKERS'),
        'address' => env('POS_STORE_ADDRESS', 'Local Principal — Chipre'),
        'footer_message' => env('POS_STORE_FOOTER', '¡Gracias por tu compra! Prendas y accesorios 100% originales.'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Lector Omnidireccional de Escritorio 1D/2D — YHDAA Model: YHD-9300D
    |--------------------------------------------------------------------------
    |
    | Especificaciones de placa:
    | - Marca: YHDAA
    | - Modelo: YHD-9300D (S/N: 9324080038)
    | - Tipo: Desktop Omnidirectional Hands-Free 1D / 2D / QR CMOS Imager
    | - Interfaz: USB HID Keyboard Emulation (Plug & Play) / USB Virtual COM
    | - Velocidad de ráfaga HID: ~5ms a 35ms entre caracteres + sufijo CR/LF (Enter)
    |
    */

    'scanner' => [
        'enabled' => (bool) env('POS_SCANNER_ENABLED', true),
        'brand' => env('POS_SCANNER_BRAND', 'YHDAA'),
        'model' => env('POS_SCANNER_MODEL', 'YHD-9300D'),
        'serial_number' => env('POS_SCANNER_SERIAL', '9324080038'),
        'interface' => env('POS_SCANNER_INTERFACE', 'USB'),
        'type' => 'Omnidireccional 1D/2D Hands-Free',

        // Tiempo máximo (ms) entre pulsaciones para distinguir el escáner YHD-9300D de la escritura humana
        'max_keystroke_delay_ms' => (int) env('POS_SCANNER_KEYSTROKE_DELAY_MS', 55),

        // Longitud mínima de código de barras válido (EAN-8, EAN-13, UPC-A, Code128, SKU)
        'min_length' => (int) env('POS_SCANNER_MIN_LENGTH', 4),

        // Tiempo de protección (ms) contra doble lectura accidental al dejar el producto frente al lente
        'continuous_debounce_ms' => (int) env('POS_SCANNER_DEBOUNCE_MS', 450),

        // Emitir sonido de confirmación en pantalla Touch al agregar al carrito
        'audio_beep' => (bool) env('POS_SCANNER_AUDIO_BEEP', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Impresora Térmica de Recibos — Model: T80A (80mm / USB / ESC/POS)
    |--------------------------------------------------------------------------
    */

    'printer' => [
        'enabled' => (bool) env('POS_PRINTER_ENABLED', true),
        'model' => env('POS_PRINTER_MODEL', 'T80A'),
        'serial_number' => env('POS_PRINTER_SERIAL', 'T80A-BU2306020566'),
        'paper_width_mm' => (int) env('POS_PRINTER_PAPER_WIDTH', 80),
        'columns' => (int) env('POS_PRINTER_COLUMNS', 48),
        'print_speed' => '160mm/s',
        'interface' => env('POS_PRINTER_INTERFACE', 'USB'),
        'command_support' => 'ESC/POS',
        'share_name' => env('POS_PRINTER_SHARE_NAME', 'T80A'),
        'auto_print_receipt' => (bool) env('POS_PRINTER_AUTO_PRINT', true),
        'auto_cut' => (bool) env('POS_PRINTER_AUTO_CUT', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cajón Monedero — Audiotek mkz-cajondineneg (12 Vcc / Conector RJ11)
    | Conectado al puerto DK de la impresora térmica T80A
    |--------------------------------------------------------------------------
    */

    'cash_drawer' => [
        'enabled' => (bool) env('CASH_DRAWER_ENABLED', true),
        'brand' => env('CASH_DRAWER_BRAND', 'Audiotek'),
        'model' => env('CASH_DRAWER_MODEL', 'mkz-cajondineneg'),
        'voltage' => '12Vdc (Conectado a DK T80A)',
        'interface' => 'RJ11',
        'connection_mode' => env('CASH_DRAWER_CONNECTION', 'printer_share'),
        'printer_name' => env('CASH_DRAWER_PRINTER_NAME', env('POS_PRINTER_SHARE_NAME', 'T80A')),
        'network_ip' => env('CASH_DRAWER_NETWORK_IP', '192.168.1.200'),
        'network_port' => (int) env('CASH_DRAWER_NETWORK_PORT', 9100),
        'serial_port' => env('CASH_DRAWER_SERIAL_PORT', 'COM3'),
        'serial_baud' => (int) env('CASH_DRAWER_SERIAL_BAUD', 9600),
        'pin' => env('CASH_DRAWER_PIN', 'both'),
        'pulse_on_time' => (int) env('CASH_DRAWER_PULSE_ON', 10),
        'pulse_off_time' => (int) env('CASH_DRAWER_PULSE_OFF', 250),
        'auto_open_on_cash' => (bool) env('CASH_DRAWER_AUTO_OPEN', true),
    ],

];
