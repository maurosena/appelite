<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class UseClientDateTime
{
    /**
     * Sincroniza la zona horaria y la fecha/hora actual de la aplicación con el
     * reloj del equipo cliente enviado por cabeceras, parámetros o cookies.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clientTimezone = $this->resolveClientTimezone($request);
        if ($clientTimezone !== null) {
            config(['app.timezone' => $clientTimezone]);
            date_default_timezone_set($clientTimezone);
        }

        $activeTimezone = (string) config('app.timezone', 'America/Bogota');
        $clientNow = $this->resolveClientDateTime($request, $activeTimezone);
        $appliedTestNow = false;

        if ($clientNow !== null) {
            Carbon::setTestNow($clientNow);
            $appliedTestNow = true;
        }

        try {
            return $next($request);
        } finally {
            if ($appliedTestNow) {
                Carbon::setTestNow();
            }
        }
    }

    protected function resolveClientTimezone(Request $request): ?string
    {
        $candidates = [
            $request->header('X-Client-Timezone'),
            $request->input('client_timezone'),
            $request->cookie('elite_client_tz'),
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }

            $clean = trim(urldecode($candidate));
            if ($clean !== '' && in_array($clean, timezone_identifiers_list(), true)) {
                return $clean;
            }
        }

        return null;
    }

    protected function resolveClientDateTime(Request $request, string $timezone): ?Carbon
    {
        $candidates = [
            $request->header('X-Client-Datetime'),
            $request->input('client_datetime'),
            $request->cookie('elite_client_now'),
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }

            $clean = trim(urldecode($candidate));
            if ($clean === '') {
                continue;
            }

            try {
                return Carbon::parse($clean, $timezone)->setTimezone($timezone);
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }
}
