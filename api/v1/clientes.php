<?php

header("Content-Type: application/json");

$metodo = $_SERVER['REQUEST_METHOD'];

switch ($metodo) {

    /*
    |--------------------------------------------------------------------------
    | GET
    |--------------------------------------------------------------------------
    */

    case 'GET':

        $clientes = [
            [
                "id" => 1,
                "nit_cedula" => "1098765432",
                "razon_social" => "Cliente de Prueba S.A.S.",
                "correo_electronico" => "cliente@correo.com"
            ],
            [
                "id" => 2,
                "nit_cedula" => "900123456-7",
                "razon_social" => "Empresa Ejemplo S.A.S.",
                "correo_electronico" => "empresa@correo.com"
            ]
        ];

        if (isset($_GET['id'])) {

            $id = (int) $_GET['id'];

            foreach ($clientes as $cliente) {

                if ($cliente['id'] === $id) {

                    http_response_code(200);

                    echo json_encode([
                        "datos" => $cliente,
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
                "error" => "CLIENTE_NO_ENCONTRADO",
                "mensaje" => "No existe un cliente con el identificador solicitado.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Verifique el identificador del cliente."
                ]
            ]);

            exit;
        }

        http_response_code(200);

        echo json_encode([
            "datos" => $clientes,
            "banderas_ux" => [
                "puede_emitir" => true,
                "mensaje_alerta" => null
            ]
        ]);

        break;


    /*
    |--------------------------------------------------------------------------
    | POST
    |--------------------------------------------------------------------------
    */

    case 'POST':

        // Leer el JSON enviado por el cliente
        $input = file_get_contents("php://input");

        // Convertir JSON a arreglo PHP
        $datos = json_decode($input, true);

        // Validar que el JSON sea correcto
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

        // Validar campos obligatorios
        $errores = [];

        if (!isset($datos['nit_cedula']) || trim($datos['nit_cedula']) === '') {

            $errores[] = [
                "campo" => "nit_cedula",
                "mensaje" => "El NIT o documento del cliente es obligatorio."
            ];
        }

        if (!isset($datos['razon_social']) || trim($datos['razon_social']) === '') {

            $errores[] = [
                "campo" => "razon_social",
                "mensaje" => "La razón social es obligatoria."
            ];
        }

        if (!isset($datos['correo_electronico']) || trim($datos['correo_electronico']) === '') {

            $errores[] = [
                "campo" => "correo_electronico",
                "mensaje" => "El correo electrónico es obligatorio."
            ];
        }

        // Validar formato del correo
        if (
            isset($datos['correo_electronico']) &&
            !filter_var($datos['correo_electronico'], FILTER_VALIDATE_EMAIL)
        ) {

            $errores[] = [
                "campo" => "correo_electronico",
                "mensaje" => "El correo electrónico no tiene un formato válido."
            ];
        }

        // Si existen errores, responder 400
        if (!empty($errores)) {

            http_response_code(400);

            echo json_encode([
                "error" => "DATOS_CLIENTE_INVALIDOS",
                "mensaje" => "Los datos enviados del cliente son incorrectos o están incompletos.",
                "errores" => $errores,
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Complete correctamente los datos del cliente."
                ]
            ]);

            exit;
        }

        // Simulación de creación sin base de datos
        $nuevoCliente = [
            "id" => 3,
            "nit_cedula" => $datos['nit_cedula'],
            "razon_social" => $datos['razon_social'],
            "correo_electronico" => $datos['correo_electronico']
        ];

        // Respuesta exitosa
        http_response_code(201);

        echo json_encode([
            "mensaje" => "Cliente creado correctamente.",
            "datos" => $nuevoCliente,
            "banderas_ux" => [
                "puede_emitir" => true,
                "mensaje_alerta" => null
            ]
        ]);

        break;


    /*
    |--------------------------------------------------------------------------
    | Métodos todavía no implementados
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | PUT
    |--------------------------------------------------------------------------
    */

    case 'PUT':

        // Verificar que se haya enviado un ID
        if (!isset($_GET['id'])) {

            http_response_code(400);

            echo json_encode([
                "error" => "ID_REQUERIDO",
                "mensaje" => "Debe indicar el identificador del cliente que desea actualizar.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Indique el ID del cliente."
                ]
            ]);

            exit;
        }

        $id = (int) $_GET['id'];

        // Leer el JSON
        $input = file_get_contents("php://input");

        $datos = json_decode($input, true);

        // Validar JSON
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

        // Validar campos
        $errores = [];

        if (!isset($datos['nit_cedula']) || trim($datos['nit_cedula']) === '') {

            $errores[] = [
                "campo" => "nit_cedula",
                "mensaje" => "El NIT o documento del cliente es obligatorio."
            ];
        }

        if (!isset($datos['razon_social']) || trim($datos['razon_social']) === '') {

            $errores[] = [
                "campo" => "razon_social",
                "mensaje" => "La razón social es obligatoria."
            ];
        }

        if (!isset($datos['correo_electronico']) || trim($datos['correo_electronico']) === '') {

            $errores[] = [
                "campo" => "correo_electronico",
                "mensaje" => "El correo electrónico es obligatorio."
            ];
        }

        if (
            isset($datos['correo_electronico']) &&
            !filter_var($datos['correo_electronico'], FILTER_VALIDATE_EMAIL)
        ) {

            $errores[] = [
                "campo" => "correo_electronico",
                "mensaje" => "El correo electrónico no tiene un formato válido."
            ];
        }

        // Si hay errores
        if (!empty($errores)) {

            http_response_code(400);

            echo json_encode([
                "error" => "DATOS_CLIENTE_INVALIDOS",
                "mensaje" => "Los datos enviados del cliente son incorrectos o están incompletos.",
                "errores" => $errores,
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Complete correctamente los datos del cliente."
                ]
            ]);

            exit;
        }

        // Simulación de actualización
        $clienteActualizado = [
            "id" => $id,
            "nit_cedula" => $datos['nit_cedula'],
            "razon_social" => $datos['razon_social'],
            "correo_electronico" => $datos['correo_electronico']
        ];

        http_response_code(200);

        echo json_encode([
            "mensaje" => "Cliente actualizado correctamente.",
            "datos" => $clienteActualizado,
            "banderas_ux" => [
                "puede_emitir" => true,
                "mensaje_alerta" => null
            ]
        ]);

        break;
    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    case 'DELETE':

        // Verificar que se haya enviado un ID
        if (!isset($_GET['id'])) {

            http_response_code(400);

            echo json_encode([
                "error" => "ID_REQUERIDO",
                "mensaje" => "Debe indicar el identificador del cliente que desea eliminar.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Indique el ID del cliente."
                ]
            ]);

            exit;
        }

        $id = (int) $_GET['id'];

        // Simulación de eliminación
        http_response_code(200);

        echo json_encode([
            "mensaje" => "Cliente eliminado correctamente.",
            "cliente_id" => $id,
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