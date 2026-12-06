<?php
declare(strict_types=1);
class Repositorio
{
    private string $dataDir;
    // Catálogo en memoria de empresas emisoras autorizadas
    private array $contribuyentes = [
        '900123456' => [
            'nit'          => '900123456',
            'razon_social' => 'Comercializadora Andina S.A.S.',
            'software_id'  => 'SW-UTS-2026',
            'estado'       => 'ACTIVO',
        ],
        '800987654' => [
            'nit'          => '800987654',
            'razon_social' => 'Industrias del Oriente Ltda.',
            'software_id'  => 'SW-UTS-8888',
            'estado'       => 'ACTIVO',
        ],
    ];
    // Resoluciones de numeración autorizadas por NIT
    private array $rangos = [
        '900123456' => [
            'prefijo'        => 'SETP',
            'desde'          => 990000000,
            'hasta'          => 995000000,
            'resolucion'     => 'RES-18760000001',
            'fecha_vigencia' => '2027-12-31',
        ],
        '800987654' => [
            'prefijo'        => 'FACT',
            'desde'          => 1,
            'hasta'          => 50000,
            'resolucion'     => 'RES-18760000002',
            'fecha_vigencia' => '2027-06-30',
        ],
    ];
    public function __construct(string $dataDir)
    {
        $this->dataDir = rtrim($dataDir, '/\\');
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0777, true);
        }
    }
    public function listarContribuyentes(): array
    {
        return array_values($this->contribuyentes);
    }
    public function obtenerContribuyente(string $nit): ?array
    {
        return $this->contribuyentes[$nit] ?? null;
    }
    public function obtenerRangos(string $nit): ?array
    {
        return $this->rangos[$nit] ?? null;
    }
    public function existeFactura(string $numero): bool
    {
        $ruta = $this->dataDir . '/' . preg_replace('/[^A-Za-z0-9_-]/', '', $numero) . '.json';
        return file_exists($ruta);
    }
    public function guardarFactura(string $numero, array $factura): bool
    {
        $nombreLimpio = preg_replace('/[^A-Za-z0-9_-]/', '', $numero);
        $ruta = $this->dataDir . '/' . $nombreLimpio . '.json';
        $json = json_encode($factura, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return file_put_contents($ruta, $json) !== false;
    }
    public function obtenerFactura(string $numero): ?array
    {
        $nombreLimpio = preg_replace('/[^A-Za-z0-9_-]/', '', $numero);
        $ruta = $this->dataDir . '/' . $nombreLimpio . '.json';
        if (!file_exists($ruta)) {
            return null;
        }
        $contenido = file_get_contents($ruta);
        return json_decode($contenido, true);
    }
    public function listarFacturas(): array
    {
        $facturas = [];
        $archivos = glob($this->dataDir . '/*.json') ?: [];
        foreach ($archivos as $archivo) {
            $json = json_decode(file_get_contents($archivo), true);
            if ($json) {
                $facturas[] = $json;
            }
        }
        return $facturas;
    }
}
