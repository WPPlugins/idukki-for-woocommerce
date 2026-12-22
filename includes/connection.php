<?php
/**
 * Optional store connection key (contract C7). In this plugin it is used
 * only for "Test connection" (GET webhooks/partner/ping). Orders and the
 * catalogue reach Idukki through WooCommerce's own webhooks and Idukki's
 * catalogue sync with a read-only REST API key, so nothing else here
 * needs the key.
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Calls the ping endpoint (3 s timeout) and stores the outcome.
 *
 * @return array The stored status.
 */
function idukki_wc_ping() {
    $key = idukki_wc_connection_key();
    if ('' === $key) {
        $status = array('ok' => false, 'message' => __('No connection key saved.', 'idukki-for-woocommerce'), 'platform' => '', 'store_url' => '');
    } else {
        $response = wp_remote_get(idukki_wc_api_base() . '/webhooks/partner/ping', array(
            'timeout' => 3,
            'headers' => array(
                'Authorization' => 'Bearer ' . $key,
                'Accept'        => 'application/json',
            ),
        ));
        if (is_wp_error($response)) {
            $status = idukki_wc_interpret_ping(null, null, $response->get_error_message());
        } else {
            $body   = json_decode(wp_remote_retrieve_body($response), true);
            $status = idukki_wc_interpret_ping((int) wp_remote_retrieve_response_code($response), is_array($body) ? $body : null);
        }
    }
    $status['checked_at'] = time();
    update_option(IDUKKI_WC_OPT_PING_STATUS, $status, false);
    return $status;
}
