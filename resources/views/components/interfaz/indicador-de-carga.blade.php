@props([
    'mensaje' => 'Actualizando información…',
])

<div {{ $attributes->class('indicador-carga') }} wire:loading.delay role="status" aria-live="polite">
    <span class="indicador-carga-circular" aria-hidden="true">
        <span class="indicador-carga-anillo"></span>
        <span class="indicador-carga-nucleo"></span>
    </span>
    <span>{{ $mensaje }}</span>
</div>
