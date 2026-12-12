# Guía de reversión

Antes de cualquier actualización: **copia de seguridad completa** (archivos y
base de datos) desde cPanel/BanaHosting o tu plugin de copias.

## Opción A — Desde WordPress (recomendada)

1. *Ajustes → SERCON Updates → Restaurar una versión estable anterior*.
2. Elige la versión (solo aparecen releases estables verificadas y
   compatibles con tu WordPress/PHP).
3. Pulsa **Reinstalar esta versión**. Se descarga, se verifica la SHA-256 y
   la estructura, y se reemplazan **solo los archivos del tema**. La base de
   datos, los ajustes del Personalizador, WooCommerce y Elementor no cambian.
4. Purga la caché (LiteSpeed/WP Rocket/Cloudflare).

## Opción B — Subida manual

1. Descarga `sercon-agro-X.Y.Z.zip` de una release anterior y verifica:
   ```bash
   sha256sum -c sercon-agro-X.Y.Z.zip.sha256
   ```
2. *Apariencia → Temas → Añadir nuevo → Subir tema* → "Reemplazar el
   actual con el subido".

## Opción C — El sitio no carga (error fatal)

1. WordPress suele mostrar el *modo de recuperación* por correo: entra con
   ese enlace y cambia a un tema por defecto.
2. Si no, por el administrador de archivos de cPanel o SFTP renombra
   `wp-content/themes/sercon-agro` a `sercon-agro-roto`; WordPress usará un
   tema por defecto.
3. Sube la versión anterior (opción B) o restaura con la opción A (el
   plugin funciona aunque el tema esté desactivado) y vuelve a activar el tema.

## Después

- Anota en un issue qué falló y con qué versiones.
- Vuelve el canal a Stable si estaba en Beta.
- Corrige con un `hotfix/` y publica una nueva versión PATCH (no reutilices
  números de versión).
