@props(['distribucion', 'saldo' => null, 'intereses' => null, 'total' => null])

@php
    $estadoClase = match ($distribucion['estado'] ?? null) {
        'CRM' => 'crm',
        'Entregado' => 'entregado',
        'Libre' => 'libre',
        'Otros Usos' => 'otros-usos',
        'Separado Empresa' => 'separado-empresa',
        'Separado Cliente' => 'separado-cliente',
        'Separado Web' => 'separado-web',
        'Vendido' => 'vendido',
        default => 'libre',
    };
@endphp

<aside class="h-fit rounded-2xl border border-[#DDBDA9]/30 bg-white p-5 shadow-sm">
    <p class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-[#7C7AB4]">Distribución seleccionada</p>
    <h2 class="mt-1 font-display text-3xl font-extrabold text-[#09096D]">{{ $distribucion['id'] }}</h2>
    <span class="resumen-distribucion-estado estado-badge-{{ $estadoClase }} mt-2 inline-flex rounded-full px-3 py-1 text-[10px] uppercase">{{ $distribucion['estado'] }}</span>
    <div class="mt-5 space-y-3 border-t border-[#DDBDA9]/20 pt-4 text-sm">
        <div class="flex justify-between gap-3">
            <span class="text-[#7C7AB4]">Ubicación</span>
            <strong class="text-right text-[#09096D]">{{ $distribucion['ubicacion'] }}</strong></div>
        <div class="flex justify-between gap-3">
            <span class="text-[#7C7AB4]">Área</span><strong class="text-[#09096D]">{{ $distribucion['area'] }} m²</strong></div>
        <div class="flex justify-between gap-3">
            <span class="text-[#7C7AB4]">Precio</span>
            <strong class="text-[#09096D]">${{ number_format($distribucion['precioFinal'], 0, ',', '.') }}</strong></div>
        @if($saldo !== null)
        <div class="flex justify-between gap-3 border-t border-[#DDBDA9]/20 pt-3">
            <span class="text-[#7C7AB4]">Saldo a financiar</span><strong class="text-[#09096D]">${{ number_format($saldo, 2) }}</strong>
        </div><div class="flex justify-between gap-3">
                <span class="text-[#7C7AB4]">Intereses</span><strong class="text-[#09096D]">${{ number_format($intereses, 2) }}</strong>
            </div><div class="flex justify-between gap-3">
                <span class="font-bold text-[#09096D]">Total cuotas</span>
                <strong class="text-lg text-[#F06404]">${{ number_format($total, 2) }}</strong></div>@endif
    </div>
</aside>
