# Buckler Jeans — contexto del proyecto

Rediseño de https://buckler.com.co (WordPress + Divi 5 + ACF Pro + WooCommerce 11.2.1, COP).
Marca: **BUCKLER JEANS by Denim Blue** (razón social DENIM BLUE JEANS S.A.S., Medellín). Moda femenina en
denim, dos líneas: **Slim** (tallas regulares 6–12) y **Curvy** (plus size 14–24). Idioma: español (Colombia).

Rama de trabajo: `claude/awesome-cori-fea1y8`. **No crear PR** salvo petición expresa.

**Modo de trabajo (decisión del cliente 2026-10-14):** el sitio está en producción. NO se instala nada
ni se modifica el sitio en vivo hasta el despliegue final. Solo lectura vía MCP (y `dry_run`). Todo se
construye y prueba en local; el despliegue se hace al final, en un solo paso planificado.

## Objetivos
1. Tienda más profesional, sencilla e intuitiva.
2. Velocidad: reemplazar plugins pesados por código propio (`buckler-core`).
3. SEO para venta online + preparación para pauta Meta/Google (feeds, eventos, landings).
4. Accesibilidad alta (objetivo WCAG 2.2 AA).

## Conexión MCP (Divi 5 AI Editor Pro v4.10.0)
- Endpoint: `https://buckler.com.co/wp-json/ai-editor-divi5/v1/mcp` (JSON-RPC 2.0, POST).
- Auth: el proxy del entorno inyecta `X-AIED-Authorization`; el mu-plugin `auth-bridge.php` la pasa a WP.
  **Nunca** pedir ni escribir la clave. 401 = la clave no llega; 403 = clave no vigente.
- 42 herramientas (incluye WooCommerce: list_products, get_product, create_product, update_products,
  bulk_adjust_prices). Rutas `/pro/*` presentes → versión Pro confirmada.
- Cliente: `python3 tools/mcp.py ping | tools --names | call <tool> '<json>' | pull <page_id> | rest [/ruta]`.
- `audit_site` es de solo lectura (no lleva dry_run). `set_primary_menu` sí admite `dry_run`.

## UfoWeb Ops (operaciones remotas, desde 2026-10-30)
- `python3 tools/ufo_ops.py --base=https://buckler.com.co <acción>` (estado, log, purgar, instalar <zip>, leer, listar,
  guardar, papelera, respaldo, respaldos, opciones, limpiar, registro, ping). Misma clave del MCP (proxy). Ping OK 1.0.0.
- Reglas: respaldo antes de cambios grandes; nunca publicar; limpiar opciones solo con autorización; verificar con
  Playwright 1440/390. **Decisión del cliente 2026-10-30: "siempre instala tú"** → cada versión nueva de buckler-core se
  instala con `instalar dist/buckler-core-<v>.zip` (respaldo antes; el upgrader ya purga la caché: comprobar que el HTML
  traiga `?ver=<v>` y `X-Litespeed-Cache: hit`), luego Playwright 1440/390 + `log` sin errores nuevos. `purgar` devuelve
  `litespeed:false` (no hay plugin LSCache; la purga va por cabeceras de buckler-core). Chromium de Playwright no trae
  H.264: el video no arranca ahí, se verifica que se pida reproducir (`play()`). 0.18.26 instalada así el 2026-10-30.
- **502 "upstream request failed" (text/plain, sin cabecera server) = proxy de salida de ESTE entorno**, no el sitio:
  pasa con muchas conexiones en paralelo (Playwright, también estáticos .webp/.js) y a veces en `respaldo`. Peticiones
  una a una salen 200. No instalar si el respaldo falla: reintentar (bucle hasta `"kb"`).
- Permisos (2026-10-30): plugins `ufoweb-ops,buckler-core`; tipos `post,page,product,politica-empresa,pregunta-frecuente`;
  publicar vacío; meta `_seopress_,_bk_,texto_politica,_texto_politica,respuesta_pregunta_frecuente,_respuesta_pregunta_frecuente`.
- Diagnóstico 2026-10-30: WP 7.1.4, PHP 8.4.27, LiteSpeed, OPcache on (75,9 % aciertos), sin caché de objetos, DISABLE_WP_CRON
  + cron-job.org OK, autoload 388 KB, 6.725 transitorios, **WP_DEBUG + WP_DEBUG_LOG activos con debug.log de 1,35 GB**
  (solo Deprecated de PayU Latam y Rapyd en cada petición) → **resuelto 2026-10-30**: WP_DEBUG/WP_DEBUG_LOG en false y
  debug.log borrado (para investigar un error: encenderlos un rato; `log` devuelve 404 mientras estén apagados). 24 plugins activos, 0 inactivos: BodyCommerce, Divi Engine,
  YayPricing, Jetpack, Xootix, FiboSearch, Themify, CleanTalk, Divi Essential ya **borrados** (quedan sus opciones:
  yaypricing/yaydp, jetpack (80), wpf_, wopb, xoo-wsc, dgwt_wcas, bodycommerce, widget_themify-wpf; y crons huérfanos
  wcal_clear_carts, dnext_essential_daily_license_check, yaydp_clear_cache, jetpack_*). Admin Site Enhancements Pro
  activo con Code Snippets (`asenha_code_snippet`): probable lugar de los snippets pendientes.

## Estado actual del sitio (diagnóstico 2026-10-14)
- Tema: Divi 5 + tema hijo `buckler` (los snippets PHP viven ahí o en un plugin de snippets: **no son
  accesibles por MCP**; pedir el código al cliente).
- Páginas Divi: Inicio (44), Preguntas frecuentes (2503). Total páginas WP: 9.
- Theme Builder: header 1114 y footer 119 globales; cuerpos para Tienda (423), Línea Slim (782, pág. 776),
  Línea Curvy (785, pág. 778), ¡Sales! (1199, pág. 1201), producto (330), carrito (231), checkout (218),
  mi cuenta (template 193), búsqueda (1364), archivos de categoría 18/29/65 (2415), políticas (170).
  Los cuerpos de Woo **no son editables** por el plugin (`editable:false`) → se reemplazan con plantillas
  propias o shortcodes en el plugin.
- CPT: `politica-empresa` (4), `pregunta-frecuente` (20, tax `caregoria-pf`), `product-feed` (1).
- ACF: opciones *Banners Páginas* (repeater `banners_pagina_inicio` PC/MO + `linea_slim_pc/mo`,
  `linea_curvy_pc/mo`), *Guía de Tallas y Siluetas* (`imagen_guia_de_tallas`, `imagen_siluetas`),
  *Listado de Políticas* (wysiwyg por política), *Archivos Pedidos* (repeater en shop_order),
  `texto_politica`, `respuesta_pregunta_frecuente`.
- Atributos: `pa_tallas-regular` (6,8,10,12) y `pa_tallas-plus-size` (14–24).
- Catálogo: 133 productos variables publicados; **37 nombres duplicados** (mismo modelo en Slim y Curvy como
  productos separados → títulos/H1 duplicados para SEO); 34 agotados sin precio; 23 en oferta.
- Categorías duplicadas por línea (jeans / jeans-linea-slim / jeans-sale, etc.) + “NUEVO - SLIM/CURVY”,
  “LÍNEA NUEVA”, “¡SALE!”.
- Colores globales: primario `#1a3955` (navy), enlace `#e4ec6a` (lima), `#f0f0f0` (Bris), texto `#000`.
  Tipografía global: Manrope (títulos y cuerpo). Sin presets de módulo.
- Plugins detectados en el front: divi-essential (dnxte), divi-bodycommerce (Divi Engine), yaypricing-pro,
  woocommerce-side-cart-premium (Xootix), ajax-search-for-woocommerce (FiboSearch),
  themify-wc-product-filter, filtrado-productos-ufo, analytics-ufo, divi-assistant, cleantalk,
  jetpack, facebook-for-woocommerce, official-facebook-pixel, woo-save-abandoned-carts,
  pasarelas: bold-pagos-en-linea, rapyd, buy-now-pay-later-addi (+ Wompi).
- Tracking: GTM-NCDM5V29, gtag, fbq (pixel duplicado: facebook-for-woocommerce + official-facebook-pixel).
- Rendimiento (Playwright, sin caché de navegador): home 191 peticiones / ~153 scripts / 31 CSS;
  tienda 192; producto 192. HTML de 370–540 KB.
- SEO: home con 3 H1; producto con 2 H1 (“+ Productos”); `<title>` de tienda vacío (“Tienda -”);
  nombre del sitio con errata “Buckler **Jenas** by Denimblue”; texto del hero incrustado en la imagen;
  60–70 imágenes sin `alt` en home. Plugin SEO: **SEOPress** (namespaces `seopress/v1` y `seopress/mcp`), no visible en el HTML.
- Video de producto: BodyCommerce inyecta en la galería
  `<div class="main-gallery-video"><video class="woocommerce-product-gallery-video">` con MP4 en
  uploads y miniatura `VIDEO-PRODUCTO-1.webp`. La meta key donde guarda la URL no es visible por MCP
  (empieza por `_`): el plugin propio incluye un detector en wp-admin antes de migrar.

- Otros plugins vistos en `/wp-json/` (namespaces): WooCommerce Print Invoice & Delivery Notes (`wcdn/v1`,
  posible origen del consecutivo de factura), Divi Machine / Divi Ajax Filter / Divi Loop Extender
  (Divi Engine), Jetpack Boost, Google for WooCommerce (`wc/gla`), WP Social Reviews, SEOPress,
  `ufoweb-udf`, `uad` (datos dinámicos ACF), `novamira`, `adsagent`, `pac-dcfh`, `ddch`, WP Rollback, WC POS.
- Pedidos: no accesibles por MCP ni REST pública. Consecutivo y check "impreso" pendientes de ver el
  snippet / meta keys. Regla: buckler-core debe usar **las mismas meta keys y el mismo contador** para
  no reiniciar la numeración ni perder el estado de pedidos existentes (HPOS: `$order->get_meta()`).

## Revisión del sitio público (2026-10-14, antes de instalar) → `docs/despliegue.md`
- `tools/review.js [salida]`: páginas clave a 1440/390, enlaces internos, flujo ficha → talla → carrito → vaciar
  (bloquea píxeles/GA para no ensuciar la pauta; no abre el checkout con productos). Línea base:
  `snapshots/review-2026-10-14/report.json`. `FLOW_ONLY=1 PRODUCT=<url>` solo el flujo.
- **Todas las categorías de producto redirigen 301 a `/tienda/`** (`X-Redirect-By: WordPress` → snippet/plugin,
  origen desconocido): bloqueante antes de activar header/footer/shop (enlazan categorías). Además, toda URL
  inexistente → 301 a la portada (soft 404).
- Caché: LiteSpeed + capa propia `X-Ufocache` (TTL 10 h). `/gestion-tienda/` envía DONOTCACHEPAGE + no-cache.
- Tallas en la ficha: botones `li.variable-item` de BodyCommerce (no accesibles por teclado), select oculto.
- "Ocultar agotados" activo (Store API: 99 de 133). `pantalones-sale` eliminada. `/politica-de-envio/` ya 301 OK.
- Header 1114 es el global de las 12 plantillas aunque se titule "Todos Los Políticas Empresa".

## Producción (fase 1, 2026-10-14): buckler-core instalado, módulos apagados salvo lo indicado
- Revisión posterior: 0 diferencias con la línea base (`snapshots/review-2026-10-14-post/`).
- Videos: **132 productos con MP4 en la galería**; ninguna clave de respaldo (no hace falta). El detector daba
  falsos positivos (`_conteo_visitas_woo`, `_sku`, `_product_image_gallery`: números que coinciden con IDs de
  video) → corregido en 0.8.2 (numéricos solo si la clave habla de video). **No usar "Usar como respaldo".**
- Claves reales de pedidos (detector de Ajustes, últimos 40): consecutivo `_wcdn_invoice_number` = "PEDIDO-3841"
  (+ `_wcdn_invoice_number_counter` 841, `_wcdn_invoice_date`, `_wcdn_receipt_pdf`), `_order_number` 3846,
  cédula `_billing_id`, impreso `_impreso_status`=yes, **despachado `_despachado_status`=yes** (otro snippet),
  adjuntos `archivos_adjuntos`. Otros: `_ufo_purchase_tracked`, `_meta_event_id`, `_meta_purchase_tracked_*`.
  Desde 0.8.2 son los **valores por defecto** de `bk_g_fields()`; "Despachado" tiene columna, filtro y check, y
  enviar la guía lo marca. La búsqueda acepta "3841", "#3841" y "PEDIDO-3841".
- Detalle del pedido (0.9.0): cédula y consecutivo siempre visibles ("—" si vacío), origen de la venta (atribución
  de Woo) y "Otros datos del pedido" (`bk_g_extra_meta`: metas no técnicas de snippets/checkout).
- Fase 2 (activar tienda): pasos en `docs/despliegue.md`. `theme_hf.py` dry run revalidado el 2026-10-14 (válido).

## Auditoría (audit_site)
- Inicio 44: 3× `divi/code` (no permitido por el plugin) y CSS propio en una fila.
- Footer 119: CSS propio; enlace a `/politica-de-envio/` sin página.
- Header 1114: CSS freeForm en un texto.
- FAQ 2503: CSS en accordion items.
→ Antes de reguardar esas páginas con el plugin hay que quitar código/CSS (va al plugin propio).

## Estructura del repo
- `tools/mcp.py` cliente MCP · `tools/shot.js` capturas Playwright 1440/390 + métricas.
- `snapshots/` copias JSON del contenido en vivo (antes de tocar cualquier cosa) y capturas.
- `divi-layouts/divi.py` + `ui.py` + `paginas/<slug>.py` (`--validate | --create | --update ID [--dry]`).
- `buckler-core/` plugin propio → `dist/buckler-core-<versión>.zip`.
- `docs/propuesta/` propuesta de diseño (HTML).

## Reglas
- Páginas nuevas en **borrador**; `--dry` antes de guardar; un solo H1 por página.
- Nunca inventar cifras, testimonios ni datos legales → `[PENDIENTE: …]`.
- Verificar en el sitio real con Playwright a 1440 y 390 px.
- `set_front_page` y `publish_page` los confirma el cliente.

## Trampas Divi 5 + plugin
- Rechaza módulos de terceros (`dnxte/*`): convertir a nativos.
- Layouts sin CSS/JS: van en `buckler-core` o `set_custom_css`.
- El validador no comprueba claves de atributos: copiarlas de `get_page_layout` o recetas.
  Ancla: `module.advanced.htmlAttributes.desktop.value.id` (y `.class`).
- Divi 5 añade gap por defecto a columnas/grupos: anularlo y espaciar con márgenes.
- No fijar `family` en títulos (Divi añade `fantasy`): heredar la fuente global.
- Divi pone overflow en línea en body/#page-container → header sticky: `overflow-x: clip !important`.
- Radios/checkbox del formulario: repetir la clase para ganar especificidad.
- El plugin no sube medios: Mediateca o importador en `buckler-core`.

## buckler-core (plugin propio)
**Módulos (Ajustes → Buckler Core, `includes/modules.php`)**: todo APAGADO al instalar; `bk_on('clave')`;
cada módulo activo añade `bk-m-{clave}` al body (CSS/JS invasivo scoped a esa clase). Claves: layout,
clicks, banners, cards, shop, sidecart, gestion, video, sku_ref, abandoned, pages, cache, adminmenu, stats, discounts, emails. `define('BK_MODULES_ALL', true)` enciende todo
(solo staging/local). Sin módulos de front no se encola nada. El detector de videos (Herramientas) funciona
siempre: sirve para leer la clave real en producción con todo apagado.
Versión actual 0.18.58 → `dist/buckler-core-0.18.58.zip` (`tools/build-plugin.sh`, valida versión + lint PHP/JS).
- `[bk_hero autoplay="6"]`: carrusel a ancho completo con el repeater ACF `banners_pagina_inicio`
  (opciones). Los subcampos PC/móvil/enlace se detectan desde la definición ACF (nombre o etiqueta).
  `<picture>`: PC 1920×1080 (16:9), móvil 1200×1200 (1:1), corte 767 px. Pausa al hover/foco y botón de pausa.
- `[bk_lineas]`: `linea_slim_pc/mo`, `linea_curvy_pc/mo` a ancho completo, apilados.
- `[bk_icon name="lucide:heart" label=""]`: Iconify local (`tools/icons.txt` → `python3 tools/icons.py`).
- **Hallazgo 2026-10-14 (MCP, 16 de 17 productos revisados):** BodyCommerce guarda el video como **adjunto MP4
  dentro de la galería** (`_product_image_gallery`). buckler-core lo lee de ahí (`bk_gallery_video_id`) y, con el
  módulo video activo y BodyCommerce apagado, lo quita de las fotos (`woocommerce_product_get_gallery_image_ids`,
  solo contexto view) y lo pinta como video. Las tarjetas filtran con `wp_attachment_is_image`.
- Video de producto: metas `_bk_video_id` / `_bk_video_url`; respaldo con la meta del plugin anterior
  (opción `bk_legacy_video_key`, autodetectada al activar). Herramientas → Buckler: videos (detectar,
  usar como respaldo, migrar). Se inserta con `woocommerce_product_thumbnails`; no se pinta si
  BodyCommerce sigue activo (evita duplicado).
