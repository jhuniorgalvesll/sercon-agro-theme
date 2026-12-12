# Compatibilidad

Estado honesto: **Probado** = ejecutado y verificado localmente (ver
[testing.md](testing.md)). **Compatible por diseño** = se usan las APIs
oficiales pero no se ejecutó una prueba con ese producto. **Pendiente** =
debe probarse en staging antes de producción.

## Matriz

| Componente | Versión | Estado | Notas |
|---|---|---|---|
| WordPress | 7.2 | Probado | Mínimo declarado 6.6 (no probado en 6.6). |
| PHP | 8.3.6 | Probado | Sintaxis compatible con 7.4+ verificada con PHPCompatibilityWP (análisis estático, no ejecución en 7.4). |
| MariaDB | 10.11.14 | Probado | — |
| WooCommerce | 11.3.2 | Probado | Simple, variable, agrupado, externo; carrito y checkout de bloques; Mi cuenta. |
| WooCommerce HPOS | — | Compatible por diseño | El tema no consulta tablas de pedidos; solo usa APIs de WooCommerce. |
| Carrito/checkout clásicos (shortcode) | — | Compatible por diseño | Estilos y progreso de envío gratuito enganchados a hooks clásicos; pendiente de prueba visual. |
| Elementor Free / Pro | — | Pendiente | Ubicaciones registradas con `elementor/theme/register_locations`. No se pudo descargar Elementor en el entorno de pruebas. |
| Yoast SEO / Rank Math / SEOPress / AIOSEO | — | Pendiente | Detección y migas de pan delegadas; el tema no imprime metadatos, canonical, robots ni schema. |
| Site Kit / Google for WooCommerce | — | Compatible por diseño | Se usan `wp_head`, `wp_body_open` y `wp_footer`; no hay rastreo propio. |
| LiteSpeed Cache / WP Rocket / Redis / Cloudflare | — | Compatible por diseño | HTML sin datos privados; contador del carrito por Store API solo con cookie. Excluir carrito, checkout y Mi cuenta de la caché (lo hacen estos plugins por defecto). |
| Code Snippets / FluentSnippets | — | Compatible por diseño | Todos los puntos de extensión son hooks; pendiente de prueba. |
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
