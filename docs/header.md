# Encabezado (header) — desde 1.3.0

El encabezado tiene una franja principal verde con textos blancos y una franja
de navegación blanca. Todo se configura desde WordPress, sin editar código.
**Ningún dato es de ejemplo**: si un campo está vacío, ese elemento no se
muestra.

```
┌ Barra superior (gris claro) ────────────────────────────────────────────┐
│ ☎ Teléfono  WhatsApp  ✉ Correo  Enlaces…                    f ◎ ♪ ▶   │
├ Franja principal (verde, textos blancos) ───────────────────────────────┤
│ LOGO  (≡ Categorías ▾)  ( Todas ▾ | Buscar productos…   (🔍) )          │
│                                         Hola,       📦          🛒(2)  │
│                                         Ingresa ▾   Mis pedidos         │
├ Navegación (blanca) ────────────────────────────────────────────────────┤
│ 📍 Envíos a todo el Perú        Tienda NUEVO ▾  …  Nosotros  Blog (Contáctanos)│
└─────────────────────────────────────────────────────────────────────────┘

Megamenú «Categorías»:
┌───────────────────────┬─────────────────────────────────────────────────┐
│ Nutrición vegetal NUEVO › │ Ver todo en Semillas                        │
│ Protección vegetal    › │ Grupo A        Grupo B        Grupo C          │
│▌Semillas              › │ Elemento 1     Elemento 1     Elemento 1       │
│ Bioestimulantes       › │ Elemento 2     Elemento 2     Elemento 2       │
└───────────────────────┴─────────────────────────────────────────────────┘
```

## Megamenús

- **«Categorías»** (botón junto al logotipo): lista vertical a la izquierda;
  al pasar el cursor o enfocar una categoría, a la derecha aparecen sus
  subcategorías en columnas (nivel 2 como título, nivel 3 como enlaces).
  - Contenido: el menú asignado a la ubicación **«Menú de categorías
    (megamenú)»** (*Apariencia → Menús*), hasta 3 niveles. Si no hay menú,
    se usan las categorías de productos con productos (máx. 20 principales).
  - Etiqueta tipo «NUEVO»: escribe el texto (máx. 12 caracteres) en la
    **Descripción** del elemento del menú (*Opciones de pantalla →
    Descripción*).
- **Menú principal y enlaces de la derecha:** un elemento con submenús de dos
  niveles se abre como megamenú en columnas; con un nivel, como lista
  desplegable.
- **Menú hamburguesa (móvil y tablet):** panel desde la izquierda con saludo
  y acceso a la cuenta, las categorías en acordeón (3 niveles, con «Ver todo
  en …»), los menús y atención al cliente.
- **Cuenta:** «Hola, Ingresa ▾» (o «Hola, Nombre ▾») abre un menú: Ingresar,
  Crear cuenta (si el registro está activado) y Mis pedidos; con sesión
  iniciada, las secciones de *Mi cuenta*.
- Teclado: Tab/Mayús+Tab recorren los menús, Esc los cierra y devuelve el
  foco al botón; los botones informan si están abiertos (`aria-expanded`).

## Logotipo y colores

- Sobre la franja verde conviene un **logotipo en blanco** o con fondo
  transparente que contraste con el verde.
- **Contraste:** el texto blanco sobre el verde #2BBE4B tiene 2,4:1, menos
  del 4,5:1 que exige WCAG 2.2 AA (axe lo marca como `color-contrast`). Se
  usa por pedido expreso de la tienda. Para cumplir AA, cambia el verde en
  *Personalizar → SERCON Agro → Identidad visual → Verde corporativo* por
  uno más oscuro (el blanco necesita un verde con contraste ≥ 4,5:1).

## Dónde se configura cada parte

| Elemento | Dónde |
|---|---|
| Logotipo | *Apariencia → Personalizar → Identidad del sitio* |
| Teléfono, WhatsApp, correo | *Personalizar → SERCON Agro → Contacto e institución* |
| Redes sociales (iconos) | *Personalizar → SERCON Agro → Redes sociales* (solo las que tengan enlace) |
| Mensaje (p. ej. «Envíos a todo el Perú»; en escritorio aparece en la franja blanca, en móvil en la barra superior) | *Personalizar → SERCON Agro → Barra superior y header → Mensaje* — usa solo información real y vigente |
| Enlaces de la barra superior | *Apariencia → Menús*, ubicación «Enlaces de la barra superior» |
| Mostrar/ocultar contacto, redes, Mi cuenta, Mis pedidos, carrito, Categorías | *Personalizar → SERCON Agro → Barra superior y header* |
| Menú principal | *Apariencia → Menús*, ubicación «Menú principal» |
| Etiqueta sobre un elemento del menú («Nuevo», «-20%») | *Apariencia → Menús → Opciones de pantalla* → marca **Descripción**; escribe la etiqueta (máx. 12 caracteres) en la descripción del elemento del menú principal |
| Enlaces a la derecha (Nosotros, Blog…) | *Apariencia → Menús*, ubicación «Enlaces a la derecha del menú principal» |
| Botón destacado | *Personalizar → Barra superior y header → Botón destacado* (texto y enlace). Sin enlace: abre el WhatsApp configurado. Sin enlace ni WhatsApp: no se muestra |
| Contenido de «Categorías» | Menú «Menú de categorías (megamenú)» o, si no existe, las categorías de productos |

## Comportamiento

- **Carrito:** icono con contador; los lectores de pantalla leen «N artículos · S/ total» (subtotal de productos, con o
  sin IGV según *WooCommerce → Ajustes → Impuestos*). Se actualiza al añadir o
  quitar productos sin recargar y en páginas servidas desde caché (Store API
  de WooCommerce, solo si el visitante tiene carrito).
- **Móvil y tablet:** franja verde con botón de menú, logotipo y carrito;
  buscador debajo. La barra superior muestra el mensaje (móvil) o el
  contacto y las redes (tablet). Categorías, menús y etiquetas están en el
  panel lateral.
- **Header fijo:** opción «Header fijo al desplazarse».
- **Elementor Pro:** si se asigna un header en Theme Builder, reemplaza a este.
- No se muestran cifras de seguidores, selector de idioma ni de moneda: la
  tienda es es_PE / PEN y el tema no inventa datos. «Favoritos» o «Comparar»
  se pueden añadir con el filtro `sercon_agro_header_actions` si se instala un
  plugin que los ofrezca.
