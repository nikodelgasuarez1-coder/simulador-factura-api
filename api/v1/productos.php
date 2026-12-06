<?php

header("Content-Type: application/json");

$metodo = $_SERVER['REQUEST_METHOD'];

switch ($metodo) {

    case 'GET':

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

        if (isset($_GET['id'])) {

            $id = (int) $_GET['id'];

            foreach ($productos as $producto) {

                if ($producto['id'] === $id) {

                    http_response_code(200);

                    echo json_encode([
                        "datos" => $producto,
                        "banderas_ux" => [
                            "puede_emitir" => true,
                            "mensaje_alerta" => null
                        ]
                    ]);

                    exit;
                }
            }

            http_response_code(400);

            echo json_encode([
                "error" => "PRODUCTO_NO_ENCONTRADO",
                "mensaje" => "No existe un producto con el identificador solicitado.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Verifique el identificador del producto."
                ]
            ]);

            exit;
        }

        http_response_code(200);

        echo json_encode([
            "datos" => $productos,
            "banderas_ux" => [
                "puede_emitir" => true,
                "mensaje_alerta" => null
            ]
        ]);

        break;


    case 'POST':

        $input = file_get_contents("php://input");
        $datos = json_decode($input, true);

        if (json_last_error() !== JSON_ERROR_NONE) {

            http_response_code(400);

            echo json_encode([
                "error" => "JSON_INVALIDO",
                "mensaje" => "El cuerpo de la petición no es un JSON válido.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Verifique el formato de los datos enviados."
                ]
            ]);

            exit;
        }

        $errores = [];

        if (!isset($datos['nombre']) || trim($datos['nombre']) === '') {

            $errores[] = [
                "campo" => "nombre",
                "mensaje" => "El nombre del producto es obligatorio."
            ];
        }

        if (
            !isset($datos['tipo']) ||
            !in_array($datos['tipo'], ['bien', 'servicio'])
        ) {

            $errores[] = [
                "campo" => "tipo",
                "mensaje" => "El tipo debe ser bien o servicio."
            ];
        }

        if (!isset($datos['gravado']) || !is_bool($datos['gravado'])) {

            $errores[] = [
                "campo" => "gravado",
                "mensaje" => "El campo gravado debe ser booleano."
            ];
        }

        if (
            !isset($datos['valor_unitario']) ||
            !is_numeric($datos['valor_unitario']) ||
            $datos['valor_unitario'] < 0
        ) {

            $errores[] = [
                "campo" => "valor_unitario",
                "mensaje" => "El valor unitario debe ser numérico y no negativo."
            ];
        }

        if (!empty($errores)) {

            http_response_code(400);

            echo json_encode([
                "error" => "DATOS_PRODUCTO_INVALIDOS",
                "mensaje" => "Los datos del producto son incorrectos o están incompletos.",
                "errores" => $errores,
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Complete correctamente los datos del producto."
                ]
            ]);

            exit;
        }

        $nuevoProducto = [
            "id" => 4,
            "nombre" => $datos['nombre'],
            "tipo" => $datos['tipo'],
            "gravado" => $datos['gravado'],
            "valor_unitario" => (float) $datos['valor_unitario']
        ];

        http_response_code(201);

        echo json_encode([
            "mensaje" => "Producto creado correctamente.",
            "datos" => $nuevoProducto,
            "banderas_ux" => [
                "puede_emitir" => true,
                "mensaje_alerta" => null
            ]
        ]);

        break;


    case 'PUT':

        if (!isset($_GET['id'])) {

            http_response_code(400);

            echo json_encode([
                "error" => "ID_REQUERIDO",
                "mensaje" => "Debe indicar el identificador del producto.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Indique el ID del producto."
                ]
            ]);

            exit;
        }

        $id = (int) $_GET['id'];

        $input = file_get_contents("php://input");
        $datos = json_decode($input, true);

        if (json_last_error() !== JSON_ERROR_NONE) {

            http_response_code(400);

            echo json_encode([
                "error" => "JSON_INVALIDO",
                "mensaje" => "El cuerpo de la petición no es un JSON válido.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Verifique el formato de los datos enviados."
                ]
            ]);

            exit;
        }

        $errores = [];

        if (!isset($datos['nombre']) || trim($datos['nombre']) === '') {

            $errores[] = [
                "campo" => "nombre",
                "mensaje" => "El nombre del producto es obligatorio."
            ];
        }

        if (
            !isset($datos['tipo']) ||
            !in_array($datos['tipo'], ['bien', 'servicio'])
        ) {

            $errores[] = [
                "campo" => "tipo",
                "mensaje" => "El tipo debe ser bien o servicio."
            ];
        }

        if (!isset($datos['gravado']) || !is_bool($datos['gravado'])) {

            $errores[] = [
                "campo" => "gravado",
                "mensaje" => "El campo gravado debe ser booleano."
            ];
        }

        if (
            !isset($datos['valor_unitario']) ||
            !is_numeric($datos['valor_unitario']) ||
            $datos['valor_unitario'] < 0
        ) {

            $errores[] = [
                "campo" => "valor_unitario",
                "mensaje" => "El valor unitario debe ser numérico y no negativo."
            ];
        }

        if (!empty($errores)) {

            http_response_code(400);

            echo json_encode([
                "error" => "DATOS_PRODUCTO_INVALIDOS",
                "mensaje" => "Los datos del producto son incorrectos o están incompletos.",
                "errores" => $errores,
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Complete correctamente los datos del producto."
                ]
            ]);

            exit;
        }

        http_response_code(200);

        echo json_encode([
            "mensaje" => "Producto actualizado correctamente.",
            "datos" => [
                "id" => $id,
                "nombre" => $datos['nombre'],
                "tipo" => $datos['tipo'],
                "gravado" => $datos['gravado'],
                "valor_unitario" => (float) $datos['valor_unitario']
            ],
            "banderas_ux" => [
                "puede_emitir" => true,
                "mensaje_alerta" => null
            ]
        ]);

        break;


    case 'DELETE':

        if (!isset($_GET['id'])) {

            http_response_code(400);

            echo json_encode([
                "error" => "ID_REQUERIDO",
                "mensaje" => "Debe indicar el identificador del producto.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Indique el ID del producto."
                ]
            ]);

            exit;
        }

        $id = (int) $_GET['id'];

        http_response_code(200);

        echo json_encode([
            "mensaje" => "Producto eliminado correctamente.",
            "producto_id" => $id,
            "banderas_ux" => [
                "puede_emitir" => true,
                "mensaje_alerta" => null
            ]
        ]);

        break;


    default:

        http_response_code(400);

        echo json_encode([
            "error" => "METODO_NO_VALIDO",
            "mensaje" => "El método HTTP utilizado no está permitido para este recurso.",
            "banderas_ux" => [
                "puede_emitir" => false,
                "mensaje_alerta" => "Utilice un método HTTP permitido."
            ]
        ]);

        break;
}