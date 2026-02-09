<?php
/**
 * Plugin Name: Weather Station Manager
 * Description: A plugin to create a custom post-type "Weather Station".
 * Version: 1.0.0
 * Author: Igor Gana
 * Author URI: https://www.upwork.com/freelancers/~010932390bc81baf57
 * License: GPL2
 */

if (!defined('ABSPATH')) {
	exit;
}

class Weather_Station_Plugin
{
	const WEATHER_API_KEY = '7a29730ad1e6bd6569ef13a0a9542f6e'; // Replace it with a real API key
	const WEATHER_CACHE_DURATION = 86400; // 24 hours

	/**
	 * Constructor
	 */
	public function __construct()
	{
		add_action('init', [$this, 'register_weather_station_cpt']);
		add_action('add_meta_boxes', [$this, 'add_weather_station_meta_boxes']);
		add_action('save_post', [$this, 'save_weather_station_meta'], 10, 2);
		register_activation_hook(__FILE__, [$this, 'activate']);
		add_filter('display_post_states', [$this, 'add_map_page_state'], 10, 2);

		// Weather-related actions
		add_action('wp_ajax_get_weather_data', [$this, 'get_weather_data']);
		add_action('wp_ajax_nopriv_get_weather_data', [$this, 'get_weather_data']);
		add_action('wp_enqueue_scripts', [$this, 'enqueue_weather_scripts']);

		// Shortcode
		add_shortcode('weather_station_map', [$this, 'render_map_shortcode']);
	}

	/**
	 * Register the custom post-type
	 */
	public function register_weather_station_cpt(): void
	{
		$labels = [
			'name' => __('Weather Stations', 'weather-station'),
			'singular_name' => __('Weather Station', 'weather-station'),
			'menu_name' => __('Weather Stations', 'weather-station'),
			'add_new' => __('Add New', 'weather-station'),
			'add_new_item' => __('Add New Weather Station', 'weather-station'),
			'edit_item' => __('Edit Weather Station', 'weather-station'),
			'new_item' => __('New Weather Station', 'weather-station'),
			'view_item' => __('View Weather Station', 'weather-station'),
			'search_items' => __('Search Weather Stations', 'weather-station'),
			'not_found' => __('No Weather Stations found', 'weather-station'),
			'not_found_in_trash' => __('No Weather Stations found in Trash', 'weather-station'),
		];

		$args = [
			'labels' => $labels,
			'public' => false,
			'has_archive' => false,
			'show_ui' => true,
			'show_in_menu' => true,
			'menu_position' => 5,
			'menu_icon' => 'dashicons-cloud',
			'supports' => ['title', 'thumbnail'],
			'rewrite' => false,
			'capability_type' => 'post',
			'show_in_rest' => true,
		];

		register_post_type('weather_station', $args);


		register_post_meta('weather_station', 'latitude', [
			'type' => 'string',
			'description' => 'Latitude of the Weather Station',
			'single' => true,
			'show_in_rest' => true,
		]);

		register_post_meta('weather_station', 'longitude', [
			'type' => 'string',
			'description' => 'Longitude of the Weather Station',
			'single' => true,
			'show_in_rest' => true,
		]);

		register_post_meta('weather_station', 'weather_data', [
			'type' => 'string',
			'description' => 'Weather data for the past 24 hours',
			'single' => true,
			'show_in_rest' => true,
		]);
	}

	/**
	 * Create meta-boxes for Weather Station CPT
	 */
	public function add_weather_station_meta_boxes(): void
	{
		add_meta_box(
			'weather_station_details',
			__('Weather Station Details', 'weather-station'),
			[$this, 'render_weather_station_meta_box'],
			'weather_station',
			'normal',
			'high'
		);
	}

	/**
	 * Render the custom meta-box
	 */
	public function render_weather_station_meta_box($post): void
	{
		$latitude = get_post_meta($post->ID, 'latitude', true);
		$longitude = get_post_meta($post->ID, 'longitude', true);
		$weather_data = get_post_meta($post->ID, 'weather_data', true);

		?>
		<p>
			<label for="latitude"><?php _e('Latitude', 'weather-station'); ?></label>
			<input type="text" id="latitude" name="latitude" value="<?php echo esc_attr($latitude); ?>" class="widefat">
		</p>
		<p>
			<label for="longitude"><?php _e('Longitude', 'weather-station'); ?></label>
			<input type="text" id="longitude" name="longitude" value="<?php echo esc_attr($longitude); ?>" class="widefat">
		</p>
		<p>
			<label for="weather_data"><?php _e('Weather Data (24 Hours)', 'weather-station'); ?></label>
			<textarea id="weather_data" name="weather_data" rows="5" readonly
				class="widefat"><?php echo esc_textarea($weather_data); ?></textarea>
		</p>
		<?php
	}

