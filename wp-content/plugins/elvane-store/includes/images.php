<?php
/**
 * Product card photos: load only what the customer sees.
 *
 * The theme's card gallery (Vamtam "products gallery in loop") prints every
 * gallery photo of every product as a swipe slide. Without lazy loading a
 * phone downloads them all with the page: about 40 photos and 17 MB on a
 * product page with related products. Here every card slide after the first
 * loads only when it is about to be shown (swiped to, or scrolled near), and
 * so do cards below the first row.
 *
 * @package Elvane
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lazy-load the extra slides of each product card's gallery.
 *
 * @param array $attr Image attributes.
 * @return array
 */
function elvane_lazy_card_gallery( $attr ) {
	static $seen = array();
	if ( is_admin() || empty( $attr['class'] ) || false === strpos( $attr['class'], 'vamtam-gallery-img' ) ) {
		return $attr;
	}
	global $product;
	$key = $product ? $product->get_id() : 0;
	$seen[ $key ] = isset( $seen[ $key ] ) ? $seen[ $key ] + 1 : 1;
	// The first photo of the first 4 cards (the first row) loads right away.
	$card = array_search( $key, array_keys( $seen ), true ) + 1;
	if ( $seen[ $key ] > 1 || $card > 4 ) {
		$attr['loading'] = 'lazy';
		unset( $attr['fetchpriority'] );
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'elvane_lazy_card_gallery', 20 );

/**
 * Zoom and lightbox on the product page: the "large" copy (at most
 * 1024 px) instead of the uploaded original, which is often a 1.5–2 MB PNG.
 * The product gallery loaded one original per photo up front.
 *
 * @return string
 */
function elvane_gallery_zoom_size() {
	return 'large';
}
add_filter( 'woocommerce_gallery_full_size', 'elvane_gallery_zoom_size' );

/**
 * Resized copies of PNG and JPEG uploads are saved as WebP: a 600 × 900
 * product photo goes from about 500 KB (PNG) to about 40–60 KB. The uploaded
 * original is kept as it is. Existing photos get WebP copies with
 * `wp media regenerate --skip-delete` (see ops/server/README-performance.md).
 *
 * @param array $formats Source mime type => output mime type.
 * @return array
 */
function elvane_webp_copies( $formats ) {
	if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		$formats['image/png']  = 'image/webp';
		$formats['image/jpeg'] = 'image/webp';
	}
	return $formats;
}
add_filter( 'image_editor_output_format', 'elvane_webp_copies' );
