<?php
/**
 * Release 2.1.0: the store data that goes with the code (not in git on the
 * server side). Safe to run more than once: anything already done is skipped.
 *
 * Usage (on the server, from the WordPress folder, after the code is deployed):
 *   wp eval-file <repo>/ops/release/release-2.1.0-data.php <repo>          # dry run
 *   wp eval-file <repo>/ops/release/release-2.1.0-data.php <repo> apply    # back up, then change
 *
 * <repo> is the folder holding the uploaded repository (it reads the photos
 * and the About page from <repo>/ops/content). The backup goes to
 * /root/backups/release-2.1.0-data-<time>.json.
 *
 * What it does:
 *  1. Shop default sorting: newest first.
 *  2. Category photos for the home "Shop by category" cards, only for
 *     categories that have no photo yet (an owner's photo is never replaced).
 *  3. About page text and photo, only if the page is still the old version.
 *  4. Clears Elementor's CSS and the page cache.
 *
 * @package Elvane
 */

defined( 'ABSPATH' ) || exit;

$repo  = rtrim( (string) ( $args[0] ?? '' ), '/' );
$apply = in_array( 'apply', $args ?? array(), true );
if ( ! $repo || ! is_dir( "$repo/ops/content" ) ) {
	WP_CLI::error( 'Give the repository folder as the first argument.' );
}

$backup = array();
$todo   = array();

/* 1. Default sorting */
$was = get_option( 'woocommerce_default_catalog_orderby' );
if ( 'date' !== $was ) {
	WP_CLI::log( "Shop default sorting: $was -> date (newest first)" );
	$backup['woocommerce_default_catalog_orderby'] = $was;
	$todo[] = function () {
		update_option( 'woocommerce_default_catalog_orderby', 'date' );
	};
}

/* 2. Category photos */
foreach ( glob( "$repo/ops/content/category-photos/elvane-category-*.jpg" ) as $file ) {
	$slug = preg_replace( '/^elvane-category-|\.jpg$/', '', basename( $file ) );
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term ) {
		WP_CLI::log( "Category photo: no category '$slug', skipped" );
		continue;
	}
	if ( (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
		continue; // Already has a photo.
	}
	WP_CLI::log( "Category photo: {$term->name} <- " . basename( $file ) );
	$backup['category_photos'][ $slug ] = 0;
	$todo[] = function () use ( $file, $term ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( basename( $file ) );
		copy( $file, $tmp );
		$id = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), 0, $term->name );
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( "{$term->name}: " . $id->get_error_message() );
			return;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $term->name );
		update_term_meta( $term->term_id, 'thumbnail_id', $id );
	};
}

/* 3. About page */
$about = get_page_by_path( 'about-us' );
$new   = file_get_contents( "$repo/ops/content/about-page-elementor.json" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
if ( ! $about || ! json_decode( $new ) ) {
	WP_CLI::warning( 'About page or ops/content/about-page-elementor.json missing; About skipped.' );
} else {
	$old = (string) get_post_meta( $about->ID, '_elementor_data', true );
	if ( false !== strpos( $old, 'Elevating the Everyday' ) ) {
		WP_CLI::log( 'About page: already updated' );
	} elseif ( false === strpos( $old, '"value":2481' ) ) {
		WP_CLI::warning( 'About page was changed since 9 Dec; not replaced. Edit it in Elementor instead.' );
	} else {
		WP_CLI::log( "About page (ID {$about->ID}): new text and photo" );
		$backup['about_elementor_data'] = $old;
		$todo[] = function () use ( $about, $new ) {
			update_post_meta( $about->ID, '_elementor_data', wp_slash( $new ) );
			delete_post_meta( $about->ID, '_elementor_css' );
			delete_post_meta( $about->ID, '_elementor_element_cache' );
		};
	}
}

/* Report, then (with 'apply') back up and change */
if ( ! $todo ) {
	WP_CLI::success( 'Nothing to change.' );
	return;
}
if ( ! $apply ) {
	WP_CLI::success( count( $todo ) . " change(s) to make. Run again with 'apply' to make them." );
	return;
}
$file = '/root/backups/release-2.1.0-data-' . gmdate( 'Ymd-His' ) . '.json';
if ( false === file_put_contents( $file, wp_json_encode( $backup, JSON_PRETTY_PRINT ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
	WP_CLI::error( "Could not write the backup $file; nothing changed." );
}
foreach ( $todo as $change ) {
	$change();
}
if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}
if ( function_exists( 'elvane_page_cache_flush' ) ) {
	elvane_page_cache_flush();
}
WP_CLI::success( count( $todo ) . " change(s) made. Backup: $file" );
