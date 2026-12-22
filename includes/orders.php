<?php
/**
 * Proven attribution bridge: copies the widget's visitor id onto the order
 * as meta `_idk_vid` at checkout.
 *
 * Idukki's WooCommerce order receiver (idukki-serverless-api
 * src/functions/woocommerce/ordersWebhook.ts, via
 * src/helpers/orderAttributionPlatforms.ts wooCommerceOrderIdentity) reads
 * `_idk_vid` (and `_idk_biz`) from the order's `meta_data` in the
 * order.created webhook payload, so the key names here must not change.
 *
 * Both checkouts are covered:
 *   classic (shortcode) checkout   woocommerce_checkout_create_order
 *   Cart & Checkout blocks         woocommerce_store_api_checkout_update_order_from_request
 *                                  (and its pre-WC 7.2 experimental name)
 *
 * Never blocks checkout: every path is wrapped and only logs.
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

define('IDUKKI_WC_META_VISITOR', '_idk_vid');
define('IDUKKI_WC_META_BUSINESS', '_idk_biz');

add_action('woocommerce_checkout_create_order', 'idukki_wc_stamp_order_classic', 10, 2);
function idukki_wc_stamp_order_classic($order, $data = array()) {
    idukki_wc_stamp_order($order, false);
}

add_action('woocommerce_store_api_checkout_update_order_from_request', 'idukki_wc_stamp_order_blocks', 10, 2);
add_action('__experimental_woocommerce_blocks_checkout_update_order_from_request', 'idukki_wc_stamp_order_blocks', 10, 2);
function idukki_wc_stamp_order_blocks($order, $request = null) {
    idukki_wc_stamp_order($order, true);
}

/**
 * @param WC_Order $order
 * @param bool     $persist_meta Blocks checkout: the draft order already has
 *                               an id, so save the meta right away.
 */
function idukki_wc_stamp_order($order, $persist_meta) {
    try {
        if (!idukki_wc_stamp_orders_enabled() || !is_object($order) || !method_exists($order, 'update_meta_data')) {
            return;
        }
        // With "require consent" on, only stamp when statistics consent is
        // known to be granted (WP Consent API reads its own cookies).
        if (idukki_wc_requires_consent() && (!idukki_wc_consent_api_active() || !wp_has_consent('statistics'))) {
            return;
        }
        $vid = idukki_wc_visitor_id_from_cookies(wp_unslash($_COOKIE)); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated by idukki_wc_sanitize_visitor_id.
        if ('' === $vid) {
            return;
        }
        if ('' !== (string) $order->get_meta(IDUKKI_WC_META_VISITOR, true)) {
            return; // Already stamped (blocks checkout re-runs on every update).
        }
        $order->update_meta_data(IDUKKI_WC_META_VISITOR, $vid);
        $bguid = idukki_wc_bguid();
        if ('' !== $bguid) {
            $order->update_meta_data(IDUKKI_WC_META_BUSINESS, $bguid);
        }
        if ($persist_meta && $order->get_id()) {
            $order->save_meta_data();
        }
    } catch (\Throwable $e) {
        if (function_exists('wc_get_logger')) {
            wc_get_logger()->warning('Idukki: could not stamp visitor id on order: ' . $e->getMessage(), array('source' => 'idukki'));
        }
    }
}

/** Privacy policy text for Settings > Privacy (suggested, merchant decides). */
add_action('admin_init', 'idukki_wc_privacy_policy_content');
function idukki_wc_privacy_policy_content() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $text = '<p>' . esc_html__('When a page shows an Idukki gallery, the gallery stores a random visitor identifier in your browser (cookie and local storage named idk-vid). If you place an order, that identifier is saved with the order so the store can see whether the gallery helped the sale. It is not your name, email or address.', 'idukki-for-woocommerce') . '</p>';
    wp_add_privacy_policy_content('Idukki for WooCommerce', wp_kses_post($text));
}
