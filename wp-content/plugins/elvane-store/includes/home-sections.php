<?php
/**
 * Home page sections between the banners and New arrivals, all managed from
 * the admin (Banners → Site settings → Home page, and Products → Categories):
 *
 * - Shop by category: every category with products, its photo, name and count.
 * - Why Elvane: short benefit lines.
 * - Our Story teaser: photo, line and button.
 *
 * An empty heading hides its section.
 *
 * @package ElvaneStore
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Shop by category ---------- */

/**
 * Categories for the home page: those with published products and no
 * sub-category that has products (so Jeans, not Bottom), in the admin's drag
 * order, without the ones ticked "Hide on the home page".
 *
 * @return WP_Term[]
 */
function elvane_home_category_terms() {
	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'orderby'    => 'menu_order',
		'order'      => 'ASC',
	) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$has_children = array();
	foreach ( $terms as $term ) {
		if ( $term->parent ) {
			$has_children[ $term->parent ] = true;
		}
	}
	return array_values( array_filter( $terms, function ( $term ) use ( $has_children ) {
		return empty( $has_children[ $term->term_id ] ) && ! get_term_meta( $term->term_id, 'elvane_home_hide', true );
	} ) );
}

/**
 * Photo for a category card: its own Thumbnail, else the newest product photo
 * in it.
 *
 * @param WP_Term $term Category.
 * @return int Attachment ID or 0.
 */
function elvane_home_category_image( $term ) {
	$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $thumb ) {
		return $thumb;
	}
	$ids = wc_get_products( array(
		'status'     => 'publish',
		'visibility' => 'catalog',
		'category'   => array( $term->slug ),
		'limit'      => 1,
		'orderby'    => 'date',
		'order'      => 'DESC',
		'return'     => 'ids',
	) );
	return $ids ? (int) get_post_thumbnail_id( $ids[0] ) : 0;
}

/**
 * The group (parent category) a home-page category belongs to. A category
 * without a parent (e.g. Exclusives) joins the group its products are also
 * filed under (its shirts are in Top → Shirts), else a group of its own.
 *
 * @param WP_Term $term Category.
 * @return int Parent category ID, or 0.
 */
function elvane_home_category_group( $term ) {
	if ( $term->parent ) {
		return (int) $term->parent;
	}
	$votes = array();
	$ids   = wc_get_products( array( 'status' => 'publish', 'category' => array( $term->slug ), 'limit' => 20, 'return' => 'ids' ) );
	foreach ( $ids as $id ) {
		foreach ( wp_get_post_terms( $id, 'product_cat' ) as $other ) {
			$group = $other->parent ? (int) $other->parent : 0;
			if ( $group && $other->term_id !== $term->term_id ) {
				$votes[ $group ] = ( $votes[ $group ] ?? 0 ) + 1;
			}
		}
	}
	arsort( $votes );
	return $votes ? (int) array_key_first( $votes ) : 0;
}

/**
 * The "Shop by category" section, or '' when hidden or empty: one row per
 * group (Top, Bottom…), each ending with a "Shop all" card. Groups follow the
 * order of Products → Categories; a long row scrolls sideways.
 *
 * @return string
 */
