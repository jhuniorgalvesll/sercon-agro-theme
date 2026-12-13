# SERCON Agro Theme

Tema WordPress + WooCommerce de alto rendimiento para la tienda agrícola
**SERCON Agro** (Perú · es_PE · PEN). Tema híbrido independiente: no depende
de un tema padre ni de frameworks externos, funciona sin Elementor y es
compatible con Elementor Free/Pro y con el editor de bloques.

| Dato | Valor |
|---|---|
| Slug / Text Domain | `sercon-agro` |
| Versión | 1.6.0 |
| Requiere | WordPress 6.6+, PHP 7.4+ |
| Probado con | WordPress 7.2, PHP 8.3.6, WooCommerce 11.3.2 (ver [docs/testing.md](docs/testing.md)) |
| Licencia | GPL-2.0-or-later |

## Contenido del repositorio

```
style.css, functions.php, theme.json   Cabecera, arranque y ajustes globales
inc/                 Módulos PHP (setup, hooks, assets, seguridad, WooCommerce…)
template-parts/      Componentes: header, navigation, content, ecommerce, footer
page-templates/      Ancho completo y landing
patterns/            Patrones de bloque
assets/              CSS, JS y fuente Manrope local (sin CDN)
languages/           Plantilla de traducción sercon-agro.pot
update-manager/      Plugin independiente "SERCON Update Manager"
bin/build-release.sh Empaquetado de producción (ZIP + SHA-256 + manifiesto)
tests/               Pruebas unitarias (PHPUnit)
docs/                Documentación técnica
.github/workflows/   CI, seguridad, compatibilidad y releases
```

## Instalación en la tienda

1. Descarga `sercon-agro-X.Y.Z.zip` desde la página
   [Releases](https://github.com/jhuniorgalvesll/sercon-agro-theme/releases)
   y comprueba su suma SHA-256 (archivo `.sha256`).
2. *Apariencia → Temas → Añadir nuevo → Subir tema*.
3. (Recomendado) Instala también `sercon-update-manager-X.Y.Z.zip` como
   plugin para recibir actualizaciones desde GitHub. Ver
   [docs/update-system.md](docs/update-system.md).
4. Configura el tema en *Apariencia → Personalizar → SERCON Agro* y asigna los
   menús (principal, departamentos, barra superior, enlaces a la derecha del
   menú, pie y legal). Ver [docs/header.md](docs/header.md).

> Haz siempre una copia de seguridad completa (archivos + base de datos) y
> prueba en un entorno de staging antes de cambiar el tema en producción.

## Desarrollo

```bash
composer install
npm ci
vendor/bin/phpcs          # WordPress Coding Standards + PHPCompatibility 7.4+
vendor/bin/phpunit        # Pruebas unitarias
npm run lint              # ESLint + Stylelint
bin/build-release.sh      # Genera dist/sercon-agro-X.Y.Z.zip
```

## Documentación

- [Arquitectura](docs/architecture.md)
- [Encabezado (header)](docs/header.md)
- [Checkout y transportistas](docs/checkout.md)
- [Checkout en 5 pasos, Yape y transferencia](docs/checkout-multipaso.md)
- [Hooks y filtros](docs/hooks-and-filters.md)
- [Compatibilidad](docs/compatibility.md)
- [Configuración de GitHub](docs/github-setup.md)
- [Proceso de release](docs/release-process.md)
- [Sistema de actualizaciones](docs/update-system.md)
- [Guía de reversión](docs/rollback-guide.md)
- [Seguridad](docs/security.md)
- [Pruebas](docs/testing.md)

## Créditos

- Fuente [Manrope](https://github.com/sharanda/manrope) — SIL Open Font
  License 1.1 (`assets/fonts/manrope/OFL.txt`).
- Iconos SVG propios del tema (GPL-2.0-or-later).
