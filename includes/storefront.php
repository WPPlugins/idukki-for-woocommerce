<?php
/**
 * Storefront: the async loader (once per page, consent-aware), the
 * [idukki_gallery] shortcode, the "Idukki gallery" block and the optional
 * product-page auto-insert.
 *
 * The loader is only enqueued on pages that actually render a gallery, so a
 * store pays nothing on pages without one.
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue the loader (or the consent gate that loads it later). Safe to
 * call any number of times per request.
 */
function idukki_wc_enqueue_loader() {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    if (!idukki_wc_requires_consent()) {
        // Idukki's own CDN script, versioned by Idukki; a ?ver= query would bypass its CDN cache.
        wp_enqueue_script('idukki-loader', IDUKKI_WC_LOADER_URL, array(), null, true); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
        return;
    }

    // Consent required: never print the loader tag server-side (a cached
    // page would serve it to everyone). A tiny inline gate loads it in the
    // browser once statistics consent is granted.
    $deps = wp_script_is('wp-consent-api', 'registered') ? array('wp-consent-api') : array();
    wp_register_script('idukki-consent-gate', false, $deps, IDUKKI_WC_VERSION, true);
    wp_enqueue_script('idukki-consent-gate');
    wp_add_inline_script('idukki-consent-gate', idukki_wc_consent_gate_js());
}

/**
 * Browser-side consent gate. Loads the widget when:
 *  - the WP Consent API reports statistics consent (now or later via its
 *    wp_listen_for_consent_change event), or
 *  - the site calls window.idukkiConsentGranted() from its own banner.
 * Without either, nothing loads (fail closed).
 */
function idukki_wc_consent_gate_js() {
    $src = wp_json_encode(IDUKKI_WC_LOADER_URL);
    $js = implode("\n", array(
        '(function () {',
        '  var SRC = __SRC__;',
        '  var done = false;',
        '  function load() {',
        '    if (done) { return; }',
        '    done = true;',
        '    if (document.querySelector(\'script[src="\' + SRC + \'"]\')) { return; }',
        '    var s = document.createElement(\'script\');',
        '    s.src = SRC;',
        '    s.async = true;',
        '    (document.body || document.documentElement).appendChild(s);',
        '  }',
        '  window.idukkiConsentGranted = load;',
        '  try {',
        '    if (typeof window.wp_has_consent === \'function\' && window.wp_has_consent(\'statistics\')) { load(); return; }',
        '  } catch (e) {}',
        '  document.addEventListener(\'wp_listen_for_consent_change\', function (e) {',
        '    var c = e && e.detail;',
        '    if (c && c.statistics === \'allow\') { load(); }',
        '  });',
        '})();',
    ));
    return str_replace('__SRC__', $src, $js);
}

/** Adds `async` to the loader tag (works on every WordPress version). */
add_filter('script_loader_tag', 'idukki_wc_async_loader_tag', 10, 2);
function idukki_wc_async_loader_tag($tag, $handle) {
    if ('idukki-loader' !== $handle || false !== strpos($tag, ' async')) {
        return $tag;
    }
    return str_replace(' src=', ' async src=', $tag);
}

/** Tell the WP Consent API this plugin respects its categories. */
add_filter('wp_consent_api_registered_' . plugin_basename(IDUKKI_WC_PLUGIN_FILE), '__return_true');

/**
 * Product id for "auto" product filtering: the product being viewed on a
 * single product page (or the post in a block's query context).
 *
 * @param array $context Optional block context.
 * @return string
 */
function idukki_wc_current_product_id($context = array()) {
    if (!empty($context['postType']) && 'product' === $context['postType'] && !empty($context['postId'])) {
        return idukki_wc_sanitize_product_id((int) $context['postId']);
    }
    if (function_exists('is_product') && is_product()) {
        return idukki_wc_sanitize_product_id((int) get_queried_object_id());
    }
    return '';
}

/**
 * Renders one gallery mount and enqueues the loader.
 *
 * @param array $args {
 *   @type string $guid        Gallery guid; falls back to the default gallery.
 *   @type string $product     'auto' | 'none' | a product id.
 *   @type array  $context     Block context (postId/postType).
 *   @type string $class       Extra wrapper class.
 * }
 * @return string
 */
function idukki_wc_render_gallery($args = array()) {
    $args = wp_parse_args($args, array(
        'guid'    => '',
        'product' => 'auto',
        'context' => array(),
        'class'   => '',
    ));

    $bguid = idukki_wc_bguid();
    $guid  = idukki_wc_sanitize_guid((string) $args['guid']);
    if ('' === $guid) {
        $guid = idukki_wc_default_guid();
    }

    if ('' === $bguid || '' === $guid) {
        // Shoppers see nothing; store staff see why.
        if (current_user_can('manage_woocommerce')) {
            return '<p class="idukki-gallery-notice" style="padding:8px;border:1px dashed #c3c4c7;font-size:13px">'
                . esc_html__('Idukki gallery: set your Business ID and a gallery ID in WooCommerce > Settings > Idukki (only staff see this note).', 'idukki-for-woocommerce')
                . '</p>';
        }
        return '';
    }

    $product = (string) $args['product'];
    if ('none' === $product) {
        $pid = '';
    } elseif ('auto' === $product || '' === $product) {
        $pid = idukki_wc_current_product_id((array) $args['context']);
    } else {
        $pid = idukki_wc_sanitize_product_id($product);
    }

    idukki_wc_enqueue_loader();
    return idukki_wc_build_mount_html($bguid, $guid, $pid, (string) $args['class']);
}

