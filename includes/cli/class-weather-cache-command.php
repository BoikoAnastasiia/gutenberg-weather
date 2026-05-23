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
