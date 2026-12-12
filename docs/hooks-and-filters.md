# Catálogo de hooks y filtros

Todos los hooks propios usan el prefijo `sercon_agro_` (tema) o `sercon_um_`
(plugin de actualizaciones). Úsalos desde un plugin o un tema hijo; nunca
edites los archivos del tema, porque se sobrescriben al actualizar.

## Acciones (zonas de la página)

| Acción | Dónde | Componentes por defecto (prioridad) |
|---|---|---|
| `sercon_agro_loaded` | Final de functions.php | — |
| `sercon_agro_before_header` | Antes de la cabecera | — |
| `sercon_agro_topbar` | Barra superior | `sercon_agro_topbar` (10) |
| `sercon_agro_topbar_links` | Dentro de la barra superior | — |
| `sercon_agro_header` | Cabecera | `sercon_agro_header_branding` (10), `sercon_agro_navigation_departments` (15, desde 1.3.0), `sercon_agro_header_search` (20), `sercon_agro_header_actions` (30) |
| `sercon_agro_navigation` | Barra de navegación | `sercon_agro_navigation_message` (10, desde 1.3.0), `sercon_agro_navigation_primary` (20), `sercon_agro_navigation_secondary` (30, desde 1.2.0) |
| `sercon_agro_search_form` | Dentro del contenedor del buscador | `sercon_agro_native_search_form` (10) |
| `sercon_agro_mega_menu` | Panel del megamenú «Categorías» | `sercon_agro_mega_menu_default` (10) |
| `sercon_agro_mobile_navigation` | Navegación móvil | `sercon_agro_mobile_drawer` (10), `sercon_agro_mobile_bottom_bar` (20) |
| `sercon_agro_mobile_drawer_content` | Final del panel lateral móvil | — |
| `sercon_agro_after_header` | Tras la cabecera | — |
| `sercon_agro_before_content` | Inicio de `<main>` | `sercon_agro_content_breadcrumbs` (10) |
| `sercon_agro_home_sections` | Inicio (front-page.php) | Secciones de `sercon_agro_home_sections_config` |
| `sercon_agro_catalog_start` / `sercon_agro_catalog_end` | Dentro del contenedor de WooCommerce | — |
| `sercon_agro_after_content` | Final de `<main>` | — |
| `sercon_agro_before_footer` | Antes del pie | — |
| `sercon_agro_footer` | Pie de página | `sercon_agro_footer_columns` (10), `sercon_agro_footer_bottom` (20) |
| `sercon_agro_footer_bottom` | Dentro de la franja inferior | — |
| `sercon_agro_after_footer` | Tras el pie | `sercon_agro_whatsapp_button` (10) |

### Ejemplos

```php
// Sustituir el buscador nativo por el de un plugin.
add_action( 'init', function () {
	remove_action( 'sercon_agro_search_form', 'sercon_agro_native_search_form', 10 );
	add_action( 'sercon_agro_search_form', 'mi_plugin_buscador', 10 );
} );

// Añadir un enlace al Libro de Reclamaciones desde un plugin.
add_action( 'sercon_agro_footer_bottom', function () {
	echo '<a href="' . esc_url( home_url( '/libro-de-reclamaciones/' ) ) . '">Libro de Reclamaciones</a>';
} );
```

## Filtros

### Configuración y opciones

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_defaults` | `array $defaults` | Valores por defecto de todas las opciones. |
| `sercon_agro_option` | `mixed $value, string $key` | Valor final de una opción. |
| `sercon_agro_template_part` | `string $slug, array $args` | Redirigir un componente a otra plantilla. |
| `sercon_agro_icons` | `array $icons` | Añadir o reemplazar iconos SVG (se filtran con `wp_kses`). |
| `sercon_agro_content_width` | `int 780` | Ancho de contenido. |

### Cabecera, navegación y pie

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_header_actions` | `array $actions` | Accesos de la cabecera (`account`, `orders`, `cart`; cada uno con `url`, `icon`, `label`). La clave `cart` se muestra con cantidad y total. |
| `sercon_agro_bottom_bar_items` | `array $items` | Elementos de la barra inferior móvil. |
| `sercon_agro_mega_menu_tree` | `array` de nodos `{title,url,badge,children}` | Árbol (3 niveles) del megamenú «Categorías» y del panel móvil. Origen: menú «Menú de categorías (megamenú)» o categorías de productos. |
| `sercon_agro_show_departments` | `bool` | Mostrar el botón «Categorías». Por defecto, si el árbol tiene elementos. |
| `sercon_agro_submenu_toggle_locations` | `array ['primary','departments','header_secondary']` | Menús que reciben botón de submenú accesible. |
| `sercon_agro_social_links` | `array $links` | Redes sociales mostradas. |
| `sercon_agro_footer_components` | `array $components` | Columnas del pie cuando no hay widgets. |
| `sercon_agro_payment_methods` | `string[] $names` | Métodos de pago mostrados en el pie (por defecto, pasarelas activas). |
| `sercon_agro_shipping_methods` | `string[] $names` | Métodos de envío mostrados en el pie. |

