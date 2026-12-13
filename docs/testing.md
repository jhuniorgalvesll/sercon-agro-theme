# Registro de pruebas

> Regla del proyecto: no se marca como superada ninguna prueba que no se haya
> ejecutado. Lo pendiente se indica como **No ejecutada**.

## Entorno de la versión 1.0.0 (12-12-2026)

| Software | Versión |
|---|---|
| WordPress | 7.2 (es_PE configurado; textos de WooCommerce en inglés por falta de traducciones en el entorno sin red) |
| PHP | 8.3.6 (servidor integrado `php -S`, sin compresión gzip) |
| MariaDB | 10.11.14 |
| WooCommerce | 11.3.2 |
| WP-CLI | 3.0.1 |
| Navegador | Chrome for Testing 158.0.8127.88 vía Playwright 1.63.0 |
| axe-core | 4.14.1 (reglas wcag2a, wcag2aa, wcag21aa, wcag22aa) |
| Lighthouse | 12.8.2 |
| Theme Check | 20260901 |
| PHP_CodeSniffer | 3.13.6 · WPCS 3.4.1 · PHPCompatibilityWP 2.1.8 |
| PHPUnit | 9.6.39 |
| Node.js | 22.23.5 · ESLint 9.39.5 · Stylelint 16.26.1 |

Datos de prueba: categorías y productos de prueba creados solo en la base de
datos local (no forman parte del tema), zona de envío Perú con envío gratuito
desde S/ 300 y tarifa plana, pagos contra reembolso y transferencia.

## Resultados

| # | Prueba | Resultado |
|---|---|---|
| 1 | `php -l` en todos los archivos PHP | ✅ Sin errores |
| 2 | PHPCS (WordPress + PHPCompatibilityWP 7.4+) | ✅ 0 errores, 0 avisos |
| 3 | ESLint (assets/js) | ✅ Sin errores |
| 4 | Stylelint (assets/css) | ✅ 0 errores (avisos de `!important` intencionados para ganar especificidad a WooCommerce) |
| 5 | PHPUnit — selección de versiones, canales, manifiestos, SHA-256, repos, Markdown | ✅ 11 pruebas, 46 aserciones |
| 6 | Tema activo **sin WooCommerce**: inicio, búsqueda, 404, página, entrada, categoría | ✅ Códigos correctos, debug.log vacío |
| 7 | Tema activo **con WooCommerce**: inicio, tienda, categoría, búsqueda con categoría, producto simple y variable, carrito, checkout de bloques, Mi cuenta, paginación, marca, 404 | ✅ 200/404 esperados, sin errores PHP |
| 8 | Accesibilidad axe en 10 URLs × escritorio 1440 px y móvil 390 px | ✅ 0 infracciones (tras corregir el tamaño del botón "mostrar contraseña") |
| 9 | Un único H1 por página, sin desbordamiento horizontal, sin errores JS | ✅ |
| 10 | Seguridad: `?author=1` redirige; `/wp-json/wp/v2/users` 404 para anónimos | ✅ |
| 11 | Tema hijo: hooks, filtro de opciones y sobrescritura de `template-parts/` | ✅ |
| 12 | `bin/build-release.sh`: sincronía de versiones, minificación, ZIP con raíz única, SHA-256, manifiesto | ✅; con etiqueta distinta (`TAG=v1.0.1`) falla como se espera |
| 13 | Instalación del ZIP construido con WP-CLI; se sirven los `.min.css/.min.js` | ✅ |
| 14 | Theme Check | ✅ Ejecutado; avisos restantes justificados en compatibility.md |
| 15 | Lighthouse (local, sin gzip; móvil = 4G simulado) | Ver tabla de rendimiento |

### SERCON Update Manager (servidor de releases simulado en localhost)

Se usó un mu-plugin de prueba que cambia `sercon_um_api_base` a un servidor
local (y permite HTTP y el puerto 9000 solo para la prueba). Con GitHub real
el plugin exige HTTPS y verificación SSL.

