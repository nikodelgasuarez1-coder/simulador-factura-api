# Taller SOAP PHP UTS

## Requisitos
PHP 8.1 o superior con `soap`, `dom`, `libxml`, `SimpleXML` y `openssl` habilitadas. No utiliza base de datos.

## Arranque local
Desde la raíz del proyecto, ejecute `php -S localhost:8080 router.php`. Mantenga esa terminal abierta.

- Catálogo: http://localhost:8080/index.php
- WSDL: http://localhost:8080/servicio.php?wsdl
- Endpoint SOAP: http://localhost:8080/servicio.php

En otra terminal use `php client/cliente.php` para abrir el menú interactivo y `php client/pruebas.php` para ejecutar las seis pruebas. Las facturas aprobadas se guardan como archivos JSON en `data/facturas/`. Para cURL, revise el ejemplo de interoperabilidad en la guía y envíe `peticiones/ConsultarRangos.xml` al endpoint.
