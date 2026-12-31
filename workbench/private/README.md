# Carpeta privada para pruebas

Aquí va lo que cada quien necesita para probar el paquete. Git ignora todo el contenido, excepto este archivo.

| Ruta | Qué es | De dónde sale | Para qué |
|---|---|---|---|
| `csd/` | CSD de pruebas del SAT (`EKU9003173C9`) | [Certificados_de_Prueba.zip](http://omawww.sat.gob.mx/tramitesyservicios/Paginas/documentos/Certificados_de_Prueba.zip), descomprimido tal cual | Tests que sellan un CFDI |
| `.env` | Accesos de una cuenta **demo** de Finkok | Se solicitan a [Finkok](https://www.finkok.com) | Timbrar y cancelar en el demo |
| `sat-resources/` | Esquemas del SAT | Se descargan solos la primera vez | Sellar y validar el CFDI |

Sin el CSD, los tests que sellan se saltan y los demás corren igual. `composer test` nunca se conecta a Finkok.

Contenido de `.env`:

```dotenv
FACTURA_MX_FINKOK_USER=
FACTURA_MX_FINKOK_PASSWORD=
```

Nunca pongas aquí el CSD de un contribuyente real ni una cuenta productiva del PAC.
