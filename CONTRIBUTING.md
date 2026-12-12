# Contribuir a SERCON Agro Theme

## Ramas

| Rama | Uso |
|---|---|
| `main` | Código estable publicado. Solo recibe merges desde `release/*` y `hotfix/*`. Protegida. |
| `develop` | Integración de la siguiente versión. |
| `feature/<tema>` | Nuevas funciones (desde `develop`). |
| `fix/<tema>` | Correcciones no urgentes (desde `develop`). |
| `release/X.Y.Z` | Estabilización de una versión (desde `develop`). |
| `hotfix/X.Y.Z` | Corrección urgente de producción (desde `main`). |

## Flujo

1. Crea tu rama desde `develop` (o `main` para hotfix).
2. Ejecuta antes de abrir el PR:
   ```bash
   vendor/bin/phpcs && vendor/bin/phpunit && npm run lint
   ```
3. Abre un Pull Request; la CI debe pasar y otra persona debe revisarlo.
4. Añade la entrada en `CHANGELOG.md` bajo `## [Unreleased]`.

## Reglas del código

- Prefijo `sercon_agro_` en funciones, hooks, opciones y handles; `SerconUM`
  para el plugin de actualizaciones.
- Escapa toda salida (`esc_html`, `esc_attr`, `esc_url`, `wp_kses`) y
  sanea toda entrada; usa nonces y comprobaciones de capacidades.
- Sin CDN, frameworks externos, `eval()`, código ofuscado ni telemetría.
- Sin credenciales, tokens ni datos personales en el repositorio.
- Prefiere hooks de WooCommerce a sobrescribir plantillas; si sobrescribes
  una, regístrala en `docs/compatibility.md` con su versión.
- El tema solo presenta: los datos comerciales persistentes van en plugins.
- Textos traducibles con el dominio `sercon-agro`.

## Versionado

SemVer. La versión debe coincidir en `style.css`, `SERCON_AGRO_VERSION`
(functions.php), `CHANGELOG.md`, la etiqueta `vX.Y.Z` y el nombre del ZIP.
`bin/build-release.sh` lo verifica. Ver [docs/release-process.md](docs/release-process.md).