- `[bk_header]`: anuncios rotativos con pausa, logo, menú (Tienda con desplegable por línea generado
  desde `product_cat`, Lo nuevo, Línea Slim, Línea Curvy, ¡Sale!), buscador de productos, cuenta y
  carrito (contador por Store API solo si existe la cookie `woocommerce_items_in_cart` → cacheable).
  Móvil: menú lateral modal (foco atrapado, Esc). Enlace "Saltar al contenido" en `wp_body_open`.
  Sticky con `.et-l--header:has(.bk-header.is-sticky)`.
- `[bk_footer]`: beneficios, marca y redes, columnas por línea (dinámicas), ayuda, contacto y horario,
  medios de pago, políticas desde el CPT `politica-empresa`, botón flotante de WhatsApp (`[bk_whatsapp]`).
- Datos del negocio en `includes/config.php` (`bk_config()`, filtro `bk_site_config`).
- `divi-layouts/theme_hf.py`: reemplaza header 1114 / footer 119 por los shortcodes
  (dry_run por defecto; `--apply` guarda snapshot antes). Dry run validado el 2026-10-14.
  **Solo aplicar con buckler-core ≥ 0.2.0 activo.**
- Corrección: el footer anterior enlazaba `/politica-de-envio/` (404); la URL real es
  `/politica-empresa/politica-de-envio/`.
- `core.js`: anti rage click (450 ms por control, controles ocupados bloqueados, sin doble submit),
  anti dead click (tarjeta completa clicable, mensaje en línea en vez del `alert()` de variaciones),
  quick back (barra de navegación inmediata, limpieza en `pageshow`/bfcache).
- Tarjeta de producto (`includes/product-card.php`, módulo cards): reemplaza `content-product.php`
  vía `wc_get_template_part` (todas las grillas del loop Woo) + `[bk_productos categoria limite orden
  destacados oferta columnas agotados ids titulo ver_todo eager]`. Datos cacheados en `bk_card_{id}`
  (galería ≤5, tallas en stock, línea, % descuento) y limpiados en cambios de producto/stock. Fotos 2..n con
  `data-bk-src` (se cargan al pasar el cursor/tocar). NUEVO = producto destacado (snippet favorito→Nuevo).
  Línea de cuotas Addi (`addi_installments` en config).
- Carrito flotante (`includes/side-cart.php`, módulo sidecart): panel vacío en footer + Store API
  (cart, add-item, update-item, remove-item; nonce de la cabecera `Nonce`). Añadir en ficha sin recargar con
  respaldo al envío normal. Sugerencias `GET bk/v1/suggest` (talla + línea del último item; candidatos
  cacheados `bk_sc_*`). Icono del header (`data-bk-cart`) abre el panel. No se carga en carrito/checkout.
- Catálogo compartido (`includes/catalog.php`): `bk_product_sizes()` (tallas en stock cacheadas `bk_sizes_{id}`),
  `bk_catalog_flush()` en cambios de producto/stock (sube la opción `bk_catalog_v`).
  **No usar `wc_product_meta_lookup` para precio/oferta de variables** (min_price 0 y onsale 0 en variables).
- Tienda (`includes/shop.php`, módulo shop): `[bk_tienda categoria oferta titulo h1 columnas]`. Contexto:
  categoría del archivo, página de línea, ¡Sale! (`wc_get_product_ids_on_sale`), búsqueda. Universo cacheado
  (`bk_shop_*`, 30 min + versión). Filtros GET: linea (slim|curvy), prenda (agrupa categorías repetidas por
  línea), talla, precio (rangos, filtro `bk_shop_price_buckets`), oferta, orden, pg (24 por página, "Ver más").
  Agotados fuera. noindex,follow con filtros. **Desde 0.9.0 la tienda se pinta sola** (`bk_shop_template`,
  `template_include` 99999 → `templates/shop-page.php` con get_header/get_footer del tema): tienda, categorías,
  búsqueda, páginas de línea (`lines[*].page`) y `sale_page`. No hace falta tocar las plantillas TB (no editables);
  apagar el módulo devuelve el cuerpo TB. Nunca en el editor de Divi (`et_fb`). Filtro `bk_shop_takeover`.
  "Lo nuevo" = `/tienda/?nuevo=1` (categoría `new_cat`). Enlaces de prendas en header/footer según
  `category_links`: `filters` (por defecto, `/linea-x/?prenda=clave`, inmune al redirect de categorías) o `archive`.
  Caché de menús `bk_cats2_*` (formato con `key` de prenda, `bk_prenda_key()`).
- **Páginas limpias** (`includes/pages/pages.php`, `templates/pages/*`, `assets/css/pages.css`, `assets/js/pages.js`,
  módulo `pages`; decisión del cliente 2026-10-14: "reemplaza todas las páginas con tu código, sin residuos"):
  `template_include` 100000 → `templates/pages/document.php` (HTML propio: wp_head limpio de estilos `et-*`,
  `[bk_header]`, contenido, `[bk_footer]`, wp_footer). Rutas (`bk_pages_route()`, filtro `bk_pages_routes`): home,
  shop (tienda/categorías/líneas/¡Sale!/búsqueda), product, cart, checkout (+ gracias), account, faq
  (`faq_page`), policy (CPT politica-empresa, ACF `texto_politica` → opciones "Listado de Políticas"), 404.
  Requiere `layout` (sin él no toma ninguna ruta). Dieta (`bk_pages_diet`, regex filtrable `bk_pages_diet_regex`):
  quita CSS/JS de Divi, Divi Engine/BodyCommerce, Divi Essential, Themify, FiboSearch, Xootix y bloques de Gutenberg
  en esas páginas; conserva Woo, pasarelas, analítica. El tema Divi + hijo sigue activo (snippets intactos).
  Carrito/checkout/mi cuenta: **shortcodes clásicos** (en producción las páginas 14/15 tienen bloques, pero hoy
  Divi muestra el clásico; pasarelas y carritos abandonados usan el clásico). Ficha: plantilla nativa de Woo
  reordenada con hooks (`bk_pdp_hooks`): galería propia scroll-snap + video (galería MP4/meta), H1 "Nombre · Línea",
  REF, cuotas Addi, tallas: el `<select>` se convierte en radiogroup accesible (ordenado numérico, agotadas
  tachadas; oculta el marcado de BodyCommerce), guía de tallas ACF en `<dialog>`, enlace "ver este modelo en la otra
  línea" (`bk_pdp_twin`, mismo título), beneficios, relacionados con `[bk_productos]`, migas Inicio/Línea/Prenda.
  Inicio: `[bk_hero]` + H1 + `[bk_lineas]` + Lo nuevo con pestañas por línea (`new_child`) + ¡Sale! + beneficios.
  FAQ: CPT `pregunta-frecuente` por `caregoria-pf`, `<details>` + JSON-LD FAQPage. Fuente Manrope local
  (`assets/fonts`, OFL) con preload. `[bk_hero]`/`[bk_lineas]` funcionan con `pages` aunque `banners` esté apagado.
  Suite `paginas.js` (37): incluye compra real hasta "¡Gracias por tu compra!".
  Revisión en vivo 2026-10-14 (0.10.1): en producción un plugin envuelve galería+resumen en `div.clearfix` → la
  rejilla se aplica con `:has(> .bk-pg)`; colores de Woo (oliva/morado) anulados con `body.bk-doc`; sin
  `woocommerce_share`; estilos base con `:where()` (antes pisaban el footer); filtros sin scroll interno;
  estilos tardíos `bc-`/`daf-` limpiados también en wp_footer. **La Store API en producción tarda ~2,6–3,4 s por
  petición**: el carrito flotante abre al instante ("Añadiendo…"), reutiliza el nonce de la lectura del contador
  (`window.bkStoreNonce`) o lo pide al tocar el formulario, y no repite la lectura tras añadir (`bkCartSynced`).
  Peticiones por página: ~170 → ~100.
- **0.11.0 (ronda de 9 puntos del cliente, 2026-10-14):** líneas Slim/Curvy en una sola fila (también móvil);
  header con `z-index: 9990` (el desplegable "Tienda" quedaba debajo del contenido); barra "Ordenar / Prendas" de la
  tienda ya no es sticky; botón flotante = **carrito** (`bk_float_cart_button()`, `bk_config('float_button')`
  'cart'|'whatsapp'; no se pinta en carrito/checkout). Migas en todas las rutas: `bk_crumbs($items)` (nav +
  JSON-LD BreadcrumbList), `bk_route_crumbs()`, `bk_shop_crumbs()` (línea + `?prenda`, ¡Sale!, Lo nuevo, búsqueda,
  categorías), filtro `bk_crumbs`. Carrito (`bk_cart_hooks`): rejilla productos | resumen fijo, filas como tarjetas,
  − / + con actualización automática (clic al botón `update_cart` → AJAX de Woo; foco restaurado tras
  `updated_wc_div`), confianza + medios de pago bajo el total, "Seguir comprando", "Combínalo con" (ventas cruzadas o
  lo nuevo de la línea, sin transitorios por carrito) en lugar de cross-sells; carrito vacío con accesos a líneas.
  Buscador en vivo (`includes/search.php`, con `layout`): `GET bk/v1/search-index?v=<md5 bk_catalog_v>` (público,
  `Cache-Control` 1 h, transitorio `bk_search_index` regenerado al cambiar la versión), combobox ARIA en
  `layout.js` (sin tildes, flechas/Enter/Esc, "Ver todos los resultados (N)").
- **0.11.1 (revisión en vivo de la 0.11.0, todo OK):** un snippet del tema añade `<span class="minus|plus">` a cada
  `.quantity` (jQuery, no accesible) → en el carrito se ocultan y quedan los `.bk-qty-btn` (simulado en los fixtures).
  Índice de búsqueda en producción: 99 productos, 40 KB, LiteSpeed lo sirve en caché (0,17 s). Miniaturas sin lazy.
- **0.12.0 (ronda de 10 puntos, 2026-10-15):**
  - Barra de anuncios **verde lima** (`bk-announce`): carrusel de 3 (≥1280 px) / 2 (≥700) / 1 anuncio, alineado a la
    izquierda, avanza de a uno cada 4 s (pausa con cursor/foco, quieto con reduced-motion), clones aria-hidden para el
    bucle; sellos `bk_config('badges')` a la derecha en escritorio y dentro de la rotación en móvil. Sin botón de pausa
    (decisión del cliente; también se quitó del hero). Textos acortados para que quepan en 1/3.
  - Ficha: sin pestañas ni comentarios (`bk_pdp_description`, `comments_open` falso en productos; la pestaña "Guía de
    Tallas" venía de otro plugin), reseñas de Google debajo, fotos 2..n con `data-bk-src` (pages.js las carga al
    acercarse; el lazy nativo bajaba todas en el carrusel horizontal) y póster del video diferido. Video: autoplay
    silenciado en bucle al seleccionarlo, sin controles, clic/Enter/Espacio pausa, icono de play si está pausado.
  - Botón desactivado: anulado el morado de Woo (`:is(.disabled,:disabled,[disabled]):hover`).
  - Reseñas (`includes/reviews.php`, siempre cargado): lee `{prefix}wpsr_reviews` de WP Social Ninja (google,
    aprobadas, ≥4★, transitorio `bk_greviews_N` 6 h) + promedio/total de la opción `wpsr_reviews_google_business_info`
    si existe; respaldo: shortcode `[wp_social_ninja id="3143" platform="reviews"]` (`reviews_template`). **Esquema
    supuesto, verificado en producción con 0.12.0: 78 reseñas, 5,0.** Shortcode `[bk_resenas]`. En ficha y carrito.
    0.12.1: `bk_review_original_text()` quita la traducción automática "(Translated by Google) …" / usa "(Original)".
- **0.13.0 (velocidad, PageSpeed del cliente: 49 escritorio; LCP 3,3 s, SI 8,5 s, TBT 540 ms):** hallazgos en el HTML
  real: snippet del tema que ponía `documentElement.style.opacity = '0'` hasta `load` (o 1,5 s), 8 snippets jQuery del
  diseño Divi, stub "jQuery diferido" de Divi, GTM + gtag G-BR4MXPY7HS, AdsAgent (`frontendInjection.js`, Azure),
  Rapyd/Bold externos y select2 en todas las páginas, fotos de tarjetas **sin srcset** (algo lo quita en producción;
  bajaban 600×900 para 300 px). `includes/pages/speed.php`: `bk_pages_optimize_html()` sobre el documento completo
  (document.php: optimizar → `bk_cache_headers()` → echo): quita snippets por firma (`bk_legacy_snippets`), stub de
  Divi, pasarelas externas fuera de checkout, select2 fuera de formularios; retrasa analítica/píxeles/AdsAgent hasta
  la primera interacción (`type="text/bk-delay"`, cargador `#bk-delay` en orden; `bk_delay_patterns`;
  `bk_config('delay_trackers') === false` lo apaga; nunca en checkout); quita jQuery en home/shop/faq/policy/404 si
  ningún script restante lo usa (`bk_pages_maybe_drop_jquery`, lista `bk_vanilla_scripts`). Hero y barra de anuncios
  no rotan hasta la primera interacción. `bk_ratio_srcset()`/`bk_img_add_srcset()` (helpers) en tarjetas y galería.
  Líneas con sizes 50vw. shop.js solo en la ruta shop. Sin emojis de WP. `woocommerce`/js-cookie/blockUI solo en
  ficha/carrito/checkout/cuenta. Fixtures locales simulan los snippets + GTM. Lighthouse desde este entorno no llega a
  Google (proxy): medir GTM real solo con PageSpeed del cliente. Novamira no carga nada en el front.
  Resultado PageSpeed del cliente con 0.13.0: **99 escritorio**; Lighthouse local móvil 94 (inicio) / 90 (ficha) sin GTM.
- **0.13.1:** botón flotante blanco con sombra (ícono navy, contador navy/lima, hover lima; el navy se perdía sobre el
  footer). Carrito flotante instantáneo: copia `bk_cart_snap` en sessionStorage (solo items/totales/cantidad) que
  alimentan el contador del header (`window.bkCartSnapshot`) y cada render; al abrir pinta la copia y refresca por
  detrás; sin cookie de carrito abre vacío sin pedir nada; sugerencias reutilizadas (`bk_sug`) mientras no cambie el
  carrito. Footer pegado al fondo (body flex + `html:has(body.bk-doc)` navy: sin franja blanca en páginas cortas ni al
  estirar en el celular). Carrito: "Combínalo con" y reseñas fuera del bloque `.woocommerce` (el resumen sticky
  bajaba sobre ellos).
- **0.13.2:** tarjeta lima "Califícanos en Google · Gana 10 %" bajo ¡Sale! en el menú Tienda y en el menú móvil
  (`bk_review_menu_card()`, se oculta si la promo está apagada). Caché verificada en producción: `X-Litespeed-Cache: hit`, 0,13 s.
- **0.14.0 (PageSpeed móvil 92, escritorio 99; navegación agéntica 3/4; CrUX de 28 días aún con TTFB 2,7 s de antes
  de la caché):**
  - Franja bajo el footer = HTML de PhotoSwipe (`div.pswp`) sin su CSS → `remove_action('wp_footer','woocommerce_photoswipe')`.
  - Orden fijo de prendas en menú, footer, filtros y llms.txt: `prenda_order` (jeans, pantalones, prendas-cortas,
    faldas, set-y-overol, chaquetas-y-chalecos) y `prenda_last` (linea-basic); `bk_prenda_rank()`, `bk_order_prendas()`.
    Caché de menús renombrada `bk_cats3_*`.
  - Agéntica: `ard-schema` fallaba porque `/.well-known/ai-catalog.json` redirigía a la portada (soft 404 del sitio,
    `X-Redirect-By: WordPress`). `bk_pages_no_soft404()` (filtro `wp_redirect` 999): si es 404 y el destino es la
    portada → 404 real con la plantilla propia. `/llms.txt` generado (`bk_llms_txt()`, filtro `bk_llms_txt`).
  - Velocidad móvil: CSS de buckler-core en un solo archivo por combinación (`bk_pages_bundle_css()`,
    `uploads/bk-cache/bk-{hash}.css`, url(../fonts) → absolutas; filtro `bk_bundle_css`); banners 2..n diferidos
    (`bk_defer_media()`, core.js los carga al armar/rotar).
  - Caché: venta que no agota talla → solo `X-LiteSpeed-Purge: tag=bk_p{padre}` (flag por el filtro
    `woocommerce_update_product_stock_query`); agotar/reponer talla, ediciones, altas/bajas → `*`. Fichas etiquetadas
    `bk_p{id}`. Tras `*` se programa `bk_cache_warm` (+45 s): inicio, tienda, Lo nuevo, líneas, ¡Sale!, FAQ y 16
    productos recientes (≤50 s, UA móvil).
  - Local: `tools/local/router.php` para `php -S` (imita el .htaccess: /llms.txt y 404 pasan por WP; estáticos que
    faltan → 404). Arranque: `PHP_CLI_SERVER_WORKERS=6 php -S localhost:8899 -t site /home/user/BUCKLER-JEANS/tools/local/router.php`.
    Fixtures simulan el soft 404.
- **0.14.1:** fotos de ficha "ampliadas" (p. ej. /producto/chaqueta-dama/): **Divi mete en el srcset sus recortes
  16:9** (`et-pb-image--responsive--*`, 980×551 / 480×270) y el navegador los elegía para fotos 2:3. `bk_img_add_srcset()`
  ahora SIEMPRE reemplaza el srcset: proporción tomada del width/height del `<img>`, solo tamaños de esa proporción
  (metadatos + los del srcset original con -AnchoxAlto que coincidan + full). Fixture local simula el srcset de Divi.
