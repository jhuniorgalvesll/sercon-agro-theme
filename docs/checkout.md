# Checkout optimizado y transportistas (desde 1.1.0)

> **Desde 1.4.0** el checkout se muestra en 5 pasos (comprador, ubicación,
> transporte, revisión y pago), con catálogo UBIGEO, agencias, tarifas por
> departamento y los métodos de pago Yape y Transferencia bancaria. Ver
> [checkout-multipaso.md](checkout-multipaso.md). Lo de esta página sigue
> vigente: los campos, validaciones y claves de 1.1.0 no cambian.

El módulo `inc/checkout/` mejora la página de **Finalizar compra** de
WooCommerce sin reemplazarla: usa solo hooks, filtros y APIs oficiales, no
sobrescribe plantillas y no modifica archivos de WooCommerce.

## Secciones

| Sección | Qué agrega el tema | Qué sigue siendo nativo de WooCommerce |
|---|---|---|
| 1. Datos del comprador | Tipo de documento (DNI, RUC, Carné de Extranjería), número validado según el tipo, razón social (solo con RUC). Etiqueta «Teléfono o WhatsApp» con formato peruano validado. | Nombres, correo y teléfono. |
| 2. Información de envío | Etiquetas peruanas: **Departamento**, **Provincia** (campo nuevo), **Distrito**, **Dirección** y **Referencia**. | País, dirección y la opción Envío/Recojo. |
| 3. Empresa de transporte | Método de envío «Transportistas SERCON»: una opción por transportista y modalidad que cubra el departamento. | Zonas de envío, «Recogida local» (recojo en tienda) y el resto de métodos. |
| 4. Comprobante | Boleta o Factura. Con factura se piden RUC, razón social y dirección fiscal. | — |
| 5. Pago y confirmación | Diseño de las tarjetas y del botón; «Observaciones adicionales». | Métodos de pago activos, resumen (subtotal, descuentos, envío, total), notas y términos. |

## Checkout de bloques y checkout clásico

El tema funciona con los dos y no hace falta elegir:

