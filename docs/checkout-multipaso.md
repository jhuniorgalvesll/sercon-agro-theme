# Checkout en 5 pasos (desde 1.4.0)

Actualización incremental del checkout de 1.1.0: usa el formulario, la
validación y el envío nativos de WooCommerce, con una línea de progreso de
cinco pasos encima. No modifica archivos de WooCommerce ni el resto del tema.

```
 (1)──────(2)──────(3)──────(4)──────(5)
Comprador Ubicación Transporte Revisión Pago
```

| Paso | Qué pide | Notas |
|---|---|---|
| 1. Comprador | Nombres, apellidos, tipo y número de documento (DNI, RUC, Carné de Extranjería), correo, celular y comprobante (boleta o factura). Con factura: RUC, razón social y dirección fiscal. | Con RUC como documento, la factura se completa sola con el RUC y la razón social. Con sesión iniciada, WooCommerce rellena lo que ya está registrado. |
| 2. Ubicación | País (Perú), departamento, provincia, distrito, dirección y referencia. | Selectores dependientes con el catálogo UBIGEO **guardado en el tema** (sin APIs externas). |
| 3. Transporte | Una tarjeta por empresa. Al tocarla se abre una **ventana (pop-up)** con los datos del envío; si la empresa tiene dos modalidades (p. ej. Olva), primero pregunta «¿Dónde quieres recibir tu pedido?»: **A domicilio** o **A provincia: recojo en agencia**. Recojo en agencia: agencia de la lista o nombre y dirección escritos. A domicilio: dirección exacta del domicilio, Referencia 1 (obligatoria) y Referencia 2 (opcional); se proponen la dirección y la referencia del paso 2. Destinatario: nombres y apellidos, documento y celular. «Guardar datos» valida y cierra; la tarjeta muestra el resumen y «Editar datos». La ventana no trata el costo del envío. | «**Yo recibiré el pedido**» completa el destinatario con los datos del comprador (si el comprador usa RUC, se pide el DNI o CE de quien recoge). |
| 4. Revisión | Resumen de comprador, comprobante, ubicación, transporte, agencia o dirección y destinatario, con botones **Editar**; productos, cantidades, subtotal, descuentos, envío y total. | Editar lleva al paso; los datos se conservan. |
| 5. Pago | Métodos de pago activos (Yape, Transferencia y los que tenga la tienda), términos y condiciones y botón **Confirmar pedido**. | |

Botones **Anterior** y **Continuar**; cada paso se valida antes de avanzar.
La línea de progreso permite volver a cualquier paso ya visitado. La
validación definitiva la hace el servidor: si encuentra un error, el
checkout vuelve al paso del campo y lo enfoca.

## Activar o desactivar

*WooCommerce → Checkout y transportistas → Checkout en 5 pasos* (activado por
defecto). También con un snippet (FluentSnippets, Code Snippets, plugin propio):

```php
add_filter( 'sercon_agro_checkout_multistep', '__return_false' );
```

## Bloques o clásico

El tema detecta el tipo de checkout:

- **Página con el bloque «Finalizar compra»** (la tienda actual): el tema
  muestra en su lugar el checkout de 5 pasos al visitante. **La página no se
  modifica**; al desactivar la opción vuelve a verse el bloque tal cual.
  Para conservar el bloque sin desactivar los 5 pasos en otras páginas:
  `add_filter( 'sercon_agro_checkout_replace_block', '__return_false' );`
- **Página con `[woocommerce_checkout]`** o el widget de checkout de
  Elementor/Elementor Pro: se usa la plantilla del tema
  `template-parts/checkout/form-checkout.php`, que conserva todos los hooks
  de WooCommerce.

> Los métodos de pago que **solo** existen para el checkout de bloques no se
> muestran en el checkout clásico. Antes de actualizar en producción, revisa
> que tus métodos de pago aparezcan en el paso 5 (en staging).

## Catálogo UBIGEO

- Archivo: `assets/data/ubigeo-pe.json` (≈ 49 KB): 25 departamentos, 196
  provincias y 1 892 distritos, con su código UBIGEO del INEI (Censos
  Nacionales 2025). Lima se divide como en WooCommerce: «Municipalidad
  Metropolitana de Lima» (provincia de Lima, 43 distritos) y «Lima» (resto
  del departamento).
