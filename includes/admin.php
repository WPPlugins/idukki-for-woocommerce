<?php
/**
 * Admin wiring: the WooCommerce settings tab, the custom secret / status
 * fields, button actions, and the old WooCommerce > Idukki menu entry
 * (now a shortcut to the settings tab).
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('woocommerce_get_settings_pages', 'idukki_wc_add_settings_page');
function idukki_wc_add_settings_page($pages) {
    require_once IDUKKI_WC_PLUGIN_DIR . 'includes/class-idukki-wc-settings-page.php';
    $pages[] = new Idukki_WC_Settings_Page();
    return $pages;
}

/** URL of the settings tab (optionally a section). */
function idukki_wc_settings_url($section = '') {
    $args = array('page' => 'wc-settings', 'tab' => 'idukki');
    if ('' !== $section) {
        $args['section'] = $section;
    }
    return add_query_arg($args, admin_url('admin.php'));
}

// ---------------------------------------------------------------
// Keep WooCommerce > Idukki in the menu as a shortcut; it used to be
// the pairing page, so old bookmarks land on the new tab.
// ---------------------------------------------------------------
add_action('admin_menu', 'idukki_wc_admin_menu', 60);
function idukki_wc_admin_menu() {
    add_submenu_page(
        'woocommerce',
        __('Idukki', 'idukki-for-woocommerce'),
        __('Idukki', 'idukki-for-woocommerce'),
        'manage_woocommerce',
        'idukki-settings',
        '__return_null'
    );
}

add_action('admin_init', 'idukki_wc_redirect_old_page');
function idukki_wc_redirect_old_page() {
    if (isset($_GET['page']) && 'idukki-settings' === $_GET['page']) { // phpcs:ignore WordPress.Security.NonceVerification
        wp_safe_redirect(idukki_wc_settings_url());
        exit;
    }
}

add_filter('plugin_action_links_' . plugin_basename(IDUKKI_WC_PLUGIN_FILE), 'idukki_wc_action_links');
function idukki_wc_action_links($links) {
    array_unshift($links, '<a href="' . esc_url(idukki_wc_settings_url()) . '">' . esc_html__('Settings', 'idukki-for-woocommerce') . '</a>');
    return $links;
}

// ---------------------------------------------------------------
// Custom field: connection key. The saved key is never printed back;
// the field shows a masked prefix, an empty input keeps the saved key.
// ---------------------------------------------------------------
add_action('woocommerce_admin_field_idukki_secret', 'idukki_wc_field_secret');
function idukki_wc_field_secret($value) {
    $saved = idukki_wc_connection_key();
    ?>
    <tr valign="top">
        <th scope="row" class="titledesc">
            <label for="<?php echo esc_attr($value['id']); ?>"><?php echo esc_html($value['title']); ?></label>
        </th>
        <td class="forminp">
            <input type="password" autocomplete="new-password" id="<?php echo esc_attr($value['id']); ?>"
                name="<?php echo esc_attr($value['id']); ?>" value="" style="min-width:360px"
                placeholder="<?php echo esc_attr('' !== $saved ? sprintf(/* translators: %s: the saved connection key, masked. */ __('Saved (%s). Paste a new key to replace it.', 'idukki-for-woocommerce'), idukki_wc_mask_key($saved)) : 'idk_pc_…'); ?>">
            <?php if ('' !== $saved) : ?>
                <label style="margin-left:8px">
                    <input type="checkbox" name="<?php echo esc_attr($value['id']); ?>_clear" value="1">
                    <?php esc_html_e('Remove saved key', 'idukki-for-woocommerce'); ?>
                </label>
            <?php endif; ?>
        </td>
    </tr>
    <?php
}

