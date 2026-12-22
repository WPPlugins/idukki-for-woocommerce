<?php
/**
 * WooCommerce > Settings > Idukki.
 *
 * Sections:
 *   (default)  Storefront widget, orders, optional connection key + status.
 *   webhooks   "Create the order webhook for me" + manual steps.
 *
 * Loaded from the woocommerce_get_settings_pages filter, so WC_Settings_Page
 * exists by the time this file is included.
 *
 * @package Idukki_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

class Idukki_WC_Settings_Page extends WC_Settings_Page {

    /** Secret created in this request, shown exactly once. */
    public static $fresh_secret = '';

    public function __construct() {
        $this->id    = 'idukki';
        $this->label = __('Idukki', 'idukki-for-woocommerce');
        parent::__construct();
    }

    /**
     * Overridden directly (instead of get_own_sections) so it works on both
     * older and newer WooCommerce settings APIs.
     */
    public function get_sections() {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own settings-tab hook.
        return apply_filters('woocommerce_get_sections_' . $this->id, array(
            ''         => __('Storefront & orders', 'idukki-for-woocommerce'),
            'webhooks' => __('Order webhook', 'idukki-for-woocommerce'),
        ));
    }

    /**
     * Fields for the default section only; the other sections render custom
     * HTML and have nothing to save.
     *
     * @param string $current_section
     * @return array
     */
    public function get_settings($current_section = '') {
        if ('' !== $current_section) {
            return array();
        }
        $settings = array(
            array(
                'title' => __('Storefront widget', 'idukki-for-woocommerce'),
                'type'  => 'title',
                'desc'  => __('Both IDs are in the Idukki dashboard embed code: data-bguid is your Business ID, data-guid is a gallery.', 'idukki-for-woocommerce'),
                'id'    => 'idukki_wc_storefront',
            ),
            array(
                'title'       => __('Business ID (bguid)', 'idukki-for-woocommerce'),
                'id'          => IDUKKI_WC_OPT_BGUID,
                'type'        => 'text',
                'default'     => '',
                'placeholder' => 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx',
                'css'         => 'min-width:360px',
            ),
            array(
                'title'       => __('Default gallery ID (guid)', 'idukki-for-woocommerce'),
                'id'          => IDUKKI_WC_OPT_DEFAULT_GUID,
                'type'        => 'text',
                'default'     => '',
                'desc_tip'    => __('Used by the Idukki gallery block and [idukki_gallery] when they do not name a gallery.', 'idukki-for-woocommerce'),
                'css'         => 'min-width:360px',
            ),
            array(
                'title'   => __('Product pages', 'idukki-for-woocommerce'),
                'desc'    => __('Add a gallery below the product summary on product pages, filtered to that product', 'idukki-for-woocommerce'),
                'id'      => IDUKKI_WC_OPT_PDP_AUTO,
                'type'    => 'checkbox',
                'default' => 'no',
            ),
            array(
                'title'    => __('Category pages', 'idukki-for-woocommerce'),
                'desc'     => __('Add the default gallery below the product grid on product category and tag pages', 'idukki-for-woocommerce'),
                'id'       => IDUKKI_WC_OPT_ARCHIVE_AUTO,
                'type'     => 'checkbox',
                'default'  => 'no',
                'desc_tip' => __('Classic themes only; on block themes add the Idukki gallery block to the Product Catalog template.', 'idukki-for-woocommerce'),
            ),
            array(
                'title'    => __('Product page gallery ID', 'idukki-for-woocommerce'),
                'id'       => IDUKKI_WC_OPT_PDP_GUID,
                'type'     => 'text',
                'default'  => '',
                'desc_tip' => __('Optional. Empty uses the default gallery. Classic themes only; on block themes add the Idukki gallery block to the Single Product template.', 'idukki-for-woocommerce'),
                'css'      => 'min-width:360px',
            ),
            array(
                'title'   => __('Cookie consent', 'idukki-for-woocommerce'),
                'desc'    => __('Load galleries only after the visitor allows statistics cookies', 'idukki-for-woocommerce'),
                'id'      => IDUKKI_WC_OPT_REQUIRE_CONSENT,
                'type'    => 'checkbox',
                'default' => 'no',
                'desc_tip' => __('Uses the WP Consent API (statistics category). Without that plugin, or a call to window.idukkiConsentGranted() from your own banner, galleries stay hidden while this is on.', 'idukki-for-woocommerce'),
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'idukki_wc_storefront',
            ),
            array(
                'title' => __('Orders', 'idukki-for-woocommerce'),
                'type'  => 'title',
                'desc'  => __('Idukki proves a sale came from a gallery by matching the order to the visitor who used it. This saves the gallery visitor ID (a random identifier, not personal data) on the order as hidden meta _idk_vid, which Idukki reads from the order webhook.', 'idukki-for-woocommerce'),
                'id'    => 'idukki_wc_orders',
            ),
            array(
                'title'   => __('Attribution', 'idukki-for-woocommerce'),
                'desc'    => __('Save the gallery visitor ID on new orders (classic and block checkout)', 'idukki-for-woocommerce'),
                'id'      => IDUKKI_WC_OPT_STAMP_ORDERS,
                'type'    => 'checkbox',
                'default' => 'yes',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'idukki_wc_orders',
            ),
            array(
                'title' => __('Connection (optional)', 'idukki-for-woocommerce'),
                'type'  => 'title',
                'desc'  => __('A store connection key from Idukki (Integrations > WooCommerce > Store connection) lets you test the connection from here. Galleries and attribution work without it. The old magic-link pairing was removed in version 1.1.1: if you started it, paste a connection key here instead, and connect orders and the catalogue in the Order webhook section.', 'idukki-for-woocommerce'),
                'id'    => 'idukki_wc_connection',
            ),
            array(
                'title'   => __('Connection key', 'idukki-for-woocommerce'),
                'id'      => IDUKKI_WC_OPT_CONNECTION_KEY,
                'type'    => 'idukki_secret',
                'default' => '',
            ),
            array(
                'title'    => __('API base URL', 'idukki-for-woocommerce'),
                'id'       => IDUKKI_WC_OPT_API_BASE,
                'type'     => 'text',
                'default'  => IDUKKI_WC_DEFAULT_API_BASE,
                'desc_tip' => __('Leave as is unless Idukki support asks you to change it. Idukki API hosts over https only.', 'idukki-for-woocommerce'),
                'css'      => 'min-width:360px',
            ),
            array(
                'title'     => __('Status', 'idukki-for-woocommerce'),
                'id'        => 'idukki_wc_status',
                'type'      => 'idukki_status',
                'is_option' => false, // Display only; save_fields() skips it.
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'idukki_wc_connection',
            ),
        );
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own settings-tab hook.
        return apply_filters('woocommerce_get_settings_' . $this->id, $settings, $current_section);
    }

    public function output() {
        global $current_section;
        if ('webhooks' === $current_section) {
            // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce reads this global to hide its Save button.
            $GLOBALS['hide_save_button'] = true;
            $this->output_webhooks();
            return;
        }
        WC_Admin_Settings::output_fields($this->get_settings(''));
    }

    public function save() {
        global $current_section;
        if ('' !== $current_section) {
            return;
        }
        WC_Admin_Settings::save_fields($this->get_settings(''));
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own settings-tab hook.
        do_action('woocommerce_update_options_' . $this->id);
    }

    // -----------------------------------------------------------------
    // Order webhook section
    // -----------------------------------------------------------------
    private function output_webhooks() {
        $webhooks = idukki_wc_get_our_webhooks();
        $url      = idukki_wc_order_webhook_url(idukki_wc_api_base());
        ?>
        <h2><?php esc_html_e('Order webhook', 'idukki-for-woocommerce'); ?></h2>
        <p style="max-width:780px">
            <?php esc_html_e('Idukki records your orders through WooCommerce webhooks. Each order WooCommerce sends includes the gallery visitor ID this plugin saves at checkout, which is what makes proven attribution possible.', 'idukki-for-woocommerce'); ?>
        </p>

        <?php if ('' !== self::$fresh_secret) : ?>
            <div class="notice notice-warning inline" style="max-width:780px">
                <p><strong><?php esc_html_e('Webhook secret (shown once here):', 'idukki-for-woocommerce'); ?></strong></p>
                <p><input type="text" readonly class="large-text code" value="<?php echo esc_attr(self::$fresh_secret); ?>" onclick="this.select()"></p>
                <p><?php esc_html_e('Paste it into Idukki as the webhook secret now. WooCommerce also keeps it on each webhook under Settings > Advanced > Webhooks.', 'idukki-for-woocommerce'); ?></p>
            </div>
        <?php endif; ?>

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e('Delivery URL', 'idukki-for-woocommerce'); ?></th>
                <td><code><?php echo esc_html($url); ?></code></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Store URL to enter in Idukki', 'idukki-for-woocommerce'); ?></th>
                <td><code><?php echo esc_html(home_url()); ?></code></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Webhooks created by this plugin', 'idukki-for-woocommerce'); ?></th>
                <td>
                    <?php if (empty($webhooks)) : ?>
                        <?php esc_html_e('None yet.', 'idukki-for-woocommerce'); ?>
                    <?php else : ?>
                        <ul style="margin:0">
                        <?php foreach ($webhooks as $webhook) : ?>
                            <li>
                                <?php
                                printf(
                                    /* translators: 1: webhook name, 2: topic, 3: status, 4: failure count */
                                    esc_html__('%1$s (%2$s): %3$s, %4$d failed deliveries', 'idukki-for-woocommerce'),
                                    esc_html($webhook->get_name()),
                                    esc_html($webhook->get_topic()),
                                    esc_html($webhook->get_status()),
                                    (int) $webhook->get_failure_count()
                                );
                                ?>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <p>
            <?php if (empty($webhooks)) : ?>
                <button type="submit" class="button button-primary" name="idukki_action" value="create_webhooks">
                    <?php esc_html_e('Create the order webhook for me', 'idukki-for-woocommerce'); ?>
                </button>
            <?php else : ?>
                <button type="submit" class="button" name="idukki_action" value="delete_webhooks"
                    onclick="return confirm('<?php echo esc_js(__('Delete the Idukki order webhooks? Idukki stops receiving new orders until you create them again.', 'idukki-for-woocommerce')); ?>')">
                    <?php esc_html_e('Remove Idukki order webhooks', 'idukki-for-woocommerce'); ?>
                </button>
            <?php endif; ?>
        </p>

        <h3><?php esc_html_e('Then, in Idukki', 'idukki-for-woocommerce'); ?></h3>
        <ol style="max-width:780px">
            <li><?php esc_html_e('In WooCommerce > Settings > Advanced > REST API, add a key with Read permission. Keep the consumer key and secret.', 'idukki-for-woocommerce'); ?></li>
            <li><?php esc_html_e('In the Idukki dashboard, open the WooCommerce integration. Enter the store URL above, the consumer key, and the webhook secret to receive orders.', 'idukki-for-woocommerce'); ?></li>
            <li><?php esc_html_e('Save the same consumer key and secret as catalogue credentials there and run a catalogue sync, so tagged products match your store.', 'idukki-for-woocommerce'); ?></li>
        </ol>

        <h3><?php esc_html_e('Prefer to do it by hand?', 'idukki-for-woocommerce'); ?></h3>
        <p style="max-width:780px">
            <?php esc_html_e('WooCommerce > Settings > Advanced > Webhooks > Add webhook: topic Order created (add a second one for Order updated), delivery URL as above, a secret of your choice, API version WP REST API Integration v3, status Active. Use the same secret in Idukki.', 'idukki-for-woocommerce'); ?>
        </p>
        <?php
    }
}
