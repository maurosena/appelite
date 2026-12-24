<?php

/**
 * Punto de entrada Serverless de Laravel para Vercel (vercel-php).
 * Redirige cachés y vistas compiladas a /tmp porque el sistema de archivos de Vercel es de solo lectura.
 */
foreach ([
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/storage/app/public',
    '/tmp/views',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__.'/../public/index.php';
