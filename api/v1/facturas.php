<?php

header("Content-Type: application/json");

// ======================================================
// DATOS SIMULADOS
// ======================================================

$clientes = [
    [
        "id" => 1,
        "nit" => "1098765432",
        "razon_social" => "Cliente Ejemplo S.A.S.",
        "correo" => "cliente@ejemplo.com"
    ],
    [
        "id" => 2,
        "nit" => "900123456-1",
        "razon_social" => "Empresa Demo S.A.S.",
        "correo" => "contacto@demo.com"
    ]
];

$productos = [
    [
        "id" => 1,
        "nombre" => "Computador portátil",
        "tipo" => "bien",
        "gravado" => true,
        "valor_unitario" => 2500000.00
    ],
    [
        "id" => 2,
        "nombre" => "Servicio de mantenimiento",
        "tipo" => "servicio",
        "gravado" => true,
        "valor_unitario" => 150000.00
    ],
    [
        "id" => 3,
        "nombre" => "Producto exento",
        "tipo" => "bien",
        "gravado" => false,
        "valor_unitario" => 100000.00
    ]
];

$resoluciones = [
    [
        "id" => 1,
        "numero_resolucion" => "18764000012345",
        "prefijo" => "FE",
        "rango_desde" => 1,
        "rango_hasta" => 1000,
        "numero_actual" => 25,
        "fecha_inicio" => "2026-01-01",
        "fecha_fin" => "2026-12-31",
        "vigente" => true
    ],
    [
        "id" => 2,
        "numero_resolucion" => "18764000054321",
        "prefijo" => "FV",
        "rango_desde" => 1,
        "rango_hasta" => 500,
        "numero_actual" => 500,
        "fecha_inicio" => "2026-01-01",
        "fecha_fin" => "2026-12-31",
        "vigente" => true
    ]
];

// Facturas simuladas
$facturas = [
    [
        "id" => 1,
        "numero" => "FE-000001",
        "cliente_id" => 1,
        "resolucion_id" => 1,
        "estado" => "emitida",
        "subtotal" => 180000.00,
        "total_iva" => 34200.00,
        "total_factura" => 214200.00
    ],
    [
        "id" => 2,
        "numero" => "FE-000002",
        "cliente_id" => 2,
        "resolucion_id" => 1,
        "estado" => "emitida",
        "subtotal" => 250000.00,
        "total_iva" => 47500.00,
        "total_factura" => 297500.00
    ]
];

// ======================================================
// FUNCIÓN PARA RESPUESTA UX
// ======================================================

function banderasUX($puedeEmitir = true, $mensaje = null)
{
    return [
        "puede_emitir" => $puedeEmitir,
        "mensaje_alerta" => $mensaje
    ];
}

// ======================================================
// MÉTODO Y DATOS DE LA PETICIÓN
// ======================================================

$metodo = $_SERVER["REQUEST_METHOD"];

$id = isset($_GET["id"]) ? (int) $_GET["id"] : null;

$input = file_get_contents("php://input");

$datos = json_decode($input, true);

// ======================================================
// GET
// ======================================================

if ($metodo === "GET") {

    // GET /api/v1/facturas/{id}
    if ($id !== null) {

        foreach ($facturas as $factura) {

            if ($factura["id"] === $id) {

                http_response_code(200);

                echo json_encode([
                    "datos" => $factura,
                    "banderas_ux" => banderasUX()
                ]);

                exit;
            }
        }

        http_response_code(400);

        echo json_encode([
            "error" => "FACTURA_NO_ENCONTRADA",
            "mensaje" => "No se encontró la factura solicitada.",
            "banderas_ux" => banderasUX(
                false,
                "La factura solicitada no existe."
            )
        ]);

        exit;
    }

    // ==================================================
    // PAGINACIÓN
    // ==================================================

    $page = isset($_GET["page"]) ? (int) $_GET["page"] : 1;
    $limit = isset($_GET["limit"]) ? (int) $_GET["limit"] : 10;

    if ($page < 1) {
        $page = 1;
    }

    if ($limit < 1) {
        $limit = 10;
    }

    $inicio = ($page - 1) * $limit;

    $facturasPagina = array_slice(
        $facturas,
        $inicio,
        $limit
    );

    http_response_code(200);

    echo json_encode([
        "datos" => $facturasPagina,
        "paginacion" => [
            "pagina" => $page,
            "limite" => $limit,
            "total_registros" => count($facturas)
        ],
        "banderas_ux" => banderasUX()
    ]);

    exit;
}

// ======================================================
// POST
// ======================================================

