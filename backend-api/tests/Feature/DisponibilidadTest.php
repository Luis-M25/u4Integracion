<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Sondas live/ready (práctica 4.4). La diferencia que importa: si cae la base de
 * datos, la instancia sigue viva (no hay que reiniciarla) pero deja de estar lista.
 */
class DisponibilidadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.instancia' => 'instancia-ci']);
    }

    private function apagarBaseDeDatos(): void
    {
        config(['database.connections.sqlite.database' => '/ruta/que/no/existe/clinica.sqlite']);
        app('db')->purge('sqlite');
    }

    public function test_live_y_ready_responden_200_con_la_base_disponible(): void
    {
        $this->getJson('/api/live')
            ->assertOk()
            ->assertExactJson(['vivo' => true, 'instancia' => 'instancia-ci']);

        $this->getJson('/api/ready')
            ->assertOk()
            ->assertJsonPath('listo', true)
            ->assertJsonStructure(['listo', 'instancia', 'base_datos_ms']);
    }

    public function test_sin_base_de_datos_la_instancia_sigue_viva_pero_no_lista(): void
    {
        $this->apagarBaseDeDatos();

        $this->getJson('/api/live')->assertOk()->assertJsonPath('vivo', true);

        $this->getJson('/api/ready')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '5')
            ->assertExactJson(['listo' => false, 'instancia' => 'instancia-ci', 'motivo' => 'base_datos']);
    }

    public function test_las_sondas_conservan_el_id_de_correlacion(): void
    {
        $this->getJson('/api/ready', ['X-Request-ID' => 'g06-prueba-01'])
            ->assertHeader('X-Request-ID', 'g06-prueba-01')
            ->assertHeader('X-Backend-Instance', 'instancia-ci');
    }
}
