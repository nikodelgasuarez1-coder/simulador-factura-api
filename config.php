<?php
declare(strict_types=1);
// Desactivar estrictamente la caché WSDL durante desarrollo
ini_set('soap.wsdl_cache_enabled', '0');
ini_set('soap.wsdl_cache_ttl', '0');
return [
    'app_name'     => 'Servidor SOAP de Facturación Electrónica - UTS',
    'version'      => '2.0.0',
    'base_url'     => 'http://localhost:8080',
    'endpoint_url' => 'http://localhost:8080/servicio.php',
    'wsdl_path'    => __DIR__ . '/wsdl/FacturacionService.wsdl',
    'data_dir'     => __DIR__ . '/data/facturas',
];
