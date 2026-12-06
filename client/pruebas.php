<?php
declare(strict_types=1);
ini_set('soap.wsdl_cache_enabled', '0');
$wsdlUrl = 'http://localhost:8080/servicio.php?wsdl';
$cliente = new SoapClient($wsdlUrl, ['exceptions' => true, 'cache_wsdl' => WSDL_CACHE_NONE]);
$totalPruebas = 6;
$exitosas = 0;
function assertTest(string $nombre, bool $condicion, string $detalle = ''): void
{
    global $exitosas;
    if ($condicion) {
        $exitosas++;
        echo "  [\e[32mOK\e[0m] {$nombre}\n";
    } else {
        echo "  [\e[31mFALLO\e[0m] {$nombre} - Detalle: {$detalle}\n";
    }
}
echo "\n======================================================\n";
echo "    SUITE DE PRUEBAS AUTOMATIZADAS - SERVIDOR SOAP\n";
echo "======================================================\n\n";
// PRUEBA 1: Consulta de rangos con NIT autorizado
try {
    $res = $cliente->ConsultarRangosNumeracion(['nit' => '900123456']);
    assertTest("Prueba 1: Consulta rangos para NIT 900123456", $res->valido === true && $res->prefijo === 'SETP');
} catch (Throwable $e) {
    assertTest("Prueba 1: Consulta rangos para NIT 900123456", false, $e->getMessage());
}
// PRUEBA 2: Consulta de rangos con NIT no registrado
try {
    $res = $cliente->ConsultarRangosNumeracion(['nit' => '111222333']);
    assertTest("Prueba 2: Consulta rangos para NIT no registrado", $res->valido === false);
} catch (Throwable $e) {
    assertTest("Prueba 2: Consulta rangos para NIT no registrado", false, $e->getMessage());
}
// PRUEBA 3: Envío de factura válida
$numFacturaValida = 'SETP' . rand(1000000, 9999999);
$xmlValido = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Factura>
    <Numero>{$numFacturaValida}</Numero>
    <Fecha>2026-11-11</Fecha>
    <Emisor><NIT>900123456</NIT><RazonSocial>Comercializadora Andina S.A.S.</RazonSocial></Emisor>
    <Receptor><Nombre>Carlos Gomez</Nombre></Receptor>
    <Totales><Subtotal>200000.00</Subtotal><IVA>38000.00</IVA><Total>238000.00</Total></Totales>
</Factura>
XML;
try {
    $res = $cliente->EnviarFactura(['nitEmisor' => '900123456', 'facturaXml' => $xmlValido]);
    assertTest("Prueba 3: Aprobación de factura válida ({$numFacturaValida})", $res->estado === 'APROBADA' && !empty($res->codigoSeguridad));
} catch (Throwable $e) {
    assertTest("Prueba 3: Aprobación de factura válida", false, $e->getMessage());
}
// PRUEBA 4: Rechazo por factura duplicada (intentar enviar de nuevo el mismo número)
try {
    $res = $cliente->EnviarFactura(['nitEmisor' => '900123456', 'facturaXml' => $xmlValido]);
    assertTest("Prueba 4: Control de duplicidad (Rechazo)", $res->estado === 'RECHAZADA');
} catch (Throwable $e) {
    assertTest("Prueba 4: Control de duplicidad", false, $e->getMessage());
}
// PRUEBA 5: Rechazo por discrepancia aritmética en IVA
$numFacturaError = 'SETP' . rand(1000000, 9999999);
$xmlInconsistente = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Factura>
    <Numero>{$numFacturaError}</Numero>
    <Fecha>2026-11-11</Fecha>
    <Emisor><NIT>900123456</NIT></Emisor>
    <Totales><Subtotal>100000.00</Subtotal><IVA>19000.00</IVA><Total>999999.00</Total></Totales>
</Factura>
XML;
try {
    $res = $cliente->EnviarFactura(['nitEmisor' => '900123456', 'facturaXml' => $xmlInconsistente]);
    assertTest("Prueba 5: Rechazo por error aritmético en totales", $res->estado === 'RECHAZADA');
} catch (Throwable $e) {
    assertTest("Prueba 5: Rechazo por error aritmético", false, $e->getMessage());
}
// PRUEBA 6: Consulta de estado de factura previamente registrada
try {
    $res = $cliente->ConsultarEstadoFactura(['numeroFactura' => $numFacturaValida, 'nitEmisor' => '900123456']);
    assertTest("Prueba 6: Consulta de estado de factura radicada", $res->existe === true && $res->estado === 'APROBADA');
} catch (Throwable $e) {
    assertTest("Prueba 6: Consulta de estado de factura", false, $e->getMessage());
}
echo "\n------------------------------------------------------\n";
echo "RESULTADO FINAL: {$exitosas} / {$totalPruebas} pruebas exitosas.\n";
if ($exitosas === $totalPruebas) {
    echo "¡FELICITACIONES! Todos los requerimientos del servicio SOAP están aprobados.\n\n";
    exit(0);
} else {
    echo "Existen pruebas fallidas. Revise la lógica antes de realizar la entrega.\n\n";
    exit(1);
}
