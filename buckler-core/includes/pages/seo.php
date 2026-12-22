<?php
/**
 * SEO de las páginas limpias (módulo pages): corrige en el HTML final lo que hoy sale mal desde SEOPress,
 * sin depender de su configuración. Revisión del 2026-10-15 (Gestión → SEO y ADS → SEO técnico):
 *
 *  1. Ficha sin datos estructurados de producto (solo BreadcrumbList) → JSON-LD Product propio
 *     (solo si la página no trae ya uno: nunca se duplica).
 *  2. Tienda con título "Tienda -" y sin descripción → títulos y descripciones propios para la tienda,
 *     las líneas, ¡Sale!, Lo nuevo, categorías y búsqueda.
 *  3. Ficha: "REF: 9912 - CHAQUETA DAMA - Buckler Jenas by Denimblue" → "Chaqueta dama · Línea Curvy · REF 9912 |
 *     Buckler Jeans"; descripciones de ≤ 155 caracteres.
 *  4. Inicio sin imagen para redes (og:image) → primer banner del inicio (o el logo).
 *
 * Respeta lo que se escribió a mano: si un producto, página o categoría tiene título o descripción propios en
 * SEOPress, se conservan (la descripción solo se recorta). Se apaga con add_filter( 'bk_seo_enabled', '__return_false' ).
 * Filtros: bk_seo_title, bk_seo_description, bk_seo_product_schema.
 *
 * @package BucklerCore
 */

defined( 'ABSPATH' ) || exit;

const BK_SEO_MAX_DESC = 155;

/**
 * Nombre de la marca para los títulos (no el del sitio: hoy tiene la errata "Jenas").
 *
 * @return string
 */
function bk_seo_brand() {
	return (string) bk_config( 'brand' );
}

/**
 * Recorta en una palabra completa, sin cortar a mitad.
 *
 * @param string $text Texto.
 * @param int    $max  Máximo de caracteres.
 * @return string
 */
function bk_seo_trim( $text, $max = BK_SEO_MAX_DESC ) {
	$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max - 1 );
	$sp  = mb_strrpos( $cut, ' ' );
	$cut = false !== $sp && $sp > $max * 0.6 ? mb_substr( $cut, 0, $sp ) : $cut;
	return rtrim( $cut, " ,.;:-–·" ) . '…';
}

/**
 * Descripción que termina limpia: la frase principal + el mensaje de compra más largo que quepa.
 *
 * @param string $main Frase principal.
 * @return string
 */
function bk_seo_desc( $main ) {
	$main = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $main ) ) );
	foreach ( array( 'Envíos gratis a todo el país y paga en 3 cuotas sin interés con Addi.', 'Envíos gratis a todo el país.', '' ) as $perk ) {
		$text = trim( $main . ' ' . $perk );
		if ( mb_strlen( $text ) <= BK_SEO_MAX_DESC ) {
			return $text;
		}
	}
	return bk_seo_trim( $main );
}

/**
 * Título / descripción escritos a mano en SEOPress para un post o término.
 *
 * @param string          $what  title|desc.
 * @param int|WP_Term|null $obj  Post ID o término.
 * @return string
 */
function bk_seo_manual( $what, $obj ) {
	$key = 'title' === $what ? '_seopress_titles_title' : '_seopress_titles_desc';
	if ( $obj instanceof WP_Term ) {
		return trim( (string) get_term_meta( $obj->term_id, $key, true ) );
	}
	return $obj ? trim( (string) get_post_meta( (int) $obj, $key, true ) ) : '';
}

/**
 * Título y descripción de la ruta actual. Vacío = no se toca.
 *
 * @param string $route Ruta de buckler-core.
 * @return array{title:string,desc:string,image:string,keep_title:bool,keep_desc:bool}
 */