| # | Escenario | Resultado |
|---|---|---|
| U1 | Canal estable con v1.0.0, v1.0.1, v1.1.0-beta.1 → ofrece **1.0.1** (no la beta) | ✅ |
| U2 | Actualización 1.0.0 → 1.0.1 con `wp theme update` (SHA-256 verificada) | ✅ |
| U3 | Paquete 1.0.2 alterado tras publicar el manifiesto | ✅ Rechazado: "Suma SHA-256 incorrecta"; el tema siguió en 1.0.1 |
| U4 | Paquete 1.0.3 con carpeta raíz incorrecta (suma correcta) | ✅ Rechazado por estructura; tema intacto |
| U5 | Otro filtro entrega un archivo alterado antes que el plugin | ✅ Rechazado (se verifica también lo entregado por terceros) |
| U6 | Canal beta → ofrece y aplica 1.1.0-beta.1 | ✅ |
| U7 | Pantalla *Ajustes → SERCON Updates*: guardar canal, "Buscar actualizaciones ahora" | ✅ |
| U8 | Aviso de actualización en *Apariencia → Temas* | ✅ |
| U9 | Restaurar versión estable desde la interfaz (1.1.0-beta.1 → 1.0.0 y 1.0.0 → 1.0.1) | ✅ |
| U10 | Restauración sin nonce | ✅ HTTP 403 |
| U11 | Tema **inactivo**: la actualización se detecta y se aplica igual | ✅ |
| U12 | GitHub no disponible: error registrado, retroceso (segunda consulta 3 ms sin red), tienda responde 200 | ✅ |
| U13 | Actualizador automático de WordPress con la opción desactivada | ✅ No toca el tema (sigue 1.0.0) |
| U14 | Plugin 1.1.0, opción "Actualizaciones automáticas" activada, canal Stable | ✅ `WP_Automatic_Updater` instaló 1.0.0 → 1.0.1 con SHA-256 verificada |
| U15 | Opción activada pero canal Beta | ✅ No instala la beta automáticamente |
| U16 | Entrar a *Apariencia → Temas* con la última consulta antigua | ✅ Consulta GitHub y muestra "New version available" |
| U17 | Guardar la casilla en *Ajustes → SERCON Updates* | ✅ |

### GitHub Actions (12-12-2026, commit de la versión 1.0.0)

| Flujo | Resultado |
|---|---|
| CI: `php -l` PHP 7.4/8.0/8.1/8.2/8.3/8.4, PHPCS, PHPUnit 7.4 y 8.3, ESLint/Stylelint, JSON, sin CDN, construcción y SHA-256 | ✅ |
| Security: funciones peligrosas, secretos, archivos prohibidos, gitleaks, PHPCS de seguridad, `composer audit` | ✅ |
| Compatibility (pruebas de humo: instalar el ZIP construido, activar, pedir inicio, búsqueda, 404, tienda, producto y carrito, revisar debug.log): | ✅ 7/7 |
| · WordPress 6.6 + PHP 7.4 (sin plugins) | ✅ |
| · WordPress 7.2 + PHP 8.3 (sin plugins) | ✅ |
| · WordPress 7.2 + PHP 8.3 + WooCommerce 11.3.2 | ✅ |
| · … + Elementor 4.4.3 | ✅ |
| · … + Yoast SEO 29.0 | ✅ |
| · … + Rank Math 1.0.284 | ✅ |
| · WordPress 7.2 + PHP 8.4 + WooCommerce 11.3.2 + Code Snippets 4.2.0 | ✅ |

Hallazgo durante la CI (no es del tema): justo después de activar
WooCommerce o Rank Math, sus asistentes redirigen en la primera carga de
administración y WP-CLI termina sin mensajes. El flujo activa el tema antes
de los plugins y descarta esa redirección.

### Rendimiento (Lighthouse 12.8.2, entorno local)

| URL | Perfil | Rendimiento | Accesibilidad | Buenas prácticas | SEO* | LCP | CLS | TBT |
|---|---|---|---|---|---|---|---|---|
| Inicio | Móvil | 84 | 100 | 100 | 83 | 3,7 s | 0 | 50 ms |
| Inicio | Escritorio | 99 | 100 | 100 | 83 | 0,7 s | 0 | 0 ms |
| Tienda | Móvil | 83 | 100 | 100 | 83 | 3,8 s | 0 | 0 ms |
| Tienda | Escritorio | 99 | 100 | 100 | 83 | 0,8 s | 0,002 | 0 ms |

