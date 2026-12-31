# Changelog

All notable changes to `laravel-factura-mx` will be documented in this file.

## v3.1.1 - 2026-12-31

No requiere cambios al actualizar.

### Corregido

- El PDF de una factura timbrada fallaba con `Class "QrCode" not found` en toda instalación sin
  `simplesoftwareio/simple-qrcode`. Con la configuración por default, el PAC timbraba pero no se guardaba
  nada y la factura quedaba en borrador. Si te pasó, vuelve a timbrarla: se recupera el timbre original, sin
  duplicar.

## v3.1.0 - 2026-12-31

No requiere cambios de código. Revisa la nota de «Seguridad» si tu aplicación cancela facturas.

### Seguridad

- El acuse de cancelación se guarda en el disco de `filesystem_disk` (`local` por default), igual que el
  XML timbrado. Antes iba siempre al disco `public`, aunque configuraras otro. Los acuses anteriores se
  siguen leyendo, pero no se mueven solos. Si tu código busca los acuses nuevos en `public`, usa el disco
  que indica el campo `storage` del documento. Con `filesystem_disk` en un disco privado, muévelos una vez:

  ```php
  $disk = config('jiagbrody-laravel-factura-mx.filesystem_disk');

  InvoiceDocument::where('storage', 'public')->where('file_path', 'files/acuses')
      ->eachById(function (InvoiceDocument $document) use ($disk) {
          $content = Storage::disk('public')->get($document->file);

          if ($content !== null && Storage::disk($disk)->put($document->file, $content)) {
              $document->update(['storage' => $disk]);
              Storage::disk('public')->delete($document->file);
          }
      });
  ```

### Cambiado

- `phpcfdi/cfdi-to-json` sube de `^0.3.4` a `^0.4`. El formato del CFDI convertido no cambia; queda
  fijado con pruebas nuevas.
- El PDF ya no busca un logo con nombre fijo en `storage/layout/`. El logo se declara en la nueva clave
  `pdf_logo_path`; sin ella, el PDF sale sin logo.

### Eliminado

- `FinkokPac::getStampTestData()` y las clases de `Finkok\ExampleData`: el paquete no las usaba y
  `getResponse()` fallaba siempre.

### Interno

- `CONTRIBUTING.md` con las reglas de versiones: qué es API pública y cuándo se publica una versión mayor.
- Pest 5 (PHPUnit 13) en PHP 8.4+ con Laravel 13. En PHP 8.3 o Laravel 12 se sigue usando Pest 4,
  porque Pest 5 no los soporta.
- Los tests de sellado usan el CSD de pruebas que cada quien descarga del SAT, sin depender del nombre
  de los archivos; los pasos están en el README. El test de creación de un ingreso, que se saltaba y
  había quedado obsoleto, se reescribió con la API actual y comprueba sello y totales.
- Pruebas de ingreso, egreso y complemento de pago que sellan y validan cada CFDI, con datos ficticios. En
  CI corren en un job aparte que descarga el CSD de pruebas del SAT.
- Nueva carpeta `workbench/private/`, ignorada por git, para el CSD de pruebas y los accesos del PAC de
  cada quien. `.gitignore` excluye además `.env` y los archivos de certificados y llaves.

## v3.0.0 - 2026-12-31

### Cambiado — con ruptura

- **Requisitos mínimos: PHP ^8.3 y Laravel ^12 | ^13.** Antes: PHP ^8.2 sin restricción explícita
  de Laravel. Laravel 11 sale del soporte por fin de su ventana de seguridad; PHP 8.2 sale porque
  Laravel 13 exige PHP >= 8.3 y `pest-plugin-laravel` solo soporta Laravel 13 desde su v4, que a su
  vez pide PHP ^8.3. No hay forma de probar Laravel 13 en PHP 8.2.
- `illuminate/support` (`^12.0|^13.0`) se declara explícitamente en `require`. La restricción de
  Laravel ya no queda implícita a través de `spatie/laravel-package-tools`.
- `minimum-stability` pasa de `dev` a `stable`.

### Añadido

- Soporte verificado para PHP 8.5, con Laravel 12 y 13.
- Matriz de CI por versión de Laravel: 6 jobs (PHP 8.3/8.4/8.5 × Laravel 12/13) con el mapeo a
  testbench 10/11. Antes solo se probaba una versión de Laravel, la que resolviera composer.
- `.gitattributes` normaliza los finales de línea a LF en el working tree, para que `composer format`
  deje de marcar ~120 archivos como modificados sin cambio real de contenido.
- `docs/` ahora se distribuye dentro del paquete: se quitó su `export-ignore`.

### Corregido

- `composer test` fallaba con PHPUnit 12: `phpunit.xml.dist` declaraba reportes de cobertura sin
  driver instalado. Los reportes se piden ahora por CLI.
