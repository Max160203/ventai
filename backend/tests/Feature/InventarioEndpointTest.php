<?php

namespace Tests\Feature;

use Tests\TestCase;

class InventarioEndpointTest extends TestCase
{
    public function test_inventario_lectura_y_ajustes_requieren_autenticacion(): void
    {
        $this->getJson('/api/inventario')->assertUnauthorized();
        $this->getJson('/api/inventario/movimientos')->assertUnauthorized();
        $this->postJson('/api/inventario/ajustes', [])->assertUnauthorized();
        $this->getJson('/api/ventas')->assertUnauthorized();
        $this->postJson('/api/ventas', [])->assertUnauthorized();
        $this->getJson('/api/compras')->assertUnauthorized();
        $this->postJson('/api/compras', [])->assertUnauthorized();
        $this->getJson('/api/clientes')->assertUnauthorized();
        $this->getJson('/api/proveedores')->assertUnauthorized();
    }
}
