# Checklist de pruebas de timbrado (ambiente demo)

Guion de aceptación de punta a punta contra el demo de Finkok. Úsalo desde tu aplicación antes de una
versión mayor del paquete o de salir a producción. Usa siempre datos ficticios y el CSD de pruebas del SAT.

## Ingreso

- [ ] Vista previa con receptor incompleto (`build(validate: false)`)
- [ ] Timbrar PUE
- [ ] Timbrar PPD
- [ ] Volver a timbrar una factura ya timbrada en el PAC: recupera UUID y XML originales, sin duplicar
- [ ] Consultar estatus tras timbrar: «Vigente»
- [ ] Cancelar con motivo 02 (con errores, sin relación)
- [ ] Cancelar con motivo 03 (no se llevó a cabo la operación)
- [ ] Consultar estatus tras cancelar: llega a «Cancelado»
- [ ] PDF legible y QR que abre la verificación del SAT con los datos correctos

## Egreso (nota de crédito)

- [ ] Timbrar una nota ligada a su factura de origen (relación 01)
- [ ] Consultar estatus y cancelar con motivo 02

## Pago (REP 2.0)

- [ ] Timbrar el pago de una factura PPD
- [ ] Segunda parcialidad: número de parcialidad y saldos encadenados
- [ ] Un pago con varios documentos relacionados
- [ ] Cancelar el complemento

## Sustitución

- [ ] Timbrar B con relación 04 hacia A
- [ ] Cancelar A con motivo 01 y el UUID de B como folio de sustitución
- [ ] Consultar estatus de A: llega a «Cancelado»

## Resiliencia

- [ ] La validación local detiene un CFDI inválido y no lo envía al PAC
- [ ] Recuperar el XML: si `get_xml` no lo encuentra, se recupera vía `stamped`
- [ ] Un rechazo del PAC queda en `invoice_incidents` con un mensaje legible
- [ ] Un borrador fuera de la ventana de 72 h lanza `StaleCfdiDraftException` sin llamar al PAC
- [ ] Con credenciales inválidas, el error del PAC es legible
- [ ] Los logs `storage/logs/cfdi_finkok_*.log` no muestran la contraseña

## Particularidades del demo

- Puede rechazar con 205 la cancelación de un UUID recién timbrado; espera y reintenta.
- Al repetir una cancelación puede responder 201 con el mismo acuse, en vez de 202.
- Compara RFC, nombre y código postal del receptor con la lista del SAT: un receptor inventado se rechaza.

## Producción

- [ ] Credenciales productivas en `.env` y `pac_environment_production => true`
- [ ] CSD reales de los emisores en `sat_files_path`, fuera del acceso público
- [ ] Primer timbrado real: revisar el log SOAP, el UUID en el portal del SAT y el PDF con su QR
- [ ] Cancelación real de una factura de prueba interna