- **0.14.2:** la franja seguía: en producción **otro plugin imprime el HTML de PhotoSwipe** (`div.pswp`,
  `#photoswipe-fullscreen-dialog`) en todas las páginas con productos (Woo solo lo hace en fichas y lo engancha en
  `wp_enqueue_scripts`, después de template_include). Ahora: `remove_action` en la dieta por ruta +
  `bk_strip_element()` lo quita del HTML final + CSS `body.bk-doc .pswp{display:none}` de respaldo. Fixtures: tema
  con lightbox y un "plugin" que lo imprime en wp_footer (reproduce las 24 coincidencias de producción).
- **0.14.3:** el soft 404 de producción NO usa wp_redirect (sin X-Redirect-By, `header('Location: '.home_url())`
  directo, después de la cabecera Link de la REST → template_redirect ≥ 11), así que el filtro no bastaba.
  `bk_pages_render_404()` en `template_redirect` prioridad 10 (después de wp_old_slug_redirect/redirect_canonical,
  antes de ese código) pinta la 404 propia con estado 404 y termina. Fixture local imita el header() directo.
- **0.15.0 — Administrador del menú (módulo `adminmenu`, solo admin; doc completa en `docs/admin-menu.md`):**
  `includes/admin-menu/{admin-menu.php,tool.php}`, `assets/css/admin-menu{,-tool}.css`, `assets/js/admin-menu-tool.js`.
  Colores reales leídos de Divi por MCP (`list_global_styles`): navy #1a3955 / lima #e4ec6a. Menú 200 px solo ≥ 961 px
  expandido; logo (Mediateca, enlace configurable — el pedido decía "Museo del Aguardiente", se usó el sitio de
  Buckler); Herramientas → Administrador del menú (orden, ocultos, submenús, separadores, encabezados, global/por
  usuario, vista previa). Original = `$menu` ordenado por posición + `menu_order` de otros plugins (Woo). Encabezados:
  entrada `#bk-head-*` sin `wp-menu-separator` (WP borra separadores adyacentes) convertida a texto por JS.
  Restricción IA/buckler-core por ID (usuarios `sebas_ufoweb` = ID 1 visto en la REST pública; `sebas_ufoweb.co` no
  aparece en la REST pública porque no publica: se verifica en el servidor) → 403 en URL y acciones; páginas por
  carpeta de plugin (reflexión + realpath, sirve con enlaces simbólicos). `BK_AM_SAFE_MODE` para recuperar acceso.
  Hallazgo de seguridad: `/wp-json/wp/v2/users` era público (exponía nombres de usuario).
- **0.15.1 — `includes/security.php` (siempre activo; desactivar con `add_filter('bk_hide_users','__return_false')`):**
  sin sesión → REST `/wp/v2/users*` 401 (con sesión igual: editor de bloques, MCP con usuario), `/?author=N` y archivos
  de autor 404, sin sitemap de usuarios, oEmbed sin autor, error de acceso genérico. Suite `seguridad.js` (7).
  Suite `adminmenu.js` (34) + `seed-adminmenu.php` (usuarios y plugin de IA simulado en local).
  - Promo "Califícanos en Google y gana 10 %" (`review_promo` on/incentive/discount, `review_url` =
    g.page/r/CRGTFeM2O9V5EAE/review): bloque de reseñas, gracias, Mi cuenta y anuncio de la barra. **Aviso dado al
    cliente: Google prohíbe reseñas incentivadas**; `incentive => false` deja solo la invitación.
  - Mi cuenta: acceso en 2 columnas (formulario + "En tu cuenta puedes", ayuda por WhatsApp); con sesión, plantillas
    propias `templates/woocommerce/myaccount/{navigation,dashboard}.php` vía `wc_get_template` (solo ruta account):
    usuaria + menú con iconos (sin Descargas, nombres claros; chips horizontales en móvil), último pedido con estado,
    guía `_bk_tracking` y miniaturas, accesos rápidos, promo. Rejilla con columnas explícitas.
  - Velocidad: `bk_pages_diet_route()` (filtro `bk_pages_diet_rules`): pasarelas/Addi solo en checkout, YayPricing
    solo ficha/carrito/checkout, selectWoo y CSS general de Woo solo en carrito/checkout/cuenta, fuera photoswipe/
    flexslider/zoom/wc-single-product/comment-reply/cart-fragments/zxcvbn (800 KB en Mi cuenta)/Google Fonts/
    Divi/tema hijo, dashicons sin barra de admin.
  - **Caché (módulo `cache`, hallazgo 2026-10-15: en producción ya no había caché de HTML — sin LiteSpeed Cache ni
    Ufocache — y Facebook ×2 + otra cookie `database_validation` ponían Set-Cookie en cada página; TTFB ~2 s):**
    `includes/page-cache.php`. document.php va entero en búfer; `bk_cache_headers()` al final: rutas home/shop/
    product/faq/policy, GET, sin sesión/carrito/avisos → quita Set-Cookie, `X-LiteSpeed-Cache-Control: public,
    max-age=36000`, `X-LiteSpeed-Tag: bk,bk_{ruta}`, `X-Bk-Cache: store`; resto `no-cache`. Purga `X-LiteSpeed-Purge: *`
    en `bk_catalog_flushed` (nuevo action de bk_catalog_flush), save_post, ACF, módulos, menús, ajustes Woo; si no hay
    respuesta HTTP (cron) queda `bk_cache_purge_pending` para la siguiente. Botón "Vaciar caché de páginas" en
    Ajustes → Buckler Core. WordPress corta las peticiones HEAD antes de la plantilla (probar con GET).
- **0.16.0 — ronda gestion-tienda (10 puntos, 2026-10-15):**
  - Velocidad: `includes/fast-rest.php` instala el mu-plugin `bk-fast-rest.php` (con módulos gestion o stats; se quita al
    apagarlos/desactivar; `define('BK_FAST_REST', false)` lo anula): en GET `bk/v1/gestion/(summary|orders|products|
    product-form|abandoned|seo/visits)` y POST `bk/v1/hit` solo carga WooCommerce, buckler-core, ACF y plugins de
    número/estado de pedido (filtro `bk_fast_rest_keep`). Las escrituras cargan todo. Cabecera `X-Bk-Fast: 1` para
    verificar. Resumen con 1 consulta en HPOS (`bk_g_sum_orders`) y conteos con paginate; resumen dentro de la página
    (`bkG.boot.summary`); JS con caché en memoria (stale-while-revalidate), detalle precargado al pasar el cursor;
    `gestion-product.js` y `gestion-extra.js` se cargan bajo demanda (`bkG.js`).
  - Pedidos: sin columna Consecutivo (se busca igual y sale en detalle/impresión); checks por `data-flag`
    (paid_ok|printed|dispatched); **Pago confirmado** = campo `pago` de `bk_g_fields()` (`_bk_pago_confirmado`, 'yes'/'no')
    con filtro; botón Imprimir al final. Impresión: `/gestion-tienda/?imprimir=ID[,ID]` (`bk_g_print_render`, A4/carta,
    `&auto=1` imprime solo); en escritorio iframe oculto, en celular pestaña; imprimir marca Impreso.
  - Historial (`includes/gestion/orders-extra.php`): meta `_bk_history` (≤80 eventos {t, ev, v, by, via}) desde
    `woocommerce_order_status_changed` (cualquier origen) + checks, guía (`guia`) y archivos; pedidos viejos: estados
    leídos de las notas ("Order status changed from…"/"Estado del pedido cambiado de…"). `bk_g_history()`.
  - Archivos ACF `archivos_adjuntos`: `bk_g_files()` lee todas las filas/subcampos (ID, URL o texto; respaldo postmeta),
    siempre visible; subir (PDF/JPG/PNG/WebP ≤15 MB, `POST orders/{id}/files`) y quitar (`/files/delete`, reordena) con
    formato ACF (`{n}`, `{n}_{i}_{sub}` y claves `_…` si ACF está activo; subcampo de tipo file/image de la definición).
  - Productos: sección "Todas las categorías" (árbol `allCats` de `product-form`, `all_cats` en la ficha) sincronizada
    con Prenda y línea; si llega `all_cats` manda eso (+ línea + prendas); Nuevo/Sale siguen ajustándose solo si cambian.
    Descripción: `bk_gp_desc_for_editor()` aplica wpautop si es texto plano (los saltos no se veían en el editor; el
    front ya los mostraba).
  - Ajustes fuera del menú (sigue en `#ajustes` para admin, enlace al pie); su tarjeta de correo pasó a Correos.
  - **Carritos** (`GET gestion/abandoned`), **Correos** (`includes/gestion/emails.php`: correos de pedido de Woo con
    WC_Email clonado sin trigger + guía + 3 de carrito; vista previa con pedido elegido y prueba "[Prueba]", 20/h),
    **SEO y ADS** (`includes/gestion/seo-ads.php`): visitas (módulo stats), etiquetas (lee el HTML público de inicio,
    tienda y un producto + `gtm.js` del contenedor; detecta GTM, GA4, Ads, píxel de Meta y duplicados, eventos fbq/gtag/
    dataLayer, compras con `_meta_purchase_tracked*`/atribución de 30 días, SEO técnico, robots/sitemap/llms/feeds;
    transitorio `bk_gs_tags` 6 h) y clases/eventos rastreables.
  - Módulo **stats** (`includes/stats.php`): script inline `#bk-stats` en wp_footer → `sendBeacon` a `POST bk/v1/hit`
    (sin cookies; omite `navigator.webdriver`, robots por UA y usuarios del equipo vía cookie logged_in). Tablas
    `{prefix}bk_stats` (day, kind total|page|src|device|city|camp|landing, k, views, visitors) y `{prefix}bk_stats_seen`
    (day, h = sha256(IP|UA|sal del mes)[0..16]); sal `bk_stats_salt_Ym` (la anterior se borra). Limpieza diaria (AS).
    Ciudades: base DB-IP Lite en `uploads/bk-geo/city.mmdb` (botón de admin, descarga en segundo plano, renovación
    mensual; MaxMind\Db\Reader de Woo). Sin base → solo ciudades de compra (pedidos). Desde este entorno db-ip.com da 403.
  - dataLayer (`window.bkTrack` en layout.js; sidecart.js): bk_add_to_cart (ecommerce GA4), bk_begin_checkout,
    bk_select_item, bk_search, bk_whatsapp_click, bk_size_select, bk_size_guide_open, bk_other_line_click,
    bk_review_click, bk_banner_click.
  - Suite `gestion16.js` (61). Servidor local con `PHP_CLI_SERVER_WORKERS=6` (la revisión de etiquetas se pide a sí misma).
- **0.16.1 — SEO propio en las páginas limpias (`includes/pages/seo.php`, `bk_seo_apply()` en document.php antes de
  optimizar):** hallazgos en producción (tabla SEO técnico): ficha SIN JSON-LD Product (SEOPress lo quita; en local Woo
  sí lo genera), tienda "Tienda -" sin descripción, fichas "REF: 9912 - CHAQUETA DAMA - Buckler Jenas by Denimblue",
  inicio sin og:image. Ahora: títulos "Nombre · Línea [· REF] | Buckler Jeans" (≤70) y descripciones ≤155 que terminan
  limpias (`bk_seo_desc`: frase + "Envíos gratis… Addi" si cabe) para ficha, tienda, líneas (+ ?prenda), ¡Sale!, Lo
  nuevo, categorías y búsqueda; og:title/og:description iguales; og:image del inicio = primer banner (full) o logo;
  "Buckler Jenas" → "Buckler Jeans" en el head; JSON-LD Product propio solo si no hay otro (Offer u AggregateOffer COP,
  disponibilidad, REF, marca, fotos, envío gratis CO; sin calificaciones: las reseñas de Google son de la tienda).
  Respeta `_seopress_titles_title/_desc` escritos a mano (la descripción se recorta). Apagar: filtro `bk_seo_enabled`.
  Fixtures simulan SEOPress (opción `bk_test_keep_wc_ld` para probar sin duplicar). Suite `seo.js` (17).
  **Pendiente del cliente:** corregir "Jenas" en Ajustes → Generales → Título del sitio.
- **0.17.0 — ronda de 14 puntos (2026-10-15):**
  - Grid: la franja de fotos de la tarjeta medía 3 px más que su caja → `overflow-y:auto` implícito la volvía desplazable
    en vertical y se quedaba con la rueda del mouse. `overflow-y: hidden` en todos los carruseles horizontales
    (tarjetas, hero, galería, miniaturas, reseñas, carrito flotante, menú de cuenta) + `img{display:block}`.
  - Buscador: `.bk-doc input:focus` (pages.css) le ponía radio 6 px y sombra al campo dentro de la píldora → el anillo
    va en `.bk-search:focus-within`; "x" nativa de borrar en navy.
  - Checkout: `woocommerce_states` → CO-SAP = "San Andrés" (filtro `bk_state_names`; el código no cambia).
  - 404: decisión del cliente → `bk_config('redirect_404') = 'home'` (301 al inicio, `X-Redirect-By: buckler-core`);
    archivos y rutas técnicas (`/.well-known/`, `.json/.xml/...`, wp-content, wp-json) siguen con 404 real
    (`bk_pages_404_is_file()`), así ai-catalog.json y Merchant no reciben la portada.
  - Gestión: acceso propio (`bk_g_login_page`, `wp_signon`, nonce, 6 intentos/15 min por IP, mensaje genérico; si
    otro plugin (captcha/2FA) rechaza → enlace a wp-login); Salir = `/gestion-tienda/?salir=1&_wpnonce` → vuelve a la
    misma página con "Cerraste sesión". Usuarios de solo SEO y ADS: opción `bk_g_seo_users` (por defecto Gestor_ADS,
    rol Colaborador) o capacidad `bk_seo_ads` → `bk_g_can_seo()`, pestañas SEO y ADS + Ayuda, wp-admin → #seo, sin
    pedidos ni impresión. Menú de 9 secciones (íconos con el nombre de la actual entre 861 y 1680 px).
  - SEO y ADS: alerta "¿Falta alguna etiqueta? → contacto@ufoweb.co" con mailto que lista las faltantes/duplicadas.
  - Ayuda (`assets/js/gestion-more.js`): explicación de cada módulo (según el rol).
  - Contenido (`includes/gestion/content.php`): banners (repeater `banners_pagina_inicio`: PC, móvil, enlace, alt,
    orden; conserva subcampos no manejados con `from`), líneas, guía de tallas, políticas (texto_politica), preguntas
    (respuesta_pregunta_frecuente, caregoria-pf, menu_order). Escribe en el formato de almacenamiento de ACF
    (`options_{campo}` + `_options_{campo}` = clave; repeater con filas) para que wp-admin lo vea igual; purga caché.
    Los fixtures locales simulan ACF con ese mismo almacenamiento (`bk_local_acf_defs()`).
  - Descuentos (módulo `discounts`, `includes/discounts.php` + `includes/gestion/discounts-api.php`; opción
    `bk_discounts` {campaigns, qty}): campañas % por fechas (toda la tienda o categorías, sin ¡Sale!: categoría
    sale_cat o cualquier talla con rebaja propia → `bk_disc_is_sale()` por modelo) vía filtros de precio de Woo
    (+ hash de precios de variaciones con `bk_disc_signature()`); por cantidad (tramos, cuenta por modelo o carrito,
    alcance todo/categorías/productos) en `woocommerce_before_calculate_totals` con precio fijado por objeto
    (`bk_disc_fixed`, sin propiedades dinámicas). No acumulables: se aplica el mayor sobre el precio normal. Ficha
    (`bk_disc_pdp_box`, solo tramos que superan la campaña), aviso en carrito/checkout ("agrega N prendas más…"),
    meta "Descuento" en la línea del pedido, anuncio en la barra (`bk_site_config`), sección en el inicio
    (`bk_home_after_lines`, destacados elegidos o los más nuevos), etiqueta en tarjetas (`bk-badge--camp`; la caché
    de la tarjeta guarda solo la rebaja propia con `$GLOBALS['bk_disc_raw']`), filtro "En descuento" de la tienda.
    Inicio/fin: Action Scheduler `bk_disc_tick` → `bk_disc_flush()` (versión de catálogo, transitorios de precios de
    Woo, purga de caché). Aviso si YayPricing está activo.
  - ¡Sale! sin garantía (`includes/sale-notice.php`, `bk_config('sale_notice')`): ficha, línea del carrito/checkout,
    aviso antes de pagar y meta "Garantía" en el pedido. Las campañas NO cuentan como ¡Sale!.
  - Correos (módulo `emails`, `includes/emails.php`): `woocommerce_locate_template` para emails/email-header.php y
    email-footer.php (templates/woocommerce/emails, misma línea que carrito abandonado: barra navy, logo PNG, título,
    ayuda por WhatsApp, pie navy) + colores de Woo forzados (pre_option_woocommerce_email_*) + CSS
    (`woocommerce_email_styles`). No aplica a correos del editor por bloques de Woo.
  - SEO: un título "a mano" de SEOPress que sale roto (en producción la tienda tenía "%%post_title%% %%sep%%" →
    "Tienda -") se reemplaza igual (menos de 15 caracteres, termina en separador o trae %%).
  - Velocidad tienda (Lighthouse móvil 77, LCP 4,6 s): algo encolaba el reproductor `mediaelement` de WordPress (que
    arrastra jQuery) → dieta: mediaelement solo en policy/faq; la tienda queda sin jQuery. Fixture lo simula.
  - Mediciones Lighthouse 12 sobre producción (0.16.1, mediana de 3, desde este entorno con proxy): inicio 94 móvil /
    99 escritorio, ficha 94 / 99, tienda 77 / 98; SEO 100, buenas prácticas 100, accesibilidad 92–95; 23–33 peticiones.
    API de PageSpeed: cuota pública agotada (429); GTmetrix no accesible desde aquí.
  - Suite `ronda17.js` (60). paginas.js: la comprobación de banners diferidos ahora se mide antes de interactuar.
