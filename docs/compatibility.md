# Compatibilidad

Estado honesto: **Probado** = ejecutado y verificado localmente (ver
[testing.md](testing.md)). **Compatible por diseño** = se usan las APIs
oficiales pero no se ejecutó una prueba con ese producto. **Pendiente** =
debe probarse en staging antes de producción.

## Matriz

| Componente | Versión | Estado | Notas |
|---|---|---|---|
| WordPress | 7.2 · 6.6 | Probado | 7.2 completo en local; 6.6 con PHP 7.4 en prueba de humo de CI (sin WooCommerce). |
| PHP | 7.4 · 8.0–8.4 | Probado | 8.3.6 completo en local; `php -l` en 7.4–8.4 y pruebas de humo en 7.4, 8.3 y 8.4 (CI). |
| MariaDB | 10.11.14 | Probado | — |
| WooCommerce | 11.3.2 | Probado | Simple, variable, agrupado, externo; carrito y checkout de bloques; Mi cuenta. |
| WooCommerce HPOS | 11.3.2 | Probado (1.1.0) | Datos del checkout guardados y leídos con CRUD en pedidos HPOS; el tema no consulta tablas de pedidos. |
| Checkout de bloques | WooCommerce 11.3.2 | Probado (1.1.0) | Campos adicionales, reglas condicionales, validación en servidor, transportistas, pedido completo en escritorio y móvil. |
| Checkout clásico (shortcode) | WooCommerce 11.3.2 | Probado (1.1.0) | Campos, script de validación, guardado con las mismas claves, pedido completo en escritorio y móvil. Carrito clásico: compatible por diseño. |
| Widget de checkout de Elementor Pro | — | Compatible por diseño | Usa el checkout clásico (mismos hooks); pendiente de prueba con Elementor Pro. |
| Elementor (Free) | 4.4.3 | Prueba de humo (CI) | Activo junto a WooCommerce: páginas 200 y sin errores PHP. Theme Builder (Pro) **pendiente** de prueba funcional. |
| Yoast SEO | 29.0 | Prueba de humo (CI) | Páginas 200 y sin errores PHP. Migas de pan/metadatos pendientes de revisión visual. |
| Rank Math | 1.0.284 | Prueba de humo (CI) | Ídem. |
| SEOPress / AIOSEO | — | Compatible por diseño | Detección y migas de pan delegadas; el tema no imprime metadatos, canonical, robots ni schema. |
| Site Kit / Google for WooCommerce | — | Compatible por diseño | Se usan `wp_head`, `wp_body_open` y `wp_footer`; no hay rastreo propio. |
| LiteSpeed Cache / WP Rocket / Redis / Cloudflare | — | Compatible por diseño | HTML sin datos privados; contador del carrito por Store API solo con cookie. Excluir carrito, checkout y Mi cuenta de la caché (lo hacen estos plugins por defecto). |
| Code Snippets | 4.2.0 | Prueba de humo (CI, PHP 8.4) | Páginas 200 y sin errores PHP. |
| FluentSnippets | — | Compatible por diseño | Todos los puntos de extensión son hooks. |
| Tema hijo | — | Probado | Hooks, filtro de opciones y sobrescritura de `template-parts/` desde el hijo. |
| Navegadores | Chromium 158 | Probado | Escritorio 1440 px y móvil 390 px. Safari/Firefox pendientes. |

## Inventario de plantillas de WooCommerce sobrescritas

| Archivo del tema | Plantilla de WooCommerce reproducida | Versión |
|---|---|---|
| `woocommerce.php` | `archive-product.php` | 8.6.0 |
| `woocommerce.php` | `single-product.php` | 1.6.4 |

No hay carpeta `woocommerce/` en el tema: el resto de la personalización
se hace con hooks y filtros. Tras cada actualización mayor de WooCommerce,
revisa *WooCommerce → Estado → Plantillas* y compara estas dos versiones.

## Lo que el tema no hace (por diseño)

- No genera metadatos SEO, canonical, robots, sitemaps ni datos
  estructurados. No toca robots.txt ni añade `noindex`.
- No modifica `.htaccess`, `php.ini` ni reglas del servidor.
- No desactiva scripts ni estilos nativos de WooCommerce, Elementor u otros
  plugins (jQuery y los CSS de WooCommerce se cargan donde WooCommerce los
  pide).
- No incluye su propio motor de caché ni de seguridad completo.
- No guarda datos comerciales; esas funciones pertenecen a plugins.

## Avisos de Theme Check (20260901)

Theme Check está pensado para el directorio de WordPress.org. Los avisos
que quedan son intencionados para un tema distribuido por GitHub:

- `Update URI` en style.css: necesario para que WordPress no confunda el
  tema con otro del directorio y para el sistema de actualizaciones.
- `remove_action( 'wp_head', 'wp_generator' / 'rsd_link' )`: parte del
  endurecimiento opcional, desactivable con el filtro
  `sercon_agro_security_features`.
- Formulario de búsqueda propio en la cabecera (filtro por categoría y
  tipo de producto). `searchform.php` sigue disponible para `get_search_form()`.
- La carpeta es `sercon-agro` (slug exigido por la especificación), no el
  slug derivado del nombre.