- Fuentes (licencia MIT), contrastadas entre sí con `tools/build-ubigeo.py`:
  - `MichaelSuarez0/ubigeos_peru` → `databases/ubigeo_inei_2025.csv`
    (1 891 distritos);
  - `AlejandroPerezPortocarrero/historic_ubigeo_peru` →
    `inst/extdata/districts.csv` (1 892 distritos, con norma de creación).
  - Se agregó Santa Rosa de Loreto (160405, creado el 03-07-2025) y se
    corrigieron 3 diferencias a favor de la segunda fuente (Ninabamba está en
    la provincia de Santa Cruz; San Francisco de Ravacayco; Quisqui (Kichki)).
- Para actualizarlo cuando se creen distritos: descarga los CSV y ejecuta
  `python3 tools/build-ubigeo.py A.csv B.csv > assets/data/ubigeo-pe.json`.
  También se puede usar otro archivo con el filtro `sercon_agro_ubigeo_file`.
- El pedido guarda el código del distrito en `_sercon_ubigeo` y el servidor
  rechaza combinaciones departamento/provincia/distrito que no existen.

## Transportistas, agencias y tarifas

*WooCommerce → Checkout y transportistas.* Para cada empresa:

- Activa/desactiva, orden, **cobertura** (todos o algunos departamentos).
- **Modalidades** (recojo en agencia, entrega a domicilio): disponibilidad,
  pago del flete (pagado en la tienda, pago en destino, a coordinar), tarifa
  general, **tarifas por departamento** (opcional) y tiempo estimado.
- **Condiciones de envío** (se muestran al elegir la empresa).
- **Agencias**: nombre, dirección, departamento, provincia, distrito y
  horario. El cliente ve las de su departamento (primero las de su
  provincia) y siempre puede escribir otra.
- Agregar **otras empresas** con la fila «Agregar transportista».

Desde 1.4.1, **Shalom** (agencia), **Olva Courier** (domicilio y agencia),
**Mavisur** (agencia) y **Transportes Flores** (agencia) vienen **activos en
todo el Perú** con el flete **«A coordinar»** y la nota «Cobertura y agencia
sujetas a confirmación de la empresa de transporte». El tema no inventa
tarifas, agencias ni tiempos: el cliente elige la empresa y escribe la
agencia o su dirección, y la tienda le confirma el costo después de la
compra. Cuando confirmes con cada empresa sus tarifas, agencias y cobertura,
cárgalas aquí (con flete «Pagado en la tienda» y tarifa, el costo se suma al
pedido). Una modalidad «pagada en la tienda» sin tarifa no se muestra.

### Zonas de envío (opcional)

WooCommerce solo calcula envíos si hay algún método en sus zonas de envío.
Para que el checkout funcione sin configurarlas, la opción **«Transportistas
en todo el Perú»** (activada por defecto) registra el método global
«Transportistas SERCON (todo el Perú)», que ofrece los transportistas activos
a cualquier dirección del Perú. Si agregas «Transportistas SERCON» a una zona
(*WooCommerce → Ajustes → Envío*), se usa la zona y el método global se apaga
solo, sin duplicar opciones. El tema no cambia los ajustes de WooCommerce: si
en *Ajustes → Generales* eliges «Deshabilitar envíos», se respeta.

Al actualizar desde 1.4.0, las sugerencias que nunca se editaron se activan;
las que ya editaste quedan como están.

Al actualizar desde 1.1.0 se agregan las sugerencias que falten y se quitan
los marcadores genéricos de 1.1.0 («cobertura al norte/sur», «otra empresa»)
**solo si nunca se editaron**.

## Pagos: Yape y Transferencia bancaria

*WooCommerce → Ajustes → Pagos*:

- **Yape**: número, titular e imagen del QR (súbela a Medios y pega su URL;
  debe ser de este sitio).
- **Transferencia bancaria (SERCON)**: hasta 3 cuentas con banco, titular,
  número de cuenta y CCI.
- Ambos: título, descripción, número de operación (obligatorio/opcional),
  comprobante adjunto (opcional/obligatorio/no pedir) e instrucciones.

