<?php
declare(strict_types=1);
$config = require_once __DIR__ . '/../config.php';
// Autocargador simple de clases del proyecto
spl_autoload_register(function (string $clase): void {
    $ruta = __DIR__ . '/' . str_replace('\\', '/', $clase) . '.php';
    if (file_exists($ruta)) {
        require_once $ruta;
    }
});
