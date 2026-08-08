<?php

namespace App\Modules\Contratos\Aplicacion;

use App\Modules\Clientes\Aplicacion\ObtenerCliente;
use App\Modules\Contratos\Dominio\RepositorioDeConfiguracionDeContrato;

/**
 * Reúne en un solo lugar los datos que el contrato necesita.
 *
 * Antes, FrmFichaRegistro.cs mezclaba tres responsabilidades: consultaba al
 * cliente, consultaba la distribución y buscaba/reemplazaba texto en Word.
 * En Laravel las separamos: esta clase solo prepara los datos y la vista solo
 * los muestra. Esto evita volver a escribir las reglas cuando se pase de JSON
 * a API o a base de datos.
 */
final class ConstruirDatosDeContrato
{
    public function __construct(
        private readonly ObtenerCliente $obtenerCliente,
        private readonly RepositorioDeConfiguracionDeContrato $configuracion,
    ) {}

    /**
     * @param array<string, mixed> $venta
     * @param array<string, mixed> $distribucion
     * @return array<string, mixed>
     */
    public function ejecutar(array $venta, array $distribucion, bool $esCopia = false): array
    {
        // C# usaba Persona_ListarxId para conseguir los campos completos del titular.
        // En la demo el documento cumple esa función: permite volver a leer el cliente desde clientes.json.
        $titular = $this->obtenerCliente->ejecutar((string) ($venta['documento'] ?? ''))
            ?? $this->titularMinimoDesdeLaVenta($venta);

        $proyecto = (string) ($distribucion['proyecto'] ?? '');
        $configuracion = $this->configuracion->obtenerParaProyecto($proyecto);
        $nombreProyecto = (string) ($configuracion['nombre_proyecto'] ?? $proyecto);
        $esPersonaJuridica = mb_strtolower((string) ($titular['tipo_persona'] ?? '')) === 'jurídica'
            || mb_strtoupper((string) ($titular['tipo_documento'] ?? '')) === 'RUC';

        // En C# esta decisión elegía COMPRAYVENTA, COMPRAYVENTA_RUC y sus copias.
        // Aún no tenemos los .docx de producción, pero conservamos la decisión para conectarlos después.
        $modeloCSharp = $esPersonaJuridica ? 'COMPRAYVENTA_RUC' : 'COMPRAYVENTA';
        if ($esCopia) {
            $modeloCSharp .= '_COPIA';
        }

        $tipoPago = (string) ($venta['tipo_pago'] ?? '');
        $esFinanciado = $tipoPago === 'financiado';

        return [
            'modelo_csharp' => $modeloCSharp,
            'es_copia' => $esCopia,
            'es_financiado' => $esFinanciado,
            'empresa' => [
                'nombre' => (string) ($configuracion['empresa'] ?? ''),
                'ruc' => (string) ($configuracion['ruc'] ?? ''),
                'proyecto' => $nombreProyecto,
            ],
            'venta' => $venta,
            'distribucion' => $distribucion,
            'titular' => $titular,
            'cotitulares' => $this->obtenerCotitulares($venta),
            'campos_csharp' => $this->mapearEtiquetasDeCSharp($venta, $distribucion, $titular, $configuracion),
        ];
    }

    /**
     * Conserva explícita la equivalencia con las etiquetas de Word del escritorio.
     *
     * Cuando se reciba el .docx real, un adaptador de documentos podrá usar este
     * arreglo para sustituir APP1APENOM, CUHAPP y las demás etiquetas sin tocar
     * el flujo comercial. La vista web usa los mismos valores con nombres claros.
     *
     * @param array<string, mixed> $venta
     * @param array<string, mixed> $distribucion
     * @param array<string, mixed> $titular
     * @param array<string, mixed> $configuracion
     * @return array<string, string>
     */
    private function mapearEtiquetasDeCSharp(array $venta, array $distribucion, array $titular, array $configuracion): array
    {
        return [
            // Parametros del escritorio.
            'PROYECTOAPP' => (string) ($configuracion['nombre_proyecto'] ?? $distribucion['proyecto'] ?? ''),
            'APPEMPRESA' => (string) ($configuracion['empresa'] ?? ''),
            'APPRUC' => (string) ($configuracion['ruc'] ?? ''),
            // Persona_ListarxId en C#; ObtenerCliente/JSON en Laravel durante la demo.
            'APP1APENOM' => (string) ($titular['nombre'] ?? $venta['cliente'] ?? ''),
            'APPTIPODOC' => (string) ($titular['tipo_documento'] ?? ''),
            'APP1DNI' => (string) ($titular['documento'] ?? $venta['documento'] ?? ''),
            'APPNACIONALIDAD' => (string) ($titular['nacionalidad'] ?? ''),
            'APP1ESTADOCIVIL' => (string) ($titular['estado_civil'] ?? ''),
            'APP1CORREO' => (string) ($titular['correo'] ?? $venta['correo'] ?? ''),
            'APP1CELULAR' => (string) ($titular['celular'] ?? $titular['telefono'] ?? $venta['telefono'] ?? ''),
            'APP1DIRECCION' => (string) ($titular['direccion'] ?? ''),
            'APPDISTRITO' => (string) ($titular['distrito'] ?? ''),
            'APPPROVINCIA' => (string) ($titular['provincia'] ?? ''),
            'APPDEPARTAMENTO' => (string) ($titular['departamento'] ?? ''),
            // Datos de la distribución que C# cargaba con ListarSeparacionxId.
            'CUHAPP' => (string) ($distribucion['cuh'] ?? ''),
            'LOTEAPP' => (string) ($distribucion['id'] ?? ''),
            'APETAPAP' => (string) ($distribucion['bloque'] ?? ''),
            'VIVIENDAAPP' => (string) ($distribucion['distribucion'] ?? ''),
            'MANZANAAPP' => (string) ($distribucion['zona'] ?? ''),
            'APPAREA' => number_format((float) ($distribucion['area'] ?? 0), 2, '.', ''),
            // Datos comerciales de la ficha/venta.
            'APPNUM' => (string) ($venta['codigo'] ?? ''),
            'APPMONEDA' => (string) ($venta['moneda'] ?? $distribucion['moneda'] ?? ''),
            'PRECIOREALAPP' => number_format((float) ($venta['precio_base'] ?? 0), 2, '.', ''),
            'PRECIOTOTALAPP' => number_format((float) ($venta['precio_venta'] ?? 0), 2, '.', ''),
            'APPVENDEDOR' => mb_strtoupper((string) ($venta['vendedor'] ?? '')),
        ];
    }

    /** @param array<string, mixed> $venta @return array<string, mixed> */
    private function titularMinimoDesdeLaVenta(array $venta): array
    {
        // No se detiene una impresión histórica si el JSON del cliente aún no fue cargado.
        // La información básica queda marcada por sus campos vacíos y se completará con la fuente real.
        return [
            'nombre' => (string) ($venta['cliente'] ?? ''),
            'documento' => (string) ($venta['documento'] ?? ''),
            'correo' => (string) ($venta['correo'] ?? ''),
            'telefono' => (string) ($venta['telefono'] ?? ''),
        ];
    }

    /** @param array<string, mixed> $venta @return list<array<string, mixed>> */
    private function obtenerCotitulares(array $venta): array
    {
        $titulares = is_array($venta['titulares'] ?? null) ? $venta['titulares'] : [];

        return array_values(array_filter($titulares, static fn (mixed $titular): bool => is_array($titular)));
    }
}
