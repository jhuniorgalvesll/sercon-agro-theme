# Changelog

Todos los cambios relevantes de **SERCON Agro Theme** se documentan aquí.
Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/);
el proyecto sigue [Versionado Semántico](https://semver.org/lang/es/).

Secciones admitidas por versión: `Añadido`, `Cambiado`, `Obsoleto`,
`Eliminado`, `Corregido`, `Seguridad` y `Cambios incompatibles`.
La presencia de `### Seguridad` o `### Cambios incompatibles` se marca en el
manifiesto de la release y SERCON Update Manager la muestra al administrador.

## [Unreleased]

## [1.6.0] - 2026-12-13

### Cambiado
- Botones de la página de pago (Anterior, Continuar, Confirmar pedido,
  Completar/Editar datos, Guardar datos, Cancelar, Editar del resumen,
  Quitar comprobante y cerrar ventana): fondo verde con texto blanco en
  negrita; al pasar el cursor o enfocar, anillo amarillo. Los círculos
  completados y el actual de la línea de progreso, verdes con número blanco.
- Entrega a domicilio (p. ej. Olva Courier): «Dirección exacta del
  domicilio», «Referencia 1» (obligatoria), «Referencia 2» (opcional),
  «Nombres y apellidos completos de quien recibe o recoge», tipo de
  documento, «DNI (o CE) de quien recibe o recoge» y «Celular de quien
  recibe o recoge». La Referencia 2 se guarda en `_sercon_delivery_reference_2`
  y aparece en el pedido, los correos, la confirmación y Mi cuenta; la
  dirección de envío del pedido une ambas referencias.

### Corregido
- El aviso «Completa este campo.» no desaparecía al escribir en algunos
  campos porque WooCommerce quitaba antes la marca de error.

### Accesibilidad
- Decisión de la tienda: texto blanco sobre #2BBE4B (contraste 2,4:1, por
  debajo del 4,5:1 de WCAG 2.2 AA). axe-core lo reporta como
  `color-contrast` en los botones; se compensa con texto en negrita de al
  menos 16 px y anillo de foco amarillo. Para cumplir AA, volver al texto
  #202020 quitando la sección «1.6.0» de `assets/css/checkout.css`.

## [1.5.0] - 2026-12-12

### Cambiado
- Paso 3 «Transporte»: una tarjeta por empresa. Al tocarla se abre una
  ventana (pop-up) con los datos del envío de esa empresa. Si tiene dos
  modalidades (Olva Courier), la ventana pregunta primero «¿Dónde quieres
  recibir tu pedido?»: «A domicilio» o «A provincia: recojo en agencia», y
  muestra solo los campos de esa opción (agencia o dirección, y destinatario
  con «Yo recibiré el pedido»). «Guardar datos» valida antes de cerrar; la
  tarjeta muestra el resumen y el botón «Editar datos».
- Una empresa cuenta como elegida solo cuando el cliente guarda sus datos
  (WooCommerce ya no deja preseleccionada la primera sin que el cliente la
  elija). Si faltan datos al continuar o el servidor rechaza alguno, se abre
  la ventana con el campo marcado.
- Las tarjetas y la ventana no muestran el costo del envío salvo que la
  tienda haya cargado una tarifa cobrada en la tienda.

## [1.4.1] - 2026-12-12

### Corregido
- Paso 3 «Transporte»: mostraba «Tu pedido no necesita envío» cuando la
  tienda no tenía métodos en sus zonas de envío, porque WooCommerce no
  calcula envíos sin ellos. Ahora el tema registra el método global
  «Transportistas SERCON (todo el Perú)», que se usa solo mientras el método
  no esté en ninguna zona (opción «Transportistas en todo el Perú» en
  *WooCommerce → Checkout y transportistas*, activada por defecto; filtro
  `sercon_agro_carriers_auto`). Se recalcula el conteo de métodos de envío
  que WooCommerce guarda en caché.

### Cambiado
- Shalom, Olva Courier (domicilio y agencia), Mavisur y Transportes Flores
  vienen activos en todo el Perú con el flete «A coordinar» y la nota de que
  la cobertura y la agencia se confirman con la empresa (sin tarifas,
  agencias ni tiempos inventados). Las sugerencias de 1.4.0 que nunca se
  editaron se activan al actualizar.

## [1.4.0] - 2026-12-12

### Añadido
- Checkout en 5 pasos (Comprador, Ubicación, Transporte, Revisión y Pago)
  sobre el formulario nativo de WooCommerce, con línea de progreso
  interactiva, botones «Anterior» y «Continuar», validación por paso, datos
  conservados al retroceder y botones «Editar» en el resumen. Ver
  `docs/checkout-multipaso.md`.
  - Se activa o desactiva en *WooCommerce → Checkout y transportistas*.
  - En páginas con el bloque «Finalizar compra», el tema muestra el
    checkout de 5 pasos sin modificar el contenido de la página.
