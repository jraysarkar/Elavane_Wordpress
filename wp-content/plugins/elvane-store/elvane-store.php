<?php
/**
 * Plugin Name: Elvane Store
 * Description: Elvane Clothing store logic, independent of the theme: phone OTP login (Firebase, verified server-side), required login for account/checkout/wishlist, COD delivery charge, Buy Now, WELCOME200 rule, admin-managed home and category banners, and order-page touches.
 * Version:     2.1.1
 * Author:      Elvane Clothing
 * Requires Plugins: woocommerce
 * Text Domain: elvane-store
 *
 * @package ElvaneStore
 */

defined( 'ABSPATH' ) || exit;

define( 'ELVANE_STORE_VERSION', '2.1.1' );
define( 'ELVANE_STORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'ELVANE_STORE_URL', plugin_dir_url( __FILE__ ) );

require_once ELVANE_STORE_DIR . 'includes/phone-login.php';
require_once ELVANE_STORE_DIR . 'includes/account-password.php';
require_once ELVANE_STORE_DIR . 'includes/checkout.php';
require_once ELVANE_STORE_DIR . 'includes/account.php';
require_once ELVANE_STORE_DIR . 'includes/gst-labels.php';
require_once ELVANE_STORE_DIR . 'includes/shipment.php';
require_once ELVANE_STORE_DIR . 'includes/shipment-sync.php';
require_once ELVANE_STORE_DIR . 'includes/banners.php';
require_once ELVANE_STORE_DIR . 'includes/site-settings.php';
require_once ELVANE_STORE_DIR . 'includes/home-sections.php';
require_once ELVANE_STORE_DIR . 'includes/page-cache.php';
require_once ELVANE_STORE_DIR . 'includes/images.php';

/**
 * Asset version: file modification time, so every deploy busts caches.
 *
 * @param string $relative Path relative to the plugin folder.
 * @return string
 */
function elvane_store_asset_version( $relative ) {
	$file = ELVANE_STORE_DIR . $relative;
	return file_exists( $file ) ? (string) filemtime( $file ) : ELVANE_STORE_VERSION;
}
