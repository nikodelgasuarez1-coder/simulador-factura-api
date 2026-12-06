# Taller Práctico — Diseño de Contratos, Endpoints y Modelos JSON

## Simulador de Factura Electrónica — API First

**Asignatura:** Web Services  
**Programa:** Ingeniería de Sistemas / Tecnología en Desarrollo de Sistemas Informáticos  
**Universidad:** UTS  
**Estudiante:** Nikolas David Delgado Suarez

---

## 1. Contexto y propósito

El presente documento desarrolla el diseño e implementación de una API RESTful para un **Simulador de Factura Electrónica**, utilizando el enfoque **API First**.

El objetivo es definir los recursos, endpoints y contratos de intercambio de información en formato JSON que permitirán simular el proceso de facturación electrónica y su comunicación con la DIAN.

El diseño busca establecer estructuras claras para el intercambio de datos y permitir que la interfaz de usuario pueda reaccionar de acuerdo con las reglas de negocio mediante las **banderas de control UX**.

La implementación se realizó utilizando PHP y Apache mediante Laragon, manteniendo inicialmente los datos de forma simulada y sin utilizar una base de datos.

---

## 2. Parámetros y restricciones del sistema

El diseño de la API debe cumplir los siguientes parámetros:

- Todas las rutas deben utilizar el prefijo `/api/v1/`.
- El NIT del emisor debe manejarse como `string`.
- Los identificadores de recursos (`id`) deben manejarse como `integer`.
- Los valores monetarios deben manejarse con dos decimales.
- Las respuestas deben incluir el bloque `banderas_ux`.
- `banderas_ux` debe contener como mínimo:
  - `puede_emitir`
  - `mensaje_alerta`
- Los códigos HTTP utilizados serán:
  - `200 OK`
  - `201 Created`
  - `400 Bad Request`
  - `422 Unprocessable Entity`

---

## 3. Recursos principales

La API estará compuesta por los siguientes recursos:

| Recurso      | Endpoint base          | Descripción                                        |
| ------------ | ---------------------- | -------------------------------------------------- |
| Clientes     | `/api/v1/clientes`     | Gestión de los adquirientes de la factura.         |
| Productos    | `/api/v1/productos`    | Gestión de bienes y servicios.                     |
| Resoluciones | `/api/v1/resoluciones` | Control de rangos numéricos, prefijos y vigencias. |
| Facturas     | `/api/v1/facturas`     | Gestión de las facturas y sus detalles.            |

---

## 4. Diagrama conceptual de recursos

```text
                    ┌─────────────────────┐
                    │      CLIENTES       │
                    │ /api/v1/clientes    │
                    └──────────┬──────────┘
                               │
                               │ cliente_id
                               ▼
                    ┌─────────────────────┐
                    │      FACTURAS       │
                    │ /api/v1/facturas    │
                    └──────┬────────┬─────┘
                           │        │
             producto_id   │        │ resolucion_id
                           ▼        ▼
              ┌────────────────┐  ┌─────────────────────┐
              │   PRODUCTOS    │  │    RESOLUCIONES     │
              │/api/v1/productos│  │/api/v1/resoluciones│
              └────────────────┘  └─────────────────────┘
```

La factura consolida la información del cliente, los productos o ítems, la resolución utilizada y los cálculos de subtotal, IVA y total.

---

## 5. Tabla de Endpoints y Mapeo REST

La API utilizará el prefijo `/api/v1/` para todas sus rutas, cumpliendo con el versionado establecido para el sistema.

### 5.1 Clientes

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/v1/clientes` | Consultar la lista de clientes. |
| GET | `/api/v1/clientes/{id}` | Consultar un cliente específico. |
| POST | `/api/v1/clientes` | Registrar un nuevo cliente. |
| PUT | `/api/v1/clientes/{id}` | Actualizar los datos de un cliente. |
| DELETE | `/api/v1/clientes/{id}` | Eliminar un cliente. |

### 5.2 Productos

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/v1/productos` | Consultar el catálogo de productos. |
| GET | `/api/v1/productos/{id}` | Consultar un producto específico. |
| POST | `/api/v1/productos` | Registrar un nuevo producto. |
| PUT | `/api/v1/productos/{id}` | Actualizar los datos de un producto. |
| DELETE | `/api/v1/productos/{id}` | Eliminar un producto. |

