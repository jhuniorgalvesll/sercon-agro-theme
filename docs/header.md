# Encabezado (header) — desde 1.2.0

El encabezado tiene tres franjas. Todo se configura desde WordPress, sin
editar código. **Ningún dato es de ejemplo**: si un campo está vacío, ese
elemento no se muestra.

```
┌ Barra superior ─────────────────────────────────────────────────────────┐
│ ☎ Teléfono  WhatsApp  ✉ Correo  Enlaces…     Mensaje        f ◎ ♪ ▶   │
├ Franja principal ───────────────────────────────────────────────────────┤
│ LOGO   [Todas ▾][ Buscar productos…        ][🔍]  Ingresar  Mis pedidos │
│                                                   Carrito  N art. · S/ [🛒]│
├ Navegación (verde) ─────────────────────────────────────────────────────┤
│ [≡ Todas las categorías ▾]  Tienda(Nuevo)  …        Nosotros  Blog [Contáctanos]│
└─────────────────────────────────────────────────────────────────────────┘
```

## Dónde se configura cada parte

| Elemento | Dónde |
|---|---|
| Logotipo | *Apariencia → Personalizar → Identidad del sitio* |
| Teléfono, WhatsApp, correo | *Personalizar → SERCON Agro → Contacto e institución* |
| Redes sociales (iconos) | *Personalizar → SERCON Agro → Redes sociales* (solo las que tengan enlace) |
| Mensaje central (p. ej. «Envíos a todo el Perú») | *Personalizar → SERCON Agro → Barra superior y header → Mensaje* — usa solo información real y vigente |
| Enlaces de la barra superior | *Apariencia → Menús*, ubicación «Enlaces de la barra superior» |
| Mostrar/ocultar contacto, redes, Mi cuenta, Mis pedidos, carrito, Categorías | *Personalizar → SERCON Agro → Barra superior y header* |
| Menú principal | *Apariencia → Menús*, ubicación «Menú principal» |
| Etiqueta sobre un elemento del menú («Nuevo», «-20%») | *Apariencia → Menús → Opciones de pantalla* → marca **Descripción**; escribe la etiqueta (máx. 12 caracteres) en la descripción del elemento del menú principal |
| Enlaces a la derecha (Nosotros, Blog…) | *Apariencia → Menús*, ubicación «Enlaces a la derecha del menú principal» |
| Botón destacado | *Personalizar → Barra superior y header → Botón destacado* (texto y enlace). Sin enlace: abre el WhatsApp configurado. Sin enlace ni WhatsApp: no se muestra |
| Contenido de «Todas las categorías» | Menú «Menú de categorías (megamenú)» o, si no existe, las categorías de productos |

## Comportamiento

- **Carrito:** muestra «N artículos · S/ total» (subtotal de productos, con o
  sin IGV según *WooCommerce → Ajustes → Impuestos*). Se actualiza al añadir o
  quitar productos sin recargar y en páginas servidas desde caché (Store API
  de WooCommerce, solo si el visitante tiene carrito).
- **Móvil y tablet:** botón de menú, logotipo y carrito; buscador debajo. La
  barra superior muestra el mensaje (móvil) o el contacto y las redes
  (tablet). El menú completo, las etiquetas y el botón destacado están en el
  panel lateral.
- **Header fijo:** opción «Header fijo al desplazarse».
- **Elementor Pro:** si se asigna un header en Theme Builder, reemplaza a este.
- No se muestran cifras de seguidores, selector de idioma ni de moneda: la
  tienda es es_PE / PEN y el tema no inventa datos. «Favoritos» o «Comparar»
  se pueden añadir con el filtro `sercon_agro_header_actions` si se instala un
  plugin que los ofrezca.
