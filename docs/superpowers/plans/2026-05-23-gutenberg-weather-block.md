# Gutenberg Weather Block Plugin — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a custom WordPress plugin with a single Gutenberg block that displays two post cards and a live OpenWeatherMap weather snippet, matching the provided Figma design.

**Architecture:** PSR-4 autoloaded PHP classes handle all server-side logic (API fetching, caching, AJAX, WP-CLI, admin settings). The Gutenberg block is a dynamic block (PHP render callback, `save.js` returns `null`). The React editor UI is compiled via `@wordpress/scripts`. Weather data is fetched server-side only (API key never touches the frontend).

**Tech Stack:** PHP 8.0+, Composer/PSR-4, WordPress 6.4+, React (via `@wordpress/scripts`), SCSS, @wordpress/block-editor, OpenWeatherMap API, WP Transients API, WP-CLI.

---

## File Map

```
wp-weather-block/
├── wp-weather-block.php              # Plugin header + bootstrap require
├── composer.json                     # PSR-4 autoloader config
├── package.json                      # JS deps (@wordpress/scripts)
├── .wp-env.json                      # Local WP environment (wp-env)
├── README.md                         # Setup + usage documentation
│
├── includes/
│   ├── class-plugin.php              # Singleton bootstrap, hook registration
│   ├── class-admin-settings.php      # Admin settings page (API key)
│   ├── class-weather-api.php         # OpenWeatherMap fetch + transient cache
│   ├── class-ajax-handler.php        # wp_ajax hooks, JSON response
│   ├── class-block-renderer.php      # register_block_type + render callback
│   └── cli/
│       └── class-weather-cache-command.php  # WP-CLI: clear weather cache
│
└── src/
    ├── block.json                    # Block metadata
    ├── index.js                      # registerBlockType entry
    ├── edit.js                       # React editor UI
    ├── save.js                       # Returns null (dynamic block)
    ├── components/
    │   ├── PostSelector.js           # ComboboxControl to pick a post
    │   └── WeatherToggles.js         # ToggleControl list for weather fields
    ├── editor.scss                   # Editor-only styles
    └── style.scss                    # Frontend + editor shared styles
```

---

## Task 1: Build System & Project Scaffold

**Files:**
- Create: `wp-weather-block/composer.json`
- Create: `wp-weather-block/package.json`
- Create: `wp-weather-block/.wp-env.json`

- [ ] **Step 1.1: Create `composer.json`**

```json
{
  "name": "your-vendor/wp-weather-block",
  "description": "Gutenberg block with post cards and weather snippet",
  "type": "wordpress-plugin",
  "require": {
    "php": ">=8.0"
  },
  "autoload": {
    "psr-4": {
      "WpWeatherBlock\\": "includes/"
    }
  },
  "config": {
    "optimize-autoloader": true
  }
}
```

- [ ] **Step 1.2: Create `package.json`**

```json
{
  "name": "wp-weather-block",
  "version": "1.0.0",
  "description": "WordPress Gutenberg weather block",
  "scripts": {
    "build": "wp-scripts build src/index.js --output-path=build",
    "start": "wp-scripts start src/index.js --output-path=build",
    "lint:js": "wp-scripts lint-js src/",
    "lint:css": "wp-scripts lint-style src/"
  },
  "devDependencies": {
    "@wordpress/scripts": "^27.0.0"
  },
  "dependencies": {
    "@wordpress/block-editor": "*",
    "@wordpress/blocks": "*",
    "@wordpress/components": "*",
    "@wordpress/element": "*",
    "@wordpress/i18n": "*"
  }
}
```

- [ ] **Step 1.3: Create `.wp-env.json` for local development**

```json
{
  "core": "WordPress/WordPress",
  "plugins": ["."],
  "themes": [],
  "port": 8888
}
```

- [ ] **Step 1.4: Install dependencies**

```bash
cd /Users/admin/Desktop/wp-weather-block
composer install
npm install
```

Expected: `vendor/` folder created with autoloader, `node_modules/` populated.

- [ ] **Step 1.5: Commit**

```bash
git init
git add composer.json package.json .wp-env.json
git commit -m "chore: add build system scaffold"
```

---

## Task 2: Main Plugin File & Bootstrap

**Files:**
- Create: `wp-weather-block.php`
- Create: `includes/class-plugin.php`

- [ ] **Step 2.1: Create `wp-weather-block.php`**

```php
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
```

- [ ] **Step 2.2: Create `includes/class-plugin.php`**

```php
<?php

declare(strict_types=1);

namespace WpWeatherBlock;

class Plugin {

    private static ?self $instance = null;

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->register_hooks();
    }

    private function register_hooks(): void {
        $settings = new AdminSettings();
        $settings->register();

        $weather_api = new WeatherApi();
        $ajax        = new AjaxHandler( $weather_api );
        $ajax->register();

        $renderer = new BlockRenderer();
        $renderer->register();

        if ( defined( 'WP_CLI' ) && WP_CLI ) {
            \WP_CLI::add_command( 'weather-block', \WpWeatherBlock\Cli\WeatherCacheCommand::class );
        }
    }
}
```

- [ ] **Step 2.3: Verify autoloading resolves correctly**

```bash
cd /Users/admin/Desktop/wp-weather-block
php -r "require 'vendor/autoload.php'; echo class_exists('WpWeatherBlock\\Plugin') ? 'OK' : 'FAIL';"
```

