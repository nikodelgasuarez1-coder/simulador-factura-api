<?php
declare(strict_types=1);
class LectorFacturaXml
{
    /**
     * Parsea y valida el XML de la factura.
     * Retorna un arreglo con los datos limpios si es válida, o lanza excepción si falla.
     */
    public function procesar(string $xmlString, Repositorio $repo): array
    {
        // 1. Evitar ataques de inyección de entidades externas (XXE)
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml === false) {
            $errores = libxml_get_errors();
            libxml_clear_errors();
            $msg = $errores[0]->message ?? 'XML con sintaxis inválida.';
            throw new InvalidArgumentException("Error de sintaxis XML: " . trim($msg));
        }
        // 2. Extraer campos obligatorios
        $numero   = trim((string) $xml->Numero);
        $fecha    = trim((string) $xml->Fecha);
        $nit      = trim((string) $xml->Emisor->NIT);
        $emisor   = trim((string) $xml->Emisor->RazonSocial);
        $receptor = trim((string) $xml->Receptor->Nombre);
        $subtotal = (float) $xml->Totales->Subtotal;
        $iva      = (float) $xml->Totales->IVA;
        $total    = (float) $xml->Totales->Total;
        if (empty($numero) || empty($nit) || empty($fecha)) {
            throw new InvalidArgumentException("Campos obligatorios faltantes: Numero, Fecha o Emisor/NIT.");
        }
        // 3. Validar existencia del emisor en el repositorio
        $contribuyente = $repo->obtenerContribuyente($nit);
        if (!$contribuyente) {
            throw new DomainException("El emisor con NIT {$nit} no está registrado en el sistema.");
        }
        // 4. Validar que la factura no esté duplicada
        if ($repo->existeFactura($numero)) {
            throw new DomainException("La factura {$numero} ya fue registrada previamente en el servidor.");
        }
        // 5. Validar coherencia matemática de totales (Subtotal + IVA == Total con margen de 0.05)
        $totalEsperado = $subtotal + $iva;
        if (abs($total - $totalEsperado) > 0.05) {
            throw new DomainException("Error de cálculo aritmético: Subtotal ({$subtotal}) + IVA ({$iva}) no coincide con Total ({$total}).");
        }
        // 6. Generar Código Único de Seguridad para trazabilidad (Hash SHA-256)
        $cadenaSeguridad = sprintf("%s|%s|%.2f|%s", $numero, $nit, $total, $fecha);
        $codigoSeguridad = hash('sha256', $cadenaSeguridad);
        return [
            'numero'           => $numero,
            'fecha'            => $fecha,
            'emisor_nit'       => $nit,
            'emisor_nombre'    => $emisor,
            'receptor'         => $receptor,
            'subtotal'         => $subtotal,
            'iva'              => $iva,
            'total'            => $total,
            'codigo_seguridad' => $codigoSeguridad,
            'fecha_registro'   => date('Y-m-d H:i:s'),
            'estado'           => 'APROBADA',
        ];
    }
}
