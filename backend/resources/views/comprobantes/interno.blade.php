<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tipoDocumento }} {{ $documento->numero }} - InventIA</title>
    <style>
        body { color: #172033; font: 14px Arial, sans-serif; margin: 32px auto; max-width: 760px; padding: 0 24px; }
        header, .fila { display: flex; justify-content: space-between; gap: 24px; }
        header { border-bottom: 2px solid #172033; margin-bottom: 24px; padding-bottom: 16px; }
        h1, p { margin: 0 0 8px; }
        h1 { font-size: 24px; }
        .subtle { color: #586174; }
        table { border-collapse: collapse; margin: 24px 0; width: 100%; }
        th, td { border-bottom: 1px solid #d6dae2; padding: 10px 8px; text-align: left; }
        th:last-child, td:last-child, .importe { text-align: right; }
        .total { border-top: 2px solid #172033; font-size: 18px; font-weight: bold; padding-top: 12px; text-align: right; }
        .aviso { border: 1px solid #c57d11; color: #8a4c00; font-weight: bold; margin-top: 28px; padding: 12px; text-align: center; }
        @media print { body { margin: 0; max-width: none; } }
    </style>
</head>
<body>
    <header>
        <div>
            <h1>InventIA</h1>
            <p class="subtle">Documento interno</p>
        </div>
        <div>
            <h1>{{ $tipoDocumento }} {{ $documento->numero }}</h1>
            <p>Fecha: {{ $documento->fecha?->format('d/m/Y H:i') }}</p>
            <p>Estado: {{ $documento->estado }}</p>
        </div>
    </header>

    <div class="fila">
        <p><strong>Sucursal:</strong> {{ $documento->sucursal?->nombre ?? $documento->id_sucursal }}</p>
        <p><strong>{{ $tipoDocumento === 'Venta' ? 'Cliente' : 'Proveedor' }}:</strong> {{ $tercero }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>{{ $tipoDocumento === 'Venta' ? 'Precio unitario' : 'Costo unitario' }}</th>
                @if ($tipoDocumento === 'Venta')
                    <th>Descuento</th>
                @endif
                <th>Subtotal (Bs)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($detalles as $detalle)
                <tr>
                    <td>{{ $detalle->producto?->nombre ?? 'Producto '.$detalle->id_producto }}</td>
                    <td>{{ $detalle->cantidad }}</td>
                    <td>Bs {{ number_format((float) ($detalle->precio_unitario ?? $detalle->costo_unitario), 2, ',', '.') }}</td>
                    @if ($tipoDocumento === 'Venta')
                        <td>Bs {{ number_format((float) $detalle->descuento, 2, ',', '.') }}</td>
                    @endif
                    <td>Bs {{ number_format((float) $detalle->subtotal, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="total">Total: Bs {{ number_format((float) $documento->total, 2, ',', '.') }}</p>
    <div class="aviso">Documento interno sin valor fiscal</div>
</body>
</html>