add_filter('woocommerce_admin_settings_sanitize_option_' . IDUKKI_WC_OPT_CONNECTION_KEY, 'idukki_wc_sanitize_secret_option', 10, 3);
function idukki_wc_sanitize_secret_option($value, $option, $raw_value) {
    // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verified the settings nonce before save_fields().
    if (!empty($_POST[IDUKKI_WC_OPT_CONNECTION_KEY . '_clear'])) {
        delete_option(IDUKKI_WC_OPT_PING_STATUS);
        return '';
    }
    $raw = is_string($raw_value) ? trim($raw_value) : '';
    if ('' === $raw) {
        return null; // Keep the saved key.
    }
    if (!idukki_wc_is_connection_key($raw)) {
        WC_Admin_Settings::add_error(__('That does not look like an Idukki connection key (it starts with idk_pc_). The saved key was not changed.', 'idukki-for-woocommerce'));
        return null;
    }
    delete_option(IDUKKI_WC_OPT_PING_STATUS);
    return $raw;
}

/** Guid fields: refuse anything that is not a plain id (e.g. a pasted snippet). */
foreach (array(IDUKKI_WC_OPT_BGUID, IDUKKI_WC_OPT_DEFAULT_GUID, IDUKKI_WC_OPT_PDP_GUID) as $idukki_wc_guid_opt) {
    add_filter('woocommerce_admin_settings_sanitize_option_' . $idukki_wc_guid_opt, 'idukki_wc_sanitize_guid_option', 10, 3);
}
unset($idukki_wc_guid_opt);
function idukki_wc_sanitize_guid_option($value, $option, $raw_value) {
    $raw = is_string($raw_value) ? trim($raw_value) : '';
    if ('' === $raw) {
        return '';
    }
    $clean = idukki_wc_sanitize_guid($raw);
    if ('' === $clean) {
        WC_Admin_Settings::add_error(sprintf(
            /* translators: %s: field title */
            __('%s should be a plain ID such as 1a2b3c4d-.... The previous value was kept.', 'idukki-for-woocommerce'),
            isset($option['title']) ? $option['title'] : $option['id']
        ));
        return null;
    }
    return $clean;
}

add_filter('woocommerce_admin_settings_sanitize_option_' . IDUKKI_WC_OPT_API_BASE, 'idukki_wc_sanitize_api_base_option', 10, 3);
function idukki_wc_sanitize_api_base_option($value, $option, $raw_value) {
    $raw = is_string($raw_value) ? rtrim(trim($raw_value), '/') : '';
    if ('' === $raw) {
        return IDUKKI_WC_DEFAULT_API_BASE;
    }
    $clean = idukki_wc_normalize_api_base($raw);
    if ($clean !== $raw) {
        WC_Admin_Settings::add_error(__('The API base URL must be an Idukki API host over https, such as https://api.idukki.io. The previous value was kept.', 'idukki-for-woocommerce'));
        return null;
    }
    return $clean;
}

