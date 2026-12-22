<?php
/**
 * Uninstall cleanup for Idukki for WooCommerce.
 *
 * WordPress runs this when the plugin is deleted (not on deactivate). It
 * removes everything the plugin created in this site:
 *   - every idukki_wc_* option,
 *   - the magic-link pairing row and catalogue cron event left by versions
 *     before 1.1.1 (normally already removed by the 1.1.1 upgrade),
 *   - the WooCommerce webhooks created by "Create the order webhook for me".
 *
 * Order meta already written (_idk_vid, _idk_biz) is left on past orders:
 * it is part of those orders' history and is hidden meta.
 *
 * Nothing is sent to Idukki. Disconnect or revoke the store in the Idukki
 * dashboard separately.
 *
 * @package Idukki_WooCommerce
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$idukki_wc_webhook_ids = get_option('idukki_wc_webhook_ids', array());
if (function_exists('wc_get_webhook') && is_array($idukki_wc_webhook_ids)) {
    foreach ($idukki_wc_webhook_ids as $idukki_wc_id) {
        $idukki_wc_webhook = wc_get_webhook((int) $idukki_wc_id);
        if ($idukki_wc_webhook) {
            $idukki_wc_webhook->delete(true);
        }
    }
}

wp_clear_scheduled_hook('idukki_wc_product_sync');

foreach (array(
    'idukki_wc_bguid',
    'idukki_wc_default_guid',
    'idukki_wc_require_consent',
    'idukki_wc_pdp_auto',
    'idukki_wc_pdp_guid',
    'idukki_wc_archive_auto',
    'idukki_wc_stamp_orders',
    'idukki_wc_api_base',
    'idukki_wc_connection_key',
    'idukki_wc_ping_status',
    'idukki_wc_webhook_ids',
    'idukki_wc_version',
    'idukki_woocommerce_settings', // pre-1.1.1 pairing row
) as $idukki_wc_option) {
    delete_option($idukki_wc_option);
}