- Catálogo UBIGEO local (`assets/data/ubigeo-pe.json`: 25 departamentos,
  196 provincias, 1 892 distritos, INEI 2025) con selectores dependientes de
  provincia y distrito, validados en el servidor; el pedido guarda el
  código UBIGEO. Script de generación `tools/build-ubigeo.py`.
- Paso de transporte: tarjetas por empresa y modalidad; recojo en agencia
  (lista de agencias configuradas o nombre y dirección escritos) o entrega
  a domicilio (dirección y referencia); destinatario con nombre, documento
  y celular; opción «Yo recibiré el pedido».
- Transportistas: agencias (nombre, dirección, ubicación, horario), tarifas
  por departamento y condiciones de envío en el administrador. Sugerencias
  desactivadas y sin datos: Shalom, Olva Courier, Mavisur y Transportes
  Flores.
- Métodos de pago «Yape» y «Transferencia bancaria (SERCON)», configurables
  en *WooCommerce → Ajustes → Pagos*: total, datos de pago, número de
  operación y comprobante adjunto (JPG, PNG, WebP o PDF, máx. 5 MB). Los
  pedidos quedan «En espera» hasta que la tienda verifica el pago.
- Datos de transporte, destinatario y operación en el pedido (admin), la
  confirmación, Mi cuenta y los correos.
- Filtros `sercon_agro_checkout_multistep`,
  `sercon_agro_checkout_replace_block`,
  `sercon_agro_checkout_shipping_fields`, `sercon_agro_checkout_rate_mode`,
  `sercon_agro_ubigeo_file`, `sercon_agro_receipts_dir`,
  `sercon_agro_receipt_max_size`, `sercon_agro_manual_payment_status` y
  `sercon_agro_manual_payments_enabled`.

### Cambiado
- Botón del pedido: «Confirmar pedido». Etiquetas «Celular» y
  «Observaciones para el envío».
- La dirección de envío del pedido se arma con el destinatario y la agencia
  o el domicilio del paso 3.
- Al actualizar se agregan las nuevas sugerencias de transportistas y se
  quitan los marcadores genéricos de 1.1.0 que nunca se editaron.

### Seguridad
- Comprobantes en una carpeta privada con nombres aleatorios sin extensión,
  tipo comprobado por contenido, subida con nonce y ligada a la sesión, y
  visualización solo para gestores de pedidos mediante enlace con nonce.
  Limpieza automática de archivos no usados a las 48 h. No se escribe
  `.htaccess`.

## [1.3.0] - 2026-12-12

### Cambiado
- Encabezado más llamativo: franja principal en el verde de la marca con
  textos e iconos blancos; franja de navegación blanca debajo. Ver
  `docs/header.md`.
  - Botón «Categorías» en forma de cápsula junto al logotipo, que abre un
    megamenú vertical: categorías a la izquierda y, al pasar el cursor o
    enfocar, sus subcategorías en columnas a la derecha (hasta 3 niveles),
    con enlace «Ver todo en …» y etiquetas tipo «NUEVO».
  - Buscador en cápsula blanca con botón circular.
  - Cuenta: «Hola, Ingresa ▾» (o el nombre del cliente) con menú
    desplegable (Ingresar, Crear cuenta, Mis pedidos o las secciones de Mi
    cuenta).
  - Carrito: icono blanco con contador amarillo; la cantidad y el total
    siguen disponibles para lectores de pantalla.
  - Franja blanca: mensaje con icono a la izquierda; menú principal, enlaces
    y botón destacado a la derecha. Los elementos con dos niveles de
    submenú se abren como megamenú en columnas.
  - Panel móvil (menú hamburguesa) desde la izquierda: saludo y acceso a la
    cuenta en verde, categorías en acordeón de 3 niveles, menús y atención
    al cliente.
- En escritorio el mensaje de la barra superior pasa a la franja blanca.

### Añadido
- Filtros `sercon_agro_mega_menu_tree` y `sercon_agro_show_departments`.

### Accesibilidad
- El texto blanco sobre el verde #2BBE4B tiene un contraste de 2,4:1, por
  debajo del 4,5:1 de WCAG 2.2 AA. Se aplicó a pedido de la tienda. Para
  cumplir AA, elegir un verde más oscuro en *Personalizar → SERCON Agro → Identidad visual → Verde corporativo*.

## [1.2.0] - 2026-12-12