Expected output: `OK`

- [ ] **Step 2.4: Commit**

```bash
git add wp-weather-block.php includes/class-plugin.php
git commit -m "feat: add plugin bootstrap and singleton Plugin class"
```

---

## Task 3: Admin Settings Page (API Key)

**Files:**
- Create: `includes/class-admin-settings.php`

- [ ] **Step 3.1: Create `includes/class-admin-settings.php`**

```php
<?php

declare(strict_types=1);

namespace WpWeatherBlock;

class AdminSettings {

    private const OPTION_API_KEY  = 'wp_weather_block_api_key';
    private const MENU_SLUG       = 'wp-weather-block-settings';

    public function register(): void {
        add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
    }

    public function add_settings_page(): void {
        add_options_page(
            __( 'WP Weather Block Settings', 'wp-weather-block' ),
            __( 'Weather Block', 'wp-weather-block' ),
            'manage_options',
            self::MENU_SLUG,
            [ $this, 'render_settings_page' ]
        );
    }

    public function register_settings(): void {
        register_setting(
            'wp_weather_block_settings_group',
            self::OPTION_API_KEY,
            [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '',
            ]
        );

        add_settings_section(
            'wp_weather_block_main_section',
            __( 'API Configuration', 'wp-weather-block' ),
            null,
            self::MENU_SLUG
        );

        add_settings_field(
            'wp_weather_block_api_key_field',
            __( 'OpenWeatherMap API Key', 'wp-weather-block' ),
            [ $this, 'render_api_key_field' ],
            self::MENU_SLUG,
            'wp_weather_block_main_section'
        );
    }

    public function render_api_key_field(): void {
        $value = esc_attr( get_option( self::OPTION_API_KEY, '' ) );
        ?>
        <input
            type="password"
            id="wp_weather_block_api_key"
            name="<?php echo esc_attr( self::OPTION_API_KEY ); ?>"
            value="<?php echo $value; ?>"
            class="regular-text"
            autocomplete="off"
        />
        <p class="description">
            <?php esc_html_e( 'Enter your OpenWeatherMap API key. It will never be exposed in frontend source code.', 'wp-weather-block' ); ?>
        </p>
        <?php
    }

    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-weather-block' ) );
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'wp_weather_block_settings_group' );
                do_settings_sections( self::MENU_SLUG );
                submit_button( __( 'Save Settings', 'wp-weather-block' ) );
                ?>
            </form>
        </div>
        <?php
    }

    public static function get_api_key(): string {
        return (string) get_option( self::OPTION_API_KEY, '' );
    }
}
```

- [ ] **Step 3.2: Verify class resolves**

```bash
php -r "require 'vendor/autoload.php'; echo class_exists('WpWeatherBlock\\AdminSettings') ? 'OK' : 'FAIL';"
```

Expected: `OK`

- [ ] **Step 3.3: Commit**

```bash
git add includes/class-admin-settings.php
git commit -m "feat: add admin settings page for OpenWeatherMap API key"
```

---

## Task 4: Weather API Class (Fetch + Transient Cache)

**Files:**
- Create: `includes/class-weather-api.php`

- [ ] **Step 4.1: Create `includes/class-weather-api.php`**

```php
<?php

declare(strict_types=1);

namespace WpWeatherBlock;

class WeatherApi {

    private const API_URL         = 'https://api.openweathermap.org/data/2.5/weather';
    private const CACHE_TTL       = HOUR_IN_SECONDS;
    private const CACHE_KEY_PREFIX = 'wp_weather_block_';

    public function get_weather( float $lat, float $lon ): array|\WP_Error {
        $cache_key = $this->build_cache_key( $lat, $lon );
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $api_key = AdminSettings::get_api_key();
        if ( empty( $api_key ) ) {
            return new \WP_Error( 'missing_api_key', __( 'OpenWeatherMap API key is not configured.', 'wp-weather-block' ) );
        }

        $response = wp_remote_get(
            add_query_arg(
                [
                    'lat'   => $lat,
                    'lon'   => $lon,
                    'appid' => $api_key,
                    'units' => 'metric',
                ],
                self::API_URL
            ),
            [ 'timeout' => 10 ]
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $status ) {
            return new \WP_Error(
                'api_error',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'OpenWeatherMap API returned status %d.', 'wp-weather-block' ),
                    $status
                )
            );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $body ) ) {
            return new \WP_Error( 'invalid_response', __( 'Invalid response from weather API.', 'wp-weather-block' ) );
        }

        $data = $this->normalize( $body );
        set_transient( $cache_key, $data, self::CACHE_TTL );

        return $data;
    }

    public function clear_cache(): void {
        global $wpdb;

        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_' . self::CACHE_KEY_PREFIX . '%',
                '_transient_timeout_' . self::CACHE_KEY_PREFIX . '%'
            )
        );
    }

    private function build_cache_key( float $lat, float $lon ): string {
        return self::CACHE_KEY_PREFIX . md5( "{$lat}_{$lon}" );
    }

    private function normalize( array $data ): array {
        return [
            'location'    => $data['name'] ?? '',
            'temperature' => isset( $data['main']['temp'] ) ? round( (float) $data['main']['temp'], 1 ) : null,
            'feels_like'  => isset( $data['main']['feels_like'] ) ? round( (float) $data['main']['feels_like'], 1 ) : null,
            'condition'   => $data['weather'][0]['description'] ?? '',
            'humidity'    => $data['main']['humidity'] ?? null,
            'pressure'    => $data['main']['pressure'] ?? null,
            'wind_speed'  => isset( $data['wind']['speed'] ) ? round( (float) $data['wind']['speed'], 1 ) : null,
            'sunrise'     => isset( $data['sys']['sunrise'] ) ? (int) $data['sys']['sunrise'] : null,
            'sunset'      => isset( $data['sys']['sunset'] ) ? (int) $data['sys']['sunset'] : null,
            'icon'        => $data['weather'][0]['icon'] ?? '',
        ];
    }
}
```

