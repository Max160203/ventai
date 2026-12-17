<?php

namespace App\Services;

use App\Enums\TipoIntencionChatbot;
use App\Models\ConversacionIa;
use App\Models\Usuario;
use App\Services\Chatbot\IntencionChatbot;
use App\Services\Chatbot\InterpreteIntencion;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ChatbotService
{
    private const FUENTE_PRODUCTOS = 'inventia.vw_producto_busqueda';

    private const FUENTE_STOCK = 'inventia.vw_stock_sucursal';

    private const FUENTE_ALERTAS = 'inventia.vw_alertas_stock';

    public function __construct(
        private readonly SucursalScopeService $sucursales,
        private readonly InterpreteIntencion $interprete,
    ) {}

    public function consultar(Usuario $usuario, array $datos): array
    {
        $idSucursal = $this->sucursales->resolver($usuario, null, true);
        $mensaje = $datos['mensaje'];
        $intencion = $this->interprete->interpretar($mensaje);
        [$respuesta, $fuentes] = $this->resolverIntencion($intencion, $idSucursal);

        $idConversacion = DB::transaction(function () use ($usuario, $datos, $mensaje, $respuesta, $fuentes): int {
            $conversacion = $this->obtenerConversacion($usuario, $datos['id_conversacion'] ?? null);
            $conversacion->mensajes()->create([
                'emisor' => 'USUARIO',
                'contenido' => $mensaje,
                'fecha' => now(),
            ]);
            $conversacion->mensajes()->create([
                'emisor' => 'ASISTENTE',
                'contenido' => $respuesta,
                'fecha' => now(),
                'fuentes_consultadas' => json_encode(
                    $fuentes,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
                ),
            ]);

            return (int) $conversacion->id_conversacion;
        });

        return [
            'id_conversacion' => $idConversacion,
            'respuesta' => $respuesta,
            'fuentes_consultadas' => $fuentes,
        ];
    }

    private function resolverIntencion(IntencionChatbot $intencion, ?int $idSucursal): array
    {
        return match ($intencion->tipo) {
            TipoIntencionChatbot::STOCK_PRODUCTO => $this->responderStockProducto(
                $intencion->terminoProducto,
                $idSucursal,
            ),
            TipoIntencionChatbot::DISPONIBILIDAD_SUCURSAL => $this->responderDisponibilidad(
                $intencion->terminoProducto,
                $idSucursal,
            ),
            TipoIntencionChatbot::PRODUCTOS_BAJO_MINIMO => $this->responderProductosBajoMinimo($idSucursal),
            TipoIntencionChatbot::NO_RECONOCIDA => [
                'Puedo consultar el stock de un producto, las sucursales donde está disponible y los productos bajo el mínimo.',
                [],
            ],
        };
    }

    private function responderStockProducto(?string $termino, ?int $idSucursal): array
    {
        if ($termino === null) {
            return ['Indica el nombre o código del producto que quieres consultar.', []];
        }

        $productos = $this->buscarProductos($termino);
        if ($productos === []) {
            return ['No encontré un producto activo que coincida. Prueba con su código o nombre.', [self::FUENTE_PRODUCTOS]];
        }

        if (count($productos) > 1) {
            return [
                'Encontré varios productos. Especifica el código o el nombre completo: '.$this->listarProductos($productos),
                [self::FUENTE_PRODUCTOS],
            ];
        }

        $producto = $productos[0];
        $consulta = $this->conexionSoloLectura()
            ->table(self::FUENTE_STOCK)
            ->where('id_producto', $producto->id_producto)
            ->when($idSucursal !== null, fn (Builder $builder) => $builder->where('id_sucursal', $idSucursal))
            ->orderBy('sucursal')
            ->orderBy('almacen')
            ->get(['sucursal', 'almacen', 'cantidad', 'unidad_medida']);

        if ($consulta->isEmpty()) {
            return [
                "No hay almacenes activos con existencias configuradas para {$producto->nombre} dentro de tu alcance.",
                [self::FUENTE_PRODUCTOS, self::FUENTE_STOCK],
            ];
        }

        $lineas = $consulta->map(
            fn (object $fila): string => "{$fila->sucursal} / {$fila->almacen}: {$fila->cantidad} {$fila->unidad_medida}"
        )->implode("\n");

        return [
            "Stock de {$producto->codigo} — {$producto->nombre}:\n{$lineas}",
            [self::FUENTE_PRODUCTOS, self::FUENTE_STOCK],
        ];
    }

    private function responderDisponibilidad(?string $termino, ?int $idSucursal): array
    {
        if ($termino === null) {
            return ['Indica el nombre o código del producto para buscar en qué sucursales está disponible.', []];
        }

        $productos = $this->buscarProductos($termino);
        if ($productos === []) {
            return ['No encontré un producto activo que coincida. Prueba con su código o nombre.', [self::FUENTE_PRODUCTOS]];
        }

        if (count($productos) > 1) {
            return [
                'Encontré varios productos. Especifica el código o el nombre completo: '.$this->listarProductos($productos),
                [self::FUENTE_PRODUCTOS],
            ];
        }

        $producto = $productos[0];
        $consulta = $this->conexionSoloLectura()
            ->table(self::FUENTE_STOCK)
            ->where('id_producto', $producto->id_producto)
            ->where('cantidad', '>', 0)
            ->when($idSucursal !== null, fn (Builder $builder) => $builder->where('id_sucursal', $idSucursal))
            ->select(['id_sucursal', 'sucursal'])
            ->selectRaw('SUM(cantidad) AS cantidad_disponible')
            ->groupBy('id_sucursal', 'sucursal')
            ->orderBy('sucursal')
            ->get();

        if ($consulta->isEmpty()) {
            return [
                "No encontré disponibilidad de {$producto->nombre} en las sucursales de tu alcance.",
                [self::FUENTE_PRODUCTOS, self::FUENTE_STOCK],
            ];
        }

        $lineas = $consulta->map(
            fn (object $fila): string => "{$fila->sucursal}: {$fila->cantidad_disponible}"
        )->implode("\n");

        return [
            "Disponibilidad de {$producto->codigo} — {$producto->nombre}:\n{$lineas}",
            [self::FUENTE_PRODUCTOS, self::FUENTE_STOCK],
        ];
    }

    private function responderProductosBajoMinimo(?int $idSucursal): array
    {
        $consulta = $this->conexionSoloLectura()
            ->table(self::FUENTE_ALERTAS)
            ->when($idSucursal !== null, fn (Builder $builder) => $builder->where('id_sucursal', $idSucursal));
        $total = (clone $consulta)->count();
        $filas = $consulta
            ->orderBy('sucursal')
            ->orderBy('producto')
            ->orderBy('almacen')
            ->limit(100)
            ->get(['sucursal', 'almacen', 'codigo_producto', 'producto', 'cantidad', 'stock_minimo_efectivo']);

        if ($filas->isEmpty()) {
            return ['No hay productos por debajo del stock mínimo en las sucursales de tu alcance.', [self::FUENTE_ALERTAS]];
        }

        $lineas = $filas->map(
            fn (object $fila): string => "{$fila->sucursal} / {$fila->almacen}: {$fila->codigo_producto} — {$fila->producto} ({$fila->cantidad} de mínimo {$fila->stock_minimo_efectivo})"
        )->implode("\n");
        $sufijo = $total > $filas->count() ? "\nMostrando {$filas->count()} de {$total} resultados." : '';

        return ["Productos bajo el mínimo:\n{$lineas}{$sufijo}", [self::FUENTE_ALERTAS]];
    }

    private function buscarProductos(string $termino): array
    {
        $conexion = $this->conexionSoloLectura();
        $columnas = ['id_producto', 'codigo', 'nombre', 'descripcion', 'unidad_medida', 'categoria'];

        $exacto = $conexion->table(self::FUENTE_PRODUCTOS)
            ->where('codigo', 'ilike', $termino)
            ->first($columnas);

        if ($exacto !== null) {
            return [$exacto];
        }

        return $conexion->table(self::FUENTE_PRODUCTOS)
            ->where(function (Builder $consulta) use ($termino): void {
                $consulta->where('codigo', 'ilike', "%{$termino}%")
                    ->orWhere('nombre', 'ilike', "%{$termino}%");
            })
            ->orderBy('nombre')
            ->limit(6)
            ->get($columnas)
            ->all();
    }

    private function listarProductos(array $productos): string
    {
        return collect($productos)
            ->map(fn (object $producto): string => "{$producto->codigo} — {$producto->nombre}")
            ->implode('; ');
    }

    private function obtenerConversacion(Usuario $usuario, ?int $idConversacion): ConversacionIa
    {
        if ($idConversacion !== null) {
            $conversacion = ConversacionIa::query()
                ->where('id_usuario', $usuario->id_usuario)
                ->findOrFail($idConversacion);

            if ($conversacion->estado !== 'ABIERTA') {
                throw ValidationException::withMessages([
                    'id_conversacion' => 'La conversación está cerrada y no acepta nuevos mensajes.',
                ]);
            }

            return $conversacion;
        }

        return ConversacionIa::query()->create([
            'id_usuario' => $usuario->id_usuario,
            'fecha_inicio' => now(),
            'estado' => 'ABIERTA',
        ]);
    }

    private function conexionSoloLectura(): Connection
    {
        $usuario = config('database.connections.pgsql_readonly.username');
        $contrasena = config('database.connections.pgsql_readonly.password');

        if (! is_string($usuario) || trim($usuario) === ''
            || ! is_string($contrasena) || $contrasena === '') {
            throw new RuntimeException(
                'Configura DB_READONLY_USERNAME y DB_READONLY_PASSWORD para habilitar las consultas del chatbot.'
            );
        }

        return DB::connection('pgsql_readonly');
    }
}
