# Changelog

Todos los cambios relevantes de **SERCON Agro Theme** se documentan aquí.
Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/);
el proyecto sigue [Versionado Semántico](https://semver.org/lang/es/).

Secciones admitidas por versión: `Añadido`, `Cambiado`, `Obsoleto`,
`Eliminado`, `Corregido`, `Seguridad` y `Cambios incompatibles`.
La presencia de `### Seguridad` o `### Cambios incompatibles` se marca en el
manifiesto de la release y SERCON Update Manager la muestra al administrador.

## [Unreleased]

## [1.0.0] - 2026-12-12

### Añadido
- Tema híbrido independiente (sin tema padre) para WordPress 6.6+ y PHP 7.4+.
- Arquitectura por componentes con zonas `do_action` documentadas (barra
  superior, cabecera, buscador, navegación, mega menú, contenido, catálogo,
  pie de página y navegación móvil).
- Compatibilidad con WooCommerce: todos los tipos de producto, carrito y
  checkout clásicos y de bloques, HPOS, Store API y fragmentos de carrito.
- Contador del carrito compatible con caché de página (Store API solo si
  existe la cookie de WooCommerce).
- Página de inicio dinámica por secciones configurables (hero, beneficios,
  categorías, destacados, ofertas, novedades, más vendidos, marcas, cultivos,
  artículos e institucional) sin contenido ficticio.
- Datos técnicos del producto (registro, ficha técnica, hoja de seguridad)
  leídos desde metadatos y pestaña "Documentos técnicos" solo si existen.
- Barra de progreso de envío gratuito basada en la zona de envío real.
- Ubicaciones de Elementor Theme Builder (header, footer, single, archive).
- theme.json v3, estilos de bloque y patrones (FAQ, tabla técnica, guía de
  uso, banner, CTA de contacto, navegación por necesidades).
- Personalizador: identidad, colores, cabecera, contacto, redes, inicio,
  hero, beneficios, catálogo y pie de página.
- Fuente Manrope variable alojada localmente (subconjunto latino, OFL).
- Endurecimiento opcional y filtrable (cabeceras, XML-RPC, enumeración de
  usuarios, límite de intentos de acceso, honeypot de comentarios).
- Plugin independiente **SERCON Update Manager** 1.0.0 para actualizaciones
  desde GitHub Releases con canales, verificación SHA-256 y restauración.
- Script de empaquetado `bin/build-release.sh`, flujos de GitHub Actions y
  documentación en `docs/`.

[Unreleased]: https://github.com/jhuniorgalvesll/sercon-agro-theme/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/jhuniorgalvesll/sercon-agro-theme/releases/tag/v1.0.0
