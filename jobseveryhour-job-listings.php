<?php
/**
 * Plugin Name:       JobsEveryHour Job Listings
 * Plugin URI:        https://jobseveryhour.com/widgets/
 * Description:       Show live job listings on your site with a block, shortcode, widget or Elementor widget: 750,000+ open jobs read from employers' own career pages. Free, no API key.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Jobs Every Hour
 * Author URI:        https://jobseveryhour.com/about/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jobseveryhour-job-listings
 * Domain Path:       /languages
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JEHJL_VERSION', '1.0.0' );
define( 'JEHJL_FILE', __FILE__ );
define( 'JEHJL_DIR', plugin_dir_path( __FILE__ ) );
define( 'JEHJL_URL', plugin_dir_url( __FILE__ ) );
define( 'JEHJL_SITE', 'https://jobseveryhour.com' );

require_once JEHJL_DIR . 'includes/class-jehjl-data.php';
require_once JEHJL_DIR . 'includes/class-jehjl-settings.php';
require_once JEHJL_DIR . 'includes/class-jehjl-api.php';
require_once JEHJL_DIR . 'includes/class-jehjl-renderer.php';
require_once JEHJL_DIR . 'includes/class-jehjl-plugin.php';
require_once JEHJL_DIR . 'includes/class-jehjl-widget.php';
require_once JEHJL_DIR . 'includes/class-jehjl-admin.php';
require_once JEHJL_DIR . 'includes/class-jehjl-wpjm.php';

register_activation_hook( __FILE__, array( 'JEHJL_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'JEHJL_Plugin', 'deactivate' ) );

JEHJL_Plugin::init();
