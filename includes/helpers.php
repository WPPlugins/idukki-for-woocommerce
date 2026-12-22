<?php
/**
 * Pure helpers (no WordPress calls) so tests/run-tests.php can exercise
 * them with plain `php`. Everything that touches WordPress lives in the
 * other includes/ files.
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

/** The one async loader every Idukki storefront embed uses. */
if (!defined('IDUKKI_WC_LOADER_URL')) {
    define('IDUKKI_WC_LOADER_URL', 'https://idukki-cdn.com/dist/loader.js');
}

/** Default Idukki API base (the public REST API, not the dashboard). */
if (!defined('IDUKKI_WC_DEFAULT_API_BASE')) {
    define('IDUKKI_WC_DEFAULT_API_BASE', 'https://api.idukki.io');
}

/**
 * Cookie names the widget may have written the visitor id under, in the
 * order they are read. idukki-ext writes `idk-vid` today (hyphen, see
 * src/utils/visitorId.ts and src/experiments/abTesting.ts) and still reads
 * the older `idk_vid` (underscore, the name the C7 contract uses), so both
 * are accepted here and the hyphenated one wins.
 *
 * @return string[]
 */
function idukki_wc_visitor_cookie_names() {
    return array('idk-vid', 'idk_vid');
}

/**
 * Normalises a raw visitor id (cookie value) or returns '' when it is not
 * a plausible widget visitor id. The widget mints UUIDv4s; anything outside
 * [A-Za-z0-9_-]{8,64} is rejected so nothing odd lands in order meta.
 *
 * @param mixed $raw Raw cookie value (may be URL-encoded).
 * @return string
 */
function idukki_wc_sanitize_visitor_id($raw) {
    if (!is_string($raw) && !is_numeric($raw)) {
        return '';
    }
    $value = trim(rawurldecode((string) $raw));
    if (1 !== preg_match('/^[A-Za-z0-9_-]{8,64}$/', $value)) {
        return '';
    }
    return $value;
}

/**
 * Picks the first valid visitor id from a cookie array ($_COOKIE shape,
 * already unslashed).
 *
 * @param array $cookies Cookie name => value.
 * @return string
 */
function idukki_wc_visitor_id_from_cookies(array $cookies) {
    foreach (idukki_wc_visitor_cookie_names() as $name) {
        if (isset($cookies[$name])) {
            $vid = idukki_wc_sanitize_visitor_id($cookies[$name]);
            if ('' !== $vid) {
                return $vid;
            }
        }
    }
    return '';
}

/**
 * Business / gallery guids are UUID-like. Returns '' for anything else so a
 * pasted embed snippet or stray quote never reaches the markup.
 *
 * @param mixed $raw
 * @return string
 */
function idukki_wc_sanitize_guid($raw) {
    if (!is_string($raw)) {
        return '';
    }
    $value = trim($raw);
    if (1 !== preg_match('/^[A-Za-z0-9-]{1,64}$/', $value)) {
        return '';
    }
    return $value;
}

/**
 * Product ids sent as filter-pid must equal the `id` Idukki's WooCommerce
 * catalogue sync stores, which is the WooCommerce product (parent) id.
 *
 * @param mixed $raw
 * @return string Digits only, or ''.
 */
function idukki_wc_sanitize_product_id($raw) {
    if (is_int($raw)) {
        return $raw > 0 ? (string) $raw : '';
    }
    if (!is_string($raw)) {
        return '';
    }
    $value = trim($raw);
    return (1 === preg_match('/^[1-9][0-9]{0,19}$/', $value)) ? $value : '';
}

/**
 * The widget mount. Mirrors the Shopify theme block's markup:
 *   <div data-ugc="idukki" data-bguid data-guid data-platform [filter-pid]>
 *
 * @param string $bguid      Business guid.
 * @param string $guid       Gallery (widget) guid.
 * @param string $product_id Optional WooCommerce product id.
 * @param string $class      Optional wrapper class.
 * @return string '' when bguid or guid is missing/invalid.
 */
