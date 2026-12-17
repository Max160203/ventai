<?php

namespace Tests\Feature;

use Tests\TestCase;

class TransferenciaEndpointTest extends TestCase
{
    public function test_todas_las_rutas_de_transferencia_requieren_autenticacion(): void
    {
        $this->getJson('/api/transferencias')->assertUnauthorized();
        $this->getJson('/api/transferencias/opciones')->assertUnauthorized();
        $this->postJson('/api/transferencias', [])->assertUnauthorized();
        $this->getJson('/api/transferencias/1')->assertUnauthorized();
        $this->patchJson('/api/transferencias/1/autorizar', [])->assertUnauthorized();
        $this->patchJson('/api/transferencias/1/despachar', [])->assertUnauthorized();
        $this->patchJson('/api/transferencias/1/recibir', [])->assertUnauthorized();
        $this->patchJson('/api/transferencias/1/rechazar', [])->assertUnauthorized();
        $this->patchJson('/api/transferencias/1/cancelar', [])->assertUnauthorized();
    }
}