### 5.3 Resoluciones

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/v1/resoluciones` | Consultar las resoluciones disponibles. |
| GET | `/api/v1/resoluciones/{id}` | Consultar una resolución específica. |
| POST | `/api/v1/resoluciones` | Registrar una nueva resolución. |
| PUT | `/api/v1/resoluciones/{id}` | Actualizar una resolución. |
| DELETE | `/api/v1/resoluciones/{id}` | Eliminar una resolución. |

### 5.4 Facturas

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/v1/facturas` | Consultar el histórico de facturas. |
| GET | `/api/v1/facturas/{id}` | Consultar una factura específica. |
| POST | `/api/v1/facturas` | Crear una nueva factura. |
| PUT | `/api/v1/facturas/{id}` | Actualizar una factura. |
| DELETE | `/api/v1/facturas/{id}` | Eliminar una factura. |

### 5.5 Paginación del histórico de facturas

Para consultar el histórico de facturas se utilizarán parámetros de consulta que permitan controlar la cantidad de resultados y la página solicitada.

Ejemplo:

```text
GET /api/v1/facturas?page=1&limit=10
```

- `page`: indica el número de página que se desea consultar.
- `limit`: indica la cantidad máxima de facturas que se mostrarán por página.

Este mecanismo permite consultar el histórico de facturas de forma organizada sin solicitar todos los registros en una sola petición.

---

# 6. Modelado de Contratos JSON

Los contratos JSON definen la estructura de los datos que serán enviados y recibidos por la API. Cada contrato debe respetar los tipos de datos y las restricciones establecidas para el sistema.

## 6.1 Escenario de éxito — Creación de una factura

**Código HTTP:** `201 Created`

Este escenario representa la creación exitosa de una factura. La solicitud contiene la información del cliente, la resolución utilizada y los productos incluidos en la factura.

### Petición

```json
{
  "cliente_id": 1,
  "resolucion_id": 1,
  "nit_emisor": "900123456-7",
  "items": [
    {
      "producto_id": 1,
      "cantidad": 2,
      "valor_unitario": 50000.00
    },
    {
      "producto_id": 2,
      "cantidad": 1,
      "valor_unitario": 80000.00
    }
  ]
}
```

### Respuesta

```json
{
  "datos": {
    "id": 3,
    "numero": "FE-000026",
    "cliente_id": 1,
    "resolucion_id": 1,
    "nit_emisor": "900123456-7",
    "estado": "emitida",
    "items": [
      {
        "producto_id": 1,
        "cantidad": 2,
        "valor_unitario": 50000.00,
        "subtotal": 100000.00,
        "gravado": true,
        "iva": 19000.00
      },
      {
        "producto_id": 2,
        "cantidad": 1,
        "valor_unitario": 80000.00,
        "subtotal": 80000.00,
        "gravado": true,
        "iva": 15200.00
      }
    ],
    "subtotal": 180000.00,
    "total_iva": 34200.00,
    "total_factura": 214200.00
  },
  "banderas_ux": {
    "puede_emitir": true,
    "mensaje_alerta": "Factura generada correctamente."
  }
}
```

El cálculo realizado es:

```text
Subtotal:
(2 × 50.000) + (1 × 80.000) = 180.000

IVA:
100.000 × 19% = 19.000
80.000 × 19% = 15.200

Total IVA:
19.000 + 15.200 = 34.200

Total factura:
180.000 + 34.200 = 214.200
```

---

## 6.2 Escenario de error — Resolución DIAN agotada

**Código HTTP:** `422 Unprocessable Entity`

