@props(['cuotas', 'moneda'])

<div class="venta-tabla-contenedor">
    <table class="venta-tabla">
        <thead>
            <tr>
                <th>N.º</th>
                <th>Fecha</th>
                <th>Amortización</th>
                <th>Interés</th>
                <th>Cuota</th>
                <th>Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cuotas as $cuota)
                <tr>
                    <td>{{ $cuota['numero'] }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($cuota['fecha'])->format('d/m/Y') }}</td>
                    <td>{{ $moneda }} {{ number_format($cuota['amortizacion'], 2) }}</td>
                    <td>{{ $moneda }} {{ number_format($cuota['intereses'], 2) }}</td>
                    <td class="venta-tabla-destacado">{{ $moneda }} {{ number_format($cuota['cuota'], 2) }}</td>
                    <td>{{ $moneda }} {{ number_format($cuota['saldo'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="venta-tabla-vacia">Aún no se generó el cronograma.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
