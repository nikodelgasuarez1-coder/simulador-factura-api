<?php

header("Content-Type: application/json");

$metodo = $_SERVER['REQUEST_METHOD'];

switch ($metodo) {

    case 'GET':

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

        if (isset($_GET['id'])) {

            $id = (int) $_GET['id'];

            foreach ($resoluciones as $resolucion) {

                if ($resolucion['id'] === $id) {

                    http_response_code(200);

                    echo json_encode([
                        "datos" => $resolucion,
                        "banderas_ux" => [
                            "puede_emitir" => $resolucion['numero_actual'] < $resolucion['rango_hasta'],
                            "mensaje_alerta" => null
                        ]
                    ]);

                    exit;
                }
            }

            http_response_code(400);

            echo json_encode([
                "error" => "RESOLUCION_NO_ENCONTRADA",
                "mensaje" => "No existe una resolución con el identificador solicitado.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Verifique el identificador de la resolución."
                ]
            ]);

            exit;
        }

        http_response_code(200);

        echo json_encode([
            "datos" => $resoluciones,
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

        $campos = [
            "numero_resolucion",
            "prefijo",
            "rango_desde",
            "rango_hasta",
            "numero_actual",
            "fecha_inicio",
            "fecha_fin"
        ];

        foreach ($campos as $campo) {

            if (!isset($datos[$campo]) || $datos[$campo] === '') {

                $errores[] = [
                    "campo" => $campo,
                    "mensaje" => "El campo es obligatorio."
                ];
            }
        }

        if (
            isset($datos['rango_desde']) &&
            isset($datos['rango_hasta']) &&
            $datos['rango_desde'] >= $datos['rango_hasta']
        ) {

            $errores[] = [
                "campo" => "rango_hasta",
                "mensaje" => "El rango final debe ser mayor que el rango inicial."
            ];
        }

        if (!empty($errores)) {

            http_response_code(400);

            echo json_encode([
                "error" => "DATOS_RESOLUCION_INVALIDOS",
                "mensaje" => "Los datos de la resolución son incorrectos o están incompletos.",
                "errores" => $errores,
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Complete correctamente los datos de la resolución."
                ]
            ]);

            exit;
        }

        $nuevaResolucion = [
            "id" => 3,
            "numero_resolucion" => $datos['numero_resolucion'],
            "prefijo" => $datos['prefijo'],
            "rango_desde" => (int) $datos['rango_desde'],
            "rango_hasta" => (int) $datos['rango_hasta'],
            "numero_actual" => (int) $datos['numero_actual'],
            "fecha_inicio" => $datos['fecha_inicio'],
            "fecha_fin" => $datos['fecha_fin'],
            "vigente" => true
        ];

        http_response_code(201);

        echo json_encode([
            "mensaje" => "Resolución creada correctamente.",
            "datos" => $nuevaResolucion,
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
                "mensaje" => "Debe indicar el identificador de la resolución.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Indique el ID de la resolución."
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

        http_response_code(200);

        echo json_encode([
            "mensaje" => "Resolución actualizada correctamente.",
            "datos" => [
                "id" => $id,
                "resolucion" => $datos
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
                "mensaje" => "Debe indicar el identificador de la resolución.",
                "banderas_ux" => [
                    "puede_emitir" => false,
                    "mensaje_alerta" => "Indique el ID de la resolución."
                ]
            ]);

            exit;
        }

        $id = (int) $_GET['id'];

        http_response_code(200);

        echo json_encode([
            "mensaje" => "Resolución eliminada correctamente.",
            "resolucion_id" => $id,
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