// ---------------------------------------------------------------
// Custom field: status panel (inside the connection table).
// ---------------------------------------------------------------
add_action('woocommerce_admin_field_idukki_status', 'idukki_wc_field_status');
function idukki_wc_field_status($value) {
    $ping     = get_option(IDUKKI_WC_OPT_PING_STATUS, array());
    $webhooks = idukki_wc_get_our_webhooks();
    $ping_url = wp_nonce_url(add_query_arg('idukki_action', 'ping', idukki_wc_settings_url()), 'idukki_ping');
    $rows     = array();

    $rows[] = array(__('Storefront', 'idukki-for-woocommerce'),
        ('' !== idukki_wc_bguid() && '' !== idukki_wc_default_guid())
            ? __('Business ID and default gallery set', 'idukki-for-woocommerce')
            : __('Business ID or default gallery missing: galleries will not render', 'idukki-for-woocommerce'));

    if (idukki_wc_requires_consent()) {
        $rows[] = array(__('Consent', 'idukki-for-woocommerce'), idukki_wc_consent_api_active()
            ? __('Waiting for statistics consent via the WP Consent API', 'idukki-for-woocommerce')
            : __('WP Consent API not detected: galleries stay hidden unless your banner calls window.idukkiConsentGranted()', 'idukki-for-woocommerce'));
    }

    $rows[] = array(__('Order webhook', 'idukki-for-woocommerce'), count($webhooks) > 0
        /* translators: %d: number of webhooks. */
        ? sprintf(_n('%d Idukki webhook', '%d Idukki webhooks', count($webhooks), 'idukki-for-woocommerce'), count($webhooks))
        : __('Not created by this plugin (see the Order webhook section)', 'idukki-for-woocommerce'));

    if (is_array($ping) && !empty($ping['checked_at'])) {
        $text = ($ping['ok'] ? __('OK', 'idukki-for-woocommerce') : __('Problem', 'idukki-for-woocommerce')) . ': ' . $ping['message'];
        if (!empty($ping['store_url'])) {
            /* translators: %s: store URL. */
            $text .= ' ' . sprintf(__('Idukki has this key registered for %s.', 'idukki-for-woocommerce'), $ping['store_url']);
        }
        /* translators: %s: time since the check, e.g. "5 mins". */
        $text .= ' (' . sprintf(__('checked %s ago', 'idukki-for-woocommerce'), human_time_diff((int) $ping['checked_at'])) . ')';
        $rows[] = array(__('Connection', 'idukki-for-woocommerce'), $text);
    } else {
        $rows[] = array(__('Connection', 'idukki-for-woocommerce'), '' !== idukki_wc_connection_key()
            ? __('Key saved, not tested yet', 'idukki-for-woocommerce')
            : __('No key saved (optional)', 'idukki-for-woocommerce'));
    }
    ?>
    <tr valign="top">
        <th scope="row" class="titledesc"><?php echo esc_html($value['title']); ?></th>
        <td class="forminp">
            <ul style="margin:0 0 8px">
                <?php foreach ($rows as $row) : ?>
                    <li><strong><?php echo esc_html($row[0]); ?>:</strong> <?php echo esc_html($row[1]); ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ('' !== idukki_wc_connection_key()) : ?>
                <a class="button" href="<?php echo esc_url($ping_url); ?>"><?php esc_html_e('Test connection', 'idukki-for-woocommerce'); ?></a>
            <?php endif; ?>
        </td>
    </tr>
    <?php
}

// ---------------------------------------------------------------
// Button actions. Runs on the settings screen load, after WooCommerce
// set up WC_Admin_Settings, so messages render in the same request.
// ---------------------------------------------------------------
add_action('load-woocommerce_page_wc-settings', 'idukki_wc_handle_actions', 20);
function idukki_wc_handle_actions() {
    // phpcs:disable WordPress.Security.NonceVerification -- verified per branch below.
    if (!isset($_GET['tab']) || 'idukki' !== $_GET['tab'] || !current_user_can('manage_woocommerce')) {
        return;
    }

    if (isset($_GET['idukki_action']) && 'ping' === $_GET['idukki_action']) {
        check_admin_referer('idukki_ping');
        idukki_wc_ping();
        // Redirect so the nonce'd action is not left in the form's URL.
        wp_safe_redirect(add_query_arg('idukki_pinged', '1', idukki_wc_settings_url()));
        exit;
    }
    if (isset($_GET['idukki_pinged'])) {
        $status = get_option(IDUKKI_WC_OPT_PING_STATUS, array());
        if (!empty($status['ok'])) {
            WC_Admin_Settings::add_message(__('Idukki connection OK.', 'idukki-for-woocommerce'));
        } elseif (!empty($status['message'])) {
            WC_Admin_Settings::add_error($status['message']);
        }
    }

    if (empty($_POST['idukki_action'])) {
        return;
    }
    check_admin_referer('woocommerce-settings');
    $action = sanitize_key(wp_unslash($_POST['idukki_action']));
    // phpcs:enable

    switch ($action) {
        case 'create_webhooks':
            $result = idukki_wc_create_order_webhooks();
            if (is_wp_error($result)) {
                WC_Admin_Settings::add_error($result->get_error_message());
            } else {
                require_once IDUKKI_WC_PLUGIN_DIR . 'includes/class-idukki-wc-settings-page.php';
                Idukki_WC_Settings_Page::$fresh_secret = $result;
                WC_Admin_Settings::add_message(__('Order webhooks created. Copy the secret below into Idukki.', 'idukki-for-woocommerce'));
            }
            break;
        case 'delete_webhooks':
            idukki_wc_delete_order_webhooks();
            WC_Admin_Settings::add_message(__('Idukki order webhooks removed.', 'idukki-for-woocommerce'));
            break;
    }
}