\* SEO 83: falta la meta descripción (responsabilidad del plugin SEO por
diseño) y el botón "Read more" de productos agotados de WooCommerce.

Interpretación: el servidor de pruebas no comprime (el HTML pesa 93 KB sin
gzip) y gran parte del bloqueo de renderizado viene de recursos nativos de
WooCommerce (jQuery, woocommerce.css), que el tema no desactiva por
requisito. Estos datos **no** son Core Web Vitals reales: deben medirse en
BanaHosting con LiteSpeed/Cloudflare activos y con PageSpeed Insights o
Search Console (datos de campo).

## Checkout optimizado — versión 1.1.0 (12-12-2026)

Mismo entorno que la 1.0.0, con HPOS activo. Datos solo en la base local:
transportistas de prueba («Transportista de prueba Sur»: Arequipa y Puno,
agencia S/ 15 prepagado y domicilio con pago en destino; «Transportista de
prueba Nacional»: todo el país, a coordinar). No forman parte del tema.

| # | Prueba | Resultado |
|---|---|---|
| C1 | PHPUnit `CheckoutValidatorTest`: DNI, RUC (dígito verificador, prefijos), CE, teléfonos, saneamiento y disponibilidad de transportistas | Superada (19 pruebas en total, 165 aserciones) |
| C2 | Store API (POST /checkout): rechaza sin documento, DNI inválido, RUC sin razón social, RUC con dígito incorrecto, factura sin datos, factura con RUC inválido, sin provincia y teléfono inválido; acepta pedido válido con factura | Superada (8 rechazos con mensaje, pedido creado) |
| C3 | Tarifas por destino: Arequipa muestra agencia S/ 15 con tiempo estimado, domicilio «pago en destino» y nacional «a coordinar»; Lima solo la nacional; transportista desactivado o sin tarifa prepagada no aparece | Superada |
| C4 | Checkout de bloques en Chromium (1280 px y 390 px): razón social aparece solo con RUC, datos de factura solo con factura, provincia entre departamento y distrito, errores en el navegador, resumen con subtotal/envío/total, pedido y página de confirmación con los datos | Superada, sin errores de consola |
| C5 | Checkout clásico `[woocommerce_checkout]` (1280 px y 390 px): campos condicionales, error en vivo de RUC, RUC y razón social propuestos para la factura, error del servidor sin dirección fiscal, pedido y confirmación | Superada, sin errores de consola |
| C6 | Guardado HPOS: mismas claves `_wc_other/…`, `_wc_billing/…`, `_wc_shipping/…` en bloques y clásico; sin metadatos duplicados `_billing_sercon_*` | Superada |
| C7 | Pedido en el admin: documento, razón social, provincia, comprobante y datos de factura; línea de envío con transportista, modalidad, flete y tiempo; claves técnicas ocultas | Superada |
| C8 | Correos «Nuevo pedido» y «Pedido en proceso» (renderizados): incluyen documento, razón social, provincia, comprobante, factura y transportista | Superada |
| C9 | *WooCommerce → Transportistas*: editar tiempo, desactivar, agregar nuevo; POST con nonce inválido → 403; sin sesión → 400 | Superada |
| C10 | axe-core 4.14.1 en ambos checkouts (escritorio y móvil) con campos condicionales visibles y un error en vivo | Sin violaciones en el marcado del módulo. Avisos ajenos: `aria-prohibited-attr` en los esqueletos de carga de WooCommerce, `label-content-name-mismatch` en el enlace «cupón» del checkout clásico de WooCommerce y en el ícono del carrito del encabezado del tema con productos (nombre accesible «Carrito, N productos»). |
| C11 | PHPCS (WPCS), ESLint, Stylelint, `php -l` | Superada, 0 errores |

## Encabezado — versión 1.2.0 (12-12-2026)

Mismo entorno. Datos de contacto, redes y menús de prueba solo en la base local.

