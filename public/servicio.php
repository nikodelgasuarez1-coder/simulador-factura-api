<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
$wsdlPath = $config['wsdl_path'];
// 1. Si el cliente solicita el WSDL vía GET (?wsdl), entregar el archivo XML
if (isset($_GET['wsdl']) || isset($_GET['WSDL'])) {
    if (!file_exists($wsdlPath)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Error: Contrato WSDL no encontrado en {$wsdlPath}";
        exit;
    }
    header('Content-Type: text/xml; charset=utf-8');
    readfile($wsdlPath);
    exit;
}
// 2. Si la petición es POST, procesar el mensaje SOAP
try {
    $servidor = new SoapServer($wsdlPath, [
        'soap_version' => SOAP_1_1,
        'cache_wsdl'   => WSDL_CACHE_NONE,
        'encoding'     => 'UTF-8',
    ]);
    // Asociar la clase con la lógica de negocio
    $servidor->setClass(FacturacionService::class);
    // Despachar el sobre SOAP
    $servidor->handle();
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/">';
    echo '<SOAP-ENV:Body>';
    echo '<SOAP-ENV:Fault>';
    echo '<faultcode>SOAP-ENV:Server</faultcode>';
    echo '<faultstring>' . htmlspecialchars($e->getMessage(), ENT_XML1) . '</faultstring>';
    echo '</SOAP-ENV:Fault>';
    echo '</SOAP-ENV:Body>';
    echo '</SOAP-ENV:Envelope>';
}