- [ ] **Step 4.2: Verify class resolves**

```bash
php -r "require 'vendor/autoload.php'; echo class_exists('WpWeatherBlock\\WeatherApi') ? 'OK' : 'FAIL';"
```

Expected: `OK`

- [ ] **Step 4.3: Commit**

```bash
git add includes/class-weather-api.php
git commit -m "feat: add WeatherApi class with transient caching"
```

---

## Task 5: AJAX Handler

**Files:**
- Create: `includes/class-ajax-handler.php`

- [ ] **Step 5.1: Create `includes/class-ajax-handler.php`**

```php
<?php

declare(strict_types=1);

namespace WpWeatherBlock;

class AjaxHandler {

    private const ACTION = 'wp_weather_block_get_weather';

    public function __construct( private WeatherApi $weather_api ) {}

    public function register(): void {
        add_action( 'wp_ajax_' . self::ACTION, [ $this, 'handle' ] );
        add_action( 'wp_ajax_nopriv_' . self::ACTION, [ $this, 'handle' ] );
    }

    public function handle(): void {
        check_ajax_referer( self::ACTION, 'nonce' );

        $lat = filter_input( INPUT_POST, 'lat', FILTER_VALIDATE_FLOAT );
        $lon = filter_input( INPUT_POST, 'lon', FILTER_VALIDATE_FLOAT );

        if ( false === $lat || null === $lat || false === $lon || null === $lon ) {
            wp_send_json_error(
                [ 'message' => __( 'Invalid latitude or longitude.', 'wp-weather-block' ) ],
                400
            );
        }

        $result = $this->weather_api->get_weather( $lat, $lon );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error(
                [ 'message' => $result->get_error_message() ],
                500
            );
        }

        wp_send_json_success( $result );
    }
}
```

- [ ] **Step 5.2: Verify class resolves**

```bash
php -r "require 'vendor/autoload.php'; echo class_exists('WpWeatherBlock\\AjaxHandler') ? 'OK' : 'FAIL';"
```

Expected: `OK`

- [ ] **Step 5.3: Commit**

```bash
git add includes/class-ajax-handler.php
git commit -m "feat: add AJAX handler for weather data endpoint"
```

---

## Task 6: WP-CLI Command

**Files:**
- Create: `includes/cli/class-weather-cache-command.php`

- [ ] **Step 6.1: Create `includes/cli/class-weather-cache-command.php`**

```php
<?php

declare(strict_types=1);

namespace WpWeatherBlock\Cli;

use WpWeatherBlock\WeatherApi;

/**
 * Manages the WP Weather Block cache.
 */
class WeatherCacheCommand {

    /**
     * Clears cached weather data so the next AJAX request fetches fresh data.
     *
     * ## EXAMPLES
     *
     *     wp weather-block clear-cache
     *
     * @subcommand clear-cache
     */
    public function clear_cache( array $args, array $assoc_args ): void {
        $api = new WeatherApi();
        $api->clear_cache();

        \WP_CLI::success(
            __( 'Weather cache cleared. Next weather request will fetch fresh data from OpenWeatherMap.', 'wp-weather-block' )
        );
    }
}
```

- [ ] **Step 6.2: Verify class resolves**

```bash
php -r "require 'vendor/autoload.php'; echo class_exists('WpWeatherBlock\\Cli\\WeatherCacheCommand') ? 'OK' : 'FAIL';"
```

Expected: `OK`

- [ ] **Step 6.3: Commit**

```bash
git add includes/cli/class-weather-cache-command.php
git commit -m "feat: add WP-CLI command to clear weather transient cache"
```

---

## Task 7: Block Registration & PHP Render Callback

**Files:**
- Create: `includes/class-block-renderer.php`
- Create: `src/block.json`

- [ ] **Step 7.1: Create `src/block.json`**

```json
{
  "$schema": "https://schemas.wp.org/trunk/block.json",
  "apiVersion": 3,
  "name": "wp-weather-block/weather-posts",
  "version": "1.0.0",
  "title": "Weather & Posts",
  "category": "widgets",
  "icon": "cloud",
  "description": "Display two post cards and a live weather snippet.",
  "supports": {
    "html": false,
    "align": ["wide", "full"]
  },
  "attributes": {
    "postId1": { "type": "number", "default": 0 },
    "postId2": { "type": "number", "default": 0 },
    "latitude":  { "type": "number", "default": 50.45 },
    "longitude": { "type": "number", "default": 30.52 },
    "showLocation":    { "type": "boolean", "default": true },
    "showTemperature": { "type": "boolean", "default": true },
    "showFeelsLike":   { "type": "boolean", "default": true },
    "showCondition":   { "type": "boolean", "default": true },
    "showHumidity":    { "type": "boolean", "default": true },
    "showPressure":    { "type": "boolean", "default": true },
    "showWindSpeed":   { "type": "boolean", "default": true },
    "showSunrise":     { "type": "boolean", "default": true },
    "showSunset":      { "type": "boolean", "default": true }
  },
  "editorScript": "file:../build/index.js",
  "editorStyle":  "file:../build/index.css",
  "style":        "file:../build/style-index.css",
  "render":       "file:../includes/class-block-renderer.php"
}
```

