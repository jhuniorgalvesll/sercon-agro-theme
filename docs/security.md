# Informe de seguridad

## Lo que el tema garantiza

- **Sin** puertas traseras, telemetría, rastreo oculto, código ofuscado,
  `eval()`, `base64_decode` de código, scripts remotos ni CDN.
- **Sin** credenciales, claves API, tokens ni datos personales en el código.
- La activación del tema **no** cambia roles ni capacidades, no escribe en
  `.htaccess`, `php.ini`, `robots.txt` ni reglas del servidor, y no añade
  `noindex`.
- Toda salida se escapa (`esc_html`, `esc_attr`, `esc_url`, `wp_kses` para
  SVG) y toda entrada se sanea; los formularios de administración usan nonce
  y comprobación de capacidades.
- Consultas solo mediante APIs de WordPress/WooCommerce (sin SQL directo).

## Endurecimiento opcional (`inc/security.php`)

Activo por defecto; cada medida se desactiva con el filtro
`sercon_agro_security_features`.

| Clave | Efecto |
|---|---|
| `hide_version` | Quita la versión de WordPress del `<head>` y los feeds. |
| `headers` | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (cámara, micrófono, USB). No se envían CSP ni HSTS: deben configurarse en el servidor/Cloudflare tras probarlos. |
| `disable_xmlrpc` | Desactiva XML-RPC (desactívalo si usas Jetpack o la app móvil). |
| `block_user_enum` | Bloquea `?author=N`, oculta `/wp/v2/users` a anónimos y el autor en oEmbed. |
| `generic_login_error` | Mensaje de error de acceso genérico. |
| `login_throttle` | 5 intentos / 15 min por IP+usuario (hash). Se desactiva solo si detecta Wordfence, Solid Security, AIOS o Limit Login Attempts. Detrás de Cloudflare usa `sercon_agro_client_ip` para la IP real. |
| `disable_file_edit` | Bloquea el editor de archivos del panel. |
| `comment_honeypot` | Campo trampa contra spam en comentarios. |

## SERCON Update Manager

- Solo descarga **releases publicadas** (nunca ramas ni commits).
- HTTPS obligatorio y verificación SSL activa; hosts permitidos:
  api.github.com, github.com, objects/release-assets.githubusercontent.com.
- Verifica, antes de instalar: manifiesto (slug, versión, nombre del ZIP,
  SHA-256), suma SHA-256 del ZIP con `hash_equals`, carpeta raíz
  `sercon-agro/`, Text Domain, ausencia de `Template:` y versión de
  style.css. Cualquier fallo cancela la instalación y deja el tema actual.
- Requiere capacidades `update_themes` (+ `install_themes` para restaurar).
- Token opcional para repositorios privados **solo** como constante
  `SERCON_UM_GITHUB_TOKEN` en `wp-config.php`: nunca se guarda en la base de
  datos, no se muestra en pantalla ni en registros y no se reenvía a los hosts
  de descarga (la redirección firmada se sigue sin el token).
- Actualizaciones automáticas desactivadas por defecto.
- Las comprobaciones se hacen por cron (dos veces al día) o a petición del
  administrador; nunca durante las visitas de clientes.

## Comprobantes de pago (desde 1.4.0)

- Subida por AJAX con nonce, solo con carrito activo; tipo real comprobado
  por contenido (JPG, PNG, WebP, PDF) y tamaño máximo de 5 MB.
- Carpeta `uploads/sercon-agro-private/` con `index.php` vacío; archivos con
  nombres aleatorios de 40 caracteres, sin extensión y permisos 0640. La
  ruta nunca se envía al navegador.
- Solo `edit_shop_orders` o `manage_woocommerce` pueden verlos, mediante un
  enlace con nonce; se envían con `X-Content-Type-Options: nosniff` y una
  CSP restrictiva.
- Archivos no usados: se borran a las 48 h; los de un pedido, al eliminarlo.
- El tema no escribe `.htaccess`. Recomendación: mover la carpeta fuera de
  `public_html` con el filtro `sercon_agro_receipts_dir`, o denegar el acceso
  web a la carpeta desde el panel del hosting.
- Ningún pedido se marca como pagado automáticamente: Yape y transferencia
  dejan el pedido «En espera».

## Recomendaciones para producción (BanaHosting)

1. Token de GitHub *fine-grained*, solo lectura de *Contents* del repositorio
   del tema, con caducidad; guárdalo en `wp-config.php`, fuera del repositorio.
2. Activa 2FA en GitHub y en WordPress para administradores.
3. Copia de seguridad completa antes de cada actualización.
4. Configura CSP y HSTS en el servidor o Cloudflare tras probarlos.
5. Mantén un único plugin de seguridad completo (el tema no lo sustituye).

## Verificaciones realizadas

```bash
grep -rnE "eval\(|base64_decode|gzinflate|str_rot13|assert\(" --include=*.php inc template-parts update-manager *.php
grep -rnE "(ghp_|github_pat_)[A-Za-z0-9_]{20,}" .
```
Ambas sin resultados en 1.0.0. El flujo `security.yml` las repite en cada push.
