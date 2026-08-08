@props([
    'distribucion',
    'cliente' => '',
    'vendedor' => '',
    'descuento' => 0,
    'importeDescuento' => 0,
    'importe' => 0,
    'tipoPago' => 'financiado',
    'montoInicial' => 0,
    'saldo' => 0,
    'numeroCuotas' => null,
    'tasaAnual' => 0,
    'tasaMensual' => 0,
    'gastosAdministrativos' => 0,
    'amortizacion' => 0,
    'intereses' => 0,
    'totalCuotas' => 0,
    'totalOperacion' => 0,
])

<aside class="venta-resumen">
    <div class="venta-resumen-imagen">
        <div class="venta-resumen-ilustracion"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedRectangleStack" /></div>
        <span>Nueva venta</span>
    </div>

    <div class="venta-resumen-contenido">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2>Resumen de operación</h2>
                <p>Datos de la transacción</p>
            </div>
            <span class="venta-resumen-icono"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedClipboardDocumentList" /></span>
        </div>

        <dl class="venta-resumen-lista">
            <div><dt>Distribución seleccionada</dt><dd>{{ $distribucion['id'] }}</dd></div>
            <div><dt>Cliente principal</dt><dd>{{ $cliente ?: 'Pendiente' }}</dd></div>
            <div><dt>Vendedor</dt><dd>{{ $vendedor ?: 'Pendiente' }}</dd></div>
            <div class="venta-resumen-separador"><dt>Precio base de la distribución</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $distribucion['precioFinal'], 2) }}</dd></div>
            <div><dt>Descuento aplicado</dt><dd class="venta-resumen-descuento">{{ number_format((float) $descuento, 2) }}% ({{ $distribucion['moneda'] }} {{ number_format((float) $importeDescuento, 2) }})</dd></div>
            <div class="venta-resumen-subtotal"><dt>Precio de venta</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $importe, 2) }}</dd></div>
            <div><dt>Monto inicial</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $montoInicial, 2) }}</dd></div>

            @if($tipoPago === 'financiado')
                <div class="venta-resumen-subtotal"><dt>Saldo a financiar</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $saldo, 2) }}</dd></div>
                <div><dt>Número de cuotas</dt><dd>{{ $numeroCuotas ?: 'Pendiente' }}</dd></div>
                <div><dt>Tasa efectiva anual</dt><dd>{{ number_format((float) $tasaAnual, 2) }}%</dd></div>
                <div><dt>Tasa efectiva mensual</dt><dd>{{ number_format((float) $tasaMensual, 4) }}%</dd></div>
                <div><dt>Gastos administrativos</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $gastosAdministrativos, 2) }}</dd></div>
                <div><dt>Amortización de capital</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $amortizacion, 2) }}</dd></div>
                <div><dt>Intereses calculados</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $intereses, 2) }}</dd></div>
                <div class="venta-resumen-subtotal"><dt>Total de cuotas</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $totalCuotas, 2) }}</dd></div>
            @endif
            <div class="venta-resumen-total"><dt>Total de la operación</dt><dd>{{ $distribucion['moneda'] }} {{ number_format((float) $totalOperacion, 2) }}</dd></div>
        </dl>

    </div>
</aside>