function idukki_wc_build_mount_html($bguid, $guid, $product_id = '', $class = '') {
    $bguid = idukki_wc_sanitize_guid($bguid);
    $guid  = idukki_wc_sanitize_guid($guid);
    if ('' === $bguid || '' === $guid) {
        return '';
    }
    $pid  = idukki_wc_sanitize_product_id($product_id);
    $attr = function ($v) {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    };
    $html = '<div data-ugc="idukki" data-bguid="' . $attr($bguid) . '" data-guid="' . $attr($guid) . '" data-platform="woocommerce"';
    if ('' !== $pid) {
        $html .= ' filter-pid="' . $attr($pid) . '"';
    }
    if ('' !== $class) {
        $html .= ' class="' . $attr($class) . '"';
    }
    return $html . '></div>';
}

/**
 * Connection keys look like `idk_pc_<base64url 32 bytes>` (contract C7).
 *
 * @param mixed $raw
 * @return bool
 */
function idukki_wc_is_connection_key($raw) {
    return is_string($raw) && 1 === preg_match('/^idk_pc_[A-Za-z0-9_-]{20,128}$/', $raw);
}

/**
 * Masked form shown in the admin so the key is never printed back in full.
 *
 * @param string $key
 * @return string
 */
function idukki_wc_mask_key($key) {
    if (!is_string($key) || '' === $key) {
        return '';
    }
    return substr($key, 0, 11) . '…';
}

/** Idukki API hosts the connection key (and order webhooks) may go to. */
function idukki_wc_allowed_api_hosts() {
    return array('api.idukki.io', 'dev-api.idukki.io');
}

/**
 * Development override: `define('IDUKKI_ALLOW_CUSTOM_API_BASE', true);` in
 * wp-config.php allows any https API base. Never set it on a live store.
 *
 * @return bool
 */
function idukki_wc_custom_api_base_allowed() {
    return defined('IDUKKI_ALLOW_CUSTOM_API_BASE') && true === IDUKKI_ALLOW_CUSTOM_API_BASE;
}

/**
 * API base must be an https URL with no path tricks on an Idukki API host
 * (any https host with the development override); trailing slashes are
 * dropped. Returns the default when the input is unusable.
 *
 * @param mixed     $raw
 * @param bool|null $allow_custom null = read the override constant
 * @return string
 */
function idukki_wc_normalize_api_base($raw, $allow_custom = null) {
    if (!is_string($raw)) {
        return IDUKKI_WC_DEFAULT_API_BASE;
    }
    $value = rtrim(trim($raw), '/');
    if ('' === $value) {
        return IDUKKI_WC_DEFAULT_API_BASE;
    }
    $parts = wp_parse_url($value);
    if (!is_array($parts) || empty($parts['scheme']) || 'https' !== strtolower($parts['scheme']) || empty($parts['host'])
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
        return IDUKKI_WC_DEFAULT_API_BASE;
    }
    if (null === $allow_custom) {
        $allow_custom = idukki_wc_custom_api_base_allowed();
    }
    if (!$allow_custom && !in_array(strtolower($parts['host']), idukki_wc_allowed_api_hosts(), true)) {
        return IDUKKI_WC_DEFAULT_API_BASE;
    }
    return $value;
}

/**
 * Order-webhook body reduced to what Idukki's order receiver and the
 * order attribution actually read: ids, status, dates, money, the
 * WooCommerce customer id and order key, the shopper's IP and user agent
 * (Idukki only stores a salted hash of the pair, the fingerprint bridge),
 * line items (product, variation, quantity, price) and the Idukki meta
 * keys. Billing and shipping (name, email, phone, address), notes,
 * payment details and every other meta key are dropped.
 *
 * @param mixed $payload WooCommerce REST v3 order (webhook body)
 * @return mixed
 */
