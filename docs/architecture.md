# Arquitectura

## Principios

1. **Tema independiente e híbrido**: plantillas PHP clásicas + `theme.json` v3.
   Sin tema padre, sin frameworks CSS/JS, sin CDN.
2. **Solo presentación**: el tema no guarda datos comerciales. Lo persistente
   (cotizaciones, Libro de Reclamaciones, comprobantes, buscador inteligente,
   recomendador por cultivo…) pertenece a plugins que se conectan por hooks.
3. **Componentes por hooks**: cada zona de la página es un `do_action()`; los
   componentes por defecto se enganchan con prioridades documentadas y se
   pueden quitar, sustituir o ampliar desde un plugin o un tema hijo.
4. **Carga condicional**: cada CSS/JS se encola solo donde se usa.
5. **Compatible con caché**: el HTML no contiene datos privados del cliente;
   el contador del carrito se rellena en el navegador.

## Arranque (`functions.php`)

1. Define `SERCON_AGRO_VERSION`, `SERCON_AGRO_DIR`, `SERCON_AGRO_URI`.
2. Si PHP < 7.4 o WordPress < 6.6: muestra un aviso y no carga nada más.
3. Carga los módulos de `inc/` en este orden: helpers, setup, hooks, assets,
   security, accessibility, customizer, gutenberg, seo-compatibility,
   compatibility, elementor y, solo si existe la clase `WooCommerce`,
   woocommerce.
4. Dispara `sercon_agro_loaded`.

## Módulos (`inc/`)

| Archivo | Responsabilidad |
|---|---|
| helpers.php | Opciones por defecto, `sercon_agro_option()`, iconos SVG, árbol de categorías en caché, utilidades. |
| setup.php | `add_theme_support`, menús, tamaños de imagen, áreas de widgets, clases del body. |
| hooks.php | Componentes por defecto enganchados a las zonas y secciones del inicio. |
| assets.php | Encolado condicional, variables CSS en línea, precarga de fuente, imagen LCP. |
| security.php | Endurecimiento opcional y filtrable (ver security.md). |
| accessibility.php | Enlace de salto, botones de submenú, marcado de paginación. |
| customizer.php | Panel "SERCON Agro" y saneamiento de opciones. |
| gutenberg.php | Estilos de bloque y categoría de patrones. |
| seo-compatibility.php | Migas de pan delegadas al plugin SEO; sin metadatos ni schema propios. |
| compatibility.php | Avisos de dependencias recomendadas en *Temas*. |
| elementor.php | Ubicaciones de Theme Builder. |
| woocommerce.php | Contenedores, catálogo, tarjetas, ficha técnica, carrito, envío gratuito. |
| checkout/ | Checkout optimizado: datos del comprador, provincia, comprobante, validación (`Validator`), transportistas (`Carriers`, método de envío y pantalla de administración). Ver [checkout.md](checkout.md). |

## Estructura de una página

```
header.php
 ├─ wp_body_open → enlace de salto
 ├─ sercon_agro_before_header
 ├─ [Elementor: ubicación header] o bien:
 │   ├─ sercon_agro_topbar           (10 barra superior)
 │   ├─ sercon_agro_header           (10 marca · 20 buscador · 30 acciones)
 │   │    └─ sercon_agro_search_form (10 buscador nativo)
 │   ├─ sercon_agro_navigation       (10 departamentos · 20 menú principal)
 │   │    └─ sercon_agro_mega_menu   (10 árbol de categorías)
 │   └─ sercon_agro_mobile_navigation(10 panel lateral · 20 barra inferior)
 ├─ sercon_agro_after_header
 └─ <main id="sa-main"> sercon_agro_before_content (10 migas de pan)
     … plantilla (index, page, single, front-page, woocommerce…) …
footer.php
 ├─ sercon_agro_after_content
 ├─ sercon_agro_before_footer
 ├─ [Elementor: ubicación footer] o bien sercon_agro_footer (10 columnas · 20 franja inferior)
 └─ sercon_agro_after_footer (10 botón de WhatsApp, solo si hay número)
```

## Inicio (`front-page.php`)

Si la página de inicio estática tiene contenido (bloques o Elementor) se
muestra ese contenido. Las secciones dinámicas se muestran cuando la página
está vacía o cuando se activa *Mostrar secciones junto al contenido*.
Las secciones se definen en `sercon_agro_home_sections_config` y cada una se
puede desactivar en el Personalizador. Una sección sin datos reales no se
imprime (no hay productos, reseñas ni promociones ficticias).

## Catálogo WooCommerce

`woocommerce.php` reproduce los hooks de `archive-product.php` (8.6.0) y
`single-product.php` (1.6.4) y añade las ubicaciones de Elementor. Los
contenedores por defecto de WooCommerce se sustituyen por
`sercon_agro_wc_wrapper_start/end` y la barra lateral de la tienda va dentro
del contenedor. El resto se hace con filtros (columnas, insignias, pestañas,
fragmentos). No hay otras plantillas sobrescritas.

## CSS y JS

| Recurso | Dónde se carga |
|---|---|
| base.css | Siempre |
| woocommerce.css | Contexto comercial (`sercon_agro_is_commerce_context()`) |
| home.css + home.js | Página de inicio |
| navigation.js | Siempre (defer, sin dependencias) |
| cart.js | Si WooCommerce está activo (Store API, solo con cookie de carrito) |
| shop.js | Contexto comercial |

En el paquete de producción se generan `.min.css`/`.min.js`; con
`SCRIPT_DEBUG` se sirven los originales. La versión de cada recurso es la
del tema más `filemtime`, para invalidar cachés tras cada actualización.

## Integraciones futuras (no implementadas)

Puntos de extensión previstos: `sercon_agro_search_form` (buscador
inteligente), `sercon_agro_mega_menu` (menús avanzados),
`sercon_agro_home_sections_config` (recomendador por cultivo, bloques de
campaña), `sercon_agro_product_technical_data` (fichas técnicas desde un
plugin), `sercon_agro_header_actions` / `sercon_agro_bottom_bar_items`
(cotización, cuenta B2B) y `sercon_agro_footer_bottom` (Libro de
Reclamaciones). Ver [hooks-and-filters.md](hooks-and-filters.md).