Si faltan los datos, el método no aparece. El cliente ve el **importe
total**, los datos de pago, escribe el **número de operación** y puede
adjuntar el comprobante (JPG, PNG, WebP o PDF; máx. 5 MB, filtro
`sercon_agro_receipt_max_size`).

**El pedido queda «En espera»** con la nota «Pago por verificar». El tema
nunca lo marca como pagado: cámbialo a «Procesando» cuando confirmes en tu
banco o en Yape que el dinero llegó.

## Datos guardados y dónde se ven

Todo se guarda con CRUD de WooCommerce (compatible con HPOS):

| Dato | Clave | Se ve en |
|---|---|---|
| Documento, razón social, comprobante y factura | Campos adicionales de WooCommerce (`sercon-agro/...`, igual que en 1.1.0) | Pedido, correos, confirmación, Mi cuenta |
| Provincia | Campo adicional `sercon-agro/province` (facturación y envío) | Ídem |
| Empresa, modalidad, agencia, dirección de entrega, referencia, destinatario | `_sercon_*` | Pedido (admin), correos, confirmación, Mi cuenta |
| Dirección de envío del pedido | Campos nativos de envío (destinatario + agencia o domicilio) | En todo WooCommerce, etiquetas y plugins de envío |
| Número de operación | `_sercon_payment_operation` | Pedido (admin), correo a la tienda y al cliente, confirmación |
| Comprobante adjunto | `_sercon_payment_receipt` (ruta privada) | Solo en el pedido (admin), botón «Ver comprobante adjunto» |

## Protección de comprobantes y datos

- Subida por AJAX con nonce; tipo real comprobado por contenido (no por la
  extensión), tamaño máximo y solo con carrito activo.
- Se guardan en `wp-content/uploads/sercon-agro-private/` con nombres
  aleatorios de 40 caracteres **sin extensión** (no se ejecutan) y un
  `index.php` vacío (no se listan). La ruta nunca se publica.
- El comprobante queda ligado a la sesión de quien lo subió.
- Solo usuarios con `edit_shop_orders` o `manage_woocommerce` lo abren, con
  un enlace con nonce (`admin-post.php`). Sin sesión, sin permisos o con un
  nonce inválido se rechaza (400/403).
- Los archivos no usados se borran a las 48 h (tarea diaria) y los de un
  pedido al eliminar el pedido.
- El tema **no** crea ni modifica `.htaccess`. Para más protección puedes
  mover la carpeta fuera de `public_html` con el filtro
  `sercon_agro_receipts_dir`, o bloquear la carpeta desde el panel del
  hosting.

## Accesibilidad

Botones (desde 1.6.0): por decisión de la tienda, fondo verde #2BBE4B con
texto blanco. Su contraste es 2,4:1, menor que el 4,5:1 de WCAG 2.2 AA;
se compensa con negrita de al menos 16 px y un anillo de foco amarillo.
Para volver al texto #202020 (cumple AA), quitar la sección «1.6.0» de
`assets/css/checkout.css`.

Ventana del paso 3: elemento nativo `<dialog>` (foco atrapado, Esc cierra,
el foco vuelve a la tarjeta), título enlazado con `aria-labelledby`,
tarjetas con `aria-haspopup="dialog"` y `aria-pressed`. Si el navegador no
soporta `<dialog>`, los campos se muestran debajo de las tarifas como en 1.4.

Línea de progreso como lista de botones con `aria-current="step"`; título del
paso enfocado al cambiar; errores junto a cada campo con `aria-invalid` y
`role="alert"`; Enter en un campo avanza de paso (no envía el pedido antes
del paso 5); objetivos táctiles de 44 px o más; sin animaciones si el
usuario las desactiva. Sin JavaScript se muestra el formulario completo.

## Compatibilidad

- WooCommerce con HPOS (probado en 11.3.2), checkout clásico y página con
  bloque (sustituido).
- Plugins de campos, envío y pago que usan los hooks estándar del checkout
  clásico.
- Elementor / Elementor Pro: la plantilla del tema se usa también en su
  widget de checkout (no probado con Elementor Pro: no está instalado en el
  entorno de pruebas).
- FluentSnippets y plugins propios: filtros listados en
  `docs/hooks-and-filters.md`.
- No afecta SEO: no cambia títulos, metadatos, schema ni indexación.