function bk_seo_meta( $route ) {
	$brand = bk_seo_brand();
	$lines = (array) bk_config( 'lines' );
	$out   = array( 'title' => '', 'desc' => '', 'image' => '', 'keep_title' => false, 'keep_desc' => false );

	if ( 'product' === $route && is_singular( 'product' ) ) {
		$p = wc_get_product( get_queried_object_id() );
		if ( ! $p ) {
			return $out;
		}
		$line  = bk_product_line( $p->get_id() );
		$name  = bk_nice_label( $p->get_name() );
		$sku   = trim( (string) $p->get_sku() );
		$parts = array_filter( array( $name, $line ? $line['label'] : '' ) );
		$title = implode( ' · ', $parts );
		if ( $sku && mb_strlen( $title . ' · REF ' . $sku . ' | ' . $brand ) <= 70 ) {
			$title .= ' · REF ' . $sku . ' | ' . $brand;
		} elseif ( $sku ) {
			// Nombre largo: la REF en lugar de la marca. Sin ella, los modelos con el mismo nombre repetían título.
			$tail  = ( $line ? ' · ' . trim( str_replace( 'Línea', '', $line['label'] ) ) : '' ) . ' · REF ' . $sku;
			$title = bk_seo_trim( $name, max( 25, 70 - mb_strlen( $tail ) ) ) . $tail;
		} else {
			$title .= ' | ' . $brand;
		}
		$out['title']      = $title;
		$out['keep_title'] = '' !== bk_seo_manual( 'title', $p->get_id() );
		$manual            = bk_seo_manual( 'desc', $p->get_id() );
		if ( '' !== $manual ) {
			$out['desc'] = bk_seo_trim( $manual );
		} else {
			$sizes = $line ? ( $lines[ $line['slug'] ]['sizes'] ?? '' ) : '';
			$intro = $name . ( $sku ? ' (REF ' . $sku . ')' : '' ) . ( $line ? ' de la ' . $line['label'] : '' ) . ( $sizes ? ', ' . mb_strtolower( $sizes ) : '' ) . '. ';
			$body  = $p->get_short_description() ? $p->get_short_description() : $p->get_description();
			$body        = trim( wp_strip_all_tags( $body ) );
			$out['desc'] = '' !== $body ? bk_seo_trim( $intro . $body ) : bk_seo_desc( $intro );
		}
		return $out;
	}

	if ( 'shop' === $route ) {
		$prenda = isset( $_GET['prenda'] ) ? sanitize_title( wp_unslash( $_GET['prenda'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( is_search() ) {
			/* translators: %s: búsqueda */
			$out['title'] = sprintf( __( 'Resultados para "%s"', 'buckler-core' ), get_search_query( false ) ) . ' | ' . $brand;
			$out['desc']  = bk_seo_desc( sprintf( 'Prendas en denim para mujer que coinciden con "%s".', get_search_query( false ) ) );
			return $out;
		}
		if ( is_product_category() ) {
			$t     = get_queried_object();
			$anc   = get_ancestors( $t->term_id, 'product_cat' );
			$root  = $anc ? get_term( (int) end( $anc ), 'product_cat' ) : $t;
			$line  = $root && isset( $lines[ $root->slug ] ) ? $lines[ $root->slug ] : null;
			$label = isset( $lines[ $t->slug ] ) ? $lines[ $t->slug ]['label'] : bk_nice_label( $t->name );
			$out['title']      = $label . ( $line && $t->parent ? ' · ' . $line['label'] : '' ) . ' para mujer | ' . $brand;
			$out['keep_title'] = '' !== bk_seo_manual( 'title', $t );
			$manual            = bk_seo_manual( 'desc', $t );
			$term_desc         = trim( wp_strip_all_tags( term_description( $t ) ) );
			$out['desc']       = $manual || $term_desc ? bk_seo_trim( $manual ? $manual : $term_desc ) : bk_seo_desc( sprintf( '%s para mujer%s, en denim colombiano.', $label, $line && $t->parent ? ' de la ' . $line['label'] . ' (' . mb_strtolower( $line['sizes'] ) . ')' : '' ) );
			return $out;
		}
		if ( ! empty( $_GET['nuevo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$out['title'] = 'Lo nuevo en jeans y denim para mujer | ' . $brand;
			$out['desc']  = bk_seo_desc( 'Lo último de Buckler Jeans: jeans, faldas y chaquetas en denim para mujer, en Línea Slim y Curvy.' );
			return $out;
		}
		$page_id = is_page() ? get_queried_object_id() : (int) wc_get_page_id( 'shop' );
		$path    = $page_id ? trailingslashit( (string) wp_parse_url( get_permalink( $page_id ), PHP_URL_PATH ) ) : '';
		$out['keep_title'] = '' !== bk_seo_manual( 'title', $page_id );
		$manual            = bk_seo_manual( 'desc', $page_id );
		foreach ( $lines as $slug => $l ) {
			if ( empty( $l['page'] ) || trailingslashit( $l['page'] ) !== $path ) {
				continue;
			}
			$curvy = false !== strpos( $slug, 'curvy' );
			$name  = '';
			if ( $prenda ) {
				$root = get_term_by( 'slug', $slug, 'product_cat' );
				foreach ( $root ? (array) get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $root->term_id, 'hide_empty' => false ) ) : array() as $c ) {
					if ( bk_prenda_key( $c->name ) === $prenda ) {
						$name = bk_nice_label( $c->name );
						break;
					}
				}
			}
			if ( $name ) { // Página por prenda: lo escrito a mano en SEOPress es de la línea, no de la prenda.
				$out['keep_title'] = false;
				$manual            = '';
				$noun              = $name . ( $curvy ? ' plus size' : '' ) . ' para mujer, ' . mb_strtolower( $l['sizes'] );
				$out['title']      = $noun . ' | ' . $brand;
				$out['desc']       = bk_seo_desc( $noun . ', de la ' . $l['label'] . '.' );
				return $out;
			}
			$what          = $name ? $name : ( $curvy ? 'Jeans plus size' : 'Jeans y denim' );
			$out['title']  = $l['label'] . ': ' . mb_strtolower( $what ) . ' para mujer, ' . mb_strtolower( $l['sizes'] ) . ' | ' . $brand;
			if ( mb_strlen( $out['title'] ) > 70 ) {
				$out['title'] = $l['label'] . ': ' . mb_strtolower( $what ) . ', ' . mb_strtolower( $l['sizes'] ) . ' | ' . $brand;
			}
			$out['desc']   = $manual ? bk_seo_trim( $manual ) : bk_seo_desc(
				sprintf(
					'%s: %s para mujer, %s.',
					$l['label'],
					$name ? mb_strtolower( $name ) : ( $curvy ? 'jeans, faldas y chaquetas plus size' : 'jeans, faldas y chaquetas en denim' ),
					mb_strtolower( $l['sizes'] )
				)
			);
			return $out;
		}
		$sale = (string) bk_config( 'sale_page' );
		if ( $sale && trailingslashit( $sale ) === $path ) {
			$out['title'] = '¡Sale! Jeans y denim para mujer en oferta | ' . $brand;
			$out['desc']  = $manual ? bk_seo_trim( $manual ) : bk_seo_desc( 'Jeans, faldas y chaquetas en denim para mujer con descuento, en Línea Slim (6 a 12) y Curvy (14 a 24).' );
			return $out;
		}
		$out['title'] = 'Tienda de jeans y ropa en denim para mujer | ' . $brand;
		$out['desc']  = $manual ? bk_seo_trim( $manual ) : bk_seo_desc( 'Jeans, faldas, sets y chaquetas en denim para mujer: Línea Slim (tallas 6 a 12) y Línea Curvy (14 a 24).' );
		return $out;
	}

	if ( 'faq' === $route || 'policy' === $route ) {
		$id     = get_queried_object_id();
		$manual = bk_seo_manual( 'desc', $id );
		$post   = get_post( $id );
		if ( $manual ) {
			$out['desc'] = bk_seo_trim( $manual );
		} elseif ( 'faq' === $route ) {
			$out['desc'] = 'Resolvemos tus dudas sobre tallas, envíos, medios de pago y cambios en ' . $brand . ', moda en denim para mujer.';
		} elseif ( $post ) {
			$out['desc'] = bk_seo_trim( bk_soft_spaces( get_the_title( $post ) ) . ' de ' . $brand . '. ' . bk_policy_text( $post ) );
		}
		return $out;
	}

	if ( 'home' === $route ) {
		$out['image'] = bk_seo_home_image();
	}
	return $out;
}

/**
 * Imagen para redes del inicio: primer banner (versión PC) → banner de línea → logo.
 *
 * @return string
 */
function bk_seo_home_image() {
	$rows = function_exists( 'bk_option_field' ) ? bk_option_field( 'banners_pagina_inicio' ) : null;
	$id   = 0;
	if ( is_array( $rows ) && $rows ) {
		$map = bk_hero_subfield_map();
		$row = reset( $rows );
		$id  = bk_image_id( $row[ $map['pc'] ] ?? ( $row[ $map['mo'] ] ?? null ) );
	}
	if ( ! $id && function_exists( 'bk_option_field' ) ) {
		$id = bk_image_id( bk_option_field( 'linea_slim_pc' ) );
	}
	if ( $id ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( $src ) {
			return (string) $src[0];
		}
	}
	$logo = (string) bk_config( 'logo_dark' );
	return $logo ? home_url( $logo ) : '';
}

/**
 * JSON-LD Product de la ficha (precio, REF, disponibilidad, marca, fotos, envío gratis).
 * Sin calificaciones: las reseñas de Google son de la tienda, no del producto (Google no permite mezclarlas).
 *
 * @param WC_Product $p Producto.
 * @return array
 */
function bk_seo_product_schema( $p ) {
	$brand = bk_seo_brand();
	$line  = bk_product_line( $p->get_id() );
	$imgs  = array();
	foreach ( array_slice( array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ), 'wp_attachment_is_image' ), 0, 6 ) as $id ) {
		$u = wp_get_attachment_image_url( $id, 'woocommerce_single' );
		if ( $u ) {
			$imgs[] = $u;
		}
	}
	$currency = get_woocommerce_currency();
	$cfg      = bk_seo_merchant_cfg();
	$sku      = bk_seo_sku( $p->get_sku() );
	$sale     = bk_seo_is_sale( $p );
	// Todas las tallas (también las agotadas: con "Ocultar agotados" get_visible_children() las quitaba y los 34
	// productos agotados quedaban sin precio → Search Console: "Debe especificarse offers"). Precio = el vigente o,
	// si la talla no tiene, el normal.
	$offers   = array();
	$children = $p->is_type( 'variable' ) ? $p->get_children() : array( $p->get_id() );
	foreach ( array_slice( $children, 0, 20 ) as $cid ) {
		$v = $cid === $p->get_id() ? $p : wc_get_product( $cid );
		if ( ! $v || ( $v->get_id() !== $p->get_id() && ! in_array( $v->get_status(), array( 'publish', 'private' ), true ) ) || 'private' === $v->get_status() ) {
			continue;
		}
		$price = '' !== (string) $v->get_price() ? (float) $v->get_price() : (float) $v->get_regular_price();
		if ( $price <= 0 ) {
			continue;
		}
		$size     = $v->get_id() !== $p->get_id() ? implode( ' ', array_filter( array_map( 'strval', $v->get_attributes() ) ) ) : '';
		$offers[] = array_filter(
			array(
				'@type'                   => 'Offer',
				'url'                     => $p->get_permalink(),
				'sku'                     => $sku && $size ? bk_seo_sku( $sku . '-' . $size ) : $sku,
				'name'                    => $size ? 'Talla ' . $size : '',
				'price'                   => wc_format_decimal( $price, wc_get_price_decimals() ),
				'priceCurrency'           => $currency,
				'availability'            => $v->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'itemCondition'           => 'https://schema.org/NewCondition',
				'priceValidUntil'         => $v->is_on_sale() && $v->get_date_on_sale_to() ? $v->get_date_on_sale_to()->date( 'Y-m-d' ) : '',
				'shippingDetails'         => bk_seo_shipping_details( $currency, $cfg ),
				'hasMerchantReturnPolicy' => bk_seo_return_policy( $sale, $cfg ),
				'seller'                  => array( '@type' => 'Organization', 'name' => $brand, 'url' => home_url( '/' ) ),
			)
		);
	}
	if ( ! $offers ) {
		return array(); // Sin ningún precio no se publica el producto (sería un error crítico para Google).
	}
	$desc = wp_strip_all_tags( $p->get_short_description() ? $p->get_short_description() : $p->get_description() );
	$data = array_filter(
		array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'@id'         => $p->get_permalink() . '#product',
			'name'        => bk_nice_label( $p->get_name() ) . ( $line ? ' · ' . $line['label'] : '' ),
			'url'         => $p->get_permalink(),
			'sku'         => $sku,
			'mpn'         => $sku,
			'image'       => $imgs,
			'description' => bk_seo_trim( $desc, 500 ),
			'brand'       => array( '@type' => 'Brand', 'name' => $brand ),
			'category'    => $line ? 'Ropa de mujer > ' . $line['label'] : 'Ropa de mujer',
			'audience'    => array( '@type' => 'PeopleAudience', 'suggestedGender' => 'female' ),
			'offers'      => 1 === count( $offers ) ? $offers[0] : $offers,
		)
	);
	return (array) apply_filters( 'bk_seo_product_schema', $data, $p );
}

