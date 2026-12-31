# Contribuir

## Antes de abrir un PR

- Un cambio por PR, con su prueba y su entrada en «Sin publicar» del [CHANGELOG](CHANGELOG.md).
- `composer test`, `composer analyse` y `composer format` deben salir limpios.
- Para los tests que sellan un CFDI, sigue [workbench/private/README.md](workbench/private/README.md).
- Solo datos ficticios. Nunca subas certificados, accesos ni CFDI reales.

## Versiones

El paquete usa versionado semántico (`MAYOR.MENOR.PARCHE`), igual que Laravel. La pregunta que decide es:

> **¿Un sistema que ya funciona tendría que cambiar algo para seguir funcionando igual después de `composer update`?**
> Si la respuesta es sí, es una versión mayor.

| Versión | Cuándo | Ejemplos |
|---|---|---|
| **Parche** `3.1.1` | Corrige un error sin cambiar cómo se usa | Un total mal redondeado |
| **Menor** `3.2.0` | Agrega algo, y lo anterior sigue igual | Método nuevo, clave de configuración con default, tabla o columna opcional nueva, soporte para otra versión de Laravel, algo marcado como obsoleto |
| **Mayor** `4.0.0` | Obliga a cambiar algo en los sistemas | Quitar o renombrar un método, cambiar una firma, un default o una excepción, exigir una versión mayor de PHP o de Laravel |

Instala con `^3.0` para recibir menores y parches. Una versión mayor nunca llega sola: cada sistema decide cuándo subir.

### Qué se considera API pública

- La fachada `LaravelFacturaMx` y todo método público al que se llega desde ella, esté documentado o no. Incluye
  los elementos de `eclipxe/cfdiutils` que regresa `addPay()`.
- Las clases de atributos, los modelos, los enums, los catálogos y las excepciones, incluida su jerarquía.
- Las claves de configuración, las tablas, las variables que recibe la vista del PDF y dónde se guardan los archivos.

No lo son las clases marcadas con `@internal`, los tests, `workbench/` ni el transporte interno del PAC. Los nombres
de los parámetros tampoco, igual que en Laravel.

### Evitar versiones mayores

1. **Un refactor no es motivo por sí solo.** Se cambia por dentro y se conserva la API pública.
2. **Agregar antes que cambiar.** Lo nuevo entra junto a lo anterior, que sigue funcionando.
3. **Avisar antes de quitar.** Lo que se reemplaza se marca `@deprecated`, con su alternativa, en una versión menor.
   Se elimina hasta la siguiente mayor.
4. **Juntar las rupturas.** Lo que solo cabe en una mayor se acumula; no se publica una mayor por cada cambio.

Una versión mayor se justifica por un cambio del SAT o del PAC sin forma compatible, un problema de rendimiento o de
diseño que no se puede resolver conservando la API, o versiones de PHP o Laravel que ya no tienen soporte.

Cada versión mayor incluye una guía `UPGRADING.md` con los pasos para actualizar, y la anterior recibe correcciones
de seguridad y cambios obligatorios del SAT durante al menos 6 meses.

### Excepción: seguridad

Si un comportamiento expone datos o accesos, se corrige en la siguiente versión menor o de parche aunque cambie un
default. El CHANGELOG lo pone bajo «Seguridad», con lo que hay que revisar al actualizar.