	/**
	 * Save custom meta-fields when the post is saved
	 */
	public function save_weather_station_meta($post_id, $post): void
	{
		if ($post->post_type != 'weather_station') {
			return;
		}

		if (isset($_POST['latitude'])) {
			update_post_meta($post_id, 'latitude', sanitize_text_field($_POST['latitude']));
		}
		if (isset($_POST['longitude'])) {
			update_post_meta($post_id, 'longitude', sanitize_text_field($_POST['longitude']));
		}
		if (isset($_POST['weather_data'])) {
			update_post_meta($post_id, 'weather_data', sanitize_textarea_field($_POST['weather_data']));
		}
	}

	/**
	 * Create a 'Map' page on activation
	 */
	private function create_map_page(): void
	{
		$page = get_page_by_path('map');
		$page_data = [
			'post_title' => 'Map',
			'post_name' => 'map',
			'post_status' => 'publish',
			'post_type' => 'page',
			'post_content' => '[weather_station_map]'
		];

		if ($page === null) {
			$page_id = wp_insert_post($page_data);
		} else {
			// Update existing page if it doesn't have the shortcode
			if (strpos($page->post_content, '[weather_station_map]') === false) {
				$page_data['ID'] = $page->ID;
				wp_update_post($page_data);
			}
			$page_id = $page->ID;
		}

		if ($page_id) {
			update_option('map_page_id', $page_id);
		}
	}

	/**
	 * Add custom post-state for the Map page
	 */
	public function add_map_page_state($post_states, $post)
	{
		$map_page_id = get_option('map_page_id');
		if (!empty($map_page_id) && $post->ID == $map_page_id) {
			$post_states['map_page'] = __('Map Page', 'weather-station');
		}
		return $post_states;
	}

	/**
	 * Activation hook
	 */
	public function activate(): void
	{
		$this->register_weather_station_cpt();
		flush_rewrite_rules();
		$this->create_map_page();

		// Activate Underscores theme
		if (file_exists(get_theme_root() . '/underscores/style.css')) {
			switch_theme('underscores');
		} elseif (file_exists(get_theme_root() . '/_s/style.css')) {
			switch_theme('_s');
		}

		// Activate Plugins
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$plugins_to_activate = [
			'classic-editor/classic-editor.php'
		];

		foreach ($plugins_to_activate as $plugin) {
			if (!is_plugin_active($plugin) && file_exists(WP_PLUGIN_DIR . '/' . $plugin)) {
				activate_plugin($plugin);
			}
		}

		$this->create_demo_stations();
		$this->remove_default_widgets();
	}

	/**
	 * Remove all default WordPress widgets
	 */
	private function remove_default_widgets(): void
	{
		$sidebars_widgets = get_option('sidebars_widgets');
		if (!empty($sidebars_widgets) && is_array($sidebars_widgets)) {
			foreach ($sidebars_widgets as $sidebar_id => $widgets) {
				if ($sidebar_id !== 'wp_inactive_widgets') {
					$sidebars_widgets[$sidebar_id] = [];
				}
			}
			update_option('sidebars_widgets', $sidebars_widgets);
		}
	}

	/**
	 * Create demo weather stations if none exist
	 */
	private function create_demo_stations(): void
	{
		$existing_stations = new WP_Query([
			'post_type' => 'weather_station',
			'posts_per_page' => 1,
			'fields' => 'ids'
		]);

		if ($existing_stations->found_posts > 0) {
			return;
		}

		$demo_stations = [
			[
				'title' => 'Copenhagen Central Station',
				'latitude' => '55.6728',
				'longitude' => '12.5645'
			],
			[
				'title' => 'Amager Strandpark',
				'latitude' => '55.6558',
				'longitude' => '12.6467'
			],
			[
				'title' => 'Frederiksberg Garden',
				'latitude' => '55.6745',
				'longitude' => '12.5264'
			],
			[
				'title' => 'Nørrebro Station',
				'latitude' => '55.7008',
				'longitude' => '12.5369'
			],
			[
				'title' => 'The Little Mermaid',
				'latitude' => '55.6929',
				'longitude' => '12.5993'
			],
		];

		foreach ($demo_stations as $station) {
			$post_id = wp_insert_post([
				'post_title' => $station['title'],
				'post_status' => 'publish',
				'post_type' => 'weather_station'
			]);

			if ($post_id) {
				update_post_meta($post_id, 'latitude', $station['latitude']);
				update_post_meta($post_id, 'longitude', $station['longitude']);
			}
		}
	}