> **Note:** The `render` field pointing to `class-block-renderer.php` uses the PHP render callback pattern. We register the block via `register_block_type` pointing to `block.json` and pass a `render_callback`.

- [ ] **Step 7.2: Create `includes/class-block-renderer.php`**

```php
<?php

declare(strict_types=1);

namespace WpWeatherBlock;

class BlockRenderer {

    public function register(): void {
        add_action( 'init', [ $this, 'register_block' ] );
    }

    public function register_block(): void {
        register_block_type(
            WP_WEATHER_BLOCK_DIR . 'src/block.json',
            [
                'render_callback' => [ $this, 'render' ],
            ]
        );

        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_data' ] );
    }

    public function enqueue_frontend_data(): void {
        wp_localize_script(
            'wp-weather-block-weather-posts-script',
            'wpWeatherBlock',
            [
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'wp_weather_block_get_weather' ),
                'action'  => 'wp_weather_block_get_weather',
            ]
        );
    }

    public function render( array $attributes, string $content, \WP_Block $block ): string {
        $post1 = $attributes['postId1'] ? get_post( $attributes['postId1'] ) : null;
        $post2 = $attributes['postId2'] ? get_post( $attributes['postId2'] ) : null;

        $lat = floatval( $attributes['latitude'] );
        $lon = floatval( $attributes['longitude'] );

        $weather_api  = new WeatherApi();
        $weather_data = $weather_api->get_weather( $lat, $lon );

        $wrapper_attributes = get_block_wrapper_attributes( [ 'class' => 'wp-weather-block' ] );

        ob_start();
        ?>
        <div <?php echo $wrapper_attributes; ?>>
            <div class="wp-weather-block__posts">
                <?php
                if ( $post1 ) {
                    echo $this->render_post_card( $post1 );
                }
                if ( $post2 ) {
                    echo $this->render_post_card( $post2 );
                }
                ?>
            </div>
            <div class="wp-weather-block__weather">
                <?php
                if ( is_wp_error( $weather_data ) ) {
                    echo '<p class="wp-weather-block__error">' . esc_html( $weather_data->get_error_message() ) . '</p>';
                } else {
                    echo $this->render_weather_snippet( $weather_data, $attributes );
                }
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_post_card( \WP_Post $post ): string {
        $thumbnail_id  = get_post_thumbnail_id( $post->ID );
        $thumbnail_url = $thumbnail_id
            ? esc_url( wp_get_attachment_image_url( $thumbnail_id, 'medium_large' ) )
            : '';

        $permalink    = esc_url( get_permalink( $post->ID ) );
        $title        = esc_html( get_the_title( $post->ID ) );
        $excerpt      = wp_trim_words( get_the_excerpt( $post->ID ), 20 );
        $date         = esc_html( get_the_date( '', $post->ID ) );
        $author_name  = esc_html( get_the_author_meta( 'display_name', $post->post_author ) );
        $category     = '';
        $categories   = get_the_category( $post->ID );
        if ( $categories ) {
            $category = esc_html( $categories[0]->name );
        }

        ob_start();
        ?>
        <article class="wp-weather-block__post-card">
            <?php if ( $thumbnail_url ) : ?>
            <a href="<?php echo $permalink; ?>" class="wp-weather-block__post-card-image-link" tabindex="-1" aria-hidden="true">
                <div class="wp-weather-block__post-card-image">
                    <?php echo wp_get_attachment_image( $thumbnail_id, 'medium_large', false, [ 'alt' => $title ] ); ?>
                </div>
            </a>
            <?php endif; ?>
            <div class="wp-weather-block__post-card-body">
                <?php if ( $category ) : ?>
                <span class="wp-weather-block__post-card-category"><?php echo $category; ?></span>
                <?php endif; ?>
                <h3 class="wp-weather-block__post-card-title">
                    <a href="<?php echo $permalink; ?>"><?php echo $title; ?></a>
                </h3>
                <p class="wp-weather-block__post-card-excerpt"><?php echo esc_html( $excerpt ); ?></p>
                <div class="wp-weather-block__post-card-meta">
                    <span class="wp-weather-block__post-card-author"><?php echo $author_name; ?></span>
                    <span class="wp-weather-block__post-card-date"><?php echo $date; ?></span>
                </div>
            </div>
        </article>
        <?php
        return ob_get_clean();
    }

    private function render_weather_snippet( array $data, array $attributes ): string {
        $sunrise = $data['sunrise'] ? esc_html( gmdate( 'H:i', $data['sunrise'] ) ) : '';
        $sunset  = $data['sunset']  ? esc_html( gmdate( 'H:i', $data['sunset'] ) )  : '';

        $icon_url = $data['icon']
            ? esc_url( 'https://openweathermap.org/img/wn/' . $data['icon'] . '@2x.png' )
            : '';

        ob_start();
        ?>
        <div class="wp-weather-block__weather-card" role="region" aria-label="<?php esc_attr_e( 'Weather information', 'wp-weather-block' ); ?>">
            <?php if ( $attributes['showLocation'] && $data['location'] ) : ?>
            <div class="wp-weather-block__weather-location">
                <span class="wp-weather-block__weather-icon-pin" aria-hidden="true">📍</span>
                <?php echo esc_html( $data['location'] ); ?>
            </div>
            <?php endif; ?>

            <div class="wp-weather-block__weather-main">
                <?php if ( $icon_url ) : ?>
                <img class="wp-weather-block__weather-icon" src="<?php echo $icon_url; ?>" alt="<?php echo esc_attr( $data['condition'] ); ?>" width="64" height="64" />
                <?php endif; ?>

                <?php if ( $attributes['showTemperature'] && null !== $data['temperature'] ) : ?>
                <div class="wp-weather-block__weather-temp">
                    <?php echo esc_html( $data['temperature'] ); ?>°C
                </div>
                <?php endif; ?>

                <?php if ( $attributes['showCondition'] && $data['condition'] ) : ?>
                <div class="wp-weather-block__weather-condition">
                    <?php echo esc_html( ucfirst( $data['condition'] ) ); ?>
                </div>
                <?php endif; ?>
            </div>

            <dl class="wp-weather-block__weather-details">
                <?php if ( $attributes['showFeelsLike'] && null !== $data['feels_like'] ) : ?>
                <div class="wp-weather-block__weather-detail-row">
                    <dt><?php esc_html_e( 'Feels like', 'wp-weather-block' ); ?></dt>
                    <dd><?php echo esc_html( $data['feels_like'] ); ?>°C</dd>
                </div>
                <?php endif; ?>

                <?php if ( $attributes['showHumidity'] && null !== $data['humidity'] ) : ?>
                <div class="wp-weather-block__weather-detail-row">
                    <dt><?php esc_html_e( 'Humidity', 'wp-weather-block' ); ?></dt>
                    <dd><?php echo esc_html( $data['humidity'] ); ?>%</dd>
                </div>
                <?php endif; ?>

                <?php if ( $attributes['showPressure'] && null !== $data['pressure'] ) : ?>
                <div class="wp-weather-block__weather-detail-row">
                    <dt><?php esc_html_e( 'Pressure', 'wp-weather-block' ); ?></dt>
                    <dd><?php echo esc_html( $data['pressure'] ); ?> hPa</dd>
                </div>
                <?php endif; ?>

                <?php if ( $attributes['showWindSpeed'] && null !== $data['wind_speed'] ) : ?>
                <div class="wp-weather-block__weather-detail-row">
                    <dt><?php esc_html_e( 'Wind', 'wp-weather-block' ); ?></dt>
                    <dd><?php echo esc_html( $data['wind_speed'] ); ?> m/s</dd>
                </div>
                <?php endif; ?>

                <?php if ( $attributes['showSunrise'] && $sunrise ) : ?>
                <div class="wp-weather-block__weather-detail-row">
                    <dt><?php esc_html_e( 'Sunrise', 'wp-weather-block' ); ?></dt>
                    <dd><?php echo $sunrise; ?></dd>
                </div>
                <?php endif; ?>

                <?php if ( $attributes['showSunset'] && $sunset ) : ?>
                <div class="wp-weather-block__weather-detail-row">
                    <dt><?php esc_html_e( 'Sunset', 'wp-weather-block' ); ?></dt>
                    <dd><?php echo $sunset; ?></dd>
                </div>
                <?php endif; ?>
            </dl>
        </div>
        <?php
        return ob_get_clean();
    }
}
```

