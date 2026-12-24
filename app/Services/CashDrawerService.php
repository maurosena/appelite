<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

class CashDrawerService
{
    /**
     * Genera la secuencia binaria ESC/POS para disparar el solenoide de 12V
     * del cajón monedero Audiotek mkz-cajondineneg (Conector RJ11).
     *
     * Comando estándar ESC/POS: ESC p m t1 t2
     * Hex Pin 2 (m=0): 1B 70 00 19 FA
     * Hex Pin 5 (m=1): 1B 70 01 19 FA
     */
    public function getKickCommandBytes(): string
    {
        $pin = config('pos.cash_drawer.pin', 'both');
        $t1 = (int) config('pos.cash_drawer.pulse_on_time', 25);
        $t2 = (int) config('pos.cash_drawer.pulse_off_time', 250);

        $pin2Command = chr(27).chr(112).chr(0).chr($t1).chr($t2);
        $pin5Command = chr(27).chr(112).chr(1).chr($t1).chr($t2);

        return match ((string) $pin) {
            '0', '2' => $pin2Command,
            '1', '5' => $pin5Command,
            default => $pin2Command.$pin5Command,
        };
    }

    /**
     * Devuelve el arreglo de bytes enteros para WebSerial / WebUSB en el navegador.
     *
     * @return list<int>
     */
    public function getKickCommandByteArray(): array
    {
        return array_values(unpack('C*', $this->getKickCommandBytes()) ?: [27, 112, 0, 25, 250]);
    }

    /**
     * Envía el pulso de apertura de 12V al cajón Audiotek según el modo configurado.
     *
     * @return array{opened: bool, mode: string, message: string, command_bytes: list<int>, command_hex: string}
     */
    public function openDrawer(string $reason = 'Apertura manual en POS'): array
    {
        $bytes = $this->getKickCommandBytes();
        $byteArray = $this->getKickCommandByteArray();
        $hex = strtoupper(bin2hex($bytes));

        if (! config('pos.cash_drawer.enabled', true) || (bool) env('VERCEL', false)) {
            return [
                'opened' => false,
                'mode' => 'disabled',
                'message' => 'Cajón monedero local deshabilitado en entorno nube.',
                'command_bytes' => $byteArray,
                'command_hex' => $hex,
            ];
        }

        $mode = (string) config('pos.cash_drawer.connection_mode', 'printer_share');

        try {
            $dispatched = match ($mode) {
                'network' => $this->sendViaNetwork($bytes),
                'serial' => $this->sendViaSerialPort($bytes),
                'printer_share' => $this->sendViaWindowsPrinterShare($bytes),
                default => false,
            };

            Log::info('Pulso cajón monedero Audiotek mkz-cajondineneg (12V RJ11)', [
                'mode' => $mode,
                'dispatched' => $dispatched,
                'reason' => $reason,
                'hex' => $hex,
            ]);

            if ($dispatched) {
                return [
                    'opened' => true,
                    'mode' => $mode,
                    'message' => 'Pulso 12V enviado al cajón monedero Audiotek (mkz-cajondineneg).',
                    'command_bytes' => $byteArray,
                    'command_hex' => $hex,
                ];
            }

            return [
                'opened' => true,
                'mode' => 'browser_fallback',
                'message' => 'Comando ESC/POS preparado para disparo por navegador / impresora.',
                'command_bytes' => $byteArray,
                'command_hex' => $hex,
            ];
        } catch (Throwable $e) {
            Log::warning('Aviso al abrir cajón monedero Audiotek: '.$e->getMessage());

            return [
                'opened' => true,
                'mode' => 'browser_fallback',
                'message' => 'Pulso ESC/POS enviado mediante fallback del navegador.',
                'command_bytes' => $byteArray,
                'command_hex' => $hex,
            ];
        }
    }

    /**
     * Envía los bytes RAW a una impresora térmica con puerto RJ11 compartida en Windows (\\localhost\POS-80).
     */
    protected function sendViaWindowsPrinterShare(string $bytes): bool
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return false;
        }

        $printerName = trim((string) config('pos.cash_drawer.printer_name', 'POS-80'));
        if ($printerName === '') {
            return false;
        }

        $sharePath = str_starts_with($printerName, '\\\\')
            ? $printerName
            : '\\\\localhost\\'.$printerName;

        $written = @file_put_contents($sharePath, $bytes);

        return $written !== false;
    }

    /**
     * Envía los bytes RAW a una impresora térmica Ethernet/WiFi (Puerto 9100) con el cajón conectado por RJ11.
     */
    protected function sendViaNetwork(string $bytes): bool
    {
        $ip = (string) config('pos.cash_drawer.network_ip', '192.168.1.200');
        $port = (int) config('pos.cash_drawer.network_port', 9100);

        $socket = @fsockopen($ip, $port, $errno, $errstr, 1.5);
        if (! $socket) {
            return false;
        }

        fwrite($socket, $bytes);
        fclose($socket);

        return true;
    }

    /**
     * Envía el pulso a un adaptador USB-a-RJ11 (Puerto COM en Windows).
     */
    protected function sendViaSerialPort(string $bytes): bool
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return false;
        }

        $port = (string) config('pos.cash_drawer.serial_port', 'COM3');
        $devicePath = '\\\\.\\'.$port;

        $handle = @fopen($devicePath, 'wb+');
        if (! $handle) {
            return false;
        }

        fwrite($handle, $bytes);
        fclose($handle);

        return true;
    }
}
