<?php
/**
 * Plugin Name:       Penalis Event
 * Plugin URI:        https://github.com/penalis/penalis-event
 * Description:       Offline community event registration, instant QR digital tickets, and venue check-in console for Penalis.
 * Version:           1.5.0
 * Requires at least: 6.0
 * Requires PHP:      8.2
 * Author:            Penalis
 * Author URI:        https://penalis.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>'
				. esc_html__( 'Penalis Event requires PHP 8.2 or higher. Please upgrade PHP.', 'penalis-event' )
				. '</p></div>';
		}
	);
	return;
}

define( 'PENALIS_EVENT_VERSION', '1.5.0' );
define( 'PENALIS_EVENT_FILE', __FILE__ );
define( 'PENALIS_EVENT_DIR', plugin_dir_path( __FILE__ ) );
define( 'PENALIS_EVENT_URL', plugin_dir_url( __FILE__ ) );
define( 'PENALIS_EVENT_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoload plugin classes using the Penalis_Event_ prefix.
 *
 * @param string $class_name Class name.
 * @return void
 */
function penalis_event_autoload( $class_name ) {
	if ( 0 !== strpos( $class_name, 'Penalis_Event_' ) ) {
		return;
	}

	$slug = strtolower( str_replace( '_', '-', substr( $class_name, strlen( 'Penalis_Event_' ) ) ) );
	$file = PENALIS_EVENT_DIR . 'includes/class-' . $slug . '.php';

	if ( is_readable( $file ) ) {
		require_once $file;
	}
}

spl_autoload_register( 'penalis_event_autoload' );

register_activation_hook( __FILE__, array( 'Penalis_Event_Schema', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Penalis_Event_Schema', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Penalis_Event_Plugin', 'boot' ) );
