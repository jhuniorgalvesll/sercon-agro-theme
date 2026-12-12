# Configuración de GitHub

Repositorio: `https://github.com/jhuniorgalvesll/sercon-agro-theme`

## 1. Seguridad de la cuenta

- Activa la verificación en dos pasos (2FA) en la cuenta propietaria.
- No guardes contraseñas, tokens ni copias de la base de datos en el repo.
- Activa *Settings → Code security*: **Secret scanning**, **Push
  protection**, **Dependabot alerts** y **Private vulnerability reporting**.

## 2. Ramas

1. Rama por defecto: `main`.
2. Crea `develop` desde `main`.
3. *Settings → Branches → Add rule* (o *Rulesets*) para `main`:
   - Require a pull request before merging (1 aprobación).
   - Require status checks (aparecen tras la primera ejecución): `php-lint
     (PHP 7.4)` … `php-lint (PHP 8.4)`, `phpcs`, `phpunit (7.4)`,
     `phpunit (8.3)`, `assets`, `build` y `scan`.
   - Block force pushes y deletions.
4. Regla similar (más laxa) para `develop`.

## 3. Entorno de aprobación de releases

*Settings → Environments → New environment* → `production-release`:
- **Required reviewers**: el responsable de la tienda.
- *Deployment branches and tags*: solo etiquetas `v*`.

El flujo `release.yml` publica la release **solo** después de que alguien
apruebe ese entorno. Las versiones con guion (`v1.2.0-beta.1`) se publican
como *prerelease* y no llegan al canal estable.

## 4. Permisos de GitHub Actions

*Settings → Actions → General*:
- *Workflow permissions*: **Read repository contents** (los flujos piden
  `contents: write` solo en el trabajo de publicación).
- Permitir solo acciones de GitHub y verificadas.

## 5. Repositorio privado (opcional)

Si el repositorio es privado, la tienda necesita un token para leer las
releases:
1. GitHub → *Settings → Developer settings → Fine-grained tokens*.
2. *Repository access*: solo `sercon-agro-theme`. *Permissions*:
   **Contents: Read-only** (y Metadata: Read-only). Fecha de caducidad.
3. En el servidor, añade a `wp-config.php` (por SFTP o el gestor de archivos
   de cPanel, nunca en el repositorio):
   ```php
   define( 'SERCON_UM_GITHUB_TOKEN', 'pega_aquí_el_token' );
   ```
4. Renueva el token antes de que caduque.

## 6. Primera release

Ver [release-process.md](release-process.md).