Este escenario ocurre cuando el rango numérico autorizado por la resolución DIAN ha llegado a su límite.

La API verifica el valor actual de la resolución contra el límite autorizado:

```text
numero_actual >= rango_hasta
```

Cuando esta condición se cumple, la emisión de la factura es bloqueada.

### Respuesta

```json
{
  "error": "RESOLUCION_AGOTADA",
  "mensaje": "El rango numérico de la resolución DIAN ha llegado a su límite.",
  "banderas_ux": {
    "puede_emitir": false,
    "mensaje_alerta": "No es posible emitir la factura. El rango autorizado se encuentra agotado."
  }
}
```

La bandera `puede_emitir` permite que el Front-end bloquee el proceso de emisión y la propiedad `mensaje_alerta` proporciona una explicación comprensible para el usuario.

---

## 6.3 Escenario de error — Datos de cliente faltantes

**Código HTTP:** `400 Bad Request`

Este escenario ocurre cuando se intenta realizar una factura utilizando un cliente que no existe o cuando los datos requeridos son incorrectos o están incompletos.

### Respuesta

```json
{
  "error": "DATOS_FACTURA_INVALIDOS",
  "mensaje": "La información enviada contiene errores.",
  "errores": {
    "cliente_id": "El cliente indicado no existe.",
    "nit_emisor": "El nit_emisor debe ser una cadena de texto no vacía."
  },
  "banderas_ux": {
    "puede_emitir": false,
    "mensaje_alerta": "Corrija los campos indicados antes de emitir la factura."
  }
}
```

La estructura `errores` permite identificar específicamente los campos que deben ser corregidos antes de continuar con la operación.

---

# 7. Implementación y pruebas de la API

La implementación se realizó utilizando **PHP** y **Apache mediante Laragon**, manteniendo los datos de manera simulada y sin utilizar una base de datos en esta etapa.

## 7.1 Estructura del proyecto

```text
simulador-factura-api/
│
├── .htaccess
├── index.php
├── LEEME.md
│
└── api/
    └── v1/
        ├── clientes.php
        ├── productos.php
        ├── resoluciones.php
        └── facturas.php
```

## 7.2 Funcionalidades implementadas

La API implementa las siguientes funcionalidades:

- Operaciones `GET`, `POST`, `PUT` y `DELETE`.
- Consulta de recursos mediante identificador.
- Validación de datos recibidos mediante JSON.
- Validación de existencia de clientes.
- Validación de existencia de productos.
- Validación de existencia de resoluciones.
- Validación de cantidades.
- Validación de valores unitarios.
- Validación del NIT del emisor.
- Cálculo del subtotal.
- Cálculo del IVA.
- Cálculo del total de la factura.
- Cálculo del IVA únicamente para productos gravados.
- Identificación de productos exentos.
- Validación del agotamiento del rango de una resolución.
- Generación del número de factura utilizando el prefijo y consecutivo de la resolución.
- Paginación del histórico de facturas mediante `page` y `limit`.
- Respuestas estructuradas mediante `banderas_ux`.

## 7.3 Cálculo de IVA

Los productos pueden estar definidos como gravados o exentos.

Cuando un producto está gravado:

```text
IVA = subtotal del producto × 19%
```

Cuando un producto es exento:

```text
IVA = 0
```

Esto permite que la factura no aplique automáticamente IVA a productos que no estén marcados como gravados.

## 7.4 Paginación

El endpoint de facturas permite utilizar:

```text
GET /api/v1/facturas?page=1&limit=1
```

La respuesta incluye información de paginación:

```json
{
  "paginacion": {
    "pagina": 1,
    "limite": 1,
    "total_registros": 2
  }
}
```

## 7.5 Pruebas realizadas

Se realizaron pruebas de los métodos HTTP definidos para los cuatro recursos.

### Clientes

- `GET` lista de clientes.
- `GET` cliente por ID.
- `POST` creación.
- `PUT` actualización.
- `DELETE` eliminación.