	/**
	 * Fetch Weather Data from OpenWeatherMap & Cache it for 24 hours
	 */
	public function get_weather_data(): void
	{
		$station_id = isset($_POST['station_id']) ? intval($_POST['station_id']) : 0;
		if (!$station_id) {
			wp_send_json_error(['message' => 'Invalid station ID']);
		}

		$cached_weather = get_post_meta($station_id, 'weather_data', true);

		error_log(print_r($cached_weather, true));  // Log the data to your debug log

		if ($cached_weather) {
			error_log("Using cached weather data: " . print_r($cached_weather, true));

			$cached_data = json_decode($cached_weather, true);
			if (isset($cached_data['timestamp']) && (time() - $cached_data['timestamp']) < self::WEATHER_CACHE_DURATION) {
				wp_send_json_success($cached_data['data']);
			}
		} else {
			error_log("No cached data found, fetching new weather data...");
		}

		$latitude = get_post_meta($station_id, 'latitude', true);
		$longitude = get_post_meta($station_id, 'longitude', true);
		if (!$latitude || !$longitude) {
			wp_send_json_error(['message' => 'Missing coordinates']);
		}

		$api_url = "https://api.openweathermap.org/data/2.5/weather?lat=$latitude&lon=$longitude&units=metric&appid=" . self::WEATHER_API_KEY;
		$response = wp_remote_get($api_url);

		if (is_wp_error($response)) {
			wp_send_json_error(['message' => 'Failed to fetch weather data', 'error' => $response->get_error_message()]);
		}

		$weather_data = json_decode(wp_remote_retrieve_body($response), true);
		if (!$weather_data || empty($weather_data['main'])) {
			wp_send_json_error(['message' => 'Invalid weather data', 'error' => $weather_data]);
		}

		// Cache the data
		$cache_data = [
			'timestamp' => time(),
			'data' => $weather_data
		];
		update_post_meta($station_id, 'weather_data', json_encode($cache_data));

		wp_send_json_success($weather_data);
	}

	/**
	 * Enqueue JavaScript & Localize AJAX URL
	 */
	public function enqueue_weather_scripts(): void
	{

		// Register Leaflet.js
		wp_register_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', '', null, true);
		wp_enqueue_script('leaflet-js');

		// Register Leaflet CSS
		wp_enqueue_style('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', '', null);

		// Register Custom Map Script
		wp_enqueue_script('weather-map-script', plugin_dir_url(__FILE__) . 'assets/weather-map.js', 'leaflet-js', '', true);

		// Custom Map Script CSS
		wp_enqueue_style('weather-map', plugin_dir_url(__FILE__) . 'assets/weather-map.css', '', '', 'all');


		// Pass weather station data to JS
		$weather_stations = new WP_Query([
			'post_type' => 'weather_station',
			'posts_per_page' => -1,
		]);

		$stations_data = [];
		if ($weather_stations->have_posts()) {
			while ($weather_stations->have_posts()) {
				$weather_stations->the_post();
				$latitude = get_post_meta(get_the_ID(), 'latitude', true);
				$longitude = get_post_meta(get_the_ID(), 'longitude', true);

				if ($latitude && $longitude) {
					$stations_data[] = [
						'title' => get_the_title(),
						'id' => get_the_ID(),
						'latitude' => $latitude,
						'longitude' => $longitude,
					];
				}
			}
		}
		wp_reset_postdata();

		// Pass data to JS
		wp_localize_script('weather-map-script', 'weatherStations', [
			'stations' => $stations_data,
			'ajax_url' => admin_url('admin-ajax.php')
		]);

	}

	/**
	 * Load the custom map template
	 */
	public function render_map_shortcode($atts)
	{
		ob_start();
		?>
		<header class="page-header">
			<h1>WeatherWay</h1>
			<p class="scroll-text">Scroll</p>
		</header>

		<div class="map-section">
			<div id="map"></div>
		</div>

		<div class="sidebar">
			<p class="sidebar-title">Click on the map to get weather data</p>

			<p class="loading">Loading weather data...</p>

			<p class="error">Loading weather data...</p>

			<p class="weather-info-toggle">
				<a href="#" id="celsiusLink" class="active">Celsius</a> /
				<a href="#" id="fahrenheitLink">Fahrenheit</a>
			</p>

			<div class="weather-info" style="display: none;">
				<h3 class="station-title"></h3>
				<p><strong>Weather:</strong> <span class="weather-description"></span></p>
				<p class="celsius"><strong>Temp:</strong> <span class="temp"></span> / <span class="feels-like"></span>
					<span class="unit"></span>
				</p>
				<p class="fahrenheit"><strong>Temp:</strong> <span class="temp"></span> / <span class="feels-like"></span> <span
						class="unit"></span></p>
				<p><strong>Pressure:</strong> <span class="pressure"></span> hPa</p>
				<p><strong>Humidity:</strong> <span class="humidity"></span>%</p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

}

// Initialize the plugin
new Weather_Station_Plugin();
