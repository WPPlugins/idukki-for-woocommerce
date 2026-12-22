<?php
/**
 * Option names and accessors. Every setting lives in its own wp_options
 * row (WooCommerce settings-tab convention).
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

define('IDUKKI_WC_OPT_BGUID', 'idukki_wc_bguid');
define('IDUKKI_WC_OPT_DEFAULT_GUID', 'idukki_wc_default_guid');
define('IDUKKI_WC_OPT_REQUIRE_CONSENT', 'idukki_wc_require_consent');
define('IDUKKI_WC_OPT_PDP_AUTO', 'idukki_wc_pdp_auto');
define('IDUKKI_WC_OPT_PDP_GUID', 'idukki_wc_pdp_guid');
define('IDUKKI_WC_OPT_ARCHIVE_AUTO', 'idukki_wc_archive_auto');
define('IDUKKI_WC_OPT_STAMP_ORDERS', 'idukki_wc_stamp_orders');
define('IDUKKI_WC_OPT_API_BASE', 'idukki_wc_api_base');
define('IDUKKI_WC_OPT_CONNECTION_KEY', 'idukki_wc_connection_key');
define('IDUKKI_WC_OPT_PING_STATUS', 'idukki_wc_ping_status');
define('IDUKKI_WC_OPT_WEBHOOK_IDS', 'idukki_wc_webhook_ids');
define('IDUKKI_WC_OPT_VERSION', 'idukki_wc_version');

// Left behind by the magic-link pairing removed in 1.1.1. Only used to delete
// them (idukki_wc_remove_legacy_pairing() and uninstall.php).
define('IDUKKI_WC_LEGACY_PAIRING_OPTION', 'idukki_woocommerce_settings');
define('IDUKKI_WC_LEGACY_SYNC_HOOK', 'idukki_wc_product_sync');

/**
 * Every option this plugin writes (uninstall.php deletes the same list).
 *
 * @return string[]
 */
function idukki_wc_all_option_names() {
    return array(
        IDUKKI_WC_OPT_BGUID,
        IDUKKI_WC_OPT_DEFAULT_GUID,
        IDUKKI_WC_OPT_REQUIRE_CONSENT,
        IDUKKI_WC_OPT_PDP_AUTO,
        IDUKKI_WC_OPT_PDP_GUID,
        IDUKKI_WC_OPT_ARCHIVE_AUTO,
        IDUKKI_WC_OPT_STAMP_ORDERS,
        IDUKKI_WC_OPT_API_BASE,
        IDUKKI_WC_OPT_CONNECTION_KEY,
        IDUKKI_WC_OPT_PING_STATUS,
        IDUKKI_WC_OPT_WEBHOOK_IDS,
        IDUKKI_WC_OPT_VERSION,
        IDUKKI_WC_LEGACY_PAIRING_OPTION,
    );
}

function idukki_wc_bguid() {
    return idukki_wc_sanitize_guid((string) get_option(IDUKKI_WC_OPT_BGUID, ''));
}

function idukki_wc_default_guid() {
    return idukki_wc_sanitize_guid((string) get_option(IDUKKI_WC_OPT_DEFAULT_GUID, ''));
}

function idukki_wc_pdp_guid() {
    $guid = idukki_wc_sanitize_guid((string) get_option(IDUKKI_WC_OPT_PDP_GUID, ''));
    return '' !== $guid ? $guid : idukki_wc_default_guid();
}

/**
 * Whether the storefront waits for statistics consent before loading the
 * widget. Filterable so a site with its own consent tooling can decide.
 */
function idukki_wc_requires_consent() {
    $on = 'yes' === get_option(IDUKKI_WC_OPT_REQUIRE_CONSENT, 'no');
    return (bool) apply_filters('idukki_wc_require_consent', $on);
}

// A missing row reads as off, so stores that upgrade keep what they had.
// New installs get both turned on by idukki_wc_set_install_defaults().
function idukki_wc_pdp_auto_enabled() {
    return 'yes' === get_option(IDUKKI_WC_OPT_PDP_AUTO, 'no');
}

function idukki_wc_archive_auto_enabled() {
    return 'yes' === get_option(IDUKKI_WC_OPT_ARCHIVE_AUTO, 'no');
}

function idukki_wc_stamp_orders_enabled() {
    return 'yes' === get_option(IDUKKI_WC_OPT_STAMP_ORDERS, 'yes');
}

function idukki_wc_api_base() {
    if (defined('IDUKKI_API_BASE')) {
        return idukki_wc_normalize_api_base(IDUKKI_API_BASE);
    }
    return idukki_wc_normalize_api_base((string) get_option(IDUKKI_WC_OPT_API_BASE, IDUKKI_WC_DEFAULT_API_BASE));
}

/** Raw connection key. Never echo this. */
function idukki_wc_connection_key() {
    $key = (string) get_option(IDUKKI_WC_OPT_CONNECTION_KEY, '');
    return idukki_wc_is_connection_key($key) ? $key : '';
}

/** True when the WP Consent API plugin is active. */
function idukki_wc_consent_api_active() {
    return function_exists('wp_has_consent');
}
