<div class="arbol-leyenda">
    @foreach([
        ['nombre' => 'CRM', 'clase' => 'crm'],
        ['nombre' => 'Entregado', 'clase' => 'entregado'],
        ['nombre' => 'Libre', 'clase' => 'libre'],
        ['nombre' => 'Otros Usos', 'clase' => 'otros-usos'],
        ['nombre' => 'Separado Empresa', 'clase' => 'separado-empresa'],
        ['nombre' => 'Separado Cliente', 'clase' => 'separado-cliente'],
        ['nombre' => 'Separado Web', 'clase' => 'separado-web'],
        ['nombre' => 'Vendido', 'clase' => 'vendido'],
    ] as $estado)
        <span><i class="estado-punto estado-{{ $estado['clase'] }}"></i>{{ $estado['nombre'] }}</span>
    @endforeach
</div>