### Inicio

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_home_sections_config` | `array $sections` | Secciones (`priority`, `part`, `args`, opción que la activa). |
| `sercon_agro_hero_slides` | `array $slides` | Diapositivas del hero (por defecto, las del Personalizador). |
| `sercon_agro_home_products_config` | `array $config` | Parámetros del shortcode `[products]` por sección. |
| `sercon_agro_home_posts_query_args` | `array $args` | Consulta de artículos del blog. |
| `sercon_agro_brand_taxonomy` | `string 'product_brand'` | Taxonomía de marcas. |
| `sercon_agro_crop_taxonomy` | `string 'pa_cultivo'` | Taxonomía de cultivos. |

### WooCommerce

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_is_commerce_context` | `bool $is` | Decide si se cargan woocommerce.css y shop.js. |
| `sercon_agro_show_shop_sidebar` | `bool $show` | Mostrar la barra lateral de filtros. |
| `sercon_agro_product_meta_keys` | `array` | Claves meta de registro, ficha técnica y hoja de seguridad. |
| `sercon_agro_product_technical_data` | `array $data, WC_Product $product` | Datos técnicos mostrados en la pestaña "Documentos técnicos". |
| `sercon_agro_gallery_image_fallback` | `bool true, WC_Product $product` | Mostrar la primera imagen de la galería cuando falta la imagen principal (solo presentación). |
| `sercon_agro_breadcrumb_html` | `string $html` | HTML final de las migas de pan. |

### Checkout y transportistas (1.1.0)

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_checkout_enabled` | `bool true` | Desactiva todo el módulo de checkout (p. ej. si un plugin dedicado lo reemplaza). |
| `sercon_agro_carriers_enabled` | `bool true` | Desactiva solo el método de envío «Transportistas SERCON». |
| `sercon_agro_checkout_block_fields` | `array $fields` | Ajusta o quita campos del checkout de bloques antes de registrarlos. |
| `sercon_agro_carriers` | `array $carriers` | Modifica la lista de transportistas configurada. |

Detalles en [checkout.md](checkout.md).

### Checkout en 5 pasos y pagos manuales (1.4.0)

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_checkout_multistep` | `bool $enabled` | Activa o desactiva el checkout en 5 pasos (por defecto, el valor de la opción en el administrador). |
| `sercon_agro_checkout_replace_block` | `bool true` | `false` conserva el bloque «Finalizar compra» en lugar de mostrar el checkout de 5 pasos. |
| `sercon_agro_checkout_shipping_fields` | `array $fields` | Campos del paso 3 (agencia, entrega, destinatario). |
| `sercon_agro_checkout_rate_mode` | `string $mode, WC_Shipping_Rate $rate` | Modalidad de una tarifa: `agency`, `home` o `pickup`. Útil para tarifas de otros plugins de envío. |
| `sercon_agro_ubigeo_file` | `string $path` | Ruta del catálogo UBIGEO JSON. |
| `sercon_agro_receipts_dir` | `string $path` | Carpeta privada de comprobantes (p. ej. fuera de `public_html`). |
| `sercon_agro_receipt_max_size` | `int $bytes` | Tamaño máximo del comprobante (5 MB por defecto). |
| `sercon_agro_manual_payment_status` | `string 'on-hold', WC_Order $order` | Estado inicial de los pedidos con Yape o transferencia; solo acepta `on-hold` o `pending` (nunca «pagado»). |
| `sercon_agro_manual_payments_enabled` | `bool true` | `false` no registra los métodos Yape y Transferencia del tema. |
| `sercon_agro_carriers_auto` | `bool $enabled` | (1.4.1) Método global de transportistas cuando «Transportistas SERCON» no está en ninguna zona de envío. |

Detalles en [checkout-multipaso.md](checkout-multipaso.md).

### Seguridad y rendimiento

| Filtro | Argumentos | Uso |
|---|---|---|
| `sercon_agro_security_features` | `array $features` | Activar/desactivar cada medida (`hide_version`, `headers`, `disable_xmlrpc`, `block_user_enum`, `generic_login_error`, `login_throttle`, `disable_file_edit`, `comment_honeypot`). |
| `sercon_agro_security_headers` | `array $headers` | Cabeceras HTTP enviadas. |
| `sercon_agro_has_security_plugin` | `bool false` | Forzar que se considere instalado un plugin de seguridad (desactiva el límite de intentos propio). |
| `sercon_agro_login_throttle_limits` | `array ['attempts'=>5,'window'=>900]` | Límite de intentos de acceso. |
| `sercon_agro_client_ip` | `string $ip` | IP real tras un proxy/CDN de confianza (p. ej. Cloudflare). |
| `sercon_agro_disable_emojis` | `bool true` | Quitar el script de emojis de WordPress. |

```php
// Desactivar el límite de intentos propio porque se usa otro plugin.
add_filter( 'sercon_agro_security_features', function ( $f ) {
	$f['login_throttle'] = false;
	return $f;
} );
```

## Plugin SERCON Update Manager

| Hook | Tipo | Uso |
|---|---|---|
| `sercon_um_packages` | filtro | Paquetes administrados (`slug`, `repo`, `text_domain`). |
| `sercon_um_api_base` | filtro | URL base de la API (por defecto `https://api.github.com`). |
| `sercon_um_allowed_hosts` | filtro | Hosts permitidos para descargas. |
| `sercon_um_require_https` | filtro | Exigir HTTPS (no desactivar en producción). |
| `sercon_um_check` | acción (cron) | Comprobación programada dos veces al día. |

Constantes opcionales en `wp-config.php`: `SERCON_UM_REPO`,
`SERCON_UM_GITHUB_TOKEN` (repositorio privado), `SERCON_UM_ALLOW_AUTO_UPDATE`.

## Clases CSS de extensión

| Clase | Elemento |
|---|---|
| `sa-has-sticky-header` | body con cabecera fija |
| `sa-cards-{style}` | estilo de tarjeta elegido |
| `sa-has-shop-sidebar` | catálogo con barra lateral |
| `is-style-sa-card`, `is-style-sa-technical`, `is-style-sa-faq` | estilos de bloque |
