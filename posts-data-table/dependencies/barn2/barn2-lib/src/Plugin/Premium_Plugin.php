<?php

namespace Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin;

use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Admin\Sale_Notice;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\Admin\Plugin_Updater;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\License\Admin\License_Expired_Lock;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\License\Admin\License_Key_Setting;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\License\Admin\License_Notices;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\License\EDD_Licensing;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\License\License_Checker;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\License\Plugin_License;
/**
 * Extends Simple_Plugin to add additional functions for premium plugins (i.e. with a license key).
 *
 * @package   Barn2\barn2-lib
 * @author    Barn2 Plugins <support@barn2.com>
 * @license   GPL-3.0
 * @copyright Barn2 Media Ltd
 * @version   2.0
 * @internal
 */
class Premium_Plugin extends Simple_Plugin implements Licensed_Plugin
{
    /**
     * Constructs a new premium plugin with the supplied plugin data.
     *
     * @param array  $data                 {
     * @type int     $id                   (required) The plugin ID. This should be the EDD Download ID.
     * @type string  $name                 (required) The plugin name.
     * @type string  $version              (required) The plugin version, e.g. '1.2.3'.
     * @type string  $file                 (required) The main plugin __FILE__.
     * @type boolean $is_woocommerce       true if this is a WooCommerce plugin.
     * @type boolean $is_edd               true if this is an EDD plugin.
     * @type string  $documentation_path   The path to the plugin documentation, relative to https://barn2.com
     * @type string  $settings_path        The plugin settings path, relative to /wp-admin
     * @type string  $license_setting_path The license setting path, relative to /wp-admin. Only specify if different to $settings_path.
     * @type string  $legacy_db_prefix     Legacy DB prefix. Only for older plugins which migrated from the previous license system.
     * @type string  $sales_channel        Plugin::CHANNEL_BARN2 (default) or Plugin::CHANNEL_WOO. Fixed by the build for each zip.
     * @type array|false $license_overlay  Where the expired-license overlay shows. Default from $settings_path; false = off. See readme "Expired license lock".
     * @type array|false $license_guard    What the expired-license guard blocks. Default from $settings_path; false = off. See readme "Expired license lock".
     *                                     }
     */
    public function __construct(array $data)
    {
        parent::__construct(\array_merge(['license_setting_path' => '', 'legacy_db_prefix' => '', 'license_overlay' => null, 'license_guard' => null], $data));
        $this->data['license_setting_path'] = \ltrim($this->data['license_setting_path'], '/');
        // A build for another sales channel, such as the Woo Marketplace, has no Barn2 licensing services at all.
        if (!$this->uses_barn2_licensing()) {
            return;
        }
        $this->add_service('license', new Plugin_License($this->get_id(), EDD_Licensing::instance(), $this->get_legacy_db_prefix(), $this->get_license_group()));
        $this->add_service('plugin_updater', new Plugin_Updater($this, EDD_Licensing::instance()));
        $this->add_service('license_checker', new License_Checker($this->get_file(), $this->get_license()));
        $this->add_service('license_setting', new License_Key_Setting($this->get_license(), $this->is_woocommerce(), $this->is_edd()));
        $this->add_service('license_notices', new License_Notices($this));
        $this->add_service('license_expired_lock', new License_Expired_Lock($this, $this->data['license_overlay'], $this->data['license_guard']));
        // Sale banner on the settings page. Dates, codes and wording come from the API site.
        $this->add_service('sale_notice', new Sale_Notice(['source' => 'remote', 'plugin' => $this]));
    }
    public function maybe_load_plugin()
    {
        if ($this->requirements()->check()) {
            \add_action('after_setup_theme', [$this, 'start_standard_services']);
            if ($this->has_valid_license()) {
                \add_action('after_setup_theme', [$this, 'start_premium_services']);
            }
        }
    }
    /**
     * Get the plugin license.
     *
     * @return \Barn2\Lib\Plugin\License\License|null The license, or null when the build doesn't use Barn2 licensing.
     */
    public function get_license()
    {
        return $this->get_service('license');
    }
    /**
     * Get the license setting.
     *
     * @return \Barn2\Lib\Plugin\License\Admin\License_Setting|null The setting, or null when the build doesn't use Barn2 licensing.
     */
    public function get_license_setting()
    {
        return $this->get_service('license_setting');
    }
    /**
     * Can this plugin run its premium features?
     *
     * On the Barn2 channel that needs a valid license. A build for another sales channel is licensed by that
     * channel, so it always returns true there. Use this, not get_license()->is_valid(), to gate a feature.
     *
     * @return boolean true if the premium features can run.
     */
    public function has_valid_license()
    {
        return !$this->uses_barn2_licensing() || $this->get_license()->is_valid();
    }
    public function get_license_page_url()
    {
        // Default to plugin settings URL if there's no license setting path.
        return !empty($this->data['license_setting_path']) ? \admin_url($this->data['license_setting_path']) : parent::get_settings_page_url();
    }
    public function get_legacy_db_prefix()
    {
        return $this->data['legacy_db_prefix'];
    }
}