if ($metodo === "POST") {

    $errores = [];

    // --------------------------------------------------
    // Validar JSON
    // --------------------------------------------------

    if (!is_array($datos)) {

        http_response_code(400);

        echo json_encode([
            "error" => "JSON_INVALIDO",
            "mensaje" => "El cuerpo de la solicitud debe contener un JSON válido.",
            "banderas_ux" => banderasUX(
                false,
                "Revise la información enviada."
            )
        ]);

        exit;
    }

    // --------------------------------------------------
    // Validar cliente_id
    // --------------------------------------------------

    if (!isset($datos["cliente_id"])) {

        $errores["cliente_id"] = "El campo cliente_id es obligatorio.";

    } elseif (!is_int($datos["cliente_id"]) && !ctype_digit((string) $datos["cliente_id"])) {

        $errores["cliente_id"] = "cliente_id debe ser un número entero.";

    } else {

        $clienteExiste = false;

        foreach ($clientes as $cliente) {

            if ($cliente["id"] === (int) $datos["cliente_id"]) {
                $clienteExiste = true;
                break;
            }
        }

        if (!$clienteExiste) {
            $errores["cliente_id"] = "El cliente indicado no existe.";
        }
    }

    // --------------------------------------------------
    // Validar resolución
    // --------------------------------------------------

    if (!isset($datos["resolucion_id"])) {

        $errores["resolucion_id"] = "El campo resolucion_id es obligatorio.";

    } elseif (!is_int($datos["resolucion_id"]) && !ctype_digit((string) $datos["resolucion_id"])) {

        $errores["resolucion_id"] = "resolucion_id debe ser un número entero.";

    } else {

        $resolucionExiste = false;

        foreach ($resoluciones as $resolucion) {

            if ($resolucion["id"] === (int) $datos["resolucion_id"]) {
                $resolucionExiste = true;
                break;
            }
        }

        if (!$resolucionExiste) {
            $errores["resolucion_id"] = "La resolución indicada no existe.";
        }
    }

    // --------------------------------------------------
    // Validar NIT
    // --------------------------------------------------

    if (!isset($datos["nit_emisor"])) {

        $errores["nit_emisor"] = "El campo nit_emisor es obligatorio.";

    } elseif (!is_string($datos["nit_emisor"]) || trim($datos["nit_emisor"]) === "") {

        $errores["nit_emisor"] = "El nit_emisor debe ser una cadena de texto no vacía.";
    }

    // --------------------------------------------------
    // Validar items
    // --------------------------------------------------

    if (!isset($datos["items"])) {

        $errores["items"] = "El campo items es obligatorio.";

    } elseif (!is_array($datos["items"]) || count($datos["items"]) === 0) {

        $errores["items"] = "Debe existir al menos un producto en la factura.";

    } else {

        foreach ($datos["items"] as $indice => $item) {

            $campo = "items[" . $indice . "]";

            if (!isset($item["producto_id"])) {

                $errores[$campo . ".producto_id"] =
                    "El producto_id es obligatorio.";

            } else {

                $productoExiste = false;

                foreach ($productos as $producto) {

                    if ($producto["id"] === (int) $item["producto_id"]) {
                        $productoExiste = true;
                        break;
                    }
                }

                if (!$productoExiste) {

                    $errores[$campo . ".producto_id"] =
                        "El producto indicado no existe.";
                }
            }

            if (!isset($item["cantidad"])) {

                $errores[$campo . ".cantidad"] =
                    "La cantidad es obligatoria.";

            } elseif (!is_numeric($item["cantidad"]) || $item["cantidad"] <= 0) {

                $errores[$campo . ".cantidad"] =
                    "La cantidad debe ser mayor que cero.";
            }

            if (!isset($item["valor_unitario"])) {

                $errores[$campo . ".valor_unitario"] =
                    "El valor_unitario es obligatorio.";

            } elseif (!is_numeric($item["valor_unitario"]) || $item["valor_unitario"] < 0) {

                $errores[$campo . ".valor_unitario"] =
                    "El valor_unitario debe ser un número mayor o igual a cero.";
            }
        }
    }

    // --------------------------------------------------
    // Si existen errores
    // --------------------------------------------------

    if (count($errores) > 0) {

        http_response_code(400);

        echo json_encode([
            "error" => "DATOS_FACTURA_INVALIDOS",
            "mensaje" => "La información enviada contiene errores.",
            "errores" => $errores,
            "banderas_ux" => banderasUX(
                false,
                "Corrija los campos indicados antes de emitir la factura."
            )
        ]);

        exit;
    }

    // ==================================================
    // BUSCAR RESOLUCIÓN
    // ==================================================

    $resolucionSeleccionada = null;

    foreach ($resoluciones as $resolucion) {

        if ($resolucion["id"] === (int) $datos["resolucion_id"]) {

            $resolucionSeleccionada = $resolucion;
            break;
        }
    }

    // ==================================================
    // VALIDAR RESOLUCIÓN AGOTADA
    // ==================================================

    if (
        $resolucionSeleccionada["numero_actual"] >=
        $resolucionSeleccionada["rango_hasta"]
    ) {

        http_response_code(422);

        echo json_encode([
            "error" => "RESOLUCION_AGOTADA",
            "mensaje" => "El rango numérico de la resolución DIAN ha llegado a su límite.",
            "banderas_ux" => banderasUX(
                false,
                "No es posible emitir la factura. El rango autorizado se encuentra agotado."
            )
        ]);

        exit;
    }

    // ==================================================
    // CALCULAR FACTURA
    // ==================================================

    $subtotal = 0;
    $totalIva = 0;
    $itemsCalculados = [];

    foreach ($datos["items"] as $item) {

        $productoSeleccionado = null;

        foreach ($productos as $producto) {

            if ($producto["id"] === (int) $item["producto_id"]) {

                $productoSeleccionado = $producto;
                break;
            }
        }

        $cantidad = (float) $item["cantidad"];
        $valorUnitario = (float) $item["valor_unitario"];

        $subtotalItem = $cantidad * $valorUnitario;

        // IVA solamente si el producto está gravado
        if ($productoSeleccionado["gravado"] === true) {

            $ivaItem = $subtotalItem * 0.19;

        } else {

            $ivaItem = 0;
        }

        $subtotal += $subtotalItem;
        $totalIva += $ivaItem;

        $itemsCalculados[] = [
            "producto_id" => (int) $item["producto_id"],
            "cantidad" => $cantidad,
            "valor_unitario" => round($valorUnitario, 2),
            "subtotal" => round($subtotalItem, 2),
            "gravado" => $productoSeleccionado["gravado"],
            "iva" => round($ivaItem, 2)
        ];
    }

    $subtotal = round($subtotal, 2);
    $totalIva = round($totalIva, 2);
    $totalFactura = round($subtotal + $totalIva, 2);

    // ==================================================
    // GENERAR NÚMERO DE FACTURA
    // ==================================================

    $nuevoNumero = $resolucionSeleccionada["numero_actual"] + 1;

    $numeroFactura =
        $resolucionSeleccionada["prefijo"] .
        "-" .
        str_pad($nuevoNumero, 6, "0", STR_PAD_LEFT);

    // ==================================================
    // RESPUESTA EXITOSA
    // ==================================================

    http_response_code(201);

    echo json_encode([
        "datos" => [
            "id" => 3,
            "numero" => $numeroFactura,
            "cliente_id" => (int) $datos["cliente_id"],
            "resolucion_id" => (int) $datos["resolucion_id"],
            "nit_emisor" => $datos["nit_emisor"],
            "estado" => "emitida",
            "items" => $itemsCalculados,
            "subtotal" => $subtotal,
            "total_iva" => $totalIva,
            "total_factura" => $totalFactura
        ],
        "banderas_ux" => banderasUX(
            true,
            "Factura generada correctamente."
        )
    ]);

    exit;
}