- **0.17.1 — ronda de 4 puntos (2026-10-15):**
  - Descuentos "no se ven": en producción el módulo `discounts` (y `emails`) estaba **apagado** (clases del body).
    Gestión → Descuentos muestra aviso + botón "Encender descuentos" (`POST gestion/discounts/module`,
    `bk_gd_enable_module()`: añade a `bk_modules`, dispara `bk_modules_saved` → purga) y guardar/activar una regla
    activa lo enciende sola. `module` de la respuesta lee la opción (bk_on() guarda en memoria). Anuncio de la barra:
    porcentaje primero ("−20 % en toda la tienda · Nombre"; la barra corta con "…").
  - Carrito abandonado no se guardaba: la casilla Ley 1581 venía desmarcada y sin ella no se enviaba nada. Ahora se
    guarda SIEMPRE con correo válido (`consent` 0/1) pero **solo con autorización se programan/envían correos**
    (`bk_ac_schedule` sale si `consent` = 0; quitar la casilla cancela). ac-capture.js: guarda al escribir (1,2 s),
    al salir del campo y al cerrar/cambiar de pestaña (`pagehide`/`visibilitychange` → `sendBeacon`). Gestión y
    wp-admin muestran "sin autorización (no recibe correos)".
  - Checkout: `billing_email` prioridad 1 (ancho completo) y la casilla de autorización prioridad 2
    (`woocommerce_checkout_fields` 20 en woo-tweaks.php; filtro `bk_checkout_email_first`).
  - Ayuda con 16 capturas numeradas (`assets/img/ayuda/*.webp`, 1280 px, ~650 KB) generadas con
    `tools/local/help-shots.js` (datos de ejemplo que restaura al terminar; traduce en el DOM los textos que en local
    salen en inglés). En `gestion-more.js` cada sección tiene figuras `fig(img, título, pasos, alto)`: los números de la
    imagen = la lista de pasos. Índice de secciones arriba. `bkG.helpImg` + `bkG.ver`.
  - Arreglos vistos en las capturas: precio "desde–hasta" de Productos mostraba "Price range…" (texto de lectores de
    pantalla de Woo, se quita en la API); casilla "Marcar como Completado" de la guía ocupaba media fila; anillo de foco
    en `.bk-g-main` al cambiar de sección.
  - Suite `ronda171.js` (25).
- **0.17.2 — decisión del cliente: el carrito abandonado se captura "sí o sí":** se guarda con correo válido **o**
  celular (7+ dígitos), aunque no haya autorización y aunque el correo se haya dado de baja (en ambos casos
  `consent` = 0 → nunca recibe correos). Columna nueva `extra` (JSON: last_name, id_number [`#billing_id`], city, state,
  address; `BK_AC_DB_VERSION` 2, `bk_ac_maybe_install()` también antes de cada captura, `bk_ac_extra($row)`).
  ac-capture.js envía todos esos campos; se guarda al cargar si ya venían llenos. Sin correo: se conserva el último
  correo válido de la fila. Al comprar, la conversión por correo se salta si el pedido no trae correo (evitaba marcar
  todas las filas sin correo). Gestión/wp-admin: nombre completo, cédula y ciudad/dirección; KPI "Carritos capturados".
  ronda171.js 29.
- **0.17.3 — descuento por cantidad visible:** en producción (0.17.1, módulo discounts encendido) la ficha no mostraba
  ni el recuadro de descuentos ni el aviso de ¡Sale!: **BodyCommerce borra todo lo enganchado a
  `woocommerce_single_product_summary`** (en template_redirect o antes) y deja solo lo de Woo; lo de `bk_pdp_hooks()`
  (template_include) sobrevivía. `bk_pdp_ensure_extras()` en `woocommerce_before_single_product` (1) los vuelve a
  poner. Fixture local lo imita (template_redirect 20; `bk_test_no_bodycommerce` lo apaga). Tarjetas: píldora lima
  `bk-card__qty` "Lleva 2+ y ahorra 10 % · hasta 15 %" (`bk_disc_card_line()`, solo tramos que superan la campaña; no en
  ¡Sale!). Barra: "Lleva 2+ prendas: −10 % · hasta −15 %" tras la campaña. Por cantidad **combina productos por
  defecto** (`count` 'cart' en formulario y API; "Solo del mismo modelo" queda como opción) y excluye ¡Sale!.
  Suite `ronda172.js` (10).
- **0.17.4 (2026-10-15):**
  - Decisión del cliente: **carrito abandonado siempre activo, sin casilla**, para cualquier usuaria → `bk_ac_settings()`
    fuerza `consent_mode` 'notice' (aviso "te escribiremos a este correo… darte de baja" bajo el correo; captura con
    consent = 1 → 3 correos). El modo casilla solo vuelve con el filtro `bk_ac_consent_mode` ('checkbox'); los fixtures
    lo encienden con la opción `bk_test_ac_checkbox` (ac.js y ronda171.js). wp-admin ya no ofrece la casilla. Las bajas
    (List-Unsubscribe) se siguen respetando.
  - Gestión → Carritos: botón "Actualizar listado" (`data-carts-refresh`, `forget('abandoned')` + fetchFresh).
  - Archivos del pedido (ACF `archivos_adjuntos`, subcampo `archivo` imagen; grupo "Archivos Pedidos" solo en
    shop_order): si `bk_gestion_fields.adjuntos` quedó vacío o no existe en ACF se usa `archivos_adjuntos`; si no hay
    filas en la meta del pedido se le pregunta a ACF (`get_field(name, 'woo_order_ID' | ID, false)`, claves de campo →
    nombres). Lista de pedidos con 📎 N (`nfiles`, `bk_g_files_count()`). Fixtures: definición ACF del repeater y
    `get_field('woo_order_*')` desde la opción `bk_test_acf_woo_order_{id}_{campo}`.
  - ronda172.js 18.
- **0.17.5 (urgente, 2026-10-15): pedidos nuevos no aparecían en la gestión.** La lista "Todos" pedía
  `array_keys(wc_get_order_statuses())`, pero en la API rápida (bk-fast-rest, sin otros plugins/snippets) los estados
  propios de pasarelas/snippets no están registrados → esos pedidos quedaban fuera. Ahora `bk_g_all_statuses()` lee los
  estados reales de la tabla (`wc_orders` en HPOS / posts) + los registrados. Respuestas `bk/v1/gestion*` con
  `Cache-Control: no-store` y `X-LiteSpeed-Cache-Control: no-cache`; `fetch` con `cache: 'no-store'`. El resumen
  (`bk_g_summary`, 5 min) se borra en `woocommerce_new_order` / cambio de estado. Pedidos: botón "Buscar pedidos
  nuevos" + "Actualizado hh:mm", revisión automática cada 10 min (solo con la pestaña visible; al volver si pasaron
  10 min), filas nuevas resaltadas y aviso "N pedidos nuevos". Suite `pedidos-nuevos.js` (10, usa `clock` de Playwright).
- **0.17.6 (2026-10-15):** tallas de las tarjetas (al pasar el mouse) en orden: `bk_sort_sizes()` (numéricas de
  menor a mayor, texto al final) en `bk_product_sizes()` (transitorio renombrado `bk_sizes2_{id}`) y al pintar la
  tarjeta (por si viene de la caché `bk_card_*`). Checkout sin "Población" ni "Código postal" (decisión del cliente):
  se quitan de facturación y envío (`woocommerce_checkout_fields` 30) y del locale CO (hidden, no requeridos) para que
  address-i18n.js no los vuelva a mostrar; filtro `bk_checkout_hidden_fields`. La gestión muestra el departamento si
  no hay ciudad (`bk_g_order_place()`, lista de pedidos y ciudades de compra). Aviso del carrito abandonado dentro de
  `#billing_email_field` (Woo reordena filas y quedaba arriba). Pruebas que llenaban ciudad/código postal: solo si el
  campo existe. Suite `ronda176.js` (9).
- **0.17.7 (ronda de 5 puntos, 2026-10-15; la 0.17.6 no se empaquetó, va incluida):**
  - Login de la gestión → inicio (@GestorTienda, @AdminDenimBlue, Gestor_ADS; origen desconocido, otro plugin/snippet):
    `/gestion-tienda/` se pinta en `parse_request` 0 (`bk_g_early`, antes de template_redirect); durante `wp_signon` el
    filtro `wp_redirect` (PHP_INT_MAX, `bk_g_keep_login_target`) cambia cualquier destino por la gestión; cookie
    `bk_g_next` (5 min, httponly) → si igual termina en otra página, `bk_g_after_login` (parse_request 1) la devuelve una
    vez a la gestión. Fixture `bk_test_login_home` = wp_login | header | template imita las 3 formas.
  - Fotos acostadas: el editor redibuja en canvas con `<img>` (`image-orientation: from-image`, antes
    `createImageBitmap` ignoraba EXIF en algunos navegadores) y siempre que el JPG trae orientación EXIF > 1
    (`exifOrientation()`); las pequeñas y derechas suben tal cual. Botones Girar izquierda/derecha por foto →
    `POST gestion/media/{id}/rotate` (`bk_gp_rotate`: gira el original, borra los archivos viejos, regenera tamaños en
    WebP, limpia cachés de los productos que la usan). Iconos `lucide:rotate-ccw/cw`.
  - Reseñas: total y promedio del perfil de Google con más reseñas en `wpsr_reviews_google_business_info` (y nunca
    menos que la tabla); transitorio `bk_greviews2_*` 1 h; `bk_google_reviews_flush()` al actualizar esa opción
    (sincronización de WP Social Ninja) + purga de caché.
  - Mi cuenta en producción: CSS en línea del tema (Divi/hijo) pinta `.woocommerce-MyAccount-navigation ul li` (bordes,
    li navy al hover, texto lima, padding 18px 24px / 30px) y `.woocommerce-MyAccount-content a` (navy + borde
    inferior; `.button` navy/lima en mayúsculas; `thead th` navy/lima) → botones navy sobre navy. Anulado con
    `body.bk-doc .bk-acc-nav.woocommerce-MyAccount-navigation …` y `.woocommerce-MyAccount-content a.bk-btn` (final de
    pages.css). ronda177.js inyecta esas reglas y mide contraste con y sin hover a 1440/390.
  - Ayuda: sección "Paso a paso" (22 guías por tarea en `GUIDES`, gestion-more.js: productos, pedidos, descuentos,
    carritos/correos, contenido, problemas) + buscador sin tildes (`helpSearch`). Usuarios solo SEO no la ven.
  - Suite `ronda177.js` (30).
