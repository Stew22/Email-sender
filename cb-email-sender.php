<?php
/**
 * Plugin Name: CB Email Sender
 * Plugin URI:  https://commercebuild.com
 * Description: Route all WordPress & WooCommerce emails through your Exchange account. Includes a full-featured email composer with rich-text editor, CC/BCC, templates and send history.
 * Version:     1.0.0
 * Author:      Domonique Dantu
 * Text Domain: cb-email-sender
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 */

defined( 'ABSPATH' ) || exit;

define( 'CB_EMAIL_SENDER_VERSION', '1.0.0' );
define( 'CB_EMAIL_SENDER_FILE',    __FILE__ );
define( 'CB_EMAIL_SENDER_DIR',     plugin_dir_path( __FILE__ ) );
define( 'CB_EMAIL_SENDER_URL',     plugin_dir_url( __FILE__ ) );
define( 'CB_EMAIL_SENDER_SLUG',    'cb-email-sender' );

require_once CB_EMAIL_SENDER_DIR . 'includes/class-cb-settings.php';
require_once CB_EMAIL_SENDER_DIR . 'includes/class-cb-smtp-handler.php';
require_once CB_EMAIL_SENDER_DIR . 'includes/class-cb-email-log.php';
require_once CB_EMAIL_SENDER_DIR . 'includes/class-cb-composer.php';
require_once CB_EMAIL_SENDER_DIR . 'includes/class-cb-admin.php';

/**
 * Bootstrap
 */
function cb_email_sender_init() {
    CB_SMTP_Handler::instance();
    CB_Email_Log::instance();
    CB_Admin::instance();
}
add_action( 'plugins_loaded', 'cb_email_sender_init' );

/**
 * Activation hook – create log table
 */
register_activation_hook( __FILE__, 'cb_email_sender_activate' );
function cb_email_sender_activate() {
    CB_Email_Log::create_table();
    // Schedule daily log pruning
    if ( ! wp_next_scheduled( 'cb_email_sender_prune_log' ) ) {
        wp_schedule_event( time(), 'daily', 'cb_email_sender_prune_log' );
    }
}

register_deactivation_hook( __FILE__, 'cb_email_sender_deactivate' );
function cb_email_sender_deactivate() {
    wp_clear_scheduled_hook( 'cb_email_sender_prune_log' );
}

add_action( 'cb_email_sender_prune_log', function () {
    CB_Email_Log::prune( 90 ); // keep 90 days
} );
