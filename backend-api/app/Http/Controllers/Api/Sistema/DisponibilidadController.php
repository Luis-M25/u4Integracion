<?php

namespace App\Http\Controllers\Api\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sondas para el balanceador y el orquestador (práctica 4.4, guías G06 y G07).
 *
 *  - live:  el proceso PHP está vivo y atiende peticiones. No toca dependencias,
 *           así un fallo de PostgreSQL no hace que se reinicie una instancia sana.
 *  - ready: la instancia puede atender tráfico real porque llega a la base de datos.
 *           Si no, responde 503 con Retry-After para que el cliente reintente.
 */
class DisponibilidadController extends Controller
{
    public function vivo(): JsonResponse
    {
        return response()->json([
            'vivo' => true,
            'instancia' => config('app.instancia'),
        ]);
    }

    public function listo(): JsonResponse
    {
        $inicio = microtime(true);

        try {
            DB::select('select 1');
        } catch (Throwable $e) {
            Log::warning('Readiness: la base de datos no responde; la instancia no está lista', [
                'error' => class_basename($e),
            ]);

            return response()->json([
                'listo' => false,
                'instancia' => config('app.instancia'),
                'motivo' => 'base_datos',
            ], 503, ['Retry-After' => '5']);
        }

        return response()->json([
            'listo' => true,
            'instancia' => config('app.instancia'),
            'base_datos_ms' => (int) round((microtime(true) - $inicio) * 1000),
        ]);
    }
}
