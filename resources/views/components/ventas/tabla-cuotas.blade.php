@props(['cuotas', 'moneda', 'editable' => false])

<div class="venta-tabla-contenedor">
    <table class="venta-tabla">
        <thead>
            <tr>
                <th class="venta-tabla-col-numero">N.º</th>
                <th class="venta-tabla-col-fecha">Fecha de vencimiento</th>
                <th>Amortización</th>
                <th>Interés</th>
                <th>Cuota</th>
                <th>Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cuotas as $indice => $cuota)
                <tr>
                    <td class="venta-tabla-col-numero">{{ $cuota['numero'] }}</td>
                    <td class="venta-tabla-col-fecha">@if($editable)<input wire:model.live.debounce.300ms="cuotas.{{ $indice }}.fecha" type="date" class="venta-tabla-input" aria-label="Fecha de la cuota {{ $cuota['numero'] }}" />@else{{ \Illuminate\Support\Carbon::parse($cuota['fecha'])->format('d/m/Y') }}@endif</td>
                    <td>{{ $moneda }} {{ number_format($cuota['amortizacion'], 2) }}</td>
                    <td>{{ $moneda }} {{ number_format($cuota['intereses'], 2) }}</td>
                    <td class="venta-tabla-destacado">@if($editable)<div class="venta-tabla-cuota-editable"><span>{{ $moneda }}</span><input wire:model.live.debounce.300ms="cuotas.{{ $indice }}.cuota" type="text" inputmode="decimal" oninput="this.value = this.value.replace(/[^\d.]/g, '').replace(/(\..*)\./g, '$1')" class="venta-tabla-input" aria-label="Importe de la cuota {{ $cuota['numero'] }}" /></div>@else{{ $moneda }} {{ number_format($cuota['cuota'], 2) }}@endif</td>
                    <td>{{ $moneda }} {{ number_format($cuota['saldo'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="venta-tabla-vacia">Aún no se generó el cronograma.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
