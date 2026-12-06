<?php
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/public/index.php';
    return true;
}

if ($uri === '/servicio.php') {
    require __DIR__ . '/public/servicio.php';
    return true;
}

$publicRoot = realpath(__DIR__ . '/public');
$publicFile = realpath(__DIR__ . '/public' . $uri);
$allowedAssets = ['css', 'js', 'svg', 'png', 'jpg', 'webp'];
if (
    $publicRoot !== false
    && $publicFile !== false
    && str_starts_with($publicFile, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($publicFile)
    && in_array(strtolower(pathinfo($publicFile, PATHINFO_EXTENSION)), $allowedAssets, true)
) {
    $mime = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];
    header('Content-Type: ' . $mime[strtolower(pathinfo($publicFile, PATHINFO_EXTENSION))]);
    header('X-Content-Type-Options: nosniff');
    readfile($publicFile);
    return true;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Recurso no encontrado: ' . $uri;
return true;