/**
 * Datos de envío y cambios para Google (Fichas de comerciantes). Tomados de las políticas publicadas en
 * buckler.com.co (2026-10-16): envío gratis en toda Colombia, San Andrés incluido (confirmado por el cliente; la
 * política publicada aún dice $35.900; a Providencia no se envía), entrega 3–4 días hábiles en
 * ciudades principales y 5–7 en el resto del país tras el despacho; cambios en 30 días desde la entrega, envío del
 * cambio a cargo de la clienta; prendas de ¡Sale! sin cambio. bk_config('merchant') lo puede ajustar.
 *
 * @return array
 */
function bk_seo_merchant_cfg() {
	return array_merge(
		array(
			'handling'      => array( 0, 2 ), // Días hábiles para preparar y despachar después del pago.
			'transit'       => array( 3, 7 ), // Días hábiles de la transportadora.
			'business_days' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ),
			'paid_regions'  => array(), // Regiones con costo: código ISO 3166-2 sin "CO-" => valor (hoy ninguna).
			'return_days'   => 30,
			'return_fees'   => 'https://schema.org/ReturnFeesCustomerResponsibility',
			'refund_type'   => 'https://schema.org/ExchangeRefund',
		),
		(array) bk_config( 'merchant' )
	);
}

/**
 * Envío: Colombia gratis (+ regiones con costo) con tiempos de preparación y entrega.
 *
 * @param string $currency Moneda.
 * @param array  $cfg      bk_seo_merchant_cfg().
 * @return array
 */
