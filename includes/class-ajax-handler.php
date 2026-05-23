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
