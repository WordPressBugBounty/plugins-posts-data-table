<?php

namespace Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin;

use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\Admin\Notice_Provider;
/**
 * Basic interface implemented by all Barn2 plugins.
 *
 * @package   Barn2\barn2-lib
 * @author    Barn2 Plugins <support@barn2.com>
 * @license   GPL-3.0
 * @copyright Barn2 Media Ltd
 * @version   1.2
 * @internal
 */
interface Plugin
{
    /**
     * The plugin is sold on barn2.com, with Barn2 licensing and updates.
     */
    const CHANNEL_BARN2 = 'barn2';
    /**
     * The plugin is sold on the Woo Marketplace, where Woo handles licensing and updates.
     */
    const CHANNEL_WOO = 'woo';
    /**
     * Get the plugin ID.
     *
     * $return int The plugin ID.
     */
    public function get_id();
    /**
     * Gets the name of this plugin.
     *
     * @return string The plugin name.
     */
    public function get_name();
    /**
     * Gets the plugin version number (e.g. 1.3.2).
     *
     * @return string The version number.
     */
    public function get_version();
    /**
     * Gets the full path to the main plugin file.
     *
     * @return string The main plugin file.
     */
    public function get_file();
    /**
     * Get the 'basename' for the plugin (e.g. my-plugin/my-plugin.php).
     *
     * @return string The plugin basename.
     */
    public function get_basename();
    /**
     * Get the slug for this plugin (e.g. my-plugin).
     *
     * @return string The plugin slug.
     */
    public function get_slug();
    /**
     * Get the full path to the plugin folder, with trailing slash (e.g. /wp-content/plugins/my-plugin/).
     *
     * @return string The plugin directory path.
     */
    public function get_dir_path();
    /**
     * Get the URL to the plugin folder, with trailing slash.
     *
     * @return string (URL)
     */
    public function get_dir_url();
    /**
     * Get the WooCommerce features to declare compatibility.
     *
     * @return boolean[] An array of WooCommerce features to declare compatibility with.
     */
    public function get_woocommerce_features();
    /**
     * Is this plugin a WooCommerce extension?
     *
     * @return boolean true if it's a WooCommerce extension.
     */
    public function is_woocommerce();
    /**
     * Is this plugin an Easy Digital Downloads extension?
     *
     * @return boolean true if it's an EDD extension.
     */
    public function is_edd();
    /**
     * Get the settings page URL in the WordPress admin.
     *
     * @return string (URL)
     */
    public function get_settings_page_url();
    /**
     * Get the documentation URL for this plugin.
     *
     * @return string (URL)
     */
    public function get_documentation_url();
    /**
     * Get the support URL for this plugin.
     *
     * @return string (URL)
     */
    public function get_support_url();
    /**
     * Get the plugin data.
     *
     * @return Plugin_Data
     */
    public function plugin_data();
    /**
     * Get the plugin notice provider.
     *
     * @return Notice_Provider
     */
    public function notices();
    /**
     * Get the plugin requirements.
     *
     * @return Requirements
     */
    public function requirements();
    /**
     * Get the license group for this plugin.
     *
     * @return string The license group.
     */
    public function get_license_group();
    /**
     * Get the sales channel this build of the plugin is for.
     *
     * @return string One of the CHANNEL_* constants.
     */
    public function get_sales_channel();
    /**
     * Does this build use Barn2 licensing, updates and notices?
     *
     * False for a build sold through another channel, such as the Woo Marketplace. Nothing in such a build
     * should check a Barn2 license or contact barn2.com.
     *
     * @return boolean true if Barn2 handles licensing for this build.
     */
    public function uses_barn2_licensing();
}
