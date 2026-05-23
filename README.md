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