// ======================================================
// PUT
// ======================================================

if ($metodo === "PUT") {

    if ($id === null) {

        http_response_code(400);

        echo json_encode([
            "error" => "ID_REQUERIDO",
            "mensaje" => "Debe indicar el ID de la factura.",
            "banderas_ux" => banderasUX(
                false,
                "Indique el ID de la factura que desea actualizar."
            )
        ]);

        exit;
    }

    if (!is_array($datos)) {

        http_response_code(400);

        echo json_encode([
            "error" => "JSON_INVALIDO",
            "mensaje" => "El cuerpo de la solicitud debe contener un JSON válido.",
            "banderas_ux" => banderasUX(
                false,
                "Revise la información enviada."
            )
        ]);

        exit;
    }

    http_response_code(200);

    echo json_encode([
        "mensaje" => "Factura actualizada correctamente.",
        "datos" => [
            "id" => $id,
            "actualizacion" => $datos
        ],
        "banderas_ux" => banderasUX(
            true,
            "La factura fue actualizada correctamente."
        )
    ]);

    exit;
}

// ======================================================
// DELETE
// ======================================================

if ($metodo === "DELETE") {

    if ($id === null) {

        http_response_code(400);

        echo json_encode([
            "error" => "ID_REQUERIDO",
            "mensaje" => "Debe indicar el ID de la factura.",
            "banderas_ux" => banderasUX(
                false,
                "Indique el ID de la factura que desea eliminar."
            )
        ]);

        exit;
    }

    http_response_code(200);

    echo json_encode([
        "mensaje" => "Factura eliminada correctamente.",
        "datos" => [
            "id" => $id
        ],
        "banderas_ux" => banderasUX(
            true,
            "La factura fue eliminada correctamente."
        )
    ]);

    exit;
}

// ======================================================
// MÉTODO NO PERMITIDO
// ======================================================

http_response_code(400);

echo json_encode([
    "error" => "METODO_NO_PERMITIDO",
    "mensaje" => "El método HTTP utilizado no está contemplado para este recurso.",
    "banderas_ux" => banderasUX(
        false,
        "Utilice GET, POST, PUT o DELETE."
    )
]);