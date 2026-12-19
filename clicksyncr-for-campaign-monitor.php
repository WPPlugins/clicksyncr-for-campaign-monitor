<?php
/**
 * Plugin Name: ClickSyncr for Campaign Monitor – Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable & Forminator
 * Plugin URI: https://clicksyncr.com/integrations/campaign-monitor
 * Description: Connect your forms to Campaign Monitor. Sync every submission from Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable, or Forminator to a Campaign Monitor list as a subscriber, with per-list field mapping and consent control.
 * Version: 26.12.19.11
 * Author: ClickSyncr
 * Author URI: https://profiles.wordpress.org/clicksyncr
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clicksyncr-for-campaign-monitor
 * Domain Path: /languages
 * Requires at least: 6.7
 * Requires PHP: 7.4
 *
 * @package ClickSyncr_CampaignMonitor
 * @since 26.08.15.02
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


define( 'SYNCR_CM_FILE', __FILE__ );
define( 'SYNCR_CM_DIR', plugin_dir_path( __FILE__ ) );
define( 'SYNCR_CM_URL', plugin_dir_url( __FILE__ ) );
define( 'SYNCR_CM_BASENAME', plugin_basename( __FILE__ ) );


require_once SYNCR_CM_DIR . 'includes/bootstrap.php';
