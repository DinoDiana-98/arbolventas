<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contrato {{ $venta['codigo'] }}</title>
    <style>
        body { color: #1d1d35; font-family: Arial, sans-serif; line-height: 1.5; margin: 48px; }
        h1 { color: #09096d; font-size: 24px; margin-bottom: 4px; }
        h2 { color: #09096d; font-size: 15px; margin-top: 28px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #d9d7e8; padding: 9px; text-align: left; }
        th { color: #66638d; font-size: 11px; text-transform: uppercase; }
        .codigo { color: #66638d; font-size: 12px; }
        .acciones { margin-bottom: 24px; }
        button { background: #09096d; border: 0; border-radius: 6px; color: white; cursor: pointer; padding: 10px 16px; }
        @media print { .acciones { display: none; } body { margin: 20px; } }
    </style>
</head>
<body>
    <div class="acciones"><button type="button" onclick="window.print()">Imprimir / Guardar PDF</button></div>
    <h1>Constancia de venta</h1>
    <p class="codigo">Operacion: {{ $venta['codigo'] }} · Registrada: {{ $venta['registrada_en'] }}</p>
    <h2>Cliente</h2>
    <table>
        <tr><th>Nombre</th><td>{{ $venta['cliente'] }}</td><th>Documento</th><td>{{ $venta['documento'] }}</td></tr>
        <tr><th>Correo</th><td>{{ $venta['correo'] ?: '-' }}</td><th>Telefono</th><td>{{ $venta['telefono'] ?: '-' }}</td></tr>
    </table>
    <h2>Lote</h2>
    <table>
        <tr><th>Codigo</th><td>{{ $lote['id'] }}</td><th>Ubicacion</th><td>{{ $lote['ubicacion'] }}</td></tr>
        <tr><th>Area</th><td>{{ $lote['area'] }} m²</td><th>Precio final</th><td>{{ $lote['moneda'] }} {{ number_format((float) $lote['precioFinal'], 2) }}</td></tr>
    </table>
    <h2>Condiciones</h2>
    <table>
        <tr><th>Tipo de pago</th><td>{{ ucfirst($venta['tipo_pago']) }}</td><th>Monto inicial</th><td>{{ number_format((float) $venta['monto_inicial'], 2) }}</td></tr>
        <tr><th>Cuotas</th><td>{{ $venta['numero_cuotas'] }}</td><th>Tasa anual</th><td>{{ number_format((float) $venta['tasa_anual'], 2) }}%</td></tr>
    </table>
</body>
</html>