function bk_seo_shipping_details( $currency, $cfg ) {
	$time = array(
		'@type'        => 'ShippingDeliveryTime',
		'handlingTime' => array( '@type' => 'QuantitativeValue', 'minValue' => (int) $cfg['handling'][0], 'maxValue' => (int) $cfg['handling'][1], 'unitCode' => 'DAY' ),
		'transitTime'  => array( '@type' => 'QuantitativeValue', 'minValue' => (int) $cfg['transit'][0], 'maxValue' => (int) $cfg['transit'][1], 'unitCode' => 'DAY' ),
		'businessDays' => array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_map( static fn( $d ) => 'https://schema.org/' . $d, (array) $cfg['business_days'] ) ),
	);
	$out  = array(
		array(
			'@type'               => 'OfferShippingDetails',
			'shippingRate'        => array( '@type' => 'MonetaryAmount', 'value' => 0, 'currency' => $currency ),
			'shippingDestination' => array( '@type' => 'DefinedRegion', 'addressCountry' => 'CO' ),
			'deliveryTime'        => $time,
		),
	);
	foreach ( (array) $cfg['paid_regions'] as $region => $rate ) {
		$out[] = array(
			'@type'               => 'OfferShippingDetails',
			'shippingRate'        => array( '@type' => 'MonetaryAmount', 'value' => (float) $rate, 'currency' => $currency ),
			'shippingDestination' => array( '@type' => 'DefinedRegion', 'addressCountry' => 'CO', 'addressRegion' => (string) $region ),
			'deliveryTime'        => $time,
		);
	}
	return 1 === count( $out ) ? $out[0] : $out;
}

