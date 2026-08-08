<?php

namespace App\Modules\Clientes\Aplicacion;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;

final class RegistrarCliente
{
    public function __construct(private readonly RepositorioDeClientes $repositorioDeClientes) {}

    /** @param array<string, mixed> $datos */
    public function ejecutar(array $datos): array
    {
        $nombres = trim((string) ($datos['nombres'] ?? ''));
        $apellidoPaterno = trim((string) ($datos['apellido_paterno'] ?? ''));
        $apellidoMaterno = trim((string) ($datos['apellido_materno'] ?? ''));
        $razonSocial = trim((string) ($datos['razon_social'] ?? ''));

        // Las personas jurídicas se identifican por razón social; las naturales por sus nombres y apellidos.
        $nombre = $razonSocial !== ''
            ? $razonSocial
            : trim(implode(' ', array_filter([$nombres, $apellidoPaterno, $apellidoMaterno])));

        $cliente = [
            'codigo' => trim((string) ($datos['codigo'] ?? '')),
            'clase_persona' => trim((string) ($datos['clase_persona'] ?? 'Natural')),
            'tipo_persona' => trim((string) ($datos['tipo_persona'] ?? 'Natural')),
            'tipo_documento' => trim((string) ($datos['tipo_documento'] ?? 'DNI')),
            'documento' => trim((string) $datos['documento']),
            'estado_contribuyente' => trim((string) ($datos['estado_contribuyente'] ?? '')),
            'condicion' => trim((string) ($datos['condicion'] ?? '')),
            'razon_social' => $razonSocial,
            'apellido_paterno' => $apellidoPaterno,
            'apellido_materno' => $apellidoMaterno,
            'nombres' => $nombres,
            'estado_civil' => trim((string) ($datos['estado_civil'] ?? '')),
            'numero_hijos' => (int) ($datos['numero_hijos'] ?? 0),
            'nacionalidad' => trim((string) ($datos['nacionalidad'] ?? '')),
            'ubigeo_departamento' => trim((string) ($datos['ubigeo_departamento'] ?? '')),
            'ubigeo_provincia' => trim((string) ($datos['ubigeo_provincia'] ?? '')),
            'ubigeo_distrito' => trim((string) ($datos['ubigeo_distrito'] ?? '')),
            'departamento' => trim((string) ($datos['departamento'] ?? '')),
            'provincia' => trim((string) ($datos['provincia'] ?? '')),
            'distrito' => trim((string) ($datos['distrito'] ?? '')),
            'direccion' => trim((string) ($datos['direccion'] ?? '')),
            'referencia' => trim((string) ($datos['referencia'] ?? '')),
            'celular' => trim((string) ($datos['celular'] ?? $datos['telefono'] ?? '')),
            'fecha_nacimiento' => trim((string) ($datos['fecha_nacimiento'] ?? '')),
            'correo' => trim((string) ($datos['correo'] ?? '')),
            'ocupacion' => trim((string) ($datos['ocupacion'] ?? '')),
            'trabajador' => trim((string) ($datos['trabajador'] ?? '')),
            'ingreso_bruto' => trim((string) ($datos['ingreso_bruto'] ?? '')),
            'nombre' => $nombre,
        ];

        $this->repositorioDeClientes->guardar($cliente);

        return $cliente;
    }
}
