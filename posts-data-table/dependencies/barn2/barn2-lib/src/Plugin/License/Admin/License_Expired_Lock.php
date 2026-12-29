<?php

namespace Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\License\Admin;

use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Plugin\Licensed_Plugin;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Registerable;
use Barn2\Plugin\Posts_Table_Search_Sort\Dependencies\Lib\Service\Core_Service;
/**
 * Starts the expired-license guard and overlay for a premium plugin.
 *
 * {@see \Barn2\Lib\Plugin\Premium_Plugin} adds this for every plugin on the Barn2
 * channel, so plugins don't register {@see License_Expired_Guard} or
 * {@see License_Expired_Overlay} themselves. Both get a default worked out from
 * the plugin's settings page. The plugin can adjust or turn off either one with
 * the `license_overlay` and `license_guard` keys in its plugin data:
 *
 *   - null (or left out): use the default. An empty default still starts the
 *     part, so the plugin's `barn2_license_overlay_screens_{id}` or
 *     `barn2_license_guard_config_{id}` filter can fill it in.
 *   - false: turn it off. The part's filter doesn't run.
 *   - license_overlay as a keyed array (e.g. [ 'target' => '.barn2-settings' ]):
 *     merged into the default screen. As a list of screens: replaces it.
 *   - license_guard as an array: merged over the default config, key by key.
 *
 * A plugin that still registers its own guard or overlay keeps it, and the lock
 * skips that part. The decision waits until late on `after_setup_theme`, after
 * the plugin's standard services have registered theirs.
 *
 * @package   Barn2\barn2-lib
 * @author    Barn2 Plugins <support@barn2.com>
 * @license   GPL-3.0
 * @copyright Barn2 Media Ltd
 * @internal
 */