/**
 * Política de cambios (las prendas de ¡Sale! no tienen cambio).
 *
 * @param bool  $sale Prenda de ¡Sale!.
 * @param array $cfg  bk_seo_merchant_cfg().
 * @return array
 */
function bk_seo_return_policy( $sale, $cfg ) {
	if ( $sale ) {
		return array( '@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'CO', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted' );
	}
	return array(
		'@type'                => 'MerchantReturnPolicy',
		'applicableCountry'    => 'CO',
		'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
		'merchantReturnDays'   => (int) $cfg['return_days'],
		'returnMethod'         => 'https://schema.org/ReturnByMail',
		'returnFees'           => $cfg['return_fees'],
		'refundType'           => $cfg['refund_type'],
	);
}

/**
 * ¿Prenda de ¡Sale!? (categoría de ¡Sale! o alguna talla con precio rebajado propio).
 *
 * @param WC_Product $p Producto.
 * @return bool
 */
function bk_seo_is_sale( $p ) {
	if ( function_exists( 'bk_disc_is_sale' ) ) {
		return bk_disc_is_sale( $p );
	}
	$cat = get_term_by( 'slug', (string) bk_config( 'sale_cat' ), 'product_cat' );
	return ( $cat && has_term( $cat->term_id, 'product_cat', $p->get_id() ) ) || $p->is_on_sale( 'edit' );
}

