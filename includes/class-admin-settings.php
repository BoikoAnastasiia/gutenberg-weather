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
