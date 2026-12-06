<?php
declare(strict_types=1);
class FacturacionService
{
    private Repositorio $repo;
    private LectorFacturaXml $lector;
    public function __construct(?Repositorio $repo = null, ?LectorFacturaXml $lector = null)
    {
        global $config;
        $dataDir = $config['data_dir'] ?? (__DIR__ . '/../data/facturas');
        $this->repo   = $repo ?? new Repositorio($dataDir);
        $this->lector = $lector ?? new LectorFacturaXml();
    }
    /**
     * Operación WSDL: ConsultarRangosNumeracion
     */
    public function ConsultarRangosNumeracion(object|array $peticion): array
    {
        $nit = is_object($peticion) ? ($peticion->nit ?? '') : ($peticion['nit'] ?? '');
        $nit = trim((string) $nit);
        if (empty($nit)) {
            throw new SoapFault('Client', 'El parámetro NIT es obligatorio.');
        }
        $rango = $this->repo->obtenerRangos($nit);
        if (!$rango) {
            return [
                'valido'        => false,
                'mensaje'       => "No existen resoluciones de numeración para el NIT {$nit}.",
                'prefijo'       => '',
                'desde'         => 0,
                'hasta'         => 0,
                'resolucion'    => '',
                'fechaVigencia' => '',
            ];
        }
        return [
            'valido'        => true,
            'mensaje'       => 'Resolución de numeración autorizada activa.',
            'prefijo'       => $rango['prefijo'],
            'desde'         => $rango['desde'],
            'hasta'         => $rango['hasta'],
            'resolucion'    => $rango['resolucion'],
            'fechaVigencia' => $rango['fecha_vigencia'],
        ];
    }
    /**
     * Operación WSDL: EnviarFactura
     */
    public function EnviarFactura(object|array $peticion): array
    {
        $nit        = is_object($peticion) ? ($peticion->nitEmisor ?? '') : ($peticion['nitEmisor'] ?? '');
        $facturaXml = is_object($peticion) ? ($peticion->facturaXml ?? '') : ($peticion['facturaXml'] ?? '');
        $nit        = trim((string) $nit);
        $facturaXml = trim((string) $facturaXml);
        if (empty($nit) || empty($facturaXml)) {
            throw new SoapFault('Client', 'Parámetros nitEmisor y facturaXml son obligatorios.');
        }
        try {
            // 1. Procesar y validar la factura con el lector XML
            $factura = $this->lector->procesar($facturaXml, $this->repo);
            // 2. Persistir como archivo JSON en el directorio data/facturas/
            $guardado = $this->repo->guardarFactura($factura['numero'], $factura);
            if (!$guardado) {
                throw new RuntimeException("No fue posible guardar el archivo JSON de la factura.");
            }
            // 3. Respuesta SOAP de aprobación
            return [
                'estado'          => 'APROBADA',
                'codigo'          => '200',
                'mensaje'         => "Factura {$factura['numero']} validada y registrada correctamente.",
                'codigoSeguridad' => $factura['codigo_seguridad'],
                'fechaValidacion' => $factura['fecha_registro'],
            ];
        } catch (DomainException $e) {
            // Error de negocio o regla tributaria (rechazo formal)
            return [
                'estado'          => 'RECHAZADA',
                'codigo'          => '422',
                'mensaje'         => $e->getMessage(),
                'codigoSeguridad' => '',
                'fechaValidacion' => date('Y-m-d H:i:s'),
            ];
        } catch (Exception $e) {
            // Error de sintaxis o procesamiento
            throw new SoapFault('Server', 'Error interno al procesar factura: ' . $e->getMessage());
        }
    }
    /**
     * Operación WSDL: ConsultarEstadoFactura
     */
    public function ConsultarEstadoFactura(object|array $peticion): array
    {
        $numero = is_object($peticion) ? ($peticion->numeroFactura ?? '') : ($peticion['numeroFactura'] ?? '');
        $nit    = is_object($peticion) ? ($peticion->nitEmisor ?? '') : ($peticion['nitEmisor'] ?? '');
        $numero = trim((string) $numero);
        $nit    = trim((string) $nit);
        if (empty($numero)) {
            throw new SoapFault('Client', 'El parámetro numeroFactura es obligatorio.');
        }
        $factura = $this->repo->obtenerFactura($numero);
        if (!$factura) {
            return [
                'existe'        => false,
                'estado'        => 'NO_ENCONTRADA',
                'numeroFactura' => $numero,
                'totalFactura'  => 0.0,
                'fechaRegistro' => '',
            ];
        }
        return [
            'existe'        => true,
            'estado'        => $factura['estado'] ?? 'APROBADA',
            'numeroFactura' => $factura['numero'],
            'totalFactura'  => (float) ($factura['total'] ?? 0.0),
            'fechaRegistro' => $factura['fecha_registro'] ?? '',
        ];
    }
}
