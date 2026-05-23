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

    private function __clone() {}

    public function __wakeup(): never {
        throw new \RuntimeException( 'Cannot unserialize singleton.' );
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
