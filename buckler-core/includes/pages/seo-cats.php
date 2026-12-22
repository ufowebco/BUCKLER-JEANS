<?php
/**
 * Páginas por prenda para Google (auditoría del 2026-12-22):
 *
 *  - En producción algo (origen fuera de buckler-core) manda TODAS las categorías a /tienda/ y el mapa del sitio de
 *    SEOPress las sigue listando: 27 direcciones que redirigen. Las páginas útiles son /linea-x/?prenda=clave.
 *  - Aquí: esas páginas dejan de ser noindex y tienen canonical, título y descripción propios (solo con una prenda
 *    válida y ningún otro filtro), las categorías redirigen a su página equivalente en vez de a /tienda/, y
 *    /product_cat-sitemap1.xml lista las páginas por prenda.
 *
 * Solo con bk_config( 'category_links' ) = 'filters'. Se apaga con add_filter( 'bk_seo_prendas', '__return_false' ).
 *
 * @package BucklerCore
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_redirect', 'bk_seo_cat_redirect', 998 );
add_action( 'parse_request', 'bk_seo_cat_sitemap', 0 );

/**
 * ¿Activo?
 *
 * @return bool
 */
function bk_seo_prendas_on() {
	return 'filters' === bk_config( 'category_links' ) && (bool) apply_filters( 'bk_seo_prendas', true );
}

/**
 * Página por prenda de la petición actual: /linea-x/?prenda=clave, sin otros filtros. Vacío si no aplica.
 *
 * @return array{slug:string,key:string,name:string,url:string}|array{}
 */
function bk_seo_prenda_page() {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( ! bk_seo_prendas_on() || ! is_page() || empty( $_GET['prenda'] ) || ! is_string( $_GET['prenda'] ) ) {
		return array();
	}
	foreach ( array_diff( BK_SHOP_PARAMS, array( 'prenda' ) ) as $p ) {
		if ( isset( $_GET[ $p ] ) && '' !== $_GET[ $p ] ) {
			return array();
		}
	}
	$key  = sanitize_text_field( wp_unslash( $_GET['prenda'] ) );
	$path = trailingslashit( (string) wp_parse_url( get_permalink( get_queried_object_id() ), PHP_URL_PATH ) );
	// phpcs:enable
	foreach ( (array) bk_config( 'lines' ) as $slug => $l ) {
		if ( ! empty( $l['page'] ) && trailingslashit( $l['page'] ) === $path ) {
			foreach ( bk_child_cats_raw( $slug ) as $c ) {
				if ( $c['key'] === $key ) {
					return array( 'slug' => $slug, 'key' => $key, 'name' => $c['name'], 'url' => add_query_arg( 'prenda', $key, bk_url( $l['page'] ) ) );
				}
			}
		}
	}
	return array();
}

/**
 * Página equivalente a una categoría de producto.
 *
 * @param WP_Term $t Categoría.
 * @return string URL ('' = sin equivalente).
 */
function bk_seo_cat_target( $t ) {
	$anc   = get_ancestors( $t->term_id, 'product_cat', 'taxonomy' );
	$root  = $anc ? get_term( (int) end( $anc ), 'product_cat' ) : $t;
	$lines = (array) bk_config( 'lines' );
	if ( ! $root instanceof WP_Term ) {
		return '';
	}
	if ( ! empty( $lines[ $root->slug ]['page'] ) ) {
		$url = bk_url( $lines[ $root->slug ]['page'] );
		return $t->parent ? add_query_arg( 'prenda', bk_prenda_key( $t->name ), $url ) : $url;
	}
	if ( bk_config( 'sale_cat' ) === $root->slug ) {
		return bk_url( (string) bk_config( 'sale_page' ) );
	}
	return bk_config( 'new_cat' ) === $root->slug ? bk_new_url() : '';
}

/**
 * Corrige el destino cuando algo redirige una categoría a la tienda. No crea redirecciones nuevas.
 *
 * @param string $location Destino.
 * @return string
 */
function bk_seo_cat_redirect( $location ) {
	if ( is_admin() || ! did_action( 'init' ) || ! bk_seo_prendas_on() || ! function_exists( 'wc_get_page_permalink' ) ) {
		return $location;
	}
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
	$base = trim( (string) ( wc_get_permalink_structure()['category_rewrite_slug'] ?? '' ), '/' );
	$shop = untrailingslashit( (string) wp_parse_url( wc_get_page_permalink( 'shop' ), PHP_URL_PATH ) );
	if ( ! $base || 0 !== strpos( ltrim( $path, '/' ), $base . '/' ) || untrailingslashit( (string) wp_parse_url( $location, PHP_URL_PATH ) ) !== $shop ) {
		return $location;
	}
	$t   = get_term_by( 'slug', sanitize_title( basename( untrailingslashit( $path ) ) ), 'product_cat' );
	$url = $t ? bk_seo_cat_target( $t ) : '';
	return $url ? $url : $location;
}

/**
 * Mapa del sitio de categorías → páginas por prenda con productos (misma dirección que usa SEOPress).
 *
 * @param WP $wp Petición.
 */
function bk_seo_cat_sitemap( $wp ) {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
	if ( '/product_cat-sitemap1.xml' !== $path || ! bk_seo_prendas_on() ) {
		return;
	}
	$urls = array();
	foreach ( (array) bk_config( 'lines' ) as $slug => $l ) {
		foreach ( empty( $l['page'] ) ? array() : bk_child_cats_raw( $slug ) as $c ) {
			$urls[] = add_query_arg( 'prenda', $c['key'], bk_url( $l['page'] ) );
		}
	}
	if ( ! $urls ) {
		return;
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ( array_unique( $urls ) as $u ) {
		echo '<url><loc>' . esc_xml( esc_url_raw( $u ) ) . "</loc></url>\n";
	}
	echo '</urlset>';
	exit;
}

/**
 * Organización (nombre, logo, contacto) para el inicio. Solo datos de bk_config().
 *
 * @return array
 */
function bk_seo_org_schema() {
	return array_filter(
		array(
			'@context'     => 'https://schema.org',
			'@type'        => 'OnlineStore',
			'@id'          => home_url( '/#organization' ),
			'name'         => bk_seo_brand(),
			'legalName'    => (string) bk_config( 'company' ),
			'url'          => home_url( '/' ),
			'logo'         => home_url( (string) bk_config( 'logo_dark' ) ),
			'sameAs'       => bk_config( 'instagram' ) ? array( 'https://www.instagram.com/' . bk_config( 'instagram' ) . '/' ) : array(),
			'contactPoint' => array(
				'@type'             => 'ContactPoint',
				'contactType'       => 'customer service',
				'telephone'         => '+' . bk_config( 'whatsapp' ),
				'areaServed'        => 'CO',
				'availableLanguage' => 'es',
			),
		)
	);
}
