<?php

header("Content-Type: application/json");

http_response_code(200);

echo json_encode([
    "mensaje" => "API Simulador de Factura Electrónica",
    "version" => "v1",
    "estado" => "operativa"
]);