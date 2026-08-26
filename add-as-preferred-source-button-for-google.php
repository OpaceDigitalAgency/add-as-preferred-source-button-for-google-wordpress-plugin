<?php
/**
 * Plugin Name:       Add as Preferred Source Button, Popup & Analytics for Google (SEO & AI Overviews)
 * Plugin URI:        https://opace.agency/add-as-preferred-source-button-for-google/
 * Description:       Add Google's official Preferred Sources popup button anywhere — block, shortcode, widget, floating banner or auto-placement — with CRO triggers, click analytics, GA4 events, an eligibility checker and GDPR consent mode.
 * Version:           1.1.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Opace Digital Agency
 * Author URI:        https://opace.agency/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       add-as-preferred-source-button-for-google
 * Domain Path:       /languages
 *
 * @package Opace\PreferredSourcePopup
 */

defined( 'ABSPATH' ) || exit;

define( 'PSP_VERSION', '1.1.1' );
define( 'PSP_PLUGIN_FILE', __FILE__ );
define( 'PSP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PSP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once PSP_PLUGIN_DIR . 'includes/class-autoloader.php';
\Opace\PreferredSourcePopup\Autoloader::register();

register_activation_hook( __FILE__, array( \Opace\PreferredSourcePopup\Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Opace\PreferredSourcePopup\Deactivator::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \Opace\PreferredSourcePopup\Plugin::class, 'instance' ) );