| # | Prueba | Resultado |
|---|---|---|
| H1 | Capturas a 1366, 1100, 900 y 390 px: tres franjas sin saltos de línea; en 1024–1279 px se oculta el correo y se estrecha el selector de categoría | Superada |
| H2 | Carrito: «0 artículos · S/0.00»; añadir por AJAX en la tienda → «1 artículo · S/27.00»; segundo producto → «2 artículos · S/110.00» | Superada |
| H3 | HTML cacheado de visitante sin carrito servido a un visitante con carrito: cart.js corrige cantidad y total | Superada |
| H4 | Megamenú «Todas las categorías» abre y se cierra con Esc; panel móvil abre e incluye las etiquetas del menú | Superada |
| H5 | axe-core 4.14.1 sobre el header (escritorio y móvil, con carrito) | Sin violaciones |
| H6 | PHPCS, ESLint, Stylelint, PHPUnit | Superada (0 errores; 9 avisos previos de `!important` en base.css) |

## Encabezado con megamenús — versión 1.3.0 (12-12-2026)

Entorno local (WordPress 7.2, WooCommerce 11.3.2, PHP 8.3.6). Menú de
categorías de prueba de 3 niveles solo en la base de datos local.

| # | Prueba | Resultado |
|---|---|---|
| M1 | Capturas a 1366, 1100, 800 y 390 px y en la página de pago: franja verde con textos blancos, franja blanca, sin saltos de línea | Superada |
| M2 | Megamenú «Categorías»: abre con clic; al pasar el cursor por la 3.ª categoría se muestra su panel; Esc cierra y devuelve el foco al botón; con teclado, Enter abre y Tab entra en el panel | Superada |
| M3 | Menú de cuenta: abre con clic y se cierra al hacer clic fuera | Superada |
| M4 | Elemento del menú principal con dos niveles: se abre como megamenú en columnas | Superada |
| M5 | Panel móvil: abre desde la izquierda; acordeón de categorías de 2 niveles abierto (`aria-expanded="true"` en 2 filas) | Superada |
| M6 | Carrito: añadir por AJAX → contador 1 y texto accesible «1 artículo · S/27.00» | Superada |
| M7 | Errores de consola en escritorio y móvil | 0 |
| M8 | axe-core 4.14.1 sobre el header (escritorio) y el panel móvil | Solo `color-contrast` (5 y 2 nodos): texto blanco sobre #2BBE4B, 2,4:1. Pendiente de decisión de la tienda (ver `docs/header.md`) |
| M9 | PHPCS, ESLint, Stylelint, PHPUnit (19 pruebas) | Superada (0 errores; 9 avisos previos de `!important`) |
| M10 | M2–M8 repetidas con el ZIP 1.3.0 instalado (CSS y JS minificados) | Superada (mismos resultados) |

## Checkout de 5 pasos — versión 1.4.0 (12-12-2026)

Entorno local (WordPress 7.2, WooCommerce 11.3.2 con HPOS, PHP 8.3.6,
Chromium con Playwright). Datos de prueba solo en la base de datos local:
un producto de S/67, una página de términos, Shalom y Olva activados con
agencias y tarifas marcadas «PRUEBA», Yape y Transferencia con datos
«PRUEBA». Nada de eso está en el repositorio.

| # | Prueba | Resultado |
|---|---|---|
| P1 | Escritorio, página con el bloque «Finalizar compra»: DNI y boleta → Arequipa/Arequipa/Cayma → Shalom recojo en agencia (lista) → revisión → Yape con número de operación y comprobante PNG → pedido «En espera», UBIGEO 040103, comprobante en la carpeta privada, stock reducido (HPOS) | Superada |
| P2 | «Continuar» con el paso vacío: no avanza y enfoca el primer campo con error; «Editar» en la revisión vuelve al paso con los datos conservados | Superada |
| P3 | Móvil (iPhone 13): comprador con RUC (factura prellenada); factura sin dirección fiscal bloquea el paso 1; Enter avanza de paso sin enviar el pedido | Superada |
| P4 | Lima Metropolitana: solo provincia Lima y 43 distritos; Olva a domicilio con tarifa por departamento (S/10), dirección prellenada del paso 2; total S/77 | Superada |
| P5 | Destinatario distinto con DNI inválido: bloqueado; sin número de operación: error del servidor que vuelve al paso 5 y enfoca el campo | Superada |
| P6 | JavaScript desactivado en el envío (POST directo): el servidor rechaza distrito inexistente, agencia, destinatario y número de operación, cada error ligado a su campo | Superada |
| P7 | Departamento sin agencias configuradas (Cusco con Shalom): se piden nombre y dirección de la agencia | Superada |
| P8 | Administrador: guardar agencia y tarifa por departamento; pedido con bloque de transporte, destinatario y pago; «Ver comprobante adjunto» | Superada |
| P9 | Comprobante: administrador 200 (`image/png`, `nosniff`); nonce inválido 403; sin sesión 400; cliente 403 | Superada |
| P10 | Correos (plantillas renderizadas): cliente «En espera» con envío, destinatario, datos bancarios y operación; tienda «Nuevo pedido» con envío y operación | Superada |
| P11 | Opción desactivada: la página con bloque muestra el bloque original y la clásica muestra las tarifas en radios | Superada |
| P12 | axe-core 4.14.1 en los 5 pasos (escritorio; pasos 4 y 5 también en móvil) | Sin violaciones |
| P13 | Errores de consola | 0 |
| P14 | PHPCS, ESLint, Stylelint, PHPUnit (22 pruebas, 180 aserciones) | Superada |
| P15 | P1–P5 y P12–P13 repetidas con el ZIP 1.4.0 instalado (`checkout-steps.min.js`) | Superada (pedidos «En espera», sin violaciones axe, 0 errores) |