/**
 * REF como SKU válido para Google: sin tildes ni espacios ("9890 Café Plus" → "9890-CAFE-PLUS"). La REF que ve la
 * clienta en la ficha no cambia.
 *
 * @param string $sku REF.
 * @return string
 */
function bk_seo_sku( $sku ) {
	$s = strtoupper( remove_accents( trim( (string) $sku ) ) );
	$s = preg_replace( '/[^A-Z0-9]+/', '-', $s );
	return substr( trim( (string) $s, '-' ), 0, 50 );
}

/**
 * Reemplaza o inserta una etiqueta <meta> en el <head>.
 *
 * @param string $head  HTML del head.
 * @param string $attr  name|property.
 * @param string $key   Nombre.
 * @param string $value Contenido.
 * @param bool   $only_missing Solo si no existe.
 * @return string
 */
function bk_seo_set_meta( $head, $attr, $key, $value, $only_missing = false ) {
	$tag = '<meta ' . $attr . '="' . esc_attr( $key ) . '" content="' . esc_attr( $value ) . '">';
	$re  = '#<meta\b[^>]*\b' . $attr . '=(["\'])' . preg_quote( $key, '#' ) . '\1[^>]*>\s*#i';
	if ( preg_match( $re, $head ) ) {
		return $only_missing ? $head : (string) preg_replace_callback( $re, static fn() => $tag . "\n", $head, 1 );
	}
	return (string) preg_replace_callback( '#</title>#i', static fn() => "</title>\n" . $tag, $head, 1 );
}

/**
 * Aplica el SEO al documento completo.
 *
 * @param string $html  Documento.
 * @param string $route Ruta.
 * @return string
 */