function elvane_home_categories_html() {
	$title = trim( (string) elvane_site( 'cat_title' ) );
	$terms = $title && function_exists( 'wc_get_products' ) ? elvane_home_category_terms() : array();
	if ( ! $terms ) {
		return '';
	}

	$groups = array();
	foreach ( $terms as $term ) {
		$groups[ elvane_home_category_group( $term ) ][] = $term;
	}
	// Groups in the order of their parent category in Products → Categories.
	$order = array_flip( get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'menu_order', 'fields' => 'ids' ) ) );
	uksort( $groups, function ( $a, $b ) use ( $order ) {
		return ( $order[ $a ] ?? PHP_INT_MAX ) <=> ( $order[ $b ] ?? PHP_INT_MAX );
	} );

	$rows = '';
	foreach ( $groups as $group_id => $items ) {
		$parent = $group_id ? get_term( $group_id, 'product_cat' ) : null;
		$cards  = '';
		foreach ( $items as $term ) {
			$image  = elvane_home_category_image( $term );
			$cards .= sprintf(
				'<li class="elvane-cats__item"><a class="elvane-cats__link" href="%s"><span class="elvane-cats__img">%s</span><span class="elvane-cats__name">%s</span><span class="elvane-cats__count">%s</span></a></li>',
				esc_url( get_term_link( $term ) ),
				$image ? wp_get_attachment_image( $image, 'woocommerce_single', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 44vw, 17vw', 'alt' => '' ) ) : '',
				esc_html( $term->name ),
				/* translators: %d: number of products */
				esc_html( sprintf( _n( '%d style', '%d styles', $term->count, 'elvane-store' ), $term->count ) )
			);
		}
		$head = '';
		if ( $parent instanceof WP_Term ) {
			$all    = esc_url( get_term_link( $parent ) );
			/* translators: %s: category name, e.g. Top */
			$label  = esc_html( sprintf( __( 'Shop all %s', 'elvane-store' ), $parent->name ) );
			$cards .= sprintf( '<li class="elvane-cats__item elvane-cats__item--all"><a class="elvane-cats__link" href="%s"><span class="elvane-cats__img"><span class="elvane-cats__all">%s<span aria-hidden="true">→</span></span></span><span class="elvane-cats__name">%s</span><span class="elvane-cats__count">%s</span></a></li>',
				$all, $label, esc_html( $parent->name ),
				/* translators: %d: number of products */
				esc_html( sprintf( _n( '%d style', '%d styles', $parent->count, 'elvane-store' ), $parent->count ) ) );
			$head = sprintf( '<div class="elvane-cats__row-head"><h3 class="elvane-cats__group">%s</h3><span class="elvane-textlink"><a href="%s">%s</a></span></div>', esc_html( $parent->name ), $all, $label );
		}
		$rows .= sprintf(
			'<div class="elvane-cats__row">%s<div class="elvane-cats__rail"><ul class="elvane-cats__list">%s</ul><button type="button" class="elvane-cats__arrow elvane-cats__arrow--prev" aria-label="%s" hidden>←</button><button type="button" class="elvane-cats__arrow elvane-cats__arrow--next" aria-label="%s" hidden>→</button></div></div>',
			$head,
			$cards,
			esc_attr__( 'Previous categories', 'elvane-store' ),
			esc_attr__( 'More categories', 'elvane-store' )
		);
	}

	return sprintf(
		'<section class="elvane-section elvane-cats"><div class="elvane-section__head"><h2 class="elvane-section__title">%s</h2></div>%s</section>',
		esc_html( $title ),
		$rows
	);
}

/**
 * Arrows for category rows that are wider than the screen (computers).
 */
function elvane_home_categories_script() {
	if ( ! is_front_page() ) {
		return;
	}
	?>
	<script>
	document.querySelectorAll( '.elvane-cats__rail' ).forEach( function ( rail ) {
		var list = rail.querySelector( '.elvane-cats__list' );
		var prev = rail.querySelector( '.elvane-cats__arrow--prev' );
		var next = rail.querySelector( '.elvane-cats__arrow--next' );
		var update = function () {
			var max = list.scrollWidth - list.clientWidth;
			prev.hidden = list.scrollLeft < 4;
			next.hidden = max - list.scrollLeft < 4;
		};
		var step = function ( dir ) {
			list.scrollBy( { left: dir * list.clientWidth * 0.8, behavior: 'smooth' } );
		};
		prev.addEventListener( 'click', function () { step( -1 ); } );
		next.addEventListener( 'click', function () { step( 1 ); } );
		list.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	} );
	</script>
	<?php
}
add_action( 'wp_footer', 'elvane_home_categories_script', 30 );

/* ---------- Why Elvane ---------- */

/**
 * The benefit lines ("Title | short text" per line), or ''.
 *
 * @return string
 */
