{{--
    Vista web del contrato de venta.

    En C# Word abría un modelo y reemplazaba APP1APENOM, CUHAPP y otras etiquetas.
    Aquí no dejamos etiquetas dentro del documento: ConstruirDatosDeContrato ya las
    tradujo a datos claros. Por eso el diseño se puede cambiar sin tocar las reglas.

    Importante: esta vista iguala los DATOS del C# usando JSON. Para igualar la
    redacción, páginas y diseño legal exactos todavía se debe entregar el .docx
    que el escritorio obtiene mediante Doc_Fisicos_Pdf_ListarxIdModuloyIdProy.
--}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contrato {{ $datosContrato['venta']['codigo'] }}</title>
    <style>
        :root { color: #20203f; font-family: Arial, sans-serif; }
        * { box-sizing: border-box; }
        body { max-width: 210mm; margin: 0 auto; padding: 18mm; background: #f1f2f7; }
        .acciones { margin-bottom: 10mm; text-align: right; }
        button { border: 0; border-radius: 6px; padding: 10px 15px; background: #09096d; color: white; cursor: pointer; font-weight: bold; }
        article { min-height: 260mm; padding: 18mm; background: white; box-shadow: 0 3px 18px rgba(0,0,0,.12); }
        header { border-bottom: 2px solid #f06404; padding-bottom: 6mm; text-align: center; }
        h1 { margin: 0; color: #09096d; font-size: 18px; text-transform: uppercase; }
        .subtitulo { margin: 5px 0 0; color: #65627c; font-size: 12px; }
        h2 { margin: 9mm 0 3mm; color: #09096d; font-size: 13px; text-transform: uppercase; }
        p { font-size: 12px; line-height: 1.7; text-align: justify; }
        dl { display: grid; grid-template-columns: 36% 64%; margin: 0; border: 1px solid #dfdfed; }
        dt, dd { margin: 0; padding: 8px; border-bottom: 1px solid #e7e6ef; font-size: 11px; }
        dt { background: #faf9ff; color: #65627c; font-weight: bold; }
        dd:last-child, dt:nth-last-child(2) { border-bottom: 0; }
        table { width: 100%; border-collapse: collapse; font-size: 10px; }
        th, td { border: 1px solid #dedde7; padding: 6px; text-align: right; }
        th { background: #09096d; color: white; text-align: center; }
        td:first-child, td:nth-child(2) { text-align: left; }
        .firmas { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18mm; margin-top: 25mm; }
        .firma { border-top: 1px solid #333; padding-top: 3mm; font-size: 11px; text-align: center; }
        .nota { color: #65627c; font-size: 9px; }
        @media print { @page { size: A4; margin: 14mm; } body { padding: 0; background: white; } .acciones { display: none; } article { min-height: 0; padding: 0; box-shadow: none; } }
    </style>
</head>
<body>
    <div class="acciones"><button type="button" onclick="window.print()">Imprimir / Guardar PDF</button></div>
    <article>
        <header>
            <h1>Contrato de compraventa {{ $datosContrato['es_copia'] ? '— Copia' : '' }}</h1>
            <p class="subtitulo">Operación {{ $datosContrato['venta']['codigo'] }} · Modelo de origen C#: {{ $datosContrato['modelo_csharp'] }}</p>
        </header>

        <h2>Partes</h2>
        <p>
            Intervienen <strong>{{ $datosContrato['empresa']['nombre'] ?: 'Empresa pendiente de configurar' }}</strong>
            @if(filled($datosContrato['empresa']['ruc'])) (RUC {{ $datosContrato['empresa']['ruc'] }}) @endif,
            en adelante la vendedora; y <strong>{{ $datosContrato['titular']['nombre'] }}</strong>,
            identificado(a) con {{ $datosContrato['campos_csharp']['APPTIPODOC'] ?: 'documento' }}
            {{ $datosContrato['campos_csharp']['APP1DNI'] }}, en adelante el comprador.
        </p>

        <h2>Datos del comprador</h2>
        <dl>
            <dt>Nombre / razón social</dt><dd>{{ $datosContrato['titular']['nombre'] }}</dd>
            <dt>Documento</dt><dd>{{ $datosContrato['campos_csharp']['APPTIPODOC'] }} {{ $datosContrato['campos_csharp']['APP1DNI'] }}</dd>
            <dt>Nacionalidad y estado civil</dt><dd>{{ $datosContrato['campos_csharp']['APPNACIONALIDAD'] ?: '-' }} · {{ $datosContrato['campos_csharp']['APP1ESTADOCIVIL'] ?: '-' }}</dd>
            <dt>Contacto</dt><dd>{{ $datosContrato['campos_csharp']['APP1CORREO'] ?: '-' }} · {{ $datosContrato['campos_csharp']['APP1CELULAR'] ?: '-' }}</dd>
            <dt>Domicilio</dt><dd>{{ $datosContrato['campos_csharp']['APP1DIRECCION'] ?: '-' }}, {{ $datosContrato['campos_csharp']['APPDISTRITO'] }}, {{ $datosContrato['campos_csharp']['APPPROVINCIA'] }}, {{ $datosContrato['campos_csharp']['APPDEPARTAMENTO'] }}</dd>
        </dl>

        <h2>Distribución y condiciones</h2>
        <dl>
            <dt>Proyecto</dt><dd>{{ $datosContrato['empresa']['proyecto'] }}</dd>
            <dt>CUH / distribución</dt><dd>{{ $datosContrato['campos_csharp']['CUHAPP'] }} · {{ $datosContrato['distribucion']['id'] }}</dd>
            <dt>Ubicación y área</dt><dd>{{ $datosContrato['distribucion']['ubicacion'] }} · {{ $datosContrato['campos_csharp']['APPAREA'] }} m²</dd>
            <dt>Precio de venta</dt><dd>{{ $datosContrato['venta']['moneda'] }} {{ number_format((float) $datosContrato['venta']['precio_venta'], 2) }}</dd>
            <dt>Forma de pago</dt><dd>{{ ucfirst($datosContrato['venta']['tipo_pago']) }} · {{ $datosContrato['venta']['medio_pago'] }}</dd>
            <dt>Vendedor</dt><dd>{{ $datosContrato['campos_csharp']['APPVENDEDOR'] ?: '-' }}</dd>
        </dl>

        @if($datosContrato['es_financiado'])
            <h2>Cronograma financiado</h2>
            <table>
                <thead><tr><th>N°</th><th>Fecha</th><th>Amortización</th><th>Interés</th><th>Cuota</th><th>Saldo</th></tr></thead>
                <tbody>
                    @foreach($datosContrato['venta']['cronograma'] as $cuota)
                        <tr><td>{{ $cuota['numero'] }}</td><td>{{ $cuota['fecha'] }}</td><td>{{ number_format((float) $cuota['amortizacion'], 2) }}</td><td>{{ number_format((float) $cuota['intereses'], 2) }}</td><td>{{ number_format((float) $cuota['cuota'], 2) }}</td><td>{{ number_format((float) $cuota['saldo'], 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p class="nota">Los datos fueron preparados con las mismas fuentes que C# (persona, distribución, ficha y parámetros), temporalmente desde JSON. La redacción legal definitiva se incorporará desde la plantilla oficial aprobada.</p>
        <div class="firmas"><div class="firma">{{ $datosContrato['empresa']['nombre'] ?: 'LA VENDEDORA' }}</div><div class="firma">{{ $datosContrato['titular']['nombre'] }}<br>EL COMPRADOR</div></div>
    </article>
</body>
</html>