No probado: Elementor Pro (widget de checkout), pasarelas reales, correo
real, traducción es_PE de WooCommerce (algunos textos de WooCommerce se ven
en inglés en local porque falta su paquete de idioma).

## Corrección del transporte — versión 1.4.1 (12-12-2026)

Diagnóstico en la tienda real (solo lectura, más un carrito de prueba que se
vació al terminar): `needs_shipping: false`, 0 tarifas; la configuración
pública del carrito indica `shippingEnabled: true` y
`shippingMethodsExist: false` (ningún método en las zonas de envío).

Pruebas en local, reproduciendo esa situación (sin métodos en las zonas):

| # | Prueba | Resultado |
|---|---|---|
| T1 | Sin métodos en zonas y sin configurar transportistas: paso 3 muestra 5 opciones (Shalom, Olva agencia y domicilio, Mavisur, Flores) con «Costo a coordinar»; pedido «En espera» con método `sercon_carriers_auto` y UBIGEO 080108 | Superada (pedidos 145, 148) |
| T2 | Shalom con recojo en agencia (agencia escrita a mano) hasta el pedido | Superada (pedido 146) |
| T3 | Conteo de métodos de WooCommerce guardado en caché en 0 (como en una tienda que se actualiza): el tema lo recalcula y el paso 3 muestra las opciones | Superada |
| T4 | Con «Transportistas SERCON» en la zona «Perú»: 5 opciones, sin duplicados, pedido con `sercon_carriers` | Superada (pedido 147) |
| T5 | Opción «Transportistas en todo el Perú» desactivada y sin métodos en zonas: WooCommerce cuenta 0 métodos (comportamiento anterior) | Superada |
| T6 | Sugerencias de 1.4.0 sin editar se activan; editadas (agencia o nota) se conservan | Superada (PHPUnit) |
| T7 | PHPCS, ESLint, Stylelint, PHPUnit (23 pruebas, 198 aserciones) | Superada |
| T8 | T1–T3 repetidas con el ZIP 1.4.1 instalado, partiendo de sugerencias 1.4.0 sin editar y del conteo en caché en 0 | Superada (pedidos 149, 150) |

## Ventana de datos del envío — versión 1.5.0 (12-12-2026)

Entorno local, sin métodos en zonas de envío (como la tienda real), destino
Lima / Cañete / San Vicente de Cañete. Escritorio (1280 px) e iPhone 13.

