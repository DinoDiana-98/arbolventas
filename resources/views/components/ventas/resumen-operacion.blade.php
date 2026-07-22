@props([
    'lote',
    'cliente' => '',
    'vendedor' => '',
    'descuento' => 0,
    'importe' => 0,
    'saldo' => null,
    'intereses' => null,
    'total' => null,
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
            <div><dt>Lote seleccionado</dt><dd>{{ $lote['id'] }}</dd></div>
            <div><dt>Cliente principal</dt><dd>{{ $cliente ?: 'Pendiente' }}</dd></div>
            <div><dt>Vendedor</dt><dd>{{ $vendedor ?: 'Pendiente' }}</dd></div>
            <div><dt>Descuento aplicado</dt><dd class="venta-resumen-descuento">{{ number_format((float) $descuento, 2) }}%</dd></div>
            <div class="venta-resumen-total"><dt>{{ $saldo === null ? 'Total a pagar' : 'Saldo a financiar' }}</dt><dd>{{ $lote['moneda'] }} {{ number_format((float) ($saldo ?? $importe), 2) }}</dd></div>
            @if($intereses !== null)
                <div><dt>Intereses</dt><dd>{{ $lote['moneda'] }} {{ number_format((float) $intereses, 2) }}</dd></div>
                <div class="venta-resumen-total"><dt>Total cuotas</dt><dd>{{ $lote['moneda'] }} {{ number_format((float) $total, 2) }}</dd></div>
            @endif
        </dl>

        <div class="venta-resumen-aviso">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedInformationCircle" />
            <p>Los datos se guardan en JSON durante esta demostración y podrán migrarse a la API versionada.</p>
        </div>
    </div>
</aside>