### Cambiado
- Nuevo diseño del encabezado en tres franjas, con los colores de SERCON y
  sin degradados. Ver `docs/header.md`.
  - Barra superior: teléfono, WhatsApp y correo; menú de enlaces (p. ej.
    Contacto, Preguntas frecuentes, Seguimiento de pedido); mensaje central;
    iconos de redes sociales. Cada elemento aparece solo si está configurado.
  - Franja principal: logotipo, buscador con selector de categoría
    integrado, accesos con icono y texto («Ingresar»/«Mi cuenta», «Mis
    pedidos») y carrito con cantidad y total junto a un botón verde.
  - Barra de navegación verde: botón amarillo «Todas las categorías»
    (megamenú), menú principal con etiquetas destacadas («Nuevo», «-20%»),
    enlaces a la derecha y botón destacado (por defecto abre WhatsApp).
- El nombre accesible del carrito coincide con el texto visible (WCAG 2.5.3).

### Añadido
- Ubicación de menú «Enlaces a la derecha del menú principal».
- Etiquetas del menú principal desde el campo «Descripción» del elemento.
- Opciones del Personalizador: acceso a Mis pedidos, contacto y redes en la
  barra superior, texto y enlace del botón destacado.

## [1.1.0] - 2026-12-12

### Añadido
- Checkout optimizado (bloques y clásico), sin reemplazar la lógica de
  WooCommerce. Ver `docs/checkout.md`.
  - Datos del comprador: tipo de documento (DNI, RUC, Carné de Extranjería),
    número validado según el tipo (RUC con dígito verificador de SUNAT) y
    razón social solo cuando el documento es RUC. Teléfono o WhatsApp con
    formato peruano validado cuando se ingresa.
  - Dirección peruana: Departamento, Provincia (campo nuevo), Distrito,
    Dirección y Referencia.
  - Comprobante: Boleta o Factura; con factura se piden RUC, razón social y
    dirección fiscal.
  - Checkout de bloques: API oficial de campos adicionales con reglas
    condicionales. Checkout clásico (shortcode o Elementor Pro): mismos
    campos, mismas claves de guardado y `assets/js/checkout.js` sin
    dependencias.
  - Validación en navegador y en servidor; guardado con CRUD (compatible con
    HPOS). Los datos se muestran en el pedido (admin), los correos, la
    confirmación y Mi cuenta.
- Método de envío «Transportistas SERCON» para las zonas de envío y pantalla
  *WooCommerce → Transportistas* para agregar, editar, activar/desactivar y
  eliminar empresas, con cobertura por departamento, modalidades (recojo en
  agencia, entrega a domicilio), tarifa, pago del flete (pagado en tienda,
  en destino, a coordinar) y tiempo estimado. Solo se muestran las opciones
  que cubren el destino.
- Transportistas sugeridos (Shalom, Olva Courier, Mavisur, cobertura norte,
  cobertura sur, otra empresa previa coordinación) **desactivados y sin
  cobertura, tarifas ni tiempos**: el administrador debe confirmarlos.
- Diseño del checkout (`assets/css/checkout.css`, solo en esa página):
  tarjetas por sección, verde #2BBE4B y amarillo #FFC928 sin degradados,
  foco visible y diseño adaptable.
- Filtros `sercon_agro_checkout_enabled`, `sercon_agro_carriers_enabled`,
  `sercon_agro_checkout_block_fields` y `sercon_agro_carriers`.
- Pruebas unitarias de validación de documentos, teléfonos y disponibilidad
  de transportistas.

## [1.0.1] - 2026-12-12

### Corregido
- Ficha de producto: el resumen (precio, descripción corta, botón) ya no se
  queda fijo al hacer scroll. Con descripciones cortas largas o con HTML y
  estilos propios, el bloque se desplazaba y tapaba las pestañas de
  descripción y valoraciones.
- Catálogo, inicio, carrito y minicarrito: si un producto no tiene "Imagen
  del producto" pero sí imágenes en la galería, se muestra la primera imagen
  de la galería en lugar del marcador gris (igual que ya hacía WooCommerce
  en la ficha). La imagen principal guardada no se modifica.

### Añadido
- Filtro `sercon_agro_gallery_image_fallback` para desactivar ese reemplazo.
- SERCON Update Manager 1.1.0: opción "Actualizaciones automáticas" (solo
  canal Stable) en *Ajustes → SERCON Updates* y comprobación de nuevas
  versiones al entrar al Escritorio, a Temas o a Actualizaciones (máximo una
  vez por hora).
- La descripción corta limita imágenes, tablas e iframes al ancho de su columna.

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

[Unreleased]: https://github.com/jhuniorgalvesll/sercon-agro-theme/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/jhuniorgalvesll/sercon-agro-theme/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/jhuniorgalvesll/sercon-agro-theme/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/jhuniorgalvesll/sercon-agro-theme/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/jhuniorgalvesll/sercon-agro-theme/releases/tag/v1.0.0
