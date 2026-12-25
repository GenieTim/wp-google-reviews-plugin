<?php

/**
 * The few WordPress functions the plugin needs to render the shortcode.
 */

define('WP_GOOGLE_REVIEWS_VERSION', 'test');
define('HOUR_IN_SECONDS', 3600);
$_SERVER['SERVER_ADDR'] = '127.0.0.1';

$GLOBALS['wp_filters'] = [];
$GLOBALS['wp_transients'] = [];

function add_filter($name, $callback) { $GLOBALS['wp_filters'][$name][] = $callback; }
function add_action($name, $callback) {}
function add_shortcode($name, $callback) {}
function apply_filters($name, $value) {
    foreach ($GLOBALS['wp_filters'][$name] ?? [] as $callback) {
        $value = $callback($value);
    }
    return $value;
}
function is_admin() { return false; }
function __($text) { return $text; }
function esc_attr($text) { return htmlspecialchars($text, ENT_QUOTES); }
function plugin_dir_path($file) { return dirname($file) . '/'; }
function plugin_dir_url($file) { return 'https://example.com/plugin/'; }
function plugins_url($path) { return 'https://example.com/plugin/' . $path; }
function admin_url($path) { return 'https://example.com/wp-admin/' . $path; }
function wp_enqueue_script() {}
function wp_enqueue_style() {}
function wp_localize_script() {}
function get_locale() { return 'de_CH'; }
function get_option($name) { return ['general_google_api_key' => 'test-key']; }
function wp_cache_get($key) { return false; }
function wp_cache_set($key, $value) {}
// like WordPress, store transients serialized
function get_transient($key) {
    return isset($GLOBALS['wp_transients'][$key]) ? unserialize($GLOBALS['wp_transients'][$key]) : false;
}
function set_transient($key, $value) { $GLOBALS['wp_transients'][$key] = serialize($value); }

require_once __DIR__ . '/../includes/WpGoogleReviews.php';
