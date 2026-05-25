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
        <div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput -- get_block_wrapper_attributes() returns pre-sanitized output ?>>

            <?php if ( $post1 ) : ?>
                <?php echo $this->render_post_card( $post1, true ); ?>
            <?php endif; ?>

            <div class="wp-weather-block__sidebar">
                <?php if ( $post2 ) : ?>
                    <?php echo $this->render_post_card( $post2, false ); ?>
                <?php endif; ?>

                <div class="wp-weather-block__weather">
                    <?php if ( is_wp_error( $weather_data ) ) : ?>
                        <p class="wp-weather-block__error"><?php echo esc_html( $weather_data->get_error_message() ); ?></p>
                    <?php else : ?>
                        <?php echo $this->render_weather_snippet( $weather_data, $attributes ); ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php
        return ob_get_clean();
    }

    private function render_post_card( \WP_Post $post, bool $featured = false ): string {
        $thumbnail_id  = get_post_thumbnail_id( $post->ID );
        $thumbnail_url = $thumbnail_id
            ? esc_url( wp_get_attachment_image_url( $thumbnail_id, 'medium_large' ) )
            : '';

        $permalink   = esc_url( get_permalink( $post->ID ) );
        $title       = esc_html( get_the_title( $post->ID ) );
        $excerpt     = wp_trim_words( get_the_excerpt( $post->ID ), 20 );
        $date        = esc_html( get_the_date( '', $post->ID ) );
        $author_name = esc_html( get_the_author_meta( 'display_name', $post->post_author ) );

        $category   = '';
        $categories = get_the_category( $post->ID );
        if ( $categories ) {
            $category = esc_html( $categories[0]->name );
        }

        $card_class = 'wp-weather-block__post-card' . ( $featured ? ' wp-weather-block__post-card--featured' : '' );

        ob_start();
        ?>
        <article class="<?php echo esc_attr( $card_class ); ?>">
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
        $tz_offset = (int) ( $data['timezone_offset'] ?? 0 );
        $sunrise   = $data['sunrise'] ? esc_html( gmdate( 'H:i', $data['sunrise'] + $tz_offset ) ) : '';
        $sunset    = $data['sunset']  ? esc_html( gmdate( 'H:i', $data['sunset']  + $tz_offset ) ) : '';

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
                    <dd><?php echo $sunrise; // pre-escaped via esc_html() above ?></dd>
                </div>
                <?php endif; ?>

                <?php if ( $attributes['showSunset'] && $sunset ) : ?>
                <div class="wp-weather-block__weather-detail-row">
                    <dt><?php esc_html_e( 'Sunset', 'wp-weather-block' ); ?></dt>
                    <dd><?php echo $sunset; // pre-escaped via esc_html() above ?></dd>
                </div>
                <?php endif; ?>
            </dl>
        </div>
        <?php
        return ob_get_clean();
    }
}
