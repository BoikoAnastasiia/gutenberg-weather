<?php
/**
 * Plugin Name:       WP Weather Block
 * Plugin URI:        https://github.com/your-vendor/wp-weather-block
 * Description:       A Gutenberg block displaying two post cards and a live weather snippet.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Your Name
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-weather-block
 * Domain Path:       /languages
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WP_WEATHER_BLOCK_VERSION', '1.0.0' );
define( 'WP_WEATHER_BLOCK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_WEATHER_BLOCK_URL', plugin_dir_url( __FILE__ ) );

require_once WP_WEATHER_BLOCK_DIR . 'vendor/autoload.php';

add_action( 'plugins_loaded', [ \WpWeatherBlock\Plugin::class, 'get_instance' ] );
