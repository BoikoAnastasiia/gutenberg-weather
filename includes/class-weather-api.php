<?php

declare(strict_types=1);

namespace WpWeatherBlock;

class WeatherApi {

    private const API_URL          = 'https://api.openweathermap.org/data/2.5/weather';
    private const CACHE_TTL        = HOUR_IN_SECONDS;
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
            'sunrise'         => isset( $data['sys']['sunrise'] ) ? (int) $data['sys']['sunrise'] : null,
            'sunset'          => isset( $data['sys']['sunset'] ) ? (int) $data['sys']['sunset'] : null,
            'timezone_offset' => isset( $data['timezone'] ) ? (int) $data['timezone'] : 0,
            'icon'            => $data['weather'][0]['icon'] ?? '',
        ];
    }
}
