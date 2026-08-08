{{-- Vista independiente para imprimir el comprobante o guardarlo como PDF. --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante {{ $venta['codigo'] }}</title>
    <style>
        :root { color: #15152d; font-family: Arial, sans-serif; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 32px 20px; background: #f2f4fa; }
        .acciones { width: min(100%, 860px); margin: 0 auto 14px; text-align: right; }
        button { padding: 11px 17px; border: 0; border-radius: 8px; background: #09096d; color: #fff; font-size: 13px; font-weight: 700; cursor: pointer; }
        .documento { width: min(100%, 860px); margin: 0 auto; overflow: hidden; border: 1px solid #dfdfed; border-radius: 14px; background: #fff; box-shadow: 0 12px 32px rgba(9, 9, 109, .09); }
        .cabecera { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 28px 32px; border-bottom: 4px solid #f06404; }
        .marca { display: flex; align-items: center; gap: 16px; min-width: 0; }
        .marca img { width: 78px; height: 78px; object-fit: contain; }
        .marca strong { display: block; color: #09096d; font-size: 18px; letter-spacing: .03em; }
        .marca span, .subtitulo { display: block; margin-top: 4px; color: #67658b; font-size: 12px; }
        .tipo-comprobante { flex: none; padding: 11px 14px; border-radius: 9px; background: #f1efff; color: #09096d; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-align: right; text-transform: uppercase; }
        .tipo-comprobante b { display: block; margin-top: 5px; color: #f06404; font-size: 14px; letter-spacing: 0; }
        .contenido { padding: 28px 32px 32px; }
        .resumen { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 26px; padding: 16px; border: 1px solid #e3e1f3; border-radius: 10px; background: #fbfaff; }
        .resumen span { display: block; margin-bottom: 5px; color: #67658b; font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .resumen strong { color: #09096d; font-size: 14px; }
        .resumen .importe strong { color: #f06404; font-size: 18px; }
        h2 { margin: 25px 0 10px; color: #09096d; font-size: 14px; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; overflow: hidden; border: 1px solid #dfdfed; border-radius: 9px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #ecebf4; text-align: left; }
        tr:last-child th, tr:last-child td { border-bottom: 0; }
        th { width: 19%; background: #faf9ff; color: #67658b; font-size: 10px; letter-spacing: .06em; text-transform: uppercase; }
        td { color: #20203f; font-size: 13px; font-weight: 600; }
        .observacion { margin: 0; padding: 13px 15px; border-left: 3px solid #f06404; border-radius: 0 8px 8px 0; background: #fff8f2; color: #595674; font-size: 12px; line-height: 1.55; white-space: pre-line; }
        .pie { margin-top: 28px; padding-top: 15px; border-top: 1px dashed #d9d7e8; color: #777493; font-size: 11px; text-align: center; }
        @media (max-width: 620px) { body { padding: 14px; }.cabecera { align-items: flex-start; flex-direction: column; padding: 22px; }.tipo-comprobante { text-align: left; }.contenido { padding: 22px; }.resumen { grid-template-columns: 1fr; }.marca img { width: 62px; height: 62px; } th, td { padding: 9px; } }
        @media print { @page { margin: 13mm; } body { padding: 0; background: #fff; }.acciones { display: none; }.documento { width: 100%; border: 0; border-radius: 0; box-shadow: none; }.cabecera { padding: 0 0 18px; }.contenido { padding: 22px 0 0; } }
    </style>
</head>
<body>
    <div class="acciones"><button type="button" onclick="window.print()">Imprimir / Guardar PDF</button></div>

    <article class="documento">
        <header class="cabecera">
            <div class="marca">
                {{-- El logo se carga desde public para que también aparezca al imprimir. --}}
                <img src="{{ asset('images/logo-light.png') }}" alt="INMOSOFT">
                <div>
                    <strong>INMOSOFT</strong>
                    <span>Gestión inmobiliaria</span>
                </div>
            </div>
            <div class="tipo-comprobante">
                Comprobante de venta
                <b>{{ $venta['codigo'] }}</b>
            </div>
        </header>

        <main class="contenido">
            <p class="subtitulo">Constancia de la operación registrada el {{ $venta['fecha_venta'] ?? $venta['registrada_en'] }}</p>

            <section class="resumen">
                <div><span>Cliente</span><strong>{{ $venta['cliente'] }}</strong></div>
                <div><span>Distribución</span><strong>{{ $distribucion['id'] }}</strong></div>
                <div class="importe"><span>Total de venta</span><strong>{{ $venta['moneda'] }} {{ number_format((float) $venta['precio_venta'], 2) }}</strong></div>
            </section>

            <h2>Datos del cliente</h2>
            <table>
                <tr><th>Nombre</th><td>{{ $venta['cliente'] }}</td><th>Documento</th><td>{{ $venta['documento'] }}</td></tr>
                <tr><th>Correo</th><td>{{ $venta['correo'] ?: '-' }}</td><th>Teléfono</th><td>{{ $venta['telefono'] ?: '-' }}</td></tr>
            </table>

            <h2>Detalle de la distribución</h2>
            <table>
                <tr><th>Código</th><td>{{ $distribucion['id'] }}</td><th>Ubicación</th><td>{{ $distribucion['ubicacion'] }}</td></tr>
                <tr><th>Área</th><td>{{ $distribucion['area'] }} m²</td><th>Proyecto</th><td>{{ $distribucion['proyecto'] }}</td></tr>
            </table>

            <h2>Condiciones de la venta</h2>
            <table>
                <tr><th>Contrato</th><td>{{ $venta['tipo_contrato'] }}</td><th>Pago</th><td>{{ ucfirst($venta['tipo_pago']) }} · {{ $venta['medio_pago'] }}</td></tr>
                <tr><th>Monto inicial</th><td>{{ $venta['moneda'] }} {{ number_format((float) $venta['monto_inicial'], 2) }}</td><th>Cuotas</th><td>{{ $venta['numero_cuotas'] ?: '-' }}</td></tr>
                <tr><th>Vendedor</th><td>{{ $venta['vendedor'] ?: '-' }}</td><th>Medio de compra</th><td>{{ $venta['medio_compra'] ?? '-' }}</td></tr>
                <tr><th>Descuento</th><td colspan="3">{{ number_format((float) $venta['descuento'], 2) }}%</td></tr>
            </table>

            {{-- Las observaciones solo se imprimen cuando se registraron durante la venta. --}}
            @if(filled($venta['glosa'] ?? null))
                <h2>Observaciones</h2>
                <p class="observacion">{{ $venta['glosa'] }}</p>
            @endif

            <footer class="pie">Documento generado por INMOSOFT · {{ $venta['codigo'] }}</footer>
        </main>
    </article>
</body>
</html>