function idukki_wc_minimal_order_payload($payload) {
    if (!is_array($payload)) {
        return $payload;
    }
    $keep = array(
        'id', 'parent_id', 'number', 'order_key', 'created_via', 'version', 'status', 'currency',
        'date_created', 'date_created_gmt', 'date_modified', 'date_modified_gmt',
        'date_paid', 'date_paid_gmt', 'date_completed', 'date_completed_gmt',
        'discount_total', 'discount_tax', 'shipping_total', 'shipping_tax', 'cart_tax',
        'total', 'total_tax', 'prices_include_tax', 'customer_id',
        'customer_ip_address', 'customer_user_agent', 'cart_hash',
    );
    $out = array();
    foreach ($keep as $k) {
        if (array_key_exists($k, $payload)) {
            $out[$k] = $payload[$k];
        }
    }

    $meta_keys = array('_idk_vid', '_idk_biz', '_idk_source', 'idukki_qna_cookie_id');
    $out['meta_data'] = array();
    if (isset($payload['meta_data']) && is_array($payload['meta_data'])) {
        foreach ($payload['meta_data'] as $meta) {
            $key = is_array($meta) && isset($meta['key']) ? (string) $meta['key'] : '';
            if (in_array($key, $meta_keys, true)) {
                $out['meta_data'][] = array(
                    'key'   => $key,
                    'value' => isset($meta['value']) && is_scalar($meta['value']) ? $meta['value'] : '',
                );
            }
        }
    }

    $item_keys = array('id', 'name', 'product_id', 'variation_id', 'quantity', 'sku', 'price', 'subtotal', 'subtotal_tax', 'total', 'total_tax');
    $out['line_items'] = array();
    if (isset($payload['line_items']) && is_array($payload['line_items'])) {
        foreach ($payload['line_items'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $clean = array();
            foreach ($item_keys as $k) {
                if (array_key_exists($k, $item)) {
                    $clean[$k] = $item[$k];
                }
            }
            $out['line_items'][] = $clean;
        }
    }

    if (isset($payload['refunds']) && is_array($payload['refunds'])) {
        $out['refunds'] = array();
        foreach ($payload['refunds'] as $refund) {
            if (is_array($refund)) {
                $out['refunds'][] = array(
                    'id'    => isset($refund['id']) ? $refund['id'] : null,
                    'total' => isset($refund['total']) ? $refund['total'] : null,
                );
            }
        }
    }

    return $out;
}

/**
 * The order-webhook receiver documented in idukki-serverless-api
 * src/functions/woocommerce/README.md.
 *
 * @param string $api_base
 * @return string
 */
function idukki_wc_order_webhook_url($api_base) {
    return idukki_wc_normalize_api_base($api_base) . '/webhooks/woocommerce/orders';
}

/**
 * Turns a ping HTTP result into the status the settings page shows.
 *
 * @param int|null    $code    HTTP status, null on transport error.
 * @param array|null  $body    Decoded JSON body.
 * @param string      $error   Transport error message.
 * @return array{ok:bool,message:string,platform:string,store_url:string}
 */
function idukki_wc_interpret_ping($code, $body, $error = '') {
    $out = array('ok' => false, 'message' => '', 'platform' => '', 'store_url' => '');
    if (null === $code) {
        $out['message'] = 'Could not reach Idukki: ' . ('' !== $error ? $error : 'request failed');
        return $out;
    }
    if (200 === $code && is_array($body) && !empty($body['ok'])) {
        $out['ok']        = true;
        $out['platform']  = isset($body['platform']) ? (string) $body['platform'] : '';
        $out['store_url'] = isset($body['storeUrl']) ? (string) $body['storeUrl'] : '';
        if ('' !== $out['platform'] && 'woocommerce' !== $out['platform']) {
            $out['ok']      = false;
            $out['message'] = 'This key belongs to a ' . $out['platform'] . ' connection. Create a WooCommerce key in Idukki.';
            return $out;
        }
        $out['message'] = 'Connected.';
        return $out;
    }
    if (401 === $code || 403 === $code) {
        $out['message'] = 'Idukki rejected the key (revoked or mistyped). Create a new key in Idukki and paste it here.';
        return $out;
    }
    if (404 === $code) {
        $out['message'] = 'The connection check is not available on this Idukki API yet. Storefront widgets and order attribution do not depend on it.';
        return $out;
    }
    $out['message'] = 'Idukki returned HTTP ' . (int) $code . '.';
    return $out;
}