class License_Expired_Lock implements Registerable, Core_Service
{
    /**
     * Priority on `after_setup_theme` for starting the guard and overlay.
     *
     * Standard and premium services start at 10, so a guard or overlay that a
     * plugin registers from one of those is already known by then.
     */
    const START_PRIORITY = 100;
    /**
     * The default overlay covers the page content, so the admin menu and toolbar stay usable.
     */
    private const DEFAULT_TARGET = '#wpbody-content';
    /**
     * WooCommerce's own settings tabs. A settings path on one of these only gets
     * defaults when it names a section, so a WooCommerce section is never locked.
     */
    private const WC_CORE_TABS = ['general', 'products', 'tax', 'shipping', 'checkout', 'account', 'email', 'integration', 'advanced', 'site-visibility', 'point-of-sale'];
    /**
     * Screen keys the overlay matches on. A screen without any of them would match every admin screen.
     */
    private const SCREEN_MATCHERS = ['hook', 'page', 'tab', 'section'];
    /**
     * The licensed plugin.
     *
     * @var Licensed_Plugin
     */
    private $plugin;
    /**
     * The plugin's `license_overlay` data.
     *
     * @var array|false|null
     */
    private $overlay_data;
    /**
     * The plugin's `license_guard` data.
     *
     * @var array|false|null
     */
    private $guard_data;
    /**
     * Whether start() has run.
     *
     * @var bool
     */
    private $started = \false;
    /**
     * The overlay this lock started, if any.
     *
     * @var License_Expired_Overlay|null
     */
    private $overlay = null;
    /**
     * The guard this lock started, if any.
     *
     * @var License_Expired_Guard|null
     */
    private $guard = null;
    /**
     * Constructor.
     *
     * @param Licensed_Plugin  $plugin  The licensed plugin.
     * @param array|false|null $overlay The plugin's `license_overlay` data.
     * @param array|false|null $guard   The plugin's `license_guard` data.
     */
    public function __construct(Licensed_Plugin $plugin, $overlay = null, $guard = null)
    {
        $this->plugin = $plugin;
        $this->overlay_data = $overlay;
        $this->guard_data = $guard;
    }
    /**
     * Start the guard and overlay once `after_setup_theme` has run.
     *
     * @return void
     */
    public function register() : void
    {
        if (\did_action('after_setup_theme') && !\doing_action('after_setup_theme')) {
            $this->start();
            return;
        }
        \add_action('after_setup_theme', [$this, 'start'], self::START_PRIORITY);
    }
    /**
     * Build and register the overlay and guard, skipping a part the plugin
     * registered itself or turned off. Runs once.
     *
     * @return void
     */
    public function start() : void
    {
        if ($this->started) {
            return;
        }
        $this->started = \true;
        $plugin_id = $this->plugin->get_id();
        // A part with an empty default still starts, so the plugin's filter can fill it in. Only false turns it off.
        if (\false !== $this->overlay_data && !License_Expired_Overlay::is_registered_for($plugin_id)) {
            $this->overlay = new License_Expired_Overlay($this->plugin, $this->get_overlay_screens());
            $this->overlay->register();
        }
        if (\false !== $this->guard_data && !License_Expired_Guard::is_registered_for($plugin_id)) {
            $this->guard = new License_Expired_Guard($this->plugin, $this->get_guard_config());
            $this->guard->register();
        }
    }
    /**
     * The screens the overlay shows on: the plugin's `license_overlay` data applied to the default screen.
     *
     * @return array List of screen specs, in the format {@see License_Expired_Overlay} takes.
     */
    public function get_overlay_screens() : array
    {
        if (\false === $this->overlay_data) {
            return [];
        }
        $default = $this->get_default_screen();
        if (!\is_array($this->overlay_data)) {
            $screens = $default ? [$default] : [];
        } elseif (\array_values($this->overlay_data) === $this->overlay_data) {
            $screens = $this->overlay_data;
        } else {
            $screens = [\array_merge($default, $this->overlay_data)];
        }
        $matched = [];
        foreach ($screens as $screen) {
            if ($this->has_matcher($screen)) {
                $matched[] = $screen;
            }
        }
        return $matched;
    }
    /**
     * The guard config: the plugin's `license_guard` data merged over the default config.
     *
     * @return array Config in the format {@see License_Expired_Guard} takes.
     */
    public function get_guard_config() : array
    {
        if (\false === $this->guard_data) {
            return [];
        }
        $default = $this->get_default_guard_config();
        return \is_array($this->guard_data) ? \array_merge($default, $this->guard_data) : $default;
    }
    /**
     * The overlay this lock started.
     *
     * @return License_Expired_Overlay|null Null until start() builds one.
     */
    public function get_overlay() : ?License_Expired_Overlay
    {
        return $this->overlay;
    }
    /**
     * The guard this lock started.
     *
     * @return License_Expired_Guard|null Null until start() builds one.
     */
    public function get_guard() : ?License_Expired_Guard
    {
        return $this->guard;
    }
    /**
     * The default overlay screen: the plugin's settings page, covering the page content.
     *
     * @return array The screen spec, or an empty array when the settings page gets no defaults.
     */
    private function get_default_screen() : array
    {
        $args = $this->get_settings_args();
        if (!$this->has_defaults($args)) {
            return [];
        }
        $screen = ['page' => $args['page']];
        if ('' !== $args['tab']) {
            $screen['tab'] = $args['tab'];
        }
        if ('' !== $args['section']) {
            $screen['section'] = $args['section'];
        }
        $screen['target'] = self::DEFAULT_TARGET;
        return $screen;
    }
    /**
     * The default guard config: block saves of the plugin's WooCommerce settings section.
     *
     * Other settings pages save in plugin-specific ways, so they get nothing by default.
     *
     * @return array
     */
    private function get_default_guard_config() : array
    {
        $args = $this->get_settings_args();
        if (!$this->has_defaults($args) || 'wc-settings' !== $args['page']) {
            return [];
        }
        return ['wc_settings' => [['tab' => $args['tab'], 'section' => $args['section'], 'notice' => \true]]];
    }
    /**
     * Whether the settings page clearly belongs to the plugin, so defaults can't lock someone else's settings.
     *
     * Outside WooCommerce settings there's no telling whether a tab or section belongs to this plugin or to
     * the plugin that owns the page. Live Preview's settings, for example, are fields inside Product Options'
     * own General tab. So there, only a settings path that names just the page gets defaults.
     *
     * @param array $args The settings page's `page`, `tab` and `section` args.
     * @return bool
     */
    private function has_defaults(array $args)
    {
        if ('' === $args['page']) {
            return \false;
        }
        if ('wc-settings' !== $args['page']) {
            return '' === $args['tab'] && '' === $args['section'];
        }
        return '' !== $args['tab'] && ('' !== $args['section'] || !\in_array($args['tab'], self::WC_CORE_TABS, \true));
    }
    /**
     * The `page`, `tab` and `section` args of the plugin's settings page URL.
     *
     * @return array Each arg as a string, '' when it's missing.
     */
    private function get_settings_args()
    {
        $args = ['page' => '', 'tab' => '', 'section' => ''];
        $url = (string) $this->plugin->get_settings_page_url();
        if ('' === $url) {
            return $args;
        }
        $query = \wp_parse_url($url, \PHP_URL_QUERY);
        if (!\is_string($query) || '' === $query) {
            return $args;
        }
        \parse_str($query, $parsed);
        foreach (\array_keys($args) as $key) {
            if (isset($parsed[$key]) && \is_string($parsed[$key])) {
                $args[$key] = $parsed[$key];
            }
        }
        return $args;
    }
    /**
     * Whether a screen spec says where to show the overlay.
     *
     * @param mixed $screen A screen spec: a hook suffix string or an array.
     * @return bool
     */
    private function has_matcher($screen)
    {
        if (\is_string($screen)) {
            return '' !== $screen;
        }
        if (!\is_array($screen)) {
            return \false;
        }
        foreach (self::SCREEN_MATCHERS as $key) {
            if (isset($screen[$key]) && \is_string($screen[$key]) && '' !== $screen[$key]) {
                return \true;
            }
        }
        return \false;
    }
}
