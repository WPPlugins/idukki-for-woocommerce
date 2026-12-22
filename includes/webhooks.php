<?php
/**
 * "Create the order webhook for me": creates WooCommerce's own webhooks
 * (WC_Webhook) for order.created and order.updated pointing at Idukki's
 * WooCommerce order receiver, signed with one generated secret.
 *
 * This matches the flow documented for the receiver
 * (idukki-serverless-api src/functions/woocommerce/README.md): WooCommerce
 * signs each delivery with X-WC-Webhook-Signature (HMAC-SHA256 of the body,
 * keyed by the webhook Secret) and sends X-WC-Webhook-Source (this site's
 * URL). The merchant pastes the same Secret, the store URL and a REST API
 * consumer key into Idukki (WooCommerce integration), which is what lets
 * the receiver find the store and verify the signature.
 *
 * The plugin never sends order data itself; WooCommerce delivers the
 * webhooks. The body of OUR webhooks is reduced before WooCommerce signs
 * and sends it (idukki_wc_minimal_order_payload): no billing or shipping
 * name, email, phone or address leaves the store. order.updated is how
 * cancellations and refunds reach Idukki.
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Topics Idukki's receiver handles that we create. */
function idukki_wc_webhook_topics() {
    return array(
        'order.created' => __('Idukki: order created', 'idukki-for-woocommerce'),
        'order.updated' => __('Idukki: order updated', 'idukki-for-woocommerce'),
    );
}

/**
 * Webhooks this plugin created that still exist.
 *
 * @return WC_Webhook[]
 */
function idukki_wc_get_our_webhooks() {
    if (!function_exists('wc_get_webhook')) {
        return array();
    }
    $out = array();
    foreach ((array) get_option(IDUKKI_WC_OPT_WEBHOOK_IDS, array()) as $id) {
        $webhook = wc_get_webhook((int) $id);
        if ($webhook && $webhook->get_id()) {
            $out[] = $webhook;
        }
    }
    return $out;
}

/**
 * Creates both webhooks. Returns the secret (shown once) or WP_Error.
 *
 * @return string|WP_Error
 */
function idukki_wc_create_order_webhooks() {
    if (!class_exists('WC_Webhook')) {
        return new WP_Error('idukki_no_wc', __('WooCommerce is not active.', 'idukki-for-woocommerce'));
    }
    if (count(idukki_wc_get_our_webhooks()) > 0) {
        return new WP_Error('idukki_exists', __('Idukki order webhooks already exist. Remove them first to create new ones with a new secret.', 'idukki-for-woocommerce'));
    }

    $secret = wp_generate_password(40, false, false);
    $url    = idukki_wc_order_webhook_url(idukki_wc_api_base());
    $ids    = array();

    try {
        foreach (idukki_wc_webhook_topics() as $topic => $name) {
            $webhook = new WC_Webhook();
            $webhook->set_name($name);
            $webhook->set_user_id(get_current_user_id());
            $webhook->set_topic($topic);
            $webhook->set_secret($secret);
            $webhook->set_delivery_url($url);
            $webhook->set_api_version('wp_api_v3');
            $webhook->set_status('active');
            $webhook->save();
            if (!$webhook->get_id()) {
                throw new \RuntimeException('WooCommerce did not save the webhook.');
            }
            $ids[] = (int) $webhook->get_id();
        }
    } catch (\Throwable $e) {
        // Roll back anything half-created so a retry starts clean.
        foreach ($ids as $id) {
            $created = wc_get_webhook($id);
            if ($created) {
                $created->delete(true);
            }
        }
        return new WP_Error('idukki_webhook_failed', sprintf(
            /* translators: %s: error message */
            __('Could not create the webhooks: %s', 'idukki-for-woocommerce'),
            $e->getMessage()
        ));
    }

    update_option(IDUKKI_WC_OPT_WEBHOOK_IDS, $ids, false);
    return $secret;
}

/** Deletes the webhooks this plugin created. */
function idukki_wc_delete_order_webhooks() {
    foreach (idukki_wc_get_our_webhooks() as $webhook) {
        $webhook->delete(true);
    }
    delete_option(IDUKKI_WC_OPT_WEBHOOK_IDS);
}

/**
 * Reduce the order body of the webhooks this plugin created to what Idukki
 * needs (WooCommerce applies this filter before signing the body, so the
 * signature still verifies). Other webhooks are untouched. Sites that
 * want the full REST order sent can return false from the
 * `idukki_wc_minimise_order_webhook` filter.
 *
 * @param mixed  $payload
 * @param string $resource
 * @param int    $resource_id
 * @param int    $webhook_id
 * @return mixed
 */
add_filter('woocommerce_webhook_payload', 'idukki_wc_filter_webhook_payload', 10, 4);
function idukki_wc_filter_webhook_payload($payload, $resource, $resource_id, $webhook_id) {
    if ('order' !== $resource || !is_array($payload)) {
        return $payload;
    }
    $ours = array_map('intval', (array) get_option(IDUKKI_WC_OPT_WEBHOOK_IDS, array()));
    if (!in_array((int) $webhook_id, $ours, true)) {
        return $payload;
    }
    if (!apply_filters('idukki_wc_minimise_order_webhook', true, $payload)) {
        return $payload;
    }
    return idukki_wc_minimal_order_payload($payload);
}