- **Bloques** (el que usa hoy serconagro.org.pe): los campos se registran con
  la [API de campos adicionales](https://developer.woocommerce.com/docs/block-development/extensible-blocks/cart-and-checkout-blocks/additional-checkout-fields/)
  (`woocommerce_register_additional_checkout_field`). WooCommerce muestra u
  oculta los campos condicionales, los valida, los guarda y los muestra en el
  pedido, los correos, la página de confirmación y Mi cuenta.
- **Clásico** (`[woocommerce_checkout]` o el widget de Elementor Pro): se
  agregan con `woocommerce_checkout_fields`, se validan en
  `woocommerce_after_checkout_validation` y se guardan con el servicio
  oficial `CheckoutFields` en **las mismas claves**. Así el pedido se ve igual
  sin importar el tipo de checkout. `assets/js/checkout.js` (sin
  dependencias) muestra u oculta campos y valida al salir de cada campo.

## Validación

Se valida en el navegador y **siempre** en el servidor:

| Dato | Regla |
|---|---|
| DNI | 8 dígitos. |
| RUC | 11 dígitos, prefijo 10, 15, 16, 17 o 20 y dígito verificador de SUNAT (módulo 11). |
| Carné de Extranjería | 8 a 12 letras o números. |
| Razón social | Obligatoria con RUC. |
| Teléfono o WhatsApp | Si se ingresa: celular de 9 dígitos que empieza por 9, o fijo (01 / 041–084 con o sin el 0, o local de 6–7 dígitos). Acepta +51. |
| Factura | RUC válido, razón social y dirección fiscal obligatorios. |
| Provincia | Obligatoria si el país es Perú. |

El tema no consulta servicios externos (SUNAT, RENIEC): la validación es de
formato. Para que el teléfono sea obligatorio, márcalo como obligatorio en
*Apariencia → Editor → Finalizar compra* (bloques) o en el Personalizador de
WooCommerce (clásico); el tema no cambia ese ajuste.

## Dónde se guardan los datos

En el pedido, con CRUD de WooCommerce (compatible con HPOS):

| Meta | Contenido |
|---|---|
| `_wc_other/sercon-agro/document-type` | `dni`, `ruc` o `ce` |
| `_wc_other/sercon-agro/document-number` | Número normalizado (sin espacios ni guiones) |
| `_wc_other/sercon-agro/business-name` | Razón social del comprador (solo RUC) |
| `_wc_billing/sercon-agro/province`, `_wc_shipping/sercon-agro/province` | Provincia |
| `_wc_other/sercon-agro/receipt-type` | `boleta` o `factura` |
| `_wc_other/sercon-agro/invoice-ruc`, `…/invoice-name`, `…/invoice-address` | Datos de la factura |

Para leerlos desde un plugin, usa el servicio oficial:

```php
use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields;

$fields  = Package::container()->get( CheckoutFields::class );
$receipt = $fields->get_field_from_object( 'sercon-agro/receipt-type', $order, 'other' );
```

La línea de envío del pedido guarda además Transportista, Modalidad, Pago del
flete y Tiempo estimado (visibles en el admin y en los correos).

**Decisión de diseño.** Los campos viven en el tema para que se actualicen
con SERCON Update Manager. Los **datos** quedan en los pedidos; si mañana se
cambia de tema, los pedidos conservan toda la información y WooCommerce la
sigue mostrando en el admin mientras un plugin registre los mismos campos.
Si un plugin dedicado asume esta función, desactiva el módulo con
`add_filter( 'sercon_agro_checkout_enabled', '__return_false' );`.

## Transportistas

### Configuración

1. *WooCommerce → Ajustes → Envío → Zonas*: en la zona «Perú», **agrega el
   método «Transportistas SERCON»**. Mientras no esté en ninguna zona, la
   pantalla de transportistas muestra un aviso.
2. *WooCommerce → Transportistas*: por cada empresa define:
   - nombre, estado (activo o desactivado) y orden;
   - cobertura: todos los departamentos o los departamentos marcados;
   - por modalidad (**Recojo en agencia** y **Entrega a domicilio**):
     disponible, **pago del flete**, tarifa y tiempo estimado;
   - una nota opcional para el cliente.
3. Para **recojo en tienda** usa el método nativo «Recogida local».

### Reglas del checkout

- Solo se muestran transportistas **activos** que **cubren el departamento**
  de destino, y solo sus modalidades disponibles.
- Pago del flete:
  - **Pagado en la tienda**: se cobra la tarifa en el pedido. **Si no hay
    tarifa configurada, la opción no se muestra** (no se inventan precios).
  - **Pago en destino**: costo 0 en la tienda; el nombre dice «(flete: pago
    en destino)» y la descripción lo explica.
  - **A coordinar**: costo 0; el nombre dice «(flete: a coordinar)».

  WooCommerce muestra «Gratis» en las tarifas de 0; por eso el nombre de la
  tarifa aclara la modalidad.

### Transportistas sugeridos

Se incluyen como sugerencia, **desactivados, sin cobertura, sin tarifas y sin
tiempos**: Shalom, Olva Courier, Mavisur, «Transporte con cobertura al
norte», «Transporte con cobertura al sur» y «Otra empresa (previa
coordinación)». Ningún dato de cobertura o precio se presenta como
confirmado: el administrador debe obtenerlos de cada empresa antes de
activarlos. Los nombres se pueden editar o eliminar.

La configuración se guarda en la opción `sercon_agro_carriers` (no se carga
en cada página: `autoload = no`).

## Compatibilidad

- No afecta SEO, GEO, AEO ni Merchant Center: el checkout no se indexa y el
  tema no agrega metadatos, schema ni cambia URLs.
- Elementor Free/Pro: el widget de checkout de Elementor Pro usa el checkout
  clásico, que está cubierto.
- FluentSnippets o plugins propios pueden usar los filtros de abajo.
- Los estilos (`assets/css/checkout.css`) solo se cargan en la página de
  checkout; el script solo en el checkout clásico.

## Filtros

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_checkout_enabled` | `bool true` | Desactiva todo el módulo. |
| `sercon_agro_carriers_enabled` | `bool true` | Desactiva solo el método de transportistas. |
| `sercon_agro_checkout_block_fields` | `array $fields` | Ajusta o quita campos antes de registrarlos (bloques). |
| `sercon_agro_carriers` | `array $carriers` | Modifica la lista de transportistas (p. ej. desde un plugin). |