### Productos

- `GET` lista de productos.
- `GET` producto por ID.
- `POST` creación.
- `PUT` actualización.
- `DELETE` eliminación.

### Resoluciones

- `GET` lista de resoluciones.
- `GET` resolución por ID.
- `POST` creación.
- `PUT` actualización.
- `DELETE` eliminación.

### Facturas

- `GET` lista de facturas.
- `GET` factura por ID.
- `POST` creación.
- `PUT` actualización.
- `DELETE` eliminación.
- Prueba de paginación.
- Prueba de producto gravado.
- Prueba de producto exento.
- Prueba de resolución agotada.
- Prueba de datos inválidos.

Los métodos fueron probados mediante peticiones HTTP utilizando el servidor Apache de Laragon.

---

# 8. Validación de los contratos JSON

Los contratos diseñados cumplen con los parámetros establecidos para el simulador:

- Todas las rutas utilizan el prefijo `/api/v1/`.
- Los identificadores de recursos utilizan el tipo `integer`.
- El NIT del emisor se maneja como `string`.
- Los valores monetarios se representan con dos decimales.
- Las respuestas incluyen el bloque `banderas_ux`.
- `puede_emitir` utiliza un valor booleano.
- `mensaje_alerta` utiliza una cadena de texto o `null`.
- Los escenarios de error utilizan los códigos HTTP establecidos:
  - `400 Bad Request`
  - `422 Unprocessable Entity`
- La creación exitosa de una factura utiliza `201 Created`.
- La API valida los datos recibidos antes de procesar una factura.
- La API verifica la existencia de los recursos relacionados.
- La API diferencia entre productos gravados y exentos.
- La API verifica el límite de la resolución antes de emitir una factura.
- La API permite consultar el histórico de facturas mediante paginación.

Los objetos JSON fueron estructurados de manera jerárquica para facilitar el intercambio de información entre el Front-end y la API.

---

# 9. Enfoque predictivo y experiencia de usuario

El bloque `banderas_ux` permite que la interfaz de usuario conozca el resultado de determinadas reglas de negocio sin tener que interpretar directamente la lógica interna del sistema.

La propiedad `puede_emitir` indica si la factura puede continuar con el proceso de emisión:

- `true`: la emisión puede continuar.
- `false`: la emisión debe bloquearse.

La propiedad `mensaje_alerta` proporciona información comprensible para el usuario cuando existe una condición que impide continuar con el proceso.

Este mecanismo se utiliza especialmente en situaciones como:

- Agotamiento de una resolución DIAN.
- Datos inválidos.
- Información incompleta.
- Errores relacionados con los datos necesarios para emitir una factura.

De esta manera, el Front-end puede reaccionar de forma predictiva ante las reglas de negocio de la API.

---

# 10. Conclusiones

El diseño e implementación realizados establecen los contratos y endpoints necesarios para un **Simulador de Factura Electrónica** bajo el enfoque **API First**.

Se definieron los cuatro recursos principales:

1. Clientes.
2. Productos.
3. Resoluciones.
4. Facturas.

Cada recurso cuenta con sus respectivas rutas REST y métodos HTTP correspondientes.

También se implementaron los principales escenarios de facturación:

1. Creación exitosa de una factura mediante `201 Created`.
2. Resolución DIAN agotada mediante `422 Unprocessable Entity`.
3. Datos inválidos mediante `400 Bad Request`.

La implementación también incorpora validaciones para los datos recibidos, comprobación de existencia de recursos relacionados, cálculo de subtotal, IVA y total, diferenciación entre productos gravados y exentos y paginación del histórico de facturas.

Finalmente, las `banderas_ux` permiten representar de forma sencilla las reglas de negocio que afectan directamente el comportamiento de la interfaz de usuario, facilitando el bloqueo de operaciones cuando no es posible emitir una factura y proporcionando mensajes claros para orientar al usuario.