function elvane_home_benefits_html() {
	$items = '';
	foreach ( elvane_site_lines( 'benefits' ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$items .= sprintf(
			'<li class="elvane-benefits__item"><span class="elvane-benefits__title">%s</span>%s</li>',
			esc_html( $parts[0] ),
			! empty( $parts[1] ) ? '<span class="elvane-benefits__text">' . esc_html( $parts[1] ) . '</span>' : ''
		);
	}
	return $items ? '<section class="elvane-section elvane-benefits"><ul class="elvane-benefits__list">' . $items . '</ul></section>' : '';
}

/* ---------- Our Story teaser ---------- */

/**
 * Photo for the teaser: the chosen one, else the first photo on the page it
 * links to.
 *
 * @param string $url Button link.
 * @return int Attachment ID or 0.
 */
function elvane_home_story_image( $url ) {
	$image = (int) elvane_site( 'story_image' );
	if ( $image ) {
		return $image;
	}
	$page_id = $url ? url_to_postid( $url ) : 0;
	if ( ! $page_id ) {
		return 0;
	}
	$thumb = (int) get_post_thumbnail_id( $page_id );
	if ( $thumb ) {
		return $thumb;
	}
	return preg_match( '/wp-image-(\d+)/', (string) get_post_field( 'post_content', $page_id ), $m ) ? (int) $m[1] : 0;
}

/**
 * The teaser section, or '' when its heading is empty.
 *
 * @return string
 */
function elvane_home_story_html() {
	$title = trim( (string) elvane_site( 'story_title' ) );
	if ( ! $title ) {
		return '';
	}
	$url    = trim( (string) elvane_site( 'story_url' ) );
	$url    = $url && 0 === strpos( $url, '/' ) ? home_url( $url ) : $url;
	$button = trim( (string) elvane_site( 'story_button' ) );
	$image  = elvane_home_story_image( $url );
	$text   = elvane_site_lines( 'story_text' );

	return sprintf(
		'<section class="elvane-section elvane-story-teaser%s">%s<div class="elvane-story-teaser__body"><h2 class="elvane-story-teaser__title">%s</h2>%s%s</div></section>',
		$image ? '' : ' elvane-story-teaser--text',
		$image ? '<div class="elvane-story-teaser__img">' . wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 100vw, 50vw' ) ) . '</div>' : '',
		esc_html( $title ),
		$text ? '<p class="elvane-story-teaser__text">' . implode( '<br>', array_map( 'esc_html', $text ) ) . '</p>' : '',
		$button && $url ? sprintf( '<a class="elvane-story-teaser__cta" href="%s">%s</a>', esc_url( $url ), esc_html( $button ) ) : ''
	);
}

/* ---------- Category screen: "Hide on the home page" ---------- */

/**
 * Tick box on the category add form.
 */
function elvane_home_hide_add_field() {
	?>
	<div class="form-field">
		<label><input type="checkbox" name="elvane_home_hide" value="1"> <?php esc_html_e( 'Hide on the home page', 'elvane-store' ); ?></label>
		<p class="description"><?php esc_html_e( 'Leave this category out of "Shop by category" on the home page.', 'elvane-store' ); ?></p>
	</div>
	<?php
}
add_action( 'product_cat_add_form_fields', 'elvane_home_hide_add_field', 30 );

/**
 * Tick box on the category edit form.
 *
 * @param WP_Term $term Category.
 */
function elvane_home_hide_edit_field( $term ) {
	?>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Home page', 'elvane-store' ); ?></th>
		<td>
			<label><input type="checkbox" name="elvane_home_hide" value="1" <?php checked( (bool) get_term_meta( $term->term_id, 'elvane_home_hide', true ) ); ?>> <?php esc_html_e( 'Hide on the home page', 'elvane-store' ); ?></label>
			<p class="description"><?php esc_html_e( 'Leave this category out of "Shop by category". Its photo there is the Thumbnail above, or the newest product photo when no Thumbnail is set.', 'elvane-store' ); ?></p>
		</td>
	</tr>
	<?php
}
add_action( 'product_cat_edit_form_fields', 'elvane_home_hide_edit_field', 30 );

/**
 * Save the tick box. Only from the full add/edit forms (they carry the banner
 * field), so Quick Edit leaves it alone.
 *
 * @param int $term_id Category ID.
 */
function elvane_home_hide_save( $term_id ) {
	if ( ! isset( $_POST['elvane_category_banner'] ) || ! current_user_can( 'manage_product_terms' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- term screens are nonce-checked by WordPress.
		return;
	}
	if ( ! empty( $_POST['elvane_home_hide'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_term_meta( $term_id, 'elvane_home_hide', 1 );
	} else {
		delete_term_meta( $term_id, 'elvane_home_hide' );
	}
}
add_action( 'created_product_cat', 'elvane_home_hide_save' );
add_action( 'edited_product_cat', 'elvane_home_hide_save' );
