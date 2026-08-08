@props([
    'mensaje' => 'Actualizando información…',
    'global' => false,
])

<div
    {{ $attributes->class([
        'indicador-carga',
        'indicador-carga-global' => $global,
        'indicador-carga-visible' => $global,
    ]) }}
    @if(! $global) wire:loading.delay.flex @endif
    @if($global) data-indicador-carga-global @endif
    role="status"
    aria-live="polite"
>
    <div class="indicador-carga-panel">
        <span class="indicador-carga-circular" aria-hidden="true">
            <span class="indicador-carga-anillo"></span>
            <span class="indicador-carga-nucleo"></span>
        </span>
        <span class="indicador-carga-contenido">
            <strong>{{ $mensaje }}</strong>
            <small>INMOSOFT</small>
        </span>
    </div>
</div>

@if($global)
    @once
        <script>
            (() => {
                const mostrarIndicador = () => document
                    .querySelector('[data-indicador-carga-global]')
                    ?.classList.add('indicador-carga-visible');
                const ocultarIndicador = () => document
                    .querySelector('[data-indicador-carga-global]')
                    ?.classList.remove('indicador-carga-visible');

                window.addEventListener('load', () => window.setTimeout(ocultarIndicador, 180), { once: true });
                window.addEventListener('beforeunload', mostrarIndicador);
                document.addEventListener('livewire:navigating', mostrarIndicador);
                document.addEventListener('livewire:navigated', ocultarIndicador);
                document.addEventListener('click', (evento) => {
                    const enlace = evento.target.closest('a[href]');

                    if (! enlace || evento.defaultPrevented || evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey || enlace.target === '_blank') {
                        return;
                    }

                    const destino = new URL(enlace.href, window.location.href);

                    if (destino.origin === window.location.origin && destino.href !== window.location.href) {
                        mostrarIndicador();
                    }
                });
            })();
        </script>
    @endonce
@endif