function bk_seo_apply( $html, $route ) {
	if ( ! apply_filters( 'bk_seo_enabled', true ) || ! $html || ! preg_match( '#^(.*?</head>)#is', $html, $hm ) ) {
		return $html;
	}
	$head = $hm[1];
	$orig = $head;
	$m    = bk_seo_meta( $route );
	$m['title'] = (string) apply_filters( 'bk_seo_title', $m['title'], $route );
	$m['desc']  = (string) apply_filters( 'bk_seo_description', $m['desc'], $route );

	// Errata del nombre del sitio ("Buckler Jenas") en títulos y og:site_name mientras se corrige en Ajustes → Generales.
	$head = str_replace( array( 'Buckler Jenas', 'Buckler jenas' ), 'Buckler Jeans', $head );

	// Un título "a mano" de SEOPress que sale roto (p. ej. "Tienda -": variables vacías) no se respeta.
	$current = preg_match( '#<title\b[^>]*>(.*?)</title>#is', $head, $tm ) ? trim( html_entity_decode( wp_strip_all_tags( $tm[1] ), ENT_QUOTES, 'UTF-8' ) ) : '';
	$broken  = mb_strlen( $current ) < 15 || (bool) preg_match( '/[-|–·:]\s*$|%%/u', $current );
	if ( $m['title'] && ( ! $m['keep_title'] || $broken ) ) {
		$t    = esc_html( $m['title'] );
		$head = preg_match( '#<title\b[^>]*>.*?</title>#is', $head )
			? (string) preg_replace_callback( '#<title\b[^>]*>.*?</title>#is', static fn() => '<title>' . $t . '</title>', $head, 1 )
			: (string) preg_replace_callback( '#</head>#i', static fn() => '<title>' . $t . "</title>\n</head>", $head, 1 );
		$head = bk_seo_set_meta( $head, 'property', 'og:title', $m['title'] );
		$head = bk_seo_set_meta( $head, 'name', 'twitter:title', $m['title'], true );
	}
	// Página por prenda: canonical propio (SEOPress pone el de la línea).
	$prenda = 'shop' === $route ? bk_seo_prenda_page() : array();
	if ( $prenda ) {
		$tag  = '<link rel="canonical" href="' . esc_url( $prenda['url'] ) . '">';
		$re   = '#<link\b[^>]*\brel=(["\'])canonical\1[^>]*>#i';
		$head = (string) preg_replace_callback( preg_match( $re, $head ) ? $re : '#</head>#i', static fn( $x ) => $tag . ( '</head>' === strtolower( $x[0] ) ? "\n</head>" : '' ), $head, 1 );
		$head = bk_seo_set_meta( $head, 'property', 'og:url', $prenda['url'] );
	}
	if ( 'home' === $route && ! preg_match( '#"@type"\s*:\s*"(Organization|OnlineStore|ClothingStore)"#', $html ) ) {
		$json = wp_json_encode( bk_seo_org_schema(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
		$head = (string) preg_replace_callback( '#</head>#i', static fn() => '<script type="application/ld+json" id="bk-org-schema">' . $json . "</script>\n</head>", $head, 1 );
	}
	if ( $m['desc'] ) {
		$head = bk_seo_set_meta( $head, 'name', 'description', $m['desc'] );
		$head = bk_seo_set_meta( $head, 'property', 'og:description', $m['desc'] );
	}
	if ( $m['image'] && ! preg_match( '#property=(["\'])og:image\1#i', $head ) ) {
		$head = bk_seo_set_meta( $head, 'property', 'og:image', $m['image'] );
		$head = bk_seo_set_meta( $head, 'name', 'twitter:card', 'summary_large_image', true );
	}
	if ( 'product' === $route && is_singular( 'product' ) && ! preg_match( '#"@type"\s*:\s*"Product"#', $html ) ) {
		$p = wc_get_product( get_queried_object_id() );
		$ld = $p ? bk_seo_product_schema( $p ) : array();
		if ( $ld ) {
			$json = wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
			$head = (string) preg_replace_callback( '#</head>#i', static fn() => '<script type="application/ld+json" id="bk-product-schema">' . $json . "</script>\n</head>", $head, 1 );
		}
	}
	return $head === $orig ? $html : $head . substr( $html, strlen( $orig ) );
}