// ---------------------------------------------------------------
// Shortcode: [idukki_gallery guid="..." product="auto|none|123"]
// ---------------------------------------------------------------
add_shortcode('idukki_gallery', 'idukki_wc_shortcode');
function idukki_wc_shortcode($atts) {
    $atts = shortcode_atts(array(
        'guid'    => '',
        'product' => 'auto',
    ), $atts, 'idukki_gallery');
    return idukki_wc_render_gallery(array(
        'guid'    => $atts['guid'],
        'product' => $atts['product'],
        'class'   => 'idukki-gallery',
    ));
}

// ---------------------------------------------------------------
// Block: idukki/gallery (server-rendered, no build step).
// ---------------------------------------------------------------
add_action('init', 'idukki_wc_register_block');
function idukki_wc_register_block() {
    if (!function_exists('register_block_type')) {
        return;
    }
    register_block_type(IDUKKI_WC_PLUGIN_DIR . 'blocks/gallery', array(
        'render_callback' => 'idukki_wc_render_block',
    ));
}

/**
 * @param array    $attributes
 * @param string   $content
 * @param WP_Block $block
 */
function idukki_wc_render_block($attributes, $content = '', $block = null) {
    $filter  = isset($attributes['productFilter']) ? (string) $attributes['productFilter'] : 'auto';
    $product = 'auto';
    if ('none' === $filter) {
        $product = 'none';
    } elseif ('custom' === $filter) {
        $product = isset($attributes['productId']) ? (string) $attributes['productId'] : '';
        if ('' === idukki_wc_sanitize_product_id($product)) {
            $product = 'none';
        }
    }
    $context = ($block instanceof WP_Block) ? (array) $block->context : array();
    $html    = idukki_wc_render_gallery(array(
        'guid'    => isset($attributes['guid']) ? (string) $attributes['guid'] : '',
        'product' => $product,
        'context' => $context,
    ));
    if ('' === $html) {
        return '';
    }
    $wrapper = function_exists('get_block_wrapper_attributes') ? get_block_wrapper_attributes(array('class' => 'idukki-gallery')) : 'class="idukki-gallery"';
    return '<div ' . $wrapper . '>' . $html . '</div>';
}

/** Hands the editor the store defaults so the block can show them. */
add_action('enqueue_block_editor_assets', 'idukki_wc_block_editor_data');
function idukki_wc_block_editor_data() {
    $handle = function_exists('generate_block_asset_handle')
        ? generate_block_asset_handle('idukki/gallery', 'editorScript')
        : 'idukki-gallery-editor-script';
    $data = array(
        'hasBguid'     => '' !== idukki_wc_bguid(),
        'defaultGuid'  => idukki_wc_default_guid(),
        'settingsUrl'  => admin_url('admin.php?page=wc-settings&tab=idukki'),
    );
    wp_add_inline_script($handle, 'window.idukkiWcEditor = ' . wp_json_encode($data) . ';', 'before');
}

// ---------------------------------------------------------------
// Optional auto-insert on classic single product pages. Block themes
// do not run this hook in their own templates: add the block to the
// Single Product template instead (see README).
// ---------------------------------------------------------------
add_action('woocommerce_after_single_product_summary', 'idukki_wc_pdp_auto_insert', 15);
function idukki_wc_pdp_auto_insert() {
    if (!idukki_wc_pdp_auto_enabled()) {
        return;
    }
    global $product;
    $current = ($product instanceof WC_Product) ? $product : (function_exists('wc_get_product') ? wc_get_product(get_the_ID()) : null);
    if (!$current instanceof WC_Product) {
        return;
    }
    echo idukki_wc_render_gallery(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc'd attributes.
        'guid'    => idukki_wc_pdp_guid(),
        'product' => (string) $current->get_id(),
        'class'   => 'idukki-gallery idukki-pdp-gallery',
    ));
}

// ---------------------------------------------------------------
// Optional auto-insert on classic product category and tag pages, below the
// product grid. Unfiltered: the default gallery as it is. Block themes do not
// run this hook in their own templates: add the block to the Product Catalog
// template instead.
// ---------------------------------------------------------------
add_action('woocommerce_after_shop_loop', 'idukki_wc_archive_auto_insert', 20);
function idukki_wc_archive_auto_insert() {
    if (!idukki_wc_archive_auto_enabled()) {
        return;
    }
    $is_category = function_exists('is_product_category') && is_product_category();
    $is_tag      = function_exists('is_product_tag') && is_product_tag();
    if (!$is_category && !$is_tag) {
        return;
    }
    echo idukki_wc_render_gallery(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc'd attributes.
        'product' => 'none',
        'class'   => 'idukki-gallery idukki-archive-gallery',
    ));
}
