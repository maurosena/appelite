<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExportMySqlToSupabaseSql extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'supabase:export-sql
        {--output= : Ruta destino del archivo SQL para importar en Supabase (PostgreSQL)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Exporta los datos actuales de la base de datos local a un script SQL compatible con PostgreSQL (Supabase), respetando llaves foráneas, booleanos y secuencias.';

    /**
     * Orden topológico estricto respetando llaves foráneas.
     *
     * @var list<string>
     */
    protected array $tablesInOrder = [
        'users',
        'categories',
        'brands',
        'suppliers',
        'customers',
        'products',
        'product_variants',
        'promotions',
        'cash_register_sessions',
        'sales',
        'sale_items',
        'credit_accounts',
        'credit_installments',
        'payments',
        'inventory_movements',
    ];

    /**
     * Columnas booleanas en el esquema Laravel que PostgreSQL exige como TRUE / FALSE.
     *
     * @var list<string>
     */
    protected array $booleanColumns = [
        'is_active',
        'has_variants',
        'track_inventory',
        'is_on_promotion',
    ];

    public function handle(): int
    {
        $outputPath = (string) ($this->option('output') ?: storage_path('app/supabase_data_migration.sql'));
        $directory = dirname($outputPath);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($outputPath, 'wb');
        if (! $handle) {
            $this->error("No se pudo crear el archivo de salida: {$outputPath}");

            return self::FAILURE;
        }

        fwrite($handle, "-- ============================================================\n");
        fwrite($handle, "-- ELITE — Migración de Datos MySQL -> Supabase (PostgreSQL)\n");
        fwrite($handle, '-- Generado: '.now()->toDateTimeString()."\n");
        fwrite($handle, "-- Ejecutar DESPUÉS de correr `php artisan migrate --force` en Supabase.\n");
        fwrite($handle, "-- ============================================================\n\n");
        fwrite($handle, "BEGIN;\n\n");

        $totalExportedRows = 0;

        foreach ($this->tablesInOrder as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->orderBy('id')->get();
            if ($rows->isEmpty()) {
                continue;
            }

            $columns = array_keys((array) $rows->first());
            $quotedColumns = implode(', ', array_map(fn (string $col): string => '"'.$col.'"', $columns));

            fwrite($handle, "-- Tabla: {$table} ({$rows->count()} registros)\n");

            foreach ($rows as $row) {
                $rowArray = (array) $row;
                $formattedValues = [];

                foreach ($columns as $col) {
                    $formattedValues[] = $this->formatPostgresValue($col, $rowArray[$col] ?? null);
                }

                $valuesSql = implode(', ', $formattedValues);
                fwrite($handle, "INSERT INTO \"public\".\"{$table}\" ({$quotedColumns}) VALUES ({$valuesSql}) ON CONFLICT (\"id\") DO NOTHING;\n");
                $totalExportedRows++;
            }

            fwrite($handle, "SELECT setval(pg_get_serial_sequence('public.{$table}', 'id'), COALESCE((SELECT MAX(\"id\") FROM \"public\".\"{$table}\"), 1), true);\n\n");
            $this->line("  ✔ {$table}: {$rows->count()} registro(s)");
        }

        fwrite($handle, "COMMIT;\n");
        fclose($handle);

        $this->info("Exportación completada: {$totalExportedRows} registros guardados en {$outputPath}");

        return self::SUCCESS;
    }

    protected function formatPostgresValue(string $column, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (in_array($column, $this->booleanColumns, true)) {
            return ((bool) $value) ? 'TRUE' : 'FALSE';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $str = (string) $value;

        if (str_contains($str, '\\') || str_contains($str, "\n") || str_contains($str, "\r")) {
            $escaped = str_replace(
                ['\\', "'", "\r", "\n"],
                ['\\\\', "''", '\\r', '\\n'],
                $str
            );

            return "E'{$escaped}'";
        }

        return "'".str_replace("'", "''", $str)."'";
    }
}