- Totales con un centavo de diferencia en ingresos y egresos desde PHP 8.4 (rechazo CFDI40111 del
  PAC) cuando una suma caía exactamente en medio centavo: 199.645 daba 199.64 en vez de 199.65.
  **Nota:** el origen está en `eclipxe/cfdiutils` (presente en 3.0.4) y ya se reportó a su autor;
  `SumasConceptosSinResiduo` es una solución temporal que se retirará cuando la librería lo corrija.

### Eliminado

- `package.json` y `package-lock.json`: dependencias de Vue/Inertia/Pinia huérfanas desde que se
  quitó el frontend en v2. Ya no quedaba ningún archivo `.vue` en el repositorio y se distribuían
  dentro del paquete.

### Interno

- Toolchain de desarrollo: testbench 8 → 10|11, Pest 2 → 4, `nunomaduro/larastan` 2 →
  `larastan/larastan` 3 (PHPStan 1 → 2), collision 7 → 8. `composer audit` sale limpio.
- Baseline de PHPStan regenerado en formato PHPStan 2: 58 errores / 54 entradas. **No es comparable**
  con las 42 entradas anteriores (PHPStan 1): las reglas cambiaron y larastan 3 añadió chequeos
  nuevos, sobre todo de propiedades `readonly` asignadas fuera del constructor.
- El falso positivo `larastan.noEnvCallsOutsideOfConfig` sobre el config del paquete se documenta en
  `phpstan.neon.dist` en vez de enterrarse en el baseline.

## v2.1.0 - 2026-07-14

### Añadido

- `build(validate: false)` en `GenericCreator` y `PagoCreator`: permite construir CFDI
  **provisionales** sin validación local para esa llamada (p. ej. vistas previas con el
  receptor aún incompleto). Con `null` (default) manda el config `pre_validate_cfdi`.
- Tests de contrato para cancelación (`sign_cancel`: 201 con acuse, 202 idempotente,
  rechazo con incidente, motivo 01 con FolioSustitucion) y consulta de estatus
  (`get_sat_status`: mapeo Vigente/Cancelado/desconocido y campos EFOS), construidos con
  respuestas reales grabadas del demo de Finkok.

### Cambiado

- `PagoCreator::build()` ahora aplica la validación local de verdad: antes ejecutaba
  `validate()` e ignoraba el resultado; ahora los errores lanzan `CfdiPreValidationException`
  igual que el creator genérico (misma bandera/config para omitirla).

## v2.0.0 - 2026-07-14

Reescritura mayor del núcleo del paquete (CFDI 4.0). Cambios con ruptura respecto a la línea 0.x.

### Añadido

- Validación local del CFDI (XSD + reglas SAT vía cfdiutils) antes de enviar al PAC (`pre_validate_cfdi`).
- Guard de la ventana de 72 horas del SAT para borradores (`stamp_draft_max_age_hours`) y guard anti-doble-timbrado.
- Manejo completo de los estados reales de Finkok: error 307 ("timbrado previamente", cuyo UUID de nivel superior es el WorkProcessId), timbrado asíncrono en cola, y recuperación del resultado original vía la operación `stamped`.
- Recuperación de XML con cascada: `get_xml` por UUID y fallback vía `stamped` con el borrador.
- Excepciones tipadas (`FacturaMxException` y subclases) en lugar de `abort()`/`\Exception` — seguras para colas y comandos.
- Transporte SOAP central (`FinkokSoapCaller`): timeouts configurables, log de request/response también en fallo, y contraseña del PAC redactada en logs.
- Persistencia post-timbrado integrada y opcional (`persist_stamp_result`): estatus, CFDI/UUID, XML, PDF y limpieza de borradores en la misma llamada.
- Generación del PDF legible con el QR oficial de verificación del SAT; vista configurable (`pdf_invoice_view`) y desactivable (`generate_pdf_on_stamp`).
- `PacProviderFactory` que honra `pac_chosen` sobre un `ProviderPacInterface` completo y tipado.
- URLs oficiales de Finkok para demo y producción incluidas por default.
- Tests de contrato del PAC con respuestas SOAP reales grabadas; suite corriendo en CI para PHP 8.2/8.3/8.4.
- `user_id` nullable en facturas, CFDIs e incidentes (timbrado desde colas).

### Cambiado

- DTOs de respuesta del PAC inmutables con constructores nombrados; los getters son seguros en cualquier estado.
- El estatus del SAT "No Encontrado" ya no se mapea a borrador (enum `null` cuando no hay equivalente local).
- Disco de almacenamiento default privado (`local`) — los CFDI contienen datos personales.
- La `Fecha` del comprobante se genera en la zona horaria configurada; el paquete ya no muta la zona global de PHP del host.
- Config del paquete fusionada correctamente vía Composer (antes requería copiar el archivo al host).
- Migraciones portables (fresh builds en SQLite/PostgreSQL/MySQL) y sin sembrar emisores de prueba del SAT.

### Eliminado

- La UI web opcional (Inertia/Vue), sus rutas y controladores.
- El código muerto acoplado al app de origen (`App\*`) y el morph map global forzado.

## 0.0.1

Versión inicial experimental.
