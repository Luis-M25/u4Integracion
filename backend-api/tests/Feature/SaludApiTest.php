<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Contrato de GET /api/health (práctica 4.2).
 *
 * El balanceador NGINX, el HEALTHCHECK de Docker y el pipeline de GitHub Actions
 * consultan este endpoint sin token, así que debe ser público y responder un JSON
 * estable. Si alguien lo protege o cambia su forma, el pipeline lo detecta.
 */
class SaludApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.instancia' => 'instancia-ci', 'filesystems.disks.ftp.host' => null]);
    }

    public function test_health_es_publico_y_no_pide_token(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertHeader('X-Backend-Instance', 'instancia-ci');
    }

    public function test_health_devuelve_el_contrato_json_esperado(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonStructure([
                'estado',
                'instancia',
                'fecha',
                'servicios' => ['base_datos' => ['estado'], 'archivos' => ['estado']],
            ])
            ->assertJsonPath('estado', 'ok')
            ->assertJsonPath('instancia', 'instancia-ci')
            ->assertJsonPath('servicios.base_datos.estado', 'ok');
    }
}