- **0.17.8 (2026-10-15): acceso.** Con 0.17.7 instalada algunos usuarios seguían volviendo al inicio. En producción
  `wp-login.php` responde 307 a un captcha del servidor (`recaptcha.cloud`, protección del hosting) y el cliente apagó
  su URL de acceso personalizada ("ingreso"). `includes/gestion/login.php`:
  - **/ingreso/** (`bk_login_slug()`, `bk_config('login_slug')`, filtro `bk_login_slug`, '' lo apaga): mismo formulario
    que la gestión, en `parse_request` 0 sin regla de reescritura (`$wp->request`). `login_url` → /ingreso/ (wp-admin
    sin sesión llega ahí con `redirect_to` y `reauth`; reauth borra la sesión para no dar vueltas). Destino
    (`bk_ingreso_destination`): solo SEO → gestión #seo; gestor sin edit_posts → gestión; redirect_to válido; editores/
    admin → wp-admin; clientas → Mi cuenta. El enlace de respaldo usa el wp-login.php real (`bk_wp_login_url`).
  - Protección en /gestion-tienda/ e /ingreso/ (`bk_g_guard`, por ruta, al cargar el plugin): `wp_redirect` ajeno
    (PHP_INT_MAX) con sesión y permiso → se pinta la gestión si WordPress ya cargó (wp_loaded o init ≥ 10); redirecciones
    propias con `bk_g_go()` (bandera). `header()` directo → `header_register_callback` solo registra. Registro en la
    opción `bk_g_redirect_log` (20; usuario, página, destino, archivo del plugin por backtrace, últimas acciones vía
    'all' congeladas en shutdown) visible en Ajustes → Buckler Core (`do_action('bk_modules_page_after')`) con "Borrar
    registro". La gestión también responde por ruta si se pierde la regla de reescritura.
  - Fixtures: `bk_test_login_home` = wp_loaded | wp_loaded_header. Suite `ronda178.js` (18).
- **0.17.9 (2026-10-15; el cliente confirmó que con /ingreso/ ya entran):** favicon del sitio (`get_site_icon_url`,
  `bk_g_favicon()`) en la gestión, el acceso y la hoja de impresión. "Editar datos" de la clienta en el detalle del
  pedido (el pedido decía "al editar un producto", se interpretó como pedido): `POST gestion/orders/{id}/customer`
  (`bk_g_order_customer`): facturación (nombre, apellidos, correo, celular, departamento, ciudad, dirección, apto) +
  cédula (`bk_g_cedula_key`: la clave con valor o la primera de `bk_g_fields()['cedula']`) + envío (o "misma
  dirección"); solo en el pedido, nota + evento `cliente` en el historial; GET del pedido trae `edit` (valores +
  departamentos de Woo). Guía nueva en Ayuda. Suite `ronda179.js` (17).
- **0.18.0 (2026-10-15):**
  - **wp-admin y wp-login.php ocultos** (decisión del cliente: "si alguien pone wp-admin lleve al inicio"; login.php,
    `bk_hide_login_on()`, opción `bk_hide_login` 'yes' por defecto, interruptor en Ajustes → Buckler Core, emergencia
    `define('BK_HIDE_LOGIN', false)` o renombrar la carpeta): en `init` 0 sin sesión → 302 al inicio (no-cache).
    Pasan: admin-ajax.php, admin-post.php, wp-login.php con `postpass`, y `rp`/`resetpass`/`confirmaction` con clave
    (o cookie wp-resetpass). wp-admin con cookie logged_in válida pero sin la del escritorio → /ingreso/?reauth=1.
    Sin `wp_redirect_admin_locations` (/login, /admin, /dashboard → 404 → inicio). `site_url`/`network_site_url` de
    wp-login.php → /ingreso/ (salvo dentro de wp-login.php); /ingreso/?action=logout|lostpassword (→ Mi cuenta de
    Woo)|rp (→ wp-login.php real con la clave). Registro → inicio. En producción wp-login.php además tiene el captcha
    del hosting. Las pruebas entran por /ingreso/ (seguridad.js apaga el interruptor un momento). Suite `ronda180.js`.
  - **Centro de ayuda**: `MODULES` en gestion-more.js (9 módulos, 24 tareas + "Conoce la pantalla" + preguntas), índice
    lateral (chips en móvil), cada tarea con 1–2 capturas limpias y marcas en `assets/img/ayuda/marks.json` (% de la
    imagen) pintadas como capas: pasar el cursor/foco por un paso ilumina su marca (y oscurece el resto) y al revés;
    "Ampliar" en `<dialog>` con los pasos al lado; buscador sin tildes que abre los 3 primeros resultados.
    `tools/local/help-shots.js` genera capturas sin marcas + marks.json (`ONLY=a,b` para regenerar algunas; `click`,
    `waitFor`, `open` con selector), 37 imágenes ~1,3 MB, carga diferida.
  - Reseñas: el total de WP Social Ninja no se actualiza (seguía en 78) → por defecto solo "5,0 ★★★★★ en Google"
    (`bk_config('reviews_show_total')` false; true vuelve a "N reseñas en Google"); tarjetas sin fecha.
  - SEO y ADS: `bk_config('ads_ids')` = píxel de Meta 339783714479962 y Merchant Center 5730910704 (entregados por el
    cliente). La revisión de etiquetas busca ese píxel en el HTML y dentro de GTM (`has_px`), avisa si falta, si hay
    otro ID o si se carga dos veces; fila "Google Merchant Center" (JSON-LD Product en la ficha + Google for
    WooCommerce) y enlace "Abrir la cuenta". Revisión del 2026-10-15: el HTML público ya no trae ningún `fbq` (ni los
    plugins de Facebook); GTM-NCDM5V29 no es legible desde este entorno.
- **0.18.1 — recordatorios de pago (decisión del cliente 2026-10-16: automático a la 1 h y a las 24 h, sin cupón,
  texto fijo; si no paga, cancelar):** `includes/gestion/pending-pay.php` (con el módulo gestion) +
  `templates/emails/pending-payment.php`. Pedido del checkout (`created_via` checkout/store-api) en pending o failed →
  Action Scheduler grupo `buckler-pp`: `bk_pp_send` [id, 1|2] a 1 h / 24 h de creado y `bk_pp_cancel` [id] a 48 h
  (`bk_config('pending_pay')` = remind [1, 24], cancel 48; meta `_bk_pp_sched`, `_bk_pp_sent`, `_bk_pp_stopped`,
  `_bk_pp_cancelled`). Pagar/cambiar de estado lo desprograma. **WooCommerce cancelaba los pendientes a los 60 min
  (`woocommerce_hold_stock_minutes`)** → filtro `woocommerce_cancel_unpaid_order` falso mientras corre lo propio.
  Enlace "Pagar pedido" firmado (`bk_pp_pay_url`, `bk_pp=` HMAC): con él se salta la verificación de correo que Woo
  pide a invitadas pasados 10 min (`woocommerce_order_email_verification_required`); sin firma sigue pidiéndola.
  Gestión → pedido: recuadro "Pago pendiente" (enviado / programado / cancelación), "Enviar recordatorio ahora" con
  vista previa (solo pasados 30 min del pedido), "Copiar enlace de pago" (WhatsApp), "Detener / Reanudar
  automáticos"; historial `pago_recordatorio` / `pago_cancelado`; sin guía de envío mientras no pague
  (`POST gestion/orders/{id}/payment-reminder` action preview|send|stop|resume). Correos: "Recordatorio de pago 1/2".
  Carritos: pedido creado sin pagar → `awaiting` "Pendiente de pago" (antes "Compró"); al pagar → converted/recovered
  (`bk_ac_order_paid`); cancelado → `unpaid` "Pedido cancelado sin pagar"; KPI "Pendientes de pago". Fixture: pasarela
  `bk_test_pending` (opción `bk_test_pending_gw`). Las unidades reservadas de un pendiente vencen a los 60 min
  (reserva de Woo): el stock no queda bloqueado 48 h salvo que el snippet de producción lo descuente. Ayuda: tarea
  nueva con captura `g-pago-pendiente`. Suite `ronda181.js` (31).
- **0.18.2 — Search Console (2026-10-16):** "Fragmentos de productos: Debe especificarse offers" = exactamente los 34
  productos agotados: con "Ocultar agotados" `get_visible_children()` no devolvía tallas → JSON-LD sin precio. Ahora
  `bk_seo_product_schema()` recorre todas las tallas (precio vigente o normal; las agotadas tienen precio en
  producción, p. ej. 90.930) y publica **un Offer por talla** (sku `REF-TALLA`, `name` "Talla 16", availability por
  talla); sin ningún precio no publica Product. "Fichas de comerciantes": `shippingDetails` con `deliveryTime`
  (handling 0–2 días [confirmar con el cliente], transit 3–7 días hábiles L–V, de la Política de envío), gratis en
  toda Colombia (el cliente corrigió: San Andrés también es gratis; la política publicada aún dice $35.900); `hasMerchantReturnPolicy` (cambios 30 días, ReturnByMail, ReturnFeesCustomerResponsibility,
  ExchangeRefund, de Términos y condiciones; ¡Sale! → MerchantReturnNotPermitted); **SKU válido** `bk_seo_sku()` (sin
  tildes ni espacios: "9890 Café Plus" → "9890-CAFE-PLUS", 97 de 133 REF tenían espacios; la REF visible no cambia).
  `bk_config('merchant')` ajusta los datos. "review/aggregateRating" (no críticos) quedan sin cumplir a propósito:
  las reseñas de Google son de la tienda y Google prohíbe usarlas como calificación del producto. Suite `ronda182.js` (12).
- **0.18.4 (2026-10-16):**
  - **Píxel de Meta 339783714479962:** el 2026-10-14 lo cargaban Facebook for WooCommerce + Meta Pixel (oficial) (7–8
    apariciones del ID en `snapshots/live/*.html`); hoy esos plugins no cargan nada (sin namespaces REST ni archivos) →
    los desactivaron. GTM no lo dispara al cargar (desde aquí googletagmanager.com da 403: no se puede leer el
    contenedor). La revisión de etiquetas ahora dice si no pudo leer GTM (estado info + Meta Pixel Helper) y si un
    plugin de píxel está instalado pero desactivado (`bk_gs_fb_plugins_note()`).
  - **Transportador Local** (`carriers.local`, `'local' => true`; `bk_carrier_is_local()`, `bk_ship_local_keys()`):
    sin número de guía (formulario lo oculta; API guarda `number` ''), correo "Tu pedido #N llega hoy" (variante en
    `order-shipped.php`: domicilios Medellín y área metropolitana, quédate pendiente, botón WhatsApp "¿No vas a estar?"),
    Mi cuenta "Tu pedido llega hoy" sin rastreo, nota/historial "sin guía (entrega local)", plantilla `bk:local` en
    Correos, Ayuda. Suite `ronda184.js` (16); envio.js cuenta 10 transportadoras.
- **0.18.5 (2026-10-16): píxel de Meta con Facebook for WooCommerce 3.7.8.** El cliente reactivó los plugins: en
  producción quedaron **los dos** (FB4WC `FacebookSignals.initPixel`, agent `woocommerce_0`, y el oficial
  `FacebookSignal.init` / `fbpix_release_signals`, agent `wordpress_0`, con CAPI propia) → PageView/ViewContent dobles.
  Hay que dejar solo FB4WC. Revisión de etiquetas: `bk_gs_meta_scan()` (IDs por fbq init, initPixel, pixelId, noscript
  `/tr?id=`; plugin por firma; eventos únicos: FB4WC repite cada fbq('track') en ramas if/else; duplicado = 2 plugins);
  arreglado el regex `\\?` (antes `\?` exigía un "?" literal y no encontraba el ID en gtm.js ni en el HTML nuevo).
  Transitorio `bk_gs_tags` y caché de páginas se vacían al activar/desactivar plugins. AddToCart: FB4WC lo deja en
  `extensions['facebook-for-woocommerce']` de la Store API (con el event_id de su CAPI) y su pixel-events.js lo lee
  interceptando fetch, pero carga retrasado → sidecart.js `metaAdd()` lo dispara si aún no se envió
  (`wcFacebookPixelFiredEvents`). InitiateCheckout (`woocommerce_after_checkout_form`) y Purchase (`woocommerce_thankyou`
  + servidor) salen del checkout clásico sin retraso. Fixture `bk_test_fb` ('1' | 'both'). Suite `ronda185.js` (9).
- **0.18.6 (2026-10-16): comercio electrónico de GA4 para la agencia externa** (el cliente no maneja GTM; la agencia sí).
  En producción solo había `gtag('config','G-BR4MXPY7HS')` (page_view) + GTM sin eventos estándar en el HTML.
  `includes/pages/datalayer.php` (con `pages`; apagar: filtro `bk_datalayer_enabled`): eventos estándar de GA4 en el
  dataLayer, cada uno precedido de `{ecommerce:null}`: view_item (ficha), view_cart, begin_checkout, purchase (en el
  head, antes de GTM; GTM carga diferido y procesa la cola) + `assets/js/datalayer.js` (`window.bkEcom.storeItem`):
  add_to_cart / remove_from_cart desde el carrito flotante (`lastCart`) y el enlace "Quitar" del carrito,
  add_payment_info al enviar el checkout. Items `bk_dl_item()`: item_id = REF del padre, item_category "Línea X",
  item_category2 prenda (`bk_dl_categories`), item_variant talla, precio vigente (carrito/pedido: total de la línea).
  purchase: solo `is_paid()` u on-hold, una vez (`_bk_dl_purchase`); pendiente → `bkDL.wait` y el navegador consulta
  `GET bk/v1/dl/purchase?order&key` (clave del pedido) cada 5 s, 2 min. `user_data` SHA-256 (correo, +57…).
  `bk_config('ads_ids')` suma ga4 y gtm. Gestión → SEO y ADS → **Guía para la agencia (GA4 + GTM)** (pestaña por
  defecto para usuarios de solo SEO; aviso en las demás pestañas) + `GET gestion/seo/gtm-import` = contenedor GTM
  (exportFormatVersion 2: etiqueta gaawe `{{Event}}` con sendEcommerceData/dataLayer + activador regex de los 7
  eventos + 5 DLV). Doc para reenviar: `docs/agencia-ga4-gtm.md`. Icono `lucide:download`. Suite `ronda186.js` (18).
- **0.18.7 (2026-10-16): guía de tallas y siluetas en texto** (decisión del cliente: dibujos + detección por nombre;
  propuesta aprobada en un artifact). `includes/size-guide.php` (siempre cargado): datos `bk_size_guide_data()` =
  opción `bk_size_guide` {tables{slug línea: [[talla, cintura min, max, cadera min, max]]}, note, sil[{k, es, en, d, kw,
  off}]} sobre `bk_size_guide_defaults()` (transcritos de las imágenes ACF de producción: Slim 6–14, Curvy 14–24; 11
  siluetas). Ficha (`bk_pdp_size_tools` → `bk_size_guide_html`): botones "Guía de tallas" y "Siluetas" (píldoras) →
  `#bk-size-guide` (pestañas por línea, abre en la del producto; tabla; "Encuentra tu talla" en pages.js
  `[data-bk-sg-finder]`: talla más pequeña que cubre cada medida, la mayor de las dos, cambia de pestaña, evento
  `bk_size_finder`; cómo medirse con figura SVG; nota) y `#bk-silhouettes` (dibujos SVG generados en PHP
  `bk_size_guide_svg()` desde `bk_size_guide_shapes()`, filtros por grupo, "Este modelo" = `bk_size_guide_detect()`:
  palabras clave como palabra completa en nombre+slug sin tildes, solo jeans/pantalones `bk_size_guide_is_pants()`;
  local detecta 43/43). Siluetas solo en jeans/pantalones. Las imágenes ACF ya no se usan. Gestión → Contenido → Guía
  de tallas: tablas editables, nota, siluetas (nombre, inglés, descripción, "Detectar por", mostrar) y "Restaurar
  valores originales" (doble toque); validación desde/hasta. Ayuda: tarea nueva con capturas `g-tallas-2/3`.
  Suite `ronda187.js` (24); ronda17.js adaptada.
- **0.18.8 (2026-10-16):**
  - "No aparece Siluetas": revisado en producción con 0.18.7, el botón sí sale en jeans/pantalones (p. ej.
    /producto/jean-bota-campana-flare-dama-tiro-alto/, Flare marcada); en chaquetas, faldas, shorts no (a propósito).
  - **Descripción inteligente** (`includes/pages/smart-desc.php`, con `pages`; apagar filtro `bk_smart_desc`):
    `bk_desc_smart()` lee el formato que ya usa la tienda (título "Detalles…:", ✅ viñetas, "📏 Modelos en fotos:" +
    "– Modelo X: Mide 1.60 m y usa talla 8", "📌 Nota:", "🚚 ¡Envíos…!") y lo pinta: detalles en tarjetas con ícono por
    palabra clave (`bk_desc_icon_rules`, filtro: tiro→ruler, color/lavado→palette, tela→layers, botones→circle-dot,
    bolsillo→wallet, ruedo→scissors, silueta/costuras/rotos→sparkles, comodidad/peso→feather, versátil/set→shirt,
    origen→bandera CO), inicio en negrita (`bk_desc_lead`), modelos en píldoras, nota y envíos en recuadros. Menos de 3
    viñetas → texto tal cual. `<br data-start…>` (texto pegado de otro editor) soportado. Producción: 98/98 con formato.
    Íconos nuevos en icons.json: shirt, layers, palette, scissors, feather, circle-dot, wallet, store.
  - **WordPress → Gestión tienda** (`includes/gestion/admin-link.php`, con gestion): primer ítem del menú lateral
    (enlace directo), botón lima "Ir a Gestión tienda" en la barra superior (wp-admin y tienda con sesión) y tarjeta
    en el Escritorio; solo para `bk_gestion`/`manage_woocommerce`/SEO. adminmenu.js ignora ese ítem al comparar el orden.
  - Suite `ronda188.js` (18) con textos reales en `tests/fixtures/descripciones.json`.
- **0.18.9 (2026-10-16):** decisión del cliente: botón **Siluetas en todos los productos**; "Este modelo" sigue solo en
  jeans/pantalones (`bk_size_guide_detect` + `bk_size_guide_is_pants`). ronda187.js: la falda tiene Siluetas sin marca.
- **0.18.10 (2026-10-16):** descripción con íconos a ancho completo del diseño (`.bk-pdp__desc:has(> .bk-desc)` sin
  max-width) y detalles en 3 columnas ≥1024 px, 2 ≥640 px, 1 en celular. ronda188.js 19.
- **0.18.11 (2026-10-16): "Ver este modelo en la otra línea" por REF** (decisión del cliente: 9898 ↔ 9898 Plus).
  `bk_pdp_twin()` (transitorio `bk_twin2_*`): `bk_twin_base()` (mayúsculas, sin tildes/espacios, sin PLUS final) en
  `bk_twin_map()` (SQL de `_sku` de productos publicados, `bk_twin_map_{catalog_v}`); 1.º REF igual, 2.º mismo número
  inicial (otro color: "784 Negro" ↔ "784 Verde Plus"); la pareja debe tener alguna talla disponible
  (`bk_twin_in_stock`, lee variaciones). Si no hay: `.is-similar` "¿Buscas algo similar en tallas X? Mira {prenda} en
  Línea Y" → `/linea-y/?prenda=clave` (`bk_twin_prenda`: hija de una línea, la que nombra el producto gana; sin
  prenda → la línea). Producción (Store API, 98 visibles): 29 modelos con REF exacta. Suite `ronda189.js` (7).
- **0.18.12 (2026-10-19): origen de la venta en la gestión** (`includes/gestion/order-source.php`): canal desde la
  atribución nativa de Woo (`_wc_order_attribution_source_type/utm_source/utm_medium/utm_campaign/session_entry/
  referrer/device_type`; sourcebuster + order-attribution.js cargan sin retraso en producción) + `_bk_ac_recovered`.
  `bk_g_source_classify()`: cart_email (recuperado o medium carrito-abandonado/recordatorio-pago), manual, meta_ads
  (Facebook/Instagram con utm), meta (referido de FB/IG), google_ads (gclid/gbraid/wbraid o google+cpc), tiktok,
  whatsapp (wa.me, l.wl.co), google (orgánico), search, email, direct, referral, campaign, unknown ("Sin dato").
  Lista: columna "Origen" (`o.source`, chip con ícono), filtro `source` (`bk_g_source_filter`: SQL de metas, post__in /
  not_in), detalle "Origen de la venta: chip + Campaña · dispositivo", Resumen "¿De dónde vienen las ventas?" (mes,
  pagados, `bk_g_source_summary`, enlaces a `#pedidos?source=`). `C.sources` en page.php. Suite `ronda1812.js` (9).
- **0.18.13 (2026-10-19): Addi + ciudad en el checkout.** Addi fallaba en el checkout ("Se produjo un error al
  procesar tu pedido", solo con Addi) y sus pagos quedaban en Pendiente: el **Client Secret estaba vacío** en los
  ajustes de Addi (el cliente lo volvió a pegar); además el cliente agregó al `.htaccess`, arriba de `# BEGIN LSCACHE`,
  el bloque "Addi Authorization" (`SetEnvIf Authorization` + RewriteRule E=HTTP_AUTHORIZATION, sin CGIPassAuth ni [L]).
  El aviso de Addi es `/?wc-api=wc_addi_gateway` (responde 401 sin credenciales = vivo). La **ciudad vuelve** al
  checkout (decisión del cliente; Addi la exige): `bk_checkout_hidden_fields()` = solo `postcode`; locale CO `city`
  "Ciudad o municipio", obligatoria. ronda176.js adaptada. **Confirmado por el cliente con 0.18.13: Addi ya funciona; la causa era la ciudad
  oculta** (no volver a ocultar `city` mientras Addi siga activo).
- **0.18.14 (2026-10-20): buscar pedidos por el número que se ve.** El buscador de Pedidos solo probaba el ID interno
  (`wc_get_order($num)`), pero en producción el número visible viene de un plugin de numeración (`_order_number` 3846 ≠
  ID). `bk_g_number_ids()`: candidatos por `bk_g_number_keys()` (`_order_number`, `_order_number_formatted`,
  `_alg_wc_full_custom_order_number`, `_wcj_order_number`; filtro) + el ID, y solo cuenta el que tiene ese
  `get_order_number()`; el ID tal cual solo si nada más coincide. Fixture: filtro `woocommerce_order_number` desde
  `_order_number`. Suite `ronda1814.js` (7).
- **0.18.15 (2026-10-20, urgente): celular obligatorio en el checkout** (woo-tweaks.php, `bk_checkout_phone_required()`,
  filtro del mismo nombre): `woocommerce_checkout_fields` 40 crea/fuerza `billing_phone` ("Celular", tel, inputmode tel,
  obligatorio) aunque Woo lo tenga "Opcional"/"Oculto" (`woocommerce_checkout_phone_field`, que quita el campo y lo
  marca opcional en el idioma de direcciones) + `woocommerce_get_country_locale_default` (address-i18n.js no lo vuelve
  opcional) + validación de 10 dígitos (acepta espacios, guiones y +57). ronda181/186 no llenaban la ciudad (obligatoria
  desde 0.18.13): ya la llenan. Suite `ronda1815.js` (7).
- **0.18.16 (2026-10-20): código postal de vuelta, opcional** (decisión del cliente): `bk_checkout_hidden_fields()`
  vacío por defecto; `billing_/shipping_postcode` `required` false en `woocommerce_checkout_fields` 30 y locale CO
  `postcode` "Código postal", visible y no obligatorio. ronda176.js (10) lo comprueba (también tras elegir departamento
  y con el campo vacío).
- **0.18.17 (2026-10-20): "¡Últimas unidades!" en ¡Sale!** (`includes/low-stock.php`, siempre cargado;
  `bk_config('low_stock')` = max 2, only_sale true, label; max 0 lo apaga). Solo cuando es verdad: talla publicada, en
  stock, con existencias gestionadas entre 1 y max (`bk_low_stock_sizes()`, filtro). Producción (Store API, 2026-10-20):
  4 de 5 productos en Sale con tallas de 1–2 prendas. Ficha: recuadro naranja en `woocommerce_single_product_summary`
  11 (re-enganchado en `woocommerce_before_single_product` 2 por BodyCommerce) — "Quedan pocas en tallas 8 y 12" /
  "Solo queda 1 en talla 8" / "Solo queda 1 prenda en cada una: …"; pages.js marca esas tallas con un punto
  (`.bk-size.is-low`, `max_qty` de las variaciones) y al elegirlas "¡Solo queda 1 en esta talla!" (`.bk-size-low`,
  aria-live; `bkPages.i18n.lowMax` vía filtro nuevo `bk_pages_i18n`). Tarjetas: `bk-badge--low` "Últimas unidades"
  (dato `low` en `bk_card_*`; cachés viejas lo calculan al pintar). Ícono `lucide:flame`. Suite `ronda1817.js` (13).
  ronda17.js "Carrito y pedido" falla en local porque el producto de prueba quedó agotado por otras suites (igual sin
  este cambio).
- **0.18.18 (2026-10-20):** decisión del cliente: "Últimas unidades" **solo dentro del producto**, no en el grid (muy
  invasivo). `bk_config('low_stock')['cards']` false por defecto (true vuelve a poner la etiqueta en las tarjetas).
  ronda1817.js comprueba que el grid no la muestra.
- **0.18.19 (2026-10-20):** decisión del cliente: el aviso de ¡Sale! dice solo **"Producto en descuento: no tiene
  cambio."** (la garantía se mantiene). `sale_notice` en config, línea del carrito/checkout y meta del pedido
  "Cambios: Sin cambio (producto en descuento)" (antes "Garantía: Sin garantía ni cambio"; los pedidos viejos conservan su
  texto), aviso antes de pagar "…no tienen cambio.". ronda17/ronda172 adaptadas. En local, si ronda17 falla en "Carrito
  y pedido" es falta de existencias: reponer las variaciones con stock < 5.
- **0.18.20 (2026-10-20):** texto del cliente: **"Productos en SALE: No tienen cambio."** (ficha); carrito/pedido
  "Cambios: Sin cambio (producto en SALE)"; antes de pagar "Tu pedido incluye productos en SALE (…): no tienen cambio.".
- **0.18.21 (2026-10-20):** decisión del cliente: el recuadro de la ficha dice solo **"¡Últimas unidades!"** (sin la
  lista de tallas; `bk_low_stock_list()` queda sin uso). Siguen el punto en las tallas y "¡Solo queda 1 en esta talla!"
  al elegirlas. ronda1817.js adaptada.
- **0.18.22 (2026-10-21): arreglos de la revisión de clics** (Clarity del cliente: 22 rage, 1.617 dead, 10.717 quickbacks
  en el mes; `tools/ux-audit.js` = auditoría de solo lectura en producción 390/1440 con CPU ×4: cursor falso, controles
  tapados, áreas < 24 px, CLS/LCP, toques en foto/tarjeta/comprar, redirecciones de enlaces internos; resultado en
  `snapshots/ux-audit-2026-10-21/`; informe publicado como artifact). Hallazgos: 0 errores JS, 109/109 enlaces sin
  redirección, 0 controles tapados, CLS ≤ 0,011. Arreglos:
  - **Visor de fotos** (pages.js, `dialog.bk-lb`): tocar una foto de la galería (o el botón `[data-bk-zoom]` "Ampliar
    foto", lupa arriba a la derecha) abre pantalla completa con las fotos en tamaño `full` (`data-bk-full`/`-srcset` en
    cada `.bk-pg__slide`; si un tamaño del srcset da error se usa el original), deslizar/flechas, contador "N de M",
    tocar la foto = zoom ×2 en el punto tocado (arrastrar para mirar), tocar fuera o × o Esc cierra; **el botón Atrás del
    celular cierra el visor** (`history.pushState`, popstate) en vez de salir del producto; al cerrar la galería queda en
    la misma foto; evento `bk_photo_zoom`. Ícono `lucide:zoom-in`.
  - **Banners del inicio sin enlace** (los 3 de producción no tenían `enlace` en ACF): llevan a `bk_config('banner_link')`
    = `/tienda/?nuevo=1` ('' lo apaga). El cliente puede poner el enlace real en Gestión → Contenido → Banners.
  - Áreas de toque de 44 px: `.bk-pdp__twin`, "Mostrar contraseña" (ícono SVG en ::before de Woo, centrado), "Recordarme",
    enlaces del costado del acceso.
  - Pendiente de los mapas de calor de Clarity: tarjetas de la descripción (`.bk-desc__item`) que parecen botones.
  Suite `ronda1822.js` (21).
- **0.18.23 (2026-10-21):** el visor abría las fotos de producción (1200×1800) ampliadas: `max-height: 100%` en un hijo
  de grid no limita el alto (la fila de grid toma el alto de la foto). Ahora la foto va `position: absolute; inset: 0;
  width/height 100%; object-fit: contain` dentro de `.bk-lb__slide` (relative, alto 100%); con zoom pasa a `static`
  200 % de ancho. ronda1822.js (22) prueba una foto de 1200×1800 (las de local miden 360 px y no lo mostraban).
- **0.18.24 (2026-10-21): quickbacks de Clarity en el celular** (Línea Curvy 908, Inicio 448, Sales 137, Tienda 90). Bug
  real: tras "Ver más" la URL quedaba en `?pg=2`; al abrir un producto y volver, el servidor pintaba solo las prendas
  25–48 (otras, no las que había visto) y el navegador restauraba el scroll del ítem 48 → la clienta "no encontraba" la
  lista y volvía a salir. Ahora `?pg=N` pinta 1..N×24 (acumulado) y shop.js añade solo las que faltan; `pg` > 1 lleva
  noindex,follow (`bk_shop_robots`). Dead clicks de Inicio/fichas = banners sin enlace y fotos sin zoom (ya en
  0.18.22/23). Suite `ronda1824.js` (8).
- **0.18.25 (2026-10-28):** fotos borrosas en la ficha (p. ej. /producto/mini-falda-dama-efecto-cuero-color-cafe-oscuro/):
  fotos **horizontales** (1920×1280) en el marco 2:3 con `object-fit: cover` se pintan a lo alto → ocupan 2,25× el ancho
  del marco, pero `sizes` decía 50vw y el srcset llegaba a 1280 px → estiradas ×2,7 (el visor las veía bien con
  contain). `bk_img_add_srcset(..., $frame)` (galería y tarjetas pasan 2/3): si la foto es más ancha que el marco,
  `bk_scale_sizes()` multiplica sizes por ratio/marco y el srcset admite hasta el original (max 4000). Fotos 2:3 sin
  cambio. **Videos** (decisión del cliente: siempre sin audio, tocar NO pausa): pages.js `kick()` fuerza muted/
  playsInline/preload auto y reintenta al bloquearse el arranque (ahorro de batería/datos) — en loadeddata/canplay,
  primer toque/scroll, visibilitychange/pageshow, IntersectionObserver y cada 2 s mientras se ve; `stalled`/`error` →
  `load()` a los 3 s; ya no respeta reduced-motion; Espacio/Enter con teclado sí pausa (WCAG 2.2.2). Galería con una
  sola diapositiva (solo video) también arranca. Suite `ronda1825.js` (13).
- **0.18.26 (2026-10-30):** decisión del cliente: **cancelación de pedidos sin pagar a las 24 h** (recordatorios a la 1 h
  y 12 h; `bk_pp_cfg()` remind [1, 12], cancel 24). Al cambiar los tiempos, init reprograma una vez (opción
  `bk_pp_timing` = "1-12/24") los pedidos pending/failed de los últimos 7 días con `_bk_pp_sched` y sin detener; lo ya
  enviado no se repite. **Inventario perdido al cancelar:** el snippet 3034 de producción usa `wc_reduce_stock_levels()`
  (marca `_reduced_stock` en las líneas pero no `_order_stock_reduced` del pedido) → `wc_maybe_increase_stock_levels`
  no devolvía nada al cancelar/fallar. woo-tweaks.php pone la marca en `woocommerce_order_status_cancelled|failed`
  prioridad 5 si alguna línea sigue descontada (filtro `bk_restore_stock_fix`). Snippets 2843/2846/2864 (YayPricing) y
  3037/3042 (teléfono) pasados a borrador con UfoWeb Ops (el checkout ya mostraba "Celular *"). Suite `ronda1826.js` (15).
- **0.18.27 (2026-10-30): meta diaria de ventas en el Resumen** (pedido del cliente: la meta de la empresa es 15 ventas
  al día). `includes/gestion/daily-goal.php`: `bk_g_daily_goal()` (opción `bk_g_daily_goal`, por defecto
  `bk_config('daily_goal')` o 15, filtro), `bk_g_daily_sales(10)` (pedidos pagados por día de creación en la zona del
  sitio; HPOS: una consulta de fecha+total), `bk_g_goal_data()` → `goal` dentro de `bk_g_summary` (transitorio 5 min,
  se borra con cada pedido); `POST bk/v1/gestion/goal` (bk_g_can, 1–1000). gestion.js `goalCard()`: anillo "N de 15",
  mensaje de ánimo según avance (arranquemos / en camino / más de la mitad / casi / cumplida / superada / récord), barra,
  gráfica de 10 días (barras gris < meta, navy ≥ meta, lima hoy; línea punteada de la meta con `--goal` fracción y
  `--day` alto de etiquetas; leyenda arriba), promedio, días cumplidos, racha y mejor día; "Cambiar meta" = formulario
  en línea (`novalidate`, error en línea, sin alert). "1 pedidos pagados" → singular/plural. Suite `ronda1827.js` (27).
- **0.18.28 (2026-11-03):** el cliente **desactivó Rapyd** (fallaba tras su actualización; UfoWeb Ops no puede
  activar/desactivar plugins). Checkout queda con Addi, Bold y Wompi. Quitado Rapyd de la barra de anuncios ("Paga con
  Wompi, Bold o Addi"), de los logos de medios de pago del footer y de "Pago seguro" (Wompi, Bold y Addi).
- **0.18.29 (2026-11-03):** decisión del cliente: **Rapyd se queda en textos y logos** (la desactivación es temporal) →
  se revirtió lo de 0.18.28. Quitado el anuncio "Envíos a San Andrés con costo adicional": **San Andrés es gratis; a
  Providencia no se envía.**
- **0.18.30 (2026-11-03): pedido manual en Gestión → Pedidos** (pedido del cliente: clienta especial / WhatsApp, que
  reserve el inventario). Botón "Nuevo pedido" → `#pedidos/nuevo` (`assets/js/gestion-manual.js`, se carga al usarlo;
  `C.js.manual`, `C.coStates`, `C.manualPayments`). `includes/gestion/manual-order.php`: `GET gestion/manual/products?q=`
  (`search_products` de Woo: nombre y REF; tallas con disponible `bk_gm_available()`: null sin control, 0 agotada o
  variación privada) y `POST gestion/orders/manual` (customer, items[{id, qty, price?}], shipping, payment
  `bk_gm_payments()`, status pending|on-hold|processing, note, notify). Valida nombre, celular 10 dígitos (+57 se quita),
  correo y existencias (suma por talla). `wc_create_order(created_via admin)` + atribución `admin` (origen "Creado a
  mano"; **sin recordatorios ni cancelación automática**, Woo tampoco lo cancela) + cédula en `bk_g_fields()['cedula'][0]`
  + `_bk_manual`; `wc_maybe_reduce_stock_levels()` (descuenta y pone la marca → cancelar devuelve, pagar no descuenta
  dos veces). Estado ≠ pending con `update_status()`; correos de cliente processing/on-hold silenciados salvo `notify`.
  Historial `manual`. El panel lateral de un pedido se cierra al abrir el formulario (`bkGApp.closeDrawer`); en el
  celular la barra de guardar va encima de las pestañas. Suite `ronda1830.js` (32). Corrección: ronda1827 tiene 25.
- **0.18.31 (2026-11-09): "Editar guía"** (pedido del cliente: a veces el número cambia o quedó mal; aprobado con
  capturas antes de instalar). Con guía enviada, el detalle muestra el resumen + botón `[data-ship-edit]` "Editar guía"
  y `#bk-g-shipform` empieza `hidden` (antes quedaba abierto con "Reenviar correo"); "Cancelar" (`data-ship-cancel`)
  lo cierra y hace reset. shipping.php: si ya había `_bk_tracking` y cambia transportadora o número → `$fixed` =
  guía anterior: `bk_ship_email(..., $fixed)` pone asunto "Guía corregida de tu pedido #N" (local: "llega hoy") y el
  recuadro "Corregimos los datos de tu envío… ya no es válida" en `order-shipped.php` (`$vars['fixed']`); la meta suma
  `edits` y `prev`; historial `guia_edit` y nota "Guía corregida: A → B". Mismos datos = reenvío normal sin aviso
  (no cuenta como corrección). La vista previa devuelve `fixed` (botón "Confirmar y enviar guía corregida a…").
  Icono `edit` (lucide:pencil). Suite `ronda1831.js` (23); envio.js adaptada.
- **0.18.32 (2026-11-10, aprobada e instalada): video de producto optimizado al subir**
  (pedido del cliente: los videos pesan mucho; medido en producción: 24 videos, promedio 31,8 MB, máx. 54,9 MB, 4K
  vertical a 10 Mbps con audio que la web no usa). Se convierte **en el navegador de quien lo sube** (el hosting no
  tiene ffmpeg): `assets/js/vendor/bk-video-opt.js` (Mediabunny 1.65.2, MPL-2.0, WebCodecs; 397 KB, carga diferida solo al
  elegir un video; fuente `tools/video-opt/entry.js` + `build.sh`) expone `window.bkVideoOptimize(file, opts, onProgress)`.
  `bk_gp_video_opt()` (filtro `bk_gp_video_opt`: on, side 1080, bitrate 3 Mbps, fps 30, codecs ['avc'], min 4 MB,
  max_source 600 MB) → `videoOpt` en `product-form`; `C.js.videoOpt`. gestion-product.js `addVideo()`: acepta MP4 y MOV,
  "Optimizando video… N %" con barra y Cancelar, sin audio, rotación del celular aplicada, faststart; usa el resultado
  solo si pesa < 90 % del original; aviso "Video optimizado: de X MB a Y MB". Si el navegador no puede (sin WebCodecs/
  H.264): MP4 se sube tal cual; MOV → aviso. Los videos ya subidos NO cambian. El Chromium de pruebas no codifica
  H.264: la suite usa VP9 con la opción de fixture `bk_test_video_opt`; **H.264 real solo lo puede probar el cliente**.
  En local `wp_max_upload_size()` = 2 MB. Suite `ronda1832.js` (21; correr sola, nunca dos a la vez).
- **0.18.33 (2026-11-14, aprobada e instalada):**
  - Editor de productos: el interruptor **Nuevo** marca/desmarca al instante "LÍNEA NUEVA" y "NUEVO – línea" en "Todas
    las categorías" y al revés (`newIds` por línea en `product-form`, `setNew()` en gestion-product.js). El guardado ya
    las quitaba; solo la lista no lo reflejaba (el cliente lo hacía dos veces).
  - **Cambiar prendas de un pedido** (pedido del cliente: cambios de talla/prenda; decisión: el total se actualiza, sin
    correo a la clienta, alerta solo si el valor cambia). `includes/gestion/order-items.php`: `GET/POST
    gestion/orders/{id}/items` (lines[{item, qty} | {id, qty, price?}], restock{item: bool}, confirm). Detalle del pedido
    → "Cambiar prendas" (`items_edit`, no en cancelado/reembolsado/fallido) → `#pedidos/prendas/ID` (gestion-manual.js
    `editItems`, mismo buscador del pedido manual; "Cambiar talla o prenda" pasa la línea a "Sale del pedido" y busca su
    REF; Deshacer). "Revisar cambio" → `<dialog>`: sale (casilla "Vuelve al inventario", marcada) / entra / alerta
    "El valor del pedido va a cambiar: de X a Y. La clienta debe pagar Z más | Hay que devolverle Z". Inventario por la
    marca `_reduced_stock` de cada línea: solo vuelve lo que se había descontado; la marca se ajusta (cancelar después
    devuelve solo lo que sigue en el pedido); lo nuevo se descuenta si el pedido ya tenía su inventario descontado
    (`bk_goi_holds_stock`: marca del pedido o de alguna línea, el snippet 3034 solo marca líneas). Líneas que siguen
    conservan su precio por unidad; nuevas al precio de la tienda (o el escrito). Nota + historial `prendas`.
  - Suite `ronda1833.js` (31). Tras un reset del entorno: `seed-cards/shop/orders.php` y fixtures de fotos/video en
    `/tmp/claude-0/bk-local/fixtures` (malo.txt, foto1-3.jpg, grande.jpg, video.mp4); gestion.js usa el pedido 464 fijo.
- **0.18.34 (2026-11-20, instalada y verificada en producción): guía de tallas con medidas nuevas del cliente** (fotos con correcciones a mano). Slim: solo
  cadera — 8: 98–102, 10: 103–107, 12: 108–112 (6 igual 92–96; cadera 97 queda entre 6 y 8 y el buscador da 8); **sin
  talla 14 en Slim** (6 a 12). Curvy: 14 88–92/113–125, 16 92–96/126–130, 18 96–100/130–134, 20 100–104/134–138,
  22 104–108/138–142, 24 108–112/142–146 (bordes compartidos → "Encuentra tu talla" da la más pequeña). 14 cadera
  113–125 leído así de la foto (rango ancho; el cliente no lo corrigió). `bk_size_guide_defaults()` actualizado;
  `bk_size_guide_old_tables()` + `bk_size_guide_rows_key()`: una tabla guardada en la opción `bk_size_guide` que siga
  idéntica a los valores originales anteriores toma las medidas nuevas al leer (las editadas a mano se respetan).
  ronda187.js 26.
- **0.18.35 (2026-11-20, aprobada e instalada): "Pedidos de esta clienta"** en el detalle del pedido (pedido del cliente:
  relacionar los pedidos por cédula o correo). `includes/gestion/customer-orders.php`: `GET gestion/orders/{id}/related`
  (se pide aparte, `relatedHtml()` en gestion.js con memo). Coincidencias **directas** con el pedido abierto (no en
  cadena, para no mezclar personas que comparten celular): cédula (`bk_g_meta_ids` con `bk_g_fields()['cedula']`, con y
  sin puntos), correo (`billing_email`, sin importar mayúsculas), celular (`bk_gco_phone_ids`: SQL sobre
  `wc_order_addresses` / `_billing_phone` limpiando espacios, guiones, +, puntos y paréntesis, termina en los 10
  dígitos). Respuesta: count (incluye el abierto), paid (`is_paid`), paid_total, since, orders[{id, number, date,
  status, label, total, items, match[]}] (límite `bk_gco_limit` 60). UI: resumen en 3 tarjetas + filas que abren el
  pedido (`data-order`) con "Coincide por …"; sin otros → "Es la primera compra". Suite `ronda1834.js` (14).
- **0.18.36 (2026-11-20, aprobada e instalada): "Tu talla más cercana"** en "Encuentra tu talla". El cliente notó que
  todo decía "Escríbenos por WhatsApp": el buscador funcionaba (verificado en producción), pero con las medidas nuevas
  de 0.18.34 el tope de cintura bajó de 118 a 112 cm (Curvy 24), así que cinturas 113–118 que antes daban 24 caían en
  el aviso. Ahora, si una medida pasa la tabla: "Tu talla más cercana: 24 · Línea Curvy" (última fila) + "Tus medidas
  están por encima de nuestra tabla…" + botón verde "Confirmar mi talla por WhatsApp" (`data-wa` del número de
  `bk_config('whatsapp')`, mensaje con producto + REF (`data-product`), medidas y talla sugerida; layout.js ya lo
  cuenta como `bk_whatsapp_click`). `bk_size_finder` lleva `over`. CSS `.bk-sg__over` (no `__note`: choca con la nota
  de la guía) y `.bk-sg__out:has(.bk-sg__wa)` a ancho completo. ronda187.js 30.
- **0.18.37 (2026-11-20, instalada): guía de tallas sin "Encuentra tu talla"** (decisión del cliente: quitar el
  buscador por medidas y dejar solo la información + WhatsApp para asesoría). En el lugar del formulario,
  `.bk-sg__help`: ícono de WhatsApp, "¿Necesitas asesoría con tu talla?", "Escríbenos por WhatsApp con tus medidas…" y
  botón "Pedir asesoría por WhatsApp" (`bk_whatsapp_url()` con mensaje "Hola, necesito asesoría con mi talla para
  {producto} (REF …). Mis medidas son: cintura __ cm y cadera __ cm."). Tablas, "¿Cómo medirte?" y nota sin cambios.
  El código del buscador en pages.js queda sin uso (no encuentra `[data-bk-sg-finder]`). ronda187.js 23.
- **0.18.38 (2026-11-21, instalada): seguridad de datos de personas** (pedido del cliente: "que los usuarios no estén
  expuestos"). Auditoría en producción: /wp/v2/users, ?author, mapas de usuarios, feeds (403), xmlrpc (403), oEmbed,
  /wc/v3/customers y todas las rutas `bk/v1/gestion/*` ya cerradas (401). Fugas encontradas y cerradas en
  `includes/security.php` (solo sin sesión; el equipo con sesión ve todo): **Store API de reseñas** mostraba nombre
  completo + avatar de Gravatar (la dirección lleva un código sacado del correo) → `bk_sec_rest_people()`
  (`rest_post_dispatch`): "Diana N." (`bk_sec_short_name()`) y `reviewer_avatar_urls` vacío; lo mismo en
  `/wp/v2/comments` (author_name corto, sin author_url/avatar/author); **páginas, productos y fotos** traían el número
  de usuario (`author` + enlace a /wp/v2/users/N) → `bk_sec_rest_authors()` (`rest_prepare_{tipo}` de todos los tipos
  REST). Pendiente (no se puede desde el plugin: archivos estáticos): `readme.html` y `license.txt` públicos (revelan
  que es WordPress); borrarlos por FTP/administrador de archivos. Suite `seguridad2.js` (9).
- **0.18.39 (2026-11-24, instalada): medidas nuevas de la Línea Curvy** (foto del cliente con correcciones a mano).
  14: 90–94 / 120–124 · 16: 95–99 / 125–129 · 18: 100–104 / 130–134 · 20: 105–109 / 135–139 · 22: 110–114 / 140–144 ·
  24: 115–119 / 145–149 (cintura / cadera, cm; ya sin bordes compartidos). Al margen de la talla 14 había una nota
  "91–124" con el 124 encerrado: se dejó 120–124 (lo escrito en la columna); el cliente confirmó 120–124 el 2026-11-24.
  `bk_size_guide_old_tables()` admite varias versiones por línea (`'linea-curvy@2'` = medidas de 0.18.34) y las
  tablas guardadas idénticas a cualquiera de ellas toman las nuevas. Slim sin cambios. ronda187.js 23.
- **0.18.40 (2026-11-24, aprobada e instalada): cuenta regresiva de campañas (Black Friday)** (pedido del cliente: −25 %
  en toda la tienda menos ¡Sale! del 26 al 30 de noviembre, termina el 30 a las 11:59 p. m., "más impactante con
  contador"). `includes/discount-countdown.php` (con `discounts`): campaña con `countdown` (casilla "Cuenta regresiva en
  toda la web" en Gestión → Descuentos) y `pre_days` 0–14 ("Anunciarla antes de empezar", por defecto 3) →
  `bk_cd_campaign()` (fase pre|live entre `start_ts - pre_days` y `end_ts`). Lugares: franja negra bajo el header
  (`do_action('bk_after_header', $route)` en document.php; no en inicio, checkout ni la página de ¡Sale!), bloque
  grande en el inicio (`bk_home_after_hero`, con botón "Comprar con descuento"), banner en tienda/líneas/filtros
  (`bk_shop_before_bar`, no en ¡Sale!), recuadro en la ficha (summary 11, re-enganchado por BodyCommerce; antes:
  "Este producto quedará desde $X"). El contador lo calcula el navegador (`data-start`/`data-end` en ms, script
  inline en wp_footer): cambia de fase y se oculta solo al terminar aunque la página venga de la caché de 10 h;
  `bk_disc_schedule` también vacía la caché al empezar el anuncio. Con countdown, `bk_disc_pdp_box` no repite la línea
  lima de la campaña y la sección del inicio pasa a compacta. Fixture `bk_test_now` (filtro `bk_disc_now`). Suite
  `ronda1840.js` (20). **La campaña la crea el cliente en Gestión → Descuentos.**
- **0.18.41 (2026-11-26, urgente, instalada): cupones no acumulables** (pedido del cliente: el 10 % por reseña de Google
  no aplica con Black Friday ni en SALE). El cupón de la reseña es un cupón de Woo que el equipo entrega por WhatsApp
  (no hay código fijo) → la regla vale para **todos los cupones** (`includes/coupon-rules.php`, siempre cargado;
  excepción por cupón con el filtro `bk_coupon_blocked`): `bk_coupon_block_reason()` = 'sale' (`bk_disc_is_sale`) o
  'campaign' (campaña vigente con el módulo discounts). Por producto: `woocommerce_coupon_is_valid_for_product` falso;
  todos: `woocommerce_coupon_get_items_to_apply` sin esas prendas (el fijo al carrito se reparte solo entre las
  permitidas); si no queda ninguna, excepción con el motivo en `woocommerce_coupon_is_valid_for_excluded_items` (11.1+,
  Woo rechazaba antes con "not applicable") y `woocommerce_coupon_is_valid`: "Este cupón no aplica en productos en
  SALE." / "…no se suma a Black Friday: tus prendas ya tienen el descuento." / "…en SALE ni con Black Friday.". Aviso
  `bk_coupon_rule_text()` en la promo de reseñas (`.bk-promo__rule`) y en la tarjeta del menú (`.bk-promo-rule`).
  Suite `ronda1841.js` (9).
- **0.18.42 (2026-11-27, instalada; documento CAMBIOS_WEB del cliente):** el bloque de la campaña con cuenta regresiva
  va **primero en el inicio, antes de los banners** (`do_action('bk_home_top')` en home.php; `bk_cd_home` engancha ahí;
  `bk_home_after_hero` queda libre). Barra de anuncios con el texto **siempre centrado** (`.bk-announce__item`
  text-align center, padding 0 10px; los sellos con justify-content center).
- **0.18.43 (2026-11-27, aprobada e instalada): etiquetas de tarjeta que no tapan a la modelo** (opción A elegida por el
  cliente con vista previa sobre producción). Una sola etiqueta pequeña sobre la foto: con campaña `bk-badge--sale
  bk-badge--deal` negra "<b>−25 %</b> · BLACK FRIDAY" (porcentaje lima); sin campaña "−X %" roja; Agotado igual.
  **NUEVO sale de la foto** → `.bk-card__meta` = `.bk-card__line` + `.bk-card__new` ("LÍNEA CURVY · NUEVO", navy).
  Etiquetas 10 px, padding 3px 7px, sin salto de línea. cards.js busca `.bk-card__new`. Suite `ronda1842.js` (6).
- **0.18.44 (2026-11-27, aprobada con vista previa e instalada):** "NUEVO" bajo la foto vuelve a ser la **etiqueta lima**
  (fondo lima, texto navy, 10 px) al lado de la línea, sin el "·" (`.bk-card__meta` flex con gap 8px).
- **0.18.45 (2026-11-27, instalada):** el cliente se equivocó con el orden → **banners otra vez arriba** y el bloque de
  Black Friday debajo (`bk_cd_home` en `bk_home_after_hero`; `bk_home_top` queda libre). ronda1842.js adaptada.
- **0.18.46 (2026-11-27, aprobada con capturas e instalada): cuentas de clientas** (pedido del cliente: registrarse al
  comprar y dar acceso a clientas antiguas). `includes/accounts.php` (siempre cargado; filtro `bk_accounts_config`: hours
  72, slug `crear-contrasena`, min 8):
  - **Después de pagar** (`bk_acc_thanks_html()` en templates/pages/checkout.php): `<dialog id="bk-acc-pop">` que se abre
    a los 1,5 s (una vez por pedido, sessionStorage) + recuadro `.bk-acc-card`; `POST bk/v1/account/signup` {order, key,
    password} (la clave del pedido es la prueba; pedidos ≤ 7 días; límite 10 intentos FALLIDOS/h por IP) →
    `bk_acc_create_user()` (wp_insert_user rol customer con `wc_create_new_customer_username`, direcciones del pedido en
    WC_Customer, cédula en user meta, sin el correo de cuenta nueva de Woo) + `wc_set_customer_auth_cookie`. Correo con
    cuenta → "Ya tienes una cuenta · Iniciar sesión". Formulario con `data-bk-allow-resubmit` y botón `data-bk-multi`
    (core.js bloqueaba el 2.º envío rápido). Evento dataLayer `sign_up`.
  - **Mi cuenta**: registro forzado (`pre_option_woocommerce_enable_myaccount_registration` yes, generate_password no,
    generate_username yes) y plantilla propia `templates/woocommerce/myaccount/form-login.php` (pestañas Ingresar / Crear
    cuenta, `?crear=1`, mismos nonces/ganchos de Woo); mínimo 8 en `woocommerce_process_registration_errors`.
  - Pedidos de invitada → cuenta: `bk_acc_link_orders()` (`wc_update_new_customer_past_orders`, nunca cuentas del equipo)
    en `woocommerce_created_customer`, `wp_login` (rol customer; marca `_bk_acc_active`) y al crear la contraseña.
  - **/crear-contrasena/?u=ID&k=TOKEN** (`bk_acc_route` en parse_request 0, página propia sin tema, no-cache, noindex):
    `bk_acc_make_link()` guarda solo el HMAC (`_bk_acc_tok`) + `_bk_acc_exp` (72 h); cada enlace nuevo anula el anterior;
    un solo uso; contraseña + repetir; entra a Mi cuenta con `?bk_bienvenida=1`. Vencido → "Este enlace ya no funciona".
  - Gestión (`includes/gestion/customer-access.php`): detalle del pedido → "Cuenta de la clienta" (`GET/POST
    gestion/orders/{id}/account` action preview|send|link; estados none | pending [`_bk_acc_source` gestion sin
    `_bk_acc_active`] | active; staff rechazado), correo `templates/emails/account-access.php` ("Tu cuenta está lista",
    `bk_gca_email`, sin contraseña), meta `_bk_acc_sent` en el pedido, historial `acceso`, plantilla `bk:access` en Correos.
    **Envío masivo** en Correos (`GET/POST gestion/access/bulk` start|stop): clientas con pedidos pagados
    (`wc_get_is_paid_statuses`), customer_id 0 y sin cuenta (SQL HPOS / posts), sin repetir (`bk_acc_bulk_done` md5 del
    correo); cola en `bk_acc_bulk`, tandas de 20 cada 10 min (Action Scheduler `bk_acc_bulk_tick`, grupo buckler-acc,
    filtro `bk_acc_bulk_cfg`; fixture `bk_test_acc_bulk_batch`). Suite `ronda1846.js` (40).