| # | Prueba | Resultado |
|---|---|---|
| V1 | Paso 3 muestra 4 tarjetas (Shalom, Olva Courier, Mavisur, Transportes Flores); las tarifas y los campos no se ven fuera de la ventana | Superada |
| V2 | «Continuar» sin elegir empresa: no avanza y enfoca la primera tarjeta (aunque WooCommerce haya preseleccionado una tarifa) | Superada |
| V3 | Olva: la ventana pregunta «A provincia: recojo en agencia» / «A domicilio»; «Guardar datos» sin elegir muestra «Elige dónde quieres recibir tu pedido.» | Superada |
| V4 | Olva → provincia: campos de agencia y destinatario; guardar vacío no cierra y enfoca el primer campo; con datos cierra, devuelve el foco a la tarjeta y muestra el resumen | Superada |
| V5 | Olva → domicilio: dirección y referencia prellenadas del paso 2; Esc cierra | Superada |
| V6 | Shalom (una modalidad): abre directo en los campos; cancelar deja la empresa sin confirmar y «Continuar» pide elegir | Superada |
| V7 | Enter dentro de la ventana guarda (no envía el pedido) | Superada |
| V8 | Datos guardados y luego DNI inválido: «Continuar» reabre la ventana y enfoca el campo con error | Superada |
| V9 | Pedido completo con transferencia hasta «Pedido recibido» (escritorio y móvil) | Superada (pedidos 151–153) |
| V10 | axe-core 4.14.1 sobre la ventana abierta (escritorio y móvil); errores de consola | Sin violaciones; 0 errores |
| V11 | PHPCS, ESLint, Stylelint, PHPUnit (23 pruebas) | Superada |
| V12 | V1–V10 repetidas con el ZIP 1.5.0 instalado (JS y CSS minificados), escritorio y móvil | Superada (pedidos 154, 155) |

## Botones verdes y referencias de domicilio — versión 1.6.0 (13-12-2026)

| # | Prueba | Resultado |
|---|---|---|
| B1 | Color calculado de los botones en los 5 pasos y en la ventana (Continuar, Anterior, Completar datos, Cancelar, Guardar datos, Editar, Confirmar pedido): texto rgb(255,255,255) sobre rgb(43,190,75) | Superada |
| B2 | Olva → A domicilio: la ventana muestra Dirección exacta del domicilio*, Referencia 1*, Referencia 2 (opcional), Yo recibiré el pedido, Nombres y apellidos completos*, Tipo de documento*, DNI (o CE)*, Celular* | Superada |
| B3 | Referencia 1 vacía: «Guardar datos» no cierra y enfoca el campo; el aviso desaparece al escribir | Superada |
| B4 | Destinatario distinto (DNI 87654321) hasta el pedido: metas `_sercon_delivery_address`, `_sercon_delivery_reference`, `_sercon_delivery_reference_2`, destinatario; dirección de envío con «Ref. 1 / Ref. 2»; correo con Referencia 1 y 2 | Superada (pedido 156) |
| B5 | axe-core 4.14.1 sobre la ventana | Solo `color-contrast` (2 nodos: Cancelar y Guardar datos), consecuencia del texto blanco pedido |
| B6 | Regresión de la ventana 1.5.0 (pedido 157), Olva a domicilio en iPhone 13 (pedido 158), PHPCS, ESLint, Stylelint, PHPUnit (23 pruebas) | Superada |
| B7 | B1–B4 repetidas con el ZIP 1.6.0 instalado | Superada (pedido 159) |

## No ejecutadas (pendientes en staging)

- Elementor Pro Theme Builder (header/footer/single/archive): solo hay prueba de humo con Elementor Free.
- Revisión visual de migas de pan y metadatos con Yoast/Rank Math; SEOPress, AIOSEO, Site Kit, Google for WooCommerce.
- LiteSpeed Cache, WP Rocket, Redis, Cloudflare.
- FluentSnippets.
- Checkout (bloques y clásico) con pasarelas reales de Perú (Izipay, Mercado Pago, Culqi, etc.) y con traducción es_PE de WooCommerce.
- Widget de checkout de Elementor Pro.
- Envío real de correos (el servidor local no tiene correo; el contenido se verificó renderizando las plantillas).
- WooCommerce sobre PHP 7.4 / WordPress 6.6 (la prueba de humo en 6.6 fue sin WooCommerce).
- Safari, Firefox y dispositivos físicos; lector de pantalla.
- Repositorio privado con `SERCON_UM_GITHUB_TOKEN` contra GitHub real.
- Flujo `release.yml` (se ejecutará con la primera etiqueta `v1.0.0`).

## Cómo repetir las pruebas

```bash
composer install && npm ci
vendor/bin/phpcs
vendor/bin/phpunit
npm run lint
bin/build-release.sh
```
Para el gestor de actualizaciones, ver la sección "Prueba local" de
[update-system.md](update-system.md).
