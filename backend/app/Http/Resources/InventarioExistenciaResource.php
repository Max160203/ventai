<?php

namespace App\Http\Resources;

use App\Models\InventarioExistencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventarioExistencia */
class InventarioExistenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $minimoAlmacen = (string) $this->stock_minimo;
        $minimoGeneral = (string) $this->producto->stock_minimo_general;
        $minimoEfectivo = bccomp($minimoAlmacen, '0', 3) > 0 ? $minimoAlmacen : $minimoGeneral;

        return [
            'id_existencia' => $this->id_existencia,
            'id_sucursal' => $this->almacen->id_sucursal,
            'id_almacen' => $this->id_almacen,
            'almacen' => $this->almacen->nombre,
            'id_producto' => $this->id_producto,
            'codigo_producto' => $this->producto->codigo,
            'producto' => $this->producto->nombre,
            'unidad_medida' => $this->producto->unidad_medida,
            'cantidad' => $this->cantidad,
            'stock_minimo' => $this->stock_minimo,
            'stock_minimo_general' => $this->producto->stock_minimo_general,
            'stock_minimo_efectivo' => $minimoEfectivo,
            'stock_bajo' => bccomp((string) $this->cantidad, $minimoEfectivo, 3) < 0,
            'actualizado_en' => $this->actualizado_en,
        ];
    }
}