- **0.18.47 (2026-11-27, aprobada con capturas e instalada): modo Navidad** del 1 de diciembre (12:00 a. m.) al 6 de
  enero (11:59 p. m.), hora del sitio. `includes/xmas.php` (siempre cargado; solo en las páginas limpias) +
  `assets/css/xmas.css` (todo con `body.bk-xmas`): gorro rediseñado (SVG con degradado, peluche ondulado y pompón, en
  data URI con "#" codificado como %23) en `.bk-logo a::after` (left −1.6 %, top −30 %, ancho 16,5 %, rotado −12°) y en
  `.bk-fcart::before`; `.bk-bar` con padding-top 8 px (18 px ≥861) para que la franja no corte el gorro; franja de
  anuncios roja #c8102e con "🎄 ¡Felices fiestas!" primero (`array_unshift` en header.php: `bk_config()` se calcula
  antes de 'wp'); guirnalda en `.bk-bar::before/::after` (dos capas SVG, la 2.ª titila); nieve CSS en `body::after`
  (se apaga con reduced-motion); nieve en `.bk-card__media::before`; bloque `.bk-xmas-home` en `bk_home_after_hero`
  (no sale con campaña con cuenta regresiva); `.bk-xmas-gift` en la ficha (summary 12, re-enganchado); saludo
  `.bk-xmas-ft` con el gancho nuevo `bk_footer_top` y nieve en `.bk-footer::before`. `bk_xmas_on()`: opción
  `bk_xmas_mode` auto|on|off (Gestión → Contenido → Temporada, `GET/POST bk/v1/gestion/season`), `bk_xmas_window()`
  (filtro `bk_xmas_dates`), `bk_xmas_now()` (filtro; fixture `bk_test_now`). Action Scheduler `bk_xmas_flush` (grupo
  buckler-xmas) vacía la caché al empezar y al terminar. **El archivo de fixtures se COPIA a mu-plugins: tras editar
  `tools/local/bk-local-fixtures.php` hay que copiarlo.** Suite `ronda1847.js` (21).
