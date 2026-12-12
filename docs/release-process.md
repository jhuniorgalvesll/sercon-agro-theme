# Proceso de release

Versionado semántico: `MAJOR.MINOR.PATCH` (+ `-beta.N` / `-rc.N` para el
canal Beta, `-dev.N` para Development).

## Pasos

1. Desde `develop`, crea `release/X.Y.Z`.
2. Actualiza la versión en **todos** estos lugares:
   - `style.css` → `Version: X.Y.Z`
   - `functions.php` → `SERCON_AGRO_VERSION`
   - `readme.txt` → `Stable tag: X.Y.Z`
   - `CHANGELOG.md` → nueva sección `## [X.Y.Z] - AAAA-MM-DD` (mueve lo de
     `[Unreleased]`). Usa `### Seguridad` o `### Cambios incompatibles` cuando
     corresponda: el gestor de actualizaciones lo destaca.
   - `compatibility.json` → versiones con las que realmente probaste.
   - Si cambia el plugin: su cabecera `Version` y `SERCON_UM_VERSION`.
3. Ejecuta localmente:
   ```bash
   vendor/bin/phpcs && vendor/bin/phpunit && npm run lint
   TAG=vX.Y.Z bin/build-release.sh
   ```
4. Prueba el ZIP de `dist/` en **staging** (lista de docs/testing.md).
5. PR de `release/X.Y.Z` → `main`; espera la CI verde y la revisión.
6. Tras el merge, crea y sube la etiqueta firmada:
   ```bash
   git tag -s vX.Y.Z -m "SERCON Agro Theme X.Y.Z"
   git push origin vX.Y.Z
   ```
7. `release.yml` vuelve a ejecutar las comprobaciones, construye el ZIP,
   verifica estructura y SHA-256 y **espera la aprobación** del entorno
   `production-release`. Al aprobar, crea la release con:
   - `sercon-agro-X.Y.Z.zip` + `.sha256`
   - `sercon-agro-X.Y.Z.json` (manifiesto)
   - `sercon-update-manager-A.B.C.zip` + `.sha256`
8. Haz merge de `main` en `develop`.

## Hotfix

`hotfix/X.Y.Z` desde `main` → corregir → PATCH +1 → mismo proceso desde el
paso 2.

## Reglas

- Nunca se publica una release estable si la CI falla.
- Nunca se instala en producción código de una rama: solo releases.
- No subas el ZIP a mano a producción sin verificar su `.sha256`.
