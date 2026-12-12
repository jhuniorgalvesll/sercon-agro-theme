# Sistema de actualizaciones

Las actualizaciones las gestiona el plugin independiente **SERCON Update
Manager** (`update-manager/sercon-update-manager/`). Al ser un plugin, sigue
funcionando aunque el tema esté desactivado o roto, y puede reinstalarlo.

## Instalación

1. Descarga `sercon-update-manager-A.B.C.zip` de la release.
2. *Plugins → Añadir nuevo → Subir plugin* → Activar.
3. *Ajustes → SERCON Updates*: comprueba el repositorio
   (`jhuniorgalvesll/sercon-agro-theme`) y deja el canal en **Stable**.
4. Si el repositorio es privado, define `SERCON_UM_GITHUB_TOKEN` (ver
   github-setup.md).

## Cómo funciona

1. **Identidad**: el tema declara `Update URI:
   https://github.com/jhuniorgalvesll/sercon-agro-theme`. WordPress no lo
   confundirá con un tema de WordPress.org y delega en
   `update_themes_github.com`.
2. **Consulta**: dos veces al día (cron) o con "Buscar actualizaciones
   ahora", el plugin lee `GET /repos/{repo}/releases` (caché 6 h, retroceso
   1 h ante errores, respeta el límite de la API).
3. **Selección**: descarta borradores, etiquetas no SemVer, releases sin
   `sercon-agro-X.Y.Z.zip` + `.json` y versiones de otro canal. Valida el
   manifiesto y los requisitos (WordPress/PHP).
4. **Aviso**: WordPress muestra la actualización en *Escritorio →
   Actualizaciones* y *Apariencia → Temas*, con las notas del CHANGELOG.
5. **Instalación** (instalador nativo `Theme_Upgrader`): descarga →
   verificación SHA-256 → verificación de estructura e identidad → sustitución.
   Si algo falla, el tema actual no se toca.

## Canales

| Canal | Versiones | Uso |
|---|---|---|
| Stable | `X.Y.Z` (no prerelease) | **Producción** |
| Beta | + `X.Y.Z-beta.N`, `-rc.N` | Staging |
| Development | + cualquier sufijo | Desarrollo local |

## Actualizaciones automáticas

Desactivadas por defecto. Para activarlas en la tienda:

1. *Ajustes → SERCON Updates*.
2. Canal **Stable**.
3. Marca **"Instalar automáticamente las nuevas versiones estables del tema"**
   y guarda.

WordPress instalará cada nueva release estable en segundo plano (su tarea
automática corre normalmente dos veces al día), con la misma verificación
SHA-256 y de estructura; si algo falla, el tema actual no se modifica y
WordPress envía un correo al administrador. Con otro canal (Beta,
Development) la opción queda en pausa.

Sin la opción, al entrar al Escritorio, a *Apariencia → Temas* o a
*Escritorio → Actualizaciones* el plugin consulta GitHub (como máximo una
vez por hora) y la actualización se instala con un clic en "Actualizar
ahora".

Alternativa avanzada: `define( 'SERCON_UM_ALLOW_AUTO_UPDATE', true );` en
`wp-config.php` respeta el interruptor nativo de *Apariencia → Temas*.

Un commit en GitHub nunca actualiza la tienda: solo una release publicada.

## Registro

*Ajustes → SERCON Updates → Registro* guarda las últimas 30 entradas
(consultas, descargas, verificaciones, errores). No contiene tokens.

## Prueba local

Para probar sin GitHub, crea en un WordPress **local** un mu-plugin:
```php
add_filter( 'sercon_um_api_base', fn() => 'http://localhost:9000' );
add_filter( 'sercon_um_require_https', '__return_false' );
add_filter( 'http_request_host_is_external', fn( $e, $h ) => 'localhost' === $h ? true : $e, 10, 2 );
add_filter( 'http_allowed_safe_ports', fn( $p ) => array_merge( $p, [ 9000 ] ) );
```
y sirve en `localhost:9000` una respuesta con el formato de la API de
releases y los recursos de `dist/`. **Nunca** uses estos filtros en
producción.

## Solución de problemas

| Mensaje | Causa / solución |
|---|---|
| Repositorio no encontrado | Nombre incorrecto o repositorio privado sin token. |
| GitHub limitó temporalmente las consultas | Límite de 60 consultas/h sin token; espera o usa un token. |
| Suma SHA-256 incorrecta | Paquete alterado o corrupto. No instales; revisa la release. |
| La carpeta raíz no es sercon-agro/ | ZIP mal construido (p. ej. "Source code" de GitHub). Usa el de `bin/build-release.sh`. |
