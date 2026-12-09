<?php
/**
 * Guest page cache (nginx fastcgi_cache): clear it whenever shop content
 * changes, so visitors never see an old price, stock level or banner.
 *
 * The cache itself is set up on the server (nginx conf.d/elvane-performance.conf)
 * and only serves visitors who are not logged in and have an empty bag. Pages
 * also expire on their own after 30 minutes.
 *
 * @package Elvane_Store
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'ELVANE_PAGE_CACHE_DIR' ) ) {
	define( 'ELVANE_PAGE_CACHE_DIR', '/var/cache/nginx/elvane' );
}

/** Ask for the cache to be cleared once, at the end of this request. */
function elvane_page_cache_flush_later() {
	static $queued = false;
	if ( ! $queued ) {
		$queued = true;
		add_action( 'shutdown', 'elvane_page_cache_flush' );
	}
}

/** Delete every cached page. Returns the number of files removed. */
function elvane_page_cache_flush() {
	$dir = ELVANE_PAGE_CACHE_DIR;
	if ( ! $dir || ! is_dir( $dir ) || ! is_writable( $dir ) ) {
		return 0;
	}
	$removed = 0;
	$items   = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $items as $item ) {
		if ( $item->isDir() ) {
			@rmdir( $item->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		} elseif ( @unlink( $item->getPathname() ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			++$removed;
		}
	}
	return $removed;
}

/** A post changed: clear for anything a shopper can see (not orders, logs or drafts). */
function elvane_page_cache_on_post( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$type = get_post_type( $post_id );
	if ( in_array( $type, array( 'shop_order', 'shop_order_refund', 'shop_order_placehold', 'shop_coupon', 'scheduled-action', 'customize_changeset', 'oembed_cache', 'wp_global_styles' ), true ) ) {
		return;
	}
	elvane_page_cache_flush_later();
}
add_action( 'save_post', 'elvane_page_cache_on_post' );
add_action( 'deleted_post', 'elvane_page_cache_on_post' );
add_action( 'trashed_post', 'elvane_page_cache_on_post' );

// Products: stock (also when an order is placed), prices and quick edits.
foreach ( array(
	'woocommerce_product_set_stock',
	'woocommerce_variation_set_stock',
	'woocommerce_product_set_stock_status',
	'woocommerce_variation_set_stock_status',
	'woocommerce_update_product',
	'woocommerce_update_product_variation',
	'woocommerce_product_quick_edit_save',
	'woocommerce_product_bulk_edit_save',
) as $elvane_hook ) {
	add_action( $elvane_hook, 'elvane_page_cache_flush_later' );
}

// Categories and tags, menus, widgets, theme and Elementor templates.
add_action( 'created_term', 'elvane_page_cache_flush_later' );
add_action( 'edited_term', 'elvane_page_cache_flush_later' );
add_action( 'delete_term', 'elvane_page_cache_flush_later' );
add_action( 'wp_update_nav_menu', 'elvane_page_cache_flush_later' );
add_action( 'customize_save_after', 'elvane_page_cache_flush_later' );
add_action( 'switch_theme', 'elvane_page_cache_flush_later' );
add_action( 'activated_plugin', 'elvane_page_cache_flush_later' );
add_action( 'deactivated_plugin', 'elvane_page_cache_flush_later' );
add_action( 'upgrader_process_complete', 'elvane_page_cache_flush_later' );
add_action( 'elementor/core/files/clear_cache', 'elvane_page_cache_flush_later' );

/** Any setting saved from the admin (Elvane site settings, WooCommerce, plugins). */
function elvane_page_cache_on_option( $option ) {
	if ( ! is_admin() || wp_doing_cron() ) {
		return;
	}
	if ( 0 === strpos( $option, '_transient' ) || 0 === strpos( $option, '_site_transient' ) ) {
		return;
	}
	elvane_page_cache_flush_later();
}
add_action( 'updated_option', 'elvane_page_cache_on_option' );

/** Admin bar button: "Clear page cache". */
function elvane_page_cache_admin_bar( $bar ) {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! is_dir( ELVANE_PAGE_CACHE_DIR ) ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'elvane-clear-cache',
			'title' => __( 'Clear page cache', 'elvane-store' ),
			'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=elvane_clear_cache' ), 'elvane_clear_cache' ),
		)
	);
}
add_action( 'admin_bar_menu', 'elvane_page_cache_admin_bar', 90 );

function elvane_page_cache_clear_request() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'elvane-store' ), 403 );
	}
	check_admin_referer( 'elvane_clear_cache' );
	elvane_page_cache_flush();
	$back = wp_get_referer();
	wp_safe_redirect( add_query_arg( 'elvane_cache_cleared', '1', $back ? $back : admin_url() ) );
	exit;
}
add_action( 'admin_post_elvane_clear_cache', 'elvane_page_cache_clear_request' );

function elvane_page_cache_cleared_notice() {
	if ( isset( $_GET['elvane_cache_cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Page cache cleared. Visitors now get the latest version of every page.', 'elvane-store' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'elvane_page_cache_cleared_notice' );