- **0.18.48 (2026-11-27, instalada): banners nuevos del inicio** (banners.rar del cliente, "marcados por orden": 3
  banners PC 1920×1080 + móvil 1200×1200, PNG de 2–3 MB → WebP calidad 84, 95–145 KB, en `assets/banners/2026-11/`).
  `includes/banner-import.php` (con gestion, después de content.php): importador de una sola vez por lote (`bk_bi_batch()`,
  id `2026_11`): en `init` pone la opción `bk_banner_import_2026_11` = queued y encola Action Scheduler
  `bk_banner_import` (grupo buckler-banners) → `media_handle_sideload` (reanudable, `bk_banner_import_ids_2026_11`),
  alt = texto de la imagen, guarda las filas anteriores en `bk_banners_prev_2026_11` y reemplaza el repeater con
  `bk_gc_banners_save()` (mismo guardado de Gestión → Contenido → Banners; purga la caché). Enlaces: 1 → /tienda/?nuevo=1,
  2 y 3 → /tienda/. Estado final `done` o `error: …`. **Banners 2 y 3 hablan del 25 % / descuento (Black Friday).**
- **0.18.49 (2026-11-27, instalada):** tras 0.18.48 el inicio seguía mostrando los banners viejos para todas
  (`X-Litespeed-Cache: hit` sin parámetros; mis revisiones con `?v=` saltaban la caché y no lo vieron): la orden de
  vaciar enviada desde la tarea de Action Scheduler no le llegó a LiteSpeed. `bk_cache_send_purge()` y
  `bk_cache_send_pending()` tratan como "segundo plano" también la ejecución de Action Scheduler
  (`did_action('action_scheduler_before_execute') > did_action('action_scheduler_after_execute')`) → queda
  `bk_cache_purge_pending` para la siguiente visita que pase por PHP. Afecta también a `bk_xmas_flush` y `bk_disc_tick`.
  **Verificar siempre la URL sin parámetros** (`curl -s https://buckler.com.co/` y mirar `X-Litespeed-Cache`).
