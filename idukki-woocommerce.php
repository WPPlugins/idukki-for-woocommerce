<?php
/**
 * Plugin Name:          Idukki for WooCommerce
 * Plugin URI:           https://idukki.io/woocommerce
 * Description:          Shoppable UGC galleries from Idukki on your WooCommerce store: a gallery block, a shortcode, optional product-page galleries, and the order stamp Idukki needs to attribute sales to the gallery.
 * Version:              1.2.0
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 6.0
 * WC tested up to:      11.3
 * Author:               Idukki
 * Author URI:           https://idukki.io
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:          idukki-for-woocommerce
 * Domain Path:          /languages
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit; // Direct file access forbidden.
}

define('IDUKKI_WC_VERSION', '1.2.0');
define('IDUKKI_WC_PLUGIN_FILE', __FILE__);
define('IDUKKI_WC_PLUGIN_DIR', plugin_dir_path(__FILE__));

require_once IDUKKI_WC_PLUGIN_DIR . 'includes/helpers.php';
require_once IDUKKI_WC_PLUGIN_DIR . 'includes/options.php';
require_once IDUKKI_WC_PLUGIN_DIR . 'includes/storefront.php';
require_once IDUKKI_WC_PLUGIN_DIR . 'includes/orders.php';
require_once IDUKKI_WC_PLUGIN_DIR . 'includes/webhooks.php';
require_once IDUKKI_WC_PLUGIN_DIR . 'includes/connection.php';
if (is_admin()) {
    require_once IDUKKI_WC_PLUGIN_DIR . 'includes/admin.php';
}

// HPOS and Cart/Checkout blocks: order meta goes through WC_Order CRUD and
// the blocks checkout hook, so both are supported.
add_action('before_woocommerce_init', 'idukki_wc_declare_compatibility');
function idukki_wc_declare_compatibility() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
}

add_action('admin_notices', 'idukki_wc_missing_wc_notice');
function idukki_wc_missing_wc_notice() {
    if (class_exists('WooCommerce') || !current_user_can('activate_plugins')) {
        return;
    }
    echo '<div class="notice notice-error"><p>' . esc_html__('Idukki for WooCommerce needs WooCommerce to be installed and active.', 'idukki-for-woocommerce') . '</p></div>';
}

// Translations: WordPress.org loads them for the plugin's slug
// (idukki-for-woocommerce) on its own, so there is no load_plugin_textdomain().

// ---------------------------------------------------------------
// Upgrade cleanup. 1.1.1 removed the magic-link pairing: the pair start call,
// the unauthenticated pairing callback REST route and the hourly catalogue
// push to the pairing API. Nothing could complete a pairing, and the push has
// needed a pair token the plugin never had since that API started requiring
// one. Stores that
// started it are left with an options row and possibly a cron event; both are
// removed on activation and on the first request after an update (WordPress
// does not run activation hooks on updates).
// ---------------------------------------------------------------
register_activation_hook(__FILE__, 'idukki_wc_activate');
function idukki_wc_activate() {
    idukki_wc_set_install_defaults();
    idukki_wc_maybe_upgrade();
}

/**
 * First activation only: turn on the product-page and category-page
 * galleries, so a store only has to paste its Business ID and gallery ID.
 * A store that has run the plugin before (it has a version row or a Business
 * ID) is left alone, and add_option() never overwrites a saved choice.
 */
function idukki_wc_set_install_defaults() {
    if (false !== get_option(IDUKKI_WC_OPT_VERSION) || '' !== (string) get_option(IDUKKI_WC_OPT_BGUID, '')) {
        return;
    }
    add_option(IDUKKI_WC_OPT_PDP_AUTO, 'yes');
    add_option(IDUKKI_WC_OPT_ARCHIVE_AUTO, 'yes');
}

add_action('init', 'idukki_wc_maybe_upgrade', 5);
function idukki_wc_maybe_upgrade() {
    if (IDUKKI_WC_VERSION === get_option(IDUKKI_WC_OPT_VERSION)) {
        return;
    }
    idukki_wc_remove_legacy_pairing();
    update_option(IDUKKI_WC_OPT_VERSION, IDUKKI_WC_VERSION);
}

/** Unschedule the old catalogue push and delete the old pairing row. Idempotent. */
function idukki_wc_remove_legacy_pairing() {
    wp_clear_scheduled_hook(IDUKKI_WC_LEGACY_SYNC_HOOK);
    delete_option(IDUKKI_WC_LEGACY_PAIRING_OPTION);
}