- [ ] **Step 7.3: Commit**

```bash
git add includes/class-block-renderer.php src/block.json
git commit -m "feat: register dynamic Gutenberg block with PHP render callback"
```

---

## Task 8: React Editor UI

**Files:**
- Create: `src/index.js`
- Create: `src/edit.js`
- Create: `src/save.js`
- Create: `src/components/PostSelector.js`
- Create: `src/components/WeatherToggles.js`

- [ ] **Step 8.1: Create `src/save.js`**

```js
export default function save() {
    return null; // dynamic block — PHP renders the frontend
}
```

- [ ] **Step 8.2: Create `src/components/PostSelector.js`**

```js
import { useState, useEffect } from '@wordpress/element';
import { ComboboxControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

export default function PostSelector( { label, value, onChange } ) {
    const [ inputValue, setInputValue ] = useState( '' );

    const posts = useSelect(
        ( select ) => {
            return select( 'core' ).getEntityRecords( 'postType', 'post', {
                per_page: 20,
                search: inputValue,
                _fields: 'id,title',
                status: 'publish',
            } );
        },
        [ inputValue ]
    );

    const options = ( posts || [] ).map( ( post ) => ( {
        value: post.id,
        label: post.title?.rendered || `Post #${ post.id }`,
    } ) );

    return (
        <ComboboxControl
            label={ label }
            value={ value || null }
            onChange={ onChange }
            options={ options }
            onFilterValueChange={ setInputValue }
            help={ __( 'Search and select a published post.', 'wp-weather-block' ) }
        />
    );
}
```

- [ ] **Step 8.3: Create `src/components/WeatherToggles.js`**

```js
import { ToggleControl, PanelBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const FIELDS = [
    { key: 'showLocation',    label: __( 'Location name', 'wp-weather-block' ) },
    { key: 'showTemperature', label: __( 'Temperature', 'wp-weather-block' ) },
    { key: 'showFeelsLike',   label: __( 'Feels-like temperature', 'wp-weather-block' ) },
    { key: 'showCondition',   label: __( 'Weather condition', 'wp-weather-block' ) },
    { key: 'showHumidity',    label: __( 'Humidity', 'wp-weather-block' ) },
    { key: 'showPressure',    label: __( 'Pressure', 'wp-weather-block' ) },
    { key: 'showWindSpeed',   label: __( 'Wind speed', 'wp-weather-block' ) },
    { key: 'showSunrise',     label: __( 'Sunrise', 'wp-weather-block' ) },
    { key: 'showSunset',      label: __( 'Sunset', 'wp-weather-block' ) },
];

export default function WeatherToggles( { attributes, setAttributes } ) {
    return (
        <PanelBody title={ __( 'Weather Fields', 'wp-weather-block' ) } initialOpen={ true }>
            { FIELDS.map( ( { key, label } ) => (
                <ToggleControl
                    key={ key }
                    label={ label }
                    checked={ !! attributes[ key ] }
                    onChange={ ( val ) => setAttributes( { [ key ]: val } ) }
                />
            ) ) }
        </PanelBody>
    );
}
```

- [ ] **Step 8.4: Create `src/edit.js`**

```js
import { __ } from '@wordpress/i18n';
import {
    InspectorControls,
    useBlockProps,
} from '@wordpress/block-editor';
import {
    PanelBody,
    TextControl,
    Placeholder,
    Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import PostSelector from './components/PostSelector';
import WeatherToggles from './components/WeatherToggles';

export default function Edit( { attributes, setAttributes } ) {
    const {
        postId1, postId2,
        latitude, longitude,
    } = attributes;

    const blockProps = useBlockProps( { className: 'wp-weather-block' } );

    const [ post1, post2 ] = useSelect(
        ( select ) => {
            const store = select( 'core' );
            return [
                postId1 ? store.getEntityRecord( 'postType', 'post', postId1 ) : null,
                postId2 ? store.getEntityRecord( 'postType', 'post', postId2 ) : null,
            ];
        },
        [ postId1, postId2 ]
    );

    return (
        <>
            <InspectorControls>
                <PanelBody title={ __( 'Post Selection', 'wp-weather-block' ) } initialOpen={ true }>
                    <PostSelector
                        label={ __( 'First Post', 'wp-weather-block' ) }
                        value={ postId1 }
                        onChange={ ( val ) => setAttributes( { postId1: val } ) }
                    />
                    <PostSelector
                        label={ __( 'Second Post', 'wp-weather-block' ) }
                        value={ postId2 }
                        onChange={ ( val ) => setAttributes( { postId2: val } ) }
                    />
                </PanelBody>

                <PanelBody title={ __( 'Weather Location', 'wp-weather-block' ) } initialOpen={ true }>
                    <TextControl
                        label={ __( 'Latitude', 'wp-weather-block' ) }
                        value={ String( latitude ) }
                        type="number"
                        step="0.0001"
                        onChange={ ( val ) => setAttributes( { latitude: parseFloat( val ) } ) }
                    />
                    <TextControl
                        label={ __( 'Longitude', 'wp-weather-block' ) }
                        value={ String( longitude ) }
                        type="number"
                        step="0.0001"
                        onChange={ ( val ) => setAttributes( { longitude: parseFloat( val ) } ) }
                    />
                </PanelBody>

                <WeatherToggles attributes={ attributes } setAttributes={ setAttributes } />
            </InspectorControls>

            <div { ...blockProps }>
                <div className="wp-weather-block__posts">
                    { ( ! postId1 && ! postId2 ) ? (
                        <Placeholder
                            icon="admin-post"
                            label={ __( 'Weather & Posts Block', 'wp-weather-block' ) }
                            instructions={ __( 'Select two posts and set a location in the block settings panel.', 'wp-weather-block' ) }
                        />
                    ) : (
                        <>
                            { postId1 && (
                                post1
                                    ? <EditorPostCard post={ post1 } />
                                    : <Spinner />
                            ) }
                            { postId2 && (
                                post2
                                    ? <EditorPostCard post={ post2 } />
                                    : <Spinner />
                            ) }
                        </>
                    ) }
                </div>

                <div className="wp-weather-block__weather">
                    <div className="wp-weather-block__weather-card wp-weather-block__weather-card--editor-preview">
                        <div className="wp-weather-block__weather-location">
                            📍 { __( 'Weather preview — saved on frontend', 'wp-weather-block' ) }
                        </div>
                        <div className="wp-weather-block__weather-meta">
                            { __( 'Lat:', 'wp-weather-block' ) } { latitude } / { __( 'Lon:', 'wp-weather-block' ) } { longitude }
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

function EditorPostCard( { post } ) {
    const title = post.title?.rendered || __( '(no title)', 'wp-weather-block' );
    const excerpt = post.excerpt?.rendered
        ? post.excerpt.rendered.replace( /<[^>]+>/g, '' ).trim().slice( 0, 120 )
        : '';
    const link = post.link || '#';
    const imgSrc = post?._embedded?.['wp:featuredmedia']?.[0]?.source_url || '';

    return (
        <article className="wp-weather-block__post-card">
            { imgSrc && (
                <div className="wp-weather-block__post-card-image">
                    <img src={ imgSrc } alt={ title } loading="lazy" />
                </div>
            ) }
            <div className="wp-weather-block__post-card-body">
                <h3 className="wp-weather-block__post-card-title">{ title }</h3>
                { excerpt && <p className="wp-weather-block__post-card-excerpt">{ excerpt }</p> }
            </div>
        </article>
    );
}
```

- [ ] **Step 8.5: Create `src/index.js`**

```js
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';
import save from './save';

registerBlockType( metadata.name, {
    ...metadata,
    edit: Edit,
    save,
} );
```

- [ ] **Step 8.6: Build and verify no JS errors**

```bash
npm run build
```

Expected: `build/index.js` and `build/style-index.css` created with no errors.

- [ ] **Step 8.7: Commit**

```bash
git add src/
git commit -m "feat: add React editor UI with PostSelector and WeatherToggles"
```

---

## Task 9: Styles — Frontend & Editor

**Files:**
- Create: `src/style.scss` (shared frontend + editor)
- Create: `src/editor.scss` (editor-only overrides)

- [ ] **Step 9.1: Create `src/style.scss`**

```scss
// ─── Layout ────────────────────────────────────────────────────────────────

.wp-weather-block {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    grid-template-areas: "post1 post2 weather";
    gap: 24px;
    align-items: start;
    font-family: inherit;

    @media (max-width: 1024px) {
        grid-template-columns: 1fr 1fr;
        grid-template-areas:
            "post1 post2"
            "weather weather";
    }

    @media (max-width: 640px) {
        grid-template-columns: 1fr;
        grid-template-areas:
            "post1"
            "post2"
            "weather";
    }
}

.wp-weather-block__posts {
    display: contents; // children become grid items directly
}

.wp-weather-block__weather {
    grid-area: weather;
}

// ─── Post Card ─────────────────────────────────────────────────────────────

.wp-weather-block__post-card {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
    display: flex;
    flex-direction: column;
    transition: box-shadow 0.2s ease;

    &:hover {
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.14);
    }

    &-image {
        aspect-ratio: 16 / 9;
        overflow: hidden;

        img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
    }

    &-image-link {
        display: block;
    }

    &-body {
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        flex: 1;
    }

    &-category {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #0073aa;
    }

    &-title {
        font-size: 18px;
        font-weight: 700;
        line-height: 1.3;
        margin: 0;

        a {
            color: inherit;
            text-decoration: none;

            &:hover {
                color: #0073aa;
            }
        }
    }

    &-excerpt {
        font-size: 14px;
        color: #555;
        line-height: 1.5;
        margin: 0;
        flex: 1;
    }

    &-meta {
        display: flex;
        gap: 12px;
        font-size: 12px;
        color: #888;
        margin-top: 8px;
    }
}

// ─── Weather Card ──────────────────────────────────────────────────────────

.wp-weather-block__weather-card {
    background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%);
    border-radius: 12px;
    padding: 24px;
    color: #fff;
    box-shadow: 0 2px 12px rgba(26, 115, 232, 0.3);
}

.wp-weather-block__weather-location {
    font-size: 14px;
    font-weight: 600;
    opacity: 0.9;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 4px;
}

.wp-weather-block__weather-main {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.wp-weather-block__weather-icon {
    width: 64px;
    height: 64px;
    flex-shrink: 0;
}

.wp-weather-block__weather-temp {
    font-size: 48px;
    font-weight: 700;
    line-height: 1;
}

.wp-weather-block__weather-condition {
    font-size: 16px;
    opacity: 0.85;
    margin-top: 4px;
}

.wp-weather-block__weather-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 16px;
    margin: 0;
}

.wp-weather-block__weather-detail-row {
    display: flex;
    flex-direction: column;
    gap: 2px;

    dt {
        font-size: 11px;
        opacity: 0.7;
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    dd {
        font-size: 14px;
        font-weight: 600;
        margin: 0;
    }
}

.wp-weather-block__error {
    color: #c62828;
    background: #ffebee;
    border-radius: 8px;
    padding: 12px;
    font-size: 14px;
}
```

- [ ] **Step 9.2: Create `src/editor.scss`**

```scss
// Editor-only overrides to make the preview usable in the block editor.

.wp-weather-block__weather-card--editor-preview {
    background: linear-gradient(135deg, #42a5f5 0%, #1565c0 100%);
    opacity: 0.9;
    pointer-events: none;
    user-select: none;
}

.wp-weather-block__weather-meta {
    font-size: 13px;
    opacity: 0.8;
    margin-top: 6px;
}

// Override block editor base for post card images
.wp-weather-block__post-card-image img {
    pointer-events: none;
}
```

- [ ] **Step 9.3: Import styles in `src/index.js` (editor style)**

Add to top of `src/index.js`:
```js
import './editor.scss';
```

> Note: `style.scss` is picked up automatically via `block.json` `"style": "file:../build/style-index.css"`. The `@wordpress/scripts` build compiles `style.scss` automatically when referenced. Update `block.json` `editorStyle` to `"file:../build/index.css"` and ensure `index.js` imports `editor.scss`.

- [ ] **Step 9.4: Rebuild**

```bash
npm run build
```

Expected: `build/style-index.css` contains weather card and post card rules.

- [ ] **Step 9.5: Commit**

```bash
git add src/style.scss src/editor.scss
git commit -m "feat: add responsive SCSS styles for post cards and weather widget"
```

---

## Task 10: README & Final Wiring Check

**Files:**
- Create: `README.md`
- Verify: all PHP class files are referenced correctly in `class-plugin.php`

- [ ] **Step 10.1: Create `README.md`**

```markdown
# WP Weather Block

A custom WordPress Gutenberg block that displays two post cards and a live OpenWeatherMap weather snippet.

## Requirements

- WordPress 6.4+
- PHP 8.0+
- Node.js 18+
- Composer

## Installation

1. Clone this repository into `wp-content/plugins/wp-weather-block/`
2. Run `composer install`
3. Run `npm install && npm run build`
4. Activate the plugin in WordPress admin

## Configuration

1. Go to **Settings → Weather Block**
2. Enter your [OpenWeatherMap API key](https://openweathermap.org/api)
3. Save settings

## Usage

1. Edit any post or page in the block editor
2. Insert the **Weather & Posts** block
3. In the sidebar:
   - Select **First Post** and **Second Post**
   - Enter **Latitude** and **Longitude**
   - Toggle which weather fields to show

## WP-CLI

Clear the weather cache (forces fresh data on next request):

```bash
wp weather-block clear-cache
```

## Development

```bash
npm run start     # watch mode
npm run build     # production build
npm run lint:js   # JS linting
npm run lint:css  # CSS linting
```

### Local environment (wp-env)

```bash
npx wp-env start   # starts WordPress at http://localhost:8888
npx wp-env stop
```

## Architecture

| Component | File |
|-----------|------|
| Plugin bootstrap | `wp-weather-block.php` + `includes/class-plugin.php` |
| Admin settings | `includes/class-admin-settings.php` |
| Weather API + cache | `includes/class-weather-api.php` |
| AJAX endpoint | `includes/class-ajax-handler.php` |
| Block registration | `includes/class-block-renderer.php` |
| WP-CLI command | `includes/cli/class-weather-cache-command.php` |
| Block editor UI | `src/edit.js`, `src/components/` |
| Styles | `src/style.scss`, `src/editor.scss` |
```

- [ ] **Step 10.2: Verify all classes are present**

```bash
ls includes/
# Expected: class-plugin.php  class-admin-settings.php  class-weather-api.php
#           class-ajax-handler.php  class-block-renderer.php  cli/

ls includes/cli/
# Expected: class-weather-cache-command.php
```

- [ ] **Step 10.3: Verify JS build output is present**

```bash
ls build/
# Expected: index.js  index.asset.php  style-index.css  (and optionally index.css)
```

- [ ] **Step 10.4: Final commit**

```bash
git add README.md
git commit -m "docs: add README with setup, usage, and architecture overview"
```

- [ ] **Step 10.5: Tag the initial release**

```bash
git tag -a v1.0.0 -m "Initial release: Gutenberg Weather Block plugin"
```

---

## Task 11: Local Testing Checklist

No automated tests are included for this initial build (WordPress unit tests require the full WP test suite; that setup is outside scope). Instead, verify manually:

- [ ] **11.1** Run `npx wp-env start` and activate the plugin at `http://localhost:8888/wp-admin`
- [ ] **11.2** Go to **Settings → Weather Block** and save a valid OpenWeatherMap API key
- [ ] **11.3** Create a new page, insert **Weather & Posts** block, select two posts, set lat/lon (e.g., Kyiv: 50.45, 30.52), save and view frontend
- [ ] **11.4** Verify post cards render with image, title, excerpt, and meta
- [ ] **11.5** Verify weather card renders with correct city name, temperature, and details
- [ ] **11.6** Toggle each weather field off in the Inspector and verify it disappears on the frontend
- [ ] **11.7** Confirm weather data is cached: check `wp_options` table for `_transient_wp_weather_block_*` row; making the same request twice should not make a second API call
- [ ] **11.8** Run `wp weather-block clear-cache` via WP-CLI; confirm the transient row is deleted
- [ ] **11.9** Test on mobile viewport (375px) — cards should stack vertically
- [ ] **11.10** Inspect page source — confirm the OpenWeatherMap API key does not appear anywhere in the HTML

---

## Spec Coverage Check

| Requirement | Task |
|-------------|------|
| Custom Gutenberg block | Task 7, 8 |
| Select 2 posts | Task 8 (PostSelector) |
| Lat/Lon for weather | Task 8 (TextControl) |
| Visibility toggles for weather fields | Task 8 (WeatherToggles), Task 7 (render) |
| React-based editor UI | Task 8 |
| Responsive layout | Task 9 |
| Accessible HTML | Task 7 (`<article>`, `<dl>`, `aria-label`) |
| Post cards matching Figma | Task 7, 9 |
| Weather snippet (card-based) | Task 7, 9 |
| OpenWeatherMap AJAX endpoint | Task 5 |
| Accepts lat/lon, returns clean JSON | Task 5 |
| Works logged-in and logged-out | Task 5 (`wp_ajax_nopriv_`) |
| API key not exposed to JS | Task 5 (server-side fetch only) |
| 1-hour transient cache per lat/lon | Task 4 |
| Admin settings page for API key | Task 3 |
| Sanitize & store API key | Task 3 |
| Toggle 9 weather fields | Task 8 (WeatherToggles) |
| WP-CLI clear-cache command | Task 6 |
| PSR-4 autoloading + Composer | Task 1, 2 |
| WordPress Coding Standards | All tasks |
| Escaping & sanitization | Task 3, 4, 5, 7 |
| Translatable strings | All PHP and JS tasks |
| composer.json, package.json, build scripts | Task 1 |
| README / documentation | Task 10 |
| No boilerplate generators | ✅ hand-written |
