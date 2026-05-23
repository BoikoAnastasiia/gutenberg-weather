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
