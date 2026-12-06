<?php
declare(strict_types=1);
ini_set('soap.wsdl_cache_enabled', '0');
$wsdlUrl = 'http://localhost:8080/servicio.php?wsdl';
try {
    // 1. Instanciar el cliente SOAP leyendo el WSDL
    $cliente = new SoapClient($wsdlUrl, [
        'trace'      => 1,      // Permite capturar peticiones y respuestas XML con __getLastRequest()
        'exceptions' => true,   // Lanza excepciones SoapFault ante errores
        'cache_wsdl' => WSDL_CACHE_NONE,
    ]);
} catch (SoapFault $e) {
    echo "ERROR: No se pudo conectar al servidor SOAP: {$e->getMessage()}\n";
    echo "Asegúrese de que el servidor esté corriendo con: php -S localhost:8080 router.php\n";
    exit(1);
}
function generarXmlFactura(string $numero, string $nit, float $subtotal, float $iva, float $total): string
{
    return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Factura>
    <Numero>{$numero}</Numero>
    <Fecha>2026-11-11</Fecha>
    <Emisor>
        <NIT>{$nit}</NIT>
        <RazonSocial>Comercializadora Andina S.A.S.</RazonSocial>
    </Emisor>
    <Receptor>
        <Identificacion>1098765432</Identificacion>
        <Nombre>Juan Perez</Nombre>
    </Receptor>
    <Totales>
        <Subtotal>{$subtotal}</Subtotal>
        <IVA>{$iva}</IVA>
        <Total>{$total}</Total>
    </Totales>
</Factura>
XML;
}
// Bucle interactivo en consola
while (true) {
    echo "\n======================================================\n";
    echo "       CLIENTE SOAP FACTURACIÓN ELECTRÓNICA (UTS)\n";
    echo "======================================================\n";
    echo "1. Consultar Rangos de Numeración Autorizados\n";
    echo "2. Enviar Factura Válida (Aprobación)\n";
    echo "3. Enviar Factura con Error de IVA (Rechazo Aritmético)\n";
    echo "4. Consultar Estado de una Factura por Número\n";
    echo "5. Salir\n";
    echo "Seleccione una opción [1-5]: ";
    $opcion = trim((string) fgets(STDIN));
    try {
        switch ($opcion) {
            case '1':
                echo "\n--- CONSULTANDO RANGOS DE NUMERACIÓN ---\n";
                $respuesta = $cliente->ConsultarRangosNumeracion(['nit' => '900123456']);
                echo "Válido:        " . ($respuesta->valido ? 'SÍ' : 'NO') . "\n";
                echo "Mensaje:       {$respuesta->mensaje}\n";
                echo "Prefijo:       {$respuesta->prefijo}\n";
                echo "Rango:         {$respuesta->desde} hasta {$respuesta->hasta}\n";
                echo "Resolución:    {$respuesta->resolucion}\n";
                echo "Vigencia:      {$respuesta->fechaVigencia}\n";
                break;
            case '2':
                echo "\n--- ENVIANDO FACTURA VÁLIDA ---\n";
                $num = 'SETP' . rand(990000001, 994999999);
                $xml = generarXmlFactura($num, '900123456', 100000.0, 19000.0, 119000.0);
                $respuesta = $cliente->EnviarFactura([
                    'nitEmisor'  => '900123456',
                    'facturaXml' => $xml,
                ]);
                echo "Estado:          {$respuesta->estado}\n";
                echo "Código HTTP:     {$respuesta->codigo}\n";
                echo "Mensaje:         {$respuesta->mensaje}\n";
                echo "Hash Seguridad:  {$respuesta->codigoSeguridad}\n";
                echo "Fecha:           {$respuesta->fechaValidacion}\n";
                break;
            case '3':
                echo "\n--- ENVIANDO FACTURA CON ERROR DE IVA INDUCIDO ---\n";
                $num = 'SETP' . rand(990000001, 994999999);
                // Subtotal 100000 + IVA 19000 debería ser 119000, pero mandamos 150000
                $xml = generarXmlFactura($num, '900123456', 100000.0, 19000.0, 150000.0);
                $respuesta = $cliente->EnviarFactura([
                    'nitEmisor'  => '900123456',
                    'facturaXml' => $xml,
                ]);
                echo "Estado:          {$respuesta->estado}\n";
                echo "Código:          {$respuesta->codigo}\n";
                echo "Mensaje:         {$respuesta->mensaje}\n";
                break;
            case '4':
                echo "\nIngrese el número de la factura (ej: SETP990000001): ";
                $num = trim((string) fgets(STDIN));
                $respuesta = $cliente->ConsultarEstadoFactura([
                    'numeroFactura' => $num,
                    'nitEmisor'     => '900123456',
                ]);
                echo "Existe:          " . ($respuesta->existe ? 'SÍ' : 'NO') . "\n";
                echo "Estado:          {$respuesta->estado}\n";
                echo "Número:          {$respuesta->numeroFactura}\n";
                echo "Total:           $" . number_format((float)$respuesta->totalFactura, 2) . "\n";
                echo "Fecha Registro:  {$respuesta->fechaRegistro}\n";
                break;
            case '5':
                echo "Saliendo del cliente SOAP...\n";
                exit(0);
            default:
                echo "Opción inválida. Ingrese un número entre 1 y 5.\n";
        }
    } catch (SoapFault $e) {
        echo "❌ SoapFault detectado: [{$e->faultcode}] {$e->faultstring}\n";
    }
}