- **0.18.50 (2026-11-28): "Faltan por marcar" + estados propios en la meta.** `includes/gestion/orders-todo.php`:
  píldoras junto al título de Pedidos (Pago confirmado / Impreso / Despachado) con cuántos pedidos activos de los últimos
  30 días (`bk_g_todo_days`) no tienen ese check; tocar una filtra (`todo` en `GET gestion/orders`, barra "Mostrando solo
  los N pedidos sin imprimir · ✕ Ver todos", enlace `#pedidos?todo=printed`); marcar un check baja el número al instante y
  se confirma con `GET gestion/orders/todo`. Activos = `bk_g_paid_statuses()` + En espera. **Hallazgo: el pedido #4241 de
  producción estaba en "Transacción Aprobada" (estado propio de pasarela) y la meta solo sumaba Procesando/Completado.**
  `bk_g_paid_statuses()` = pagados de Woo + estados propios de la tabla cuyo nombre/etiqueta no suena a sin pagar (regex
  pend|espera|fail|cancel|reemb|rechaz|devol…; filtro `bk_g_paid_statuses`); la usan la meta, el resumen, el origen de
  ventas y SEO y ADS. Zona horaria de producción confirmada: America/Bogota. Suite `ronda1850.js` (18).
- **0.18.51 (2026-11-28, aprobada con vista previa): detalle del pedido en media pantalla.** gestion.js `orderHtml`:
  panel `max(800px, 50vw)` hasta 980 px (solo con `.bk-g-ogrid`); encabezado con estado en color (`stateTone`), total
  grande, medio de pago y prendas (`qtyTxt`), Imprimir; barra `.bk-g-obar` en una fila: estado + checks como píldoras
  `.bk-g-ocheck` (verdes al marcar; **`.bk-g-pill` ya era la etiqueta de estado, no reutilizar**) + Guardar estado;
  dos columnas `.bk-g-ocol`: Productos, pago pendiente/guía, Notas, Archivos | Clienta (`.bk-g-kv`, botón WhatsApp),
  Cuenta, Pedidos de esta clienta (filas en dos líneas), Historial (5 últimos + "Ver todo"), Otros datos. Mismos IDs
  (`#bk-g-ostatus`, `#bk-g-opaid`, `#bk-g-osave`…). ≤860 px: una columna. Suite `ronda1851.js` (11). Fallos previos
  en local sin relación: gestion.js (cédula de Carolina), envio.js (vista previa en Correos), ronda179 (favicon).
- **0.18.52 (2026-11-28, aprobada con vista previa): número de pedidos de la clienta en la lista.** Al lado del nombre
  (`.bk-g-cname` nowrap + `.bk-g-ncust` 15 px: gris "1" = primer pedido, navy si repite; título "N pedidos en su
  historial"). `ncust` en cada fila de `GET gestion/orders` (`bk_g_rows_with_counts()` → `bk_gco_counts()` en
  customer-orders.php): mismo criterio que "Pedidos de esta clienta" (cédula, correo o celular directos, todos los
  estados salvo papelera/borradores; clientas repetidas en la página se calculan una vez; 1 consulta de validación).
  Suite `ronda1852.js` (5).
- **0.18.53 (2026-11-28): el número cuenta solo pedidos despachados** (decisión del cliente). `bk_gco_counts()`:
  despachado = check "Despachado" (`bk_g_fields()['despachado']`, valores BK_G_TRUE; sin cancelados/reembolsados/
  fallidos) o estado Completado. Sin despachados → no sale número; título "N pedidos despachados en su historial".
  "Pedidos de esta clienta" (detalle) sigue contando todos. ronda1852.js (6).
- **0.18.54 (2026-12-01): vuelven los banners de agosto** (fin de Black Friday; decisión del cliente). `banner-import.php`:
  lote `2026_12` con imágenes que ya están en la Mediateca (`pc_id`/`mo_id`: 4289/4290 "Moda | Comodidad | Estilo",
  4285/4286 "Aquí está tu nuevo favorito", 4287/4288 dos modelos en falda), alt si estaba vacío, enlaces /tienda/?nuevo=1;
  si falta una imagen → `error: falta la imagen N` y no cambia nada. Filtro `bk_bi_batch` (pruebas). Los de Black Friday
  (5821–5826) y los de septiembre (Amor y Amistad, con descuentos vencidos: no usar) siguen en la Mediateca.
  `assets/banners/2026-11` borrado del plugin.
- **0.18.55 (2026-12-01): "Faltan por marcar" sin fallidos ni cancelados propios** (pedido del cliente). `bk_g_paid_statuses()`
  ahora es al revés: un estado propio (de pasarela) solo cuenta si su nombre interno o su etiqueta dice que el pago se
  aprobó (`bk_g_status_is_paid_name()`: aprob|approv|pagad|paid|complet|exitos|success|acept|confirm) y nunca si suena a
  no / pendiente / fallido / cancelado / rechazado / reembolso / devolución / vencido / error. Etiquetas: la API rápida no
  registra los estados de otros plugins → `bk_g_status_labels()` usa la opción `bk_g_status_labels` (se actualiza en
  `wp_loaded` de cada carga completa, sin borrar las guardadas). Afecta también la meta diaria, el resumen y el origen de
  ventas. Suite `ronda1855.js` (11).
- **0.18.56 (2026-12-01): logos nítidos** (el cliente los veía pixelados). El logo del header (34 px de alto ≈ 184 px de
  ancho) y el del footer salían con el src `medium` (300×55) y **sin srcset** (en producción algo lo quita) → estirados
  en pantallas 2×/3×. `bk_upload_img()` acepta `bk_size` (tamaño del src; logos `medium_large` 768 px) y repone el srcset
  con `bk_img_add_srcset()` cuando hay `sizes`. Header `sizes` "(min-width: 861px) 190px, 165px". Los originales (1920×355
  WebP, 26 KB) están nítidos.
- **0.18.57 (2026-12-15): pantallas divididas (Windows 683/768/960 px).** Auditoría en producción: en **Línea Curvy** las
  tarjetas medían 63–139 px dentro de celdas de 222–308 px. Causa: Divi imprime `<style class="et-divi-dynamic-css-fallback">`
  (~108 KB, cuando aún no generó el archivo de esa página, p. ej. tras vaciar la caché) con
  `.woocommerce-page ul.products li.product:nth-child(n){width:28.333%|45.25% !important}` entre 480 y 980 px, más
  específico que el `width:auto !important` de cards.css. Arreglo doble: `bk_pages_optimize_html()` quita los `<style>` con
  clase `et-divi-dynamic-css-fallback` / `et-vb-global-data` (Curvy 372 → 264 KB) y cards.css sube la especificidad
  (`.bk-grid__item.bk-grid__item:nth-child(n)`, `li.product.product:nth-child(n)`, + `clear:none`). **Ficha:** dos
  columnas (foto | compra) desde 640 px (antes una sola columna desde 960 px: precio a 1.400 px de alto); una columna
  solo por debajo de 640 px. Verificado sobre producción reemplazando la hoja combinada (`bk-cache/bk-*.css`) con Playwright.
- **0.18.58 (2026-12-22, auditoría SEO + UX, instalada):** rastreo de 228 URL (190 fichas: 0 errores, 0 sin título/descr./H1/Product/
  alt) y `tools/ux-audit.js` (0 errores JS, CLS ≤ 0,004, LCP < 2 s, sin desborde). `includes/pages/seo-cats.php` (filtro
  `bk_seo_prendas`; solo con `category_links` 'filters'): **/linea-x/?prenda=clave** (una prenda válida y ningún otro filtro) ya
  es indexable, con canonical, título ("Jeans plus size para mujer, tallas 14 a 24") y descripción propios; las categorías, que
  algo ajeno manda a /tienda/, van a su equivalente (filtro `wp_redirect` 998: solo corrige el destino, no crea
  redirecciones); `/product_cat-sitemap1.xml` propio con las 14 páginas por prenda (el de SEOPress listaba 27 categorías que
  redirigen). seo.php: fichas de nombre largo → "Nombre · Curvy · REF X" sin marca (12 grupos de títulos repetidos), REF en la
  descripción, descripción en FAQ y políticas, JSON-LD OnlineStore en el inicio. `bk_soft_spaces()`: los &nbsp; pegados desde
  Word cortaban palabras a la mitad en políticas y FAQ. seo.js 22. Entorno local rehecho: instalar `mariadb-server`,
  `BK_MODULES_ALL`, `bk_xmas_mode` off y fotos de relleno; en paginas.js "GTM espera a la primera interacción" es
  intermitente (el cursor de Playwright dispara pointermove) y "srcset" falla con fotos de relleno.
  Video de Navidad (historia 1080×1920) hecho con HTML + Playwright + ffmpeg; fuentes en `docs/video-navidad/`.
- Gestión de tienda (`includes/gestion/`, módulo gestion) en **/gestion-tienda/** (decisión del cliente):
  página independiente (no carga tema/Divi), login requerido, capacidad `bk_gestion` (rol `bk_gestor`
  "Gestor de tienda", también admin y shop_manager; se crea al guardar módulos). La gestora no entra a wp-admin.
  REST `bk/v1/gestion/*` (summary, orders, orders/{id}, products, products/{id}, variations/{id}, settings).
  Campos de pedido configurables en la opción `bk_gestion_fields` (consecutivo, impreso `_bk_impreso` por
  defecto, cédula [lista de claves], adjuntos `archivos_adjuntos`) + detector de claves de los últimos 40
  pedidos (pestaña Ajustes, solo admin). **Nunca meta_query OR con varias claves en HPOS** (JOIN por
  cláusula → explosión combinatoria, colgó la BD con 26 pedidos): usar `bk_g_meta_ids()` (SQL directo
  indexado) + `post__in`/`post__not_in`. Respuestas viejas descartadas por número de secuencia en JS.
- IDs del footer con prefijo `bk-ft-` (antes chocaban con los filtros `bk-f-`).
- SKU → REF (`includes/woo-tweaks.php`): `gettext_woocommerce` + `ngettext_woocommerce`, regex `\bSKU(s?)\b`.
- Carritos abandonados (`includes/abandoned-cart/`, reemplaza woo-save-abandoned-carts):
  tabla `{prefix}bk_abandoned_carts`; captura en checkout vía `?wc-ajax=bk_ac_capture` (casilla de
  autorización Ley 1581 por defecto, o modo aviso); 3 correos con Action Scheduler (grupo `buckler-ac`,
  hook `bk_ac_send` args [id, paso]) a 2/24/48 h; enlace firmado HMAC restaura el carrito en cualquier
  dispositivo y lleva al checkout con UTM; compra → `converted`/`recovered` (+ nota y meta `_bk_ac_recovered`
  en el pedido); pago fallido/cancelado → reactiva los correos pendientes; cupón opcional por paso
  (único, 1 uso, restringido al correo, excluye rebajas); baja con List-Unsubscribe; limpieza diaria
  (retención 60 días); exportar/borrar datos personales. Admin: WooCommerce → Carritos abandonados.
  Plantilla: `templates/emails/abandoned-cart.php` (logo PNG porque Outlook no muestra WebP).
  Ajustes en la opción `bk_ac_settings`. Suite e2e: 21 comprobaciones OK.
- Guía de envío (`includes/gestion/shipping.php`, módulo gestion): en el detalle del pedido, transportadora +
  número de guía → vista previa del correo (iframe) → "Confirmar y enviar". Guarda la meta `_bk_tracking`
  {carrier, number, date, sent_by}, deja nota, opcionalmente pasa a Completado **sin** el correo estándar de
  Woo. Rutas `POST bk/v1/gestion/orders/{id}/shipment` (confirm=false → vista previa) y
  `POST bk/v1/gestion/shipment-sample` (solo admin: vista previa / correo de prueba "[Prueba]").
  Plantilla `templates/emails/order-shipped.php`. Transportadoras en `bk_config('carriers')`; `track` vacío
  (enlace al sitio de la transportadora) hasta tener la URL de rastreo con `{guia}`. La clienta ve la guía en
  Mi cuenta → pedido (`woocommerce_order_details_after_order_table`).
- Editor de productos (`includes/gestion/product-editor.php` + `assets/js/gestion-product.js`, módulo gestion):
  `#productos/nuevo`, `#productos/editar/ID`, `#productos/nuevo?desde=ID` (mismo modelo en la otra línea: REF
  816 ↔ 816 PLUS, prenda equivalente por nombre normalizado, sin fotos ni stock). Producto variable con el
  atributo de la línea (`lines[*].attribute`), una variación por talla (stock gestionado); talla desactivada →
  variación `private` (no se borra). Categorías: línea + prenda; Nuevo = destacado + `linea-nueva` + hija
  (`lines[*].new_child`); rebaja → `sale` + hija equivalente. **Solo se tocan si cambian** (crear, interruptor
  Nuevo, precio): guardar sin cambios no altera nada. La estrella de la lista usa `bk_gp_set_new`.
  Subida propia `POST bk/v1/gestion/media` (la gestora no tiene `upload_files`): jpg/png/webp/mp4 validados por
  contenido; tamaños en WebP (`image_editor_output_format` solo en esa subida); el navegador reduce fotos a
  2400 px. Alt automático con el nombre. El video se guarda en `_bk_video_id` **y** al final de la galería
  (compatible con BodyCommerce mientras siga activo). Descripción: editor básico (negrita/lista), HTML limpio.
- Pruebas locales: `tools/local/setup.sh` → MariaDB + WordPress + **WooCommerce 11.2.1 real** (git del repo
  oficial, sin wordpress.org) + HPOS + checkout clásico + productos/tallas reales. Los correos se guardan
  en `uploads/bk-mails/`. El admin React de Woo no se compila (avisos rojos solo en local).
  Tema local `tools/local/theme-bk-classic` (clásico, imita Divi) para que Woo use plantillas clásicas.
  Suites Playwright en `tools/local/tests/` (shop 25, cards 23, sidecart 16, carritos abandonados 21, gestión 36, envío 27, productos 53, páginas de tienda 13, páginas limpias 100, administrador del menú 34, seguridad 7, seguridad 0.18.38 9, gestión 0.16 61, SEO 18, ronda 0.17 60, ronda 0.17.1 29, ronda 0.17.3/0.17.4 18, pedidos nuevos 10, ronda 0.17.6 11, ronda 0.17.7 32, ronda 0.17.8 18, ronda 0.17.9 17, ronda 0.18.0 36, ronda 0.18.1 31, ronda 0.18.2 12, ronda 0.18.4 16, ronda 0.18.5 9, ronda 0.18.6 18, ronda 0.18.7 23, ronda 0.18.8 19, ronda 0.18.11 7, ronda 0.18.12 9, ronda 0.18.14 7, ronda 0.18.15 7, ronda 0.18.17 13, ronda 0.18.22 22, ronda 0.18.24 8, ronda 0.18.25 13, ronda 0.18.26 15, ronda 0.18.27 25, ronda 0.18.30 32, ronda 0.18.31 23, ronda 0.18.32 21, ronda 0.18.33 31, ronda 0.18.35 14, ronda 0.18.40 20, ronda 0.18.41 9, ronda 0.18.42/43 6, ronda 0.18.46 40, ronda 0.18.47 21, ronda 0.18.50 18, ronda 0.18.51 11, ronda 0.18.52/53 6, ronda 0.18.55 11 = 1191 OK).

## Decisiones del cliente
- 2026-10-14: propuesta de diseño **aprobada**.
- Banners: se mantienen las imágenes ACF con texto dentro (rellenar el alt en la Mediateca).
- Header y footer: los diseña Claude (shortcodes en buckler-core).
- 2026-10-14: snippet SKU→REF entregado; se pidió reemplazar WCDN, SEO propio (quitar SEOPress),
  carritos abandonados (2 h / 24 h / 48 h, cupón por confirmar) y dashboard de pedidos/productos.
- ACF "Archivos Pedidos" (`archivos_adjuntos`, repeater en pedidos) debe mantenerse en el dashboard.
- Dashboard en `/gestion-tienda/`.

## Pendiente del cliente
- ~~Código de los snippets~~ → leídos con UfoWeb Ops el 2026-10-30 (50 de Admin Site Enhancements, copia en
  `snapshots/snippets-2026-10-30/`). Claves: 3057 sesión Woo 50/60 min (carrito se vacía a la hora); 3034 descuenta
  stock en `woocommerce_order_status_pending` (con los recordatorios de 0.18.1 un pendiente retiene unidades hasta 48 h);
  2792 destacado → "Nuevo"; 2472 búsqueda por `_billing_id`/`billing_id` (la gestión ya busca); 2456 `_impreso_status`;
  3879 `_despachado_status`; 2467/2461 cédula y notas en WCDN; 3037 teléfono obligatorio a prioridad 9999 con etiqueta
  "Teléfono" (pisa "Celular") + `woocommerce_form_field_optional_label` vacío (quita "(opcional)"); 2843 fuerza
  is_on_sale si precio < regular (era para YayPricing, ya borrado: marca "Oferta" en productos con campaña de
  descuento); 1296 contador `_conteo_visitas_woo` (escribe meta en cada vista de ficha); 4884 Inventario rápido (admin,
  usa `$product->save()`: compatible). Los snippets de Divi/BodyCommerce/Xootix (slider grid, hover, atributos grid,
  video, ajax páginas, filtros, carrito flotante, paginación, guía tallas en pestaña, slider home) no aparecen en las
  páginas limpias. 2883 "CONSECUTIVO PEDIDOS" es borrador vacío.
- Lista de plugins que se pueden desactivar tras cada fase.
