<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PDOException;
use Tests\TestCase;

/**
 * Hallazgo de la práctica 4.4 (G06): con PostgreSQL detenido, el login respondía 500.
 * DB::transaction() abre la conexión en beginTransaction() y, si falla, Laravel lanza
 * el PDOException original, sin envolverlo en QueryException.
 */
class ConexionBaseDatosTest extends TestCase
{
    public function test_un_pdoexception_de_conexion_sin_envolver_tambien_responde_503(): void
    {
        // Mensaje tal como aparece en el registro del backend cuando PostgreSQL está detenido.
        Route::post('/api/_prueba/transaccion-sin-bd', function () {
            throw new PDOException('SQLSTATE[08006] [7] connection to server at "172.30.3.40", port 5432 failed: timeout expired', 7);
        });

        $this->postJson('/api/_prueba/transaccion-sin-bd')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '30')
            ->assertJsonPath('message', 'La base de datos no está disponible en este momento. Intenta nuevamente en unos minutos.');
    }

    public function test_otros_errores_de_pdo_no_se_disfrazan_de_503(): void
    {
        Route::get('/api/_prueba/clave-duplicada', function () {
            throw new PDOException('SQLSTATE[23505]: Unique violation: duplicate key value', 23505);
        });

        $this->getJson('/api/_prueba/clave-duplicada')->assertStatus(500);
    }
}
