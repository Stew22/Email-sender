<?php
defined( 'ABSPATH' ) || exit;

/**
 * Registers all admin menus, enqueues assets, and dispatches page rendering.
 */
class CB_Admin {

    private static ?self $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',            [ $this, 'register_menus' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_cb_save_settings',    [ $this, 'ajax_save_settings' ] );
        add_action( 'wp_ajax_cb_test_connection',  [ $this, 'ajax_test_connection' ] );
    }

    // -------------------------------------------------------------------------
    // Menu registration
    // -------------------------------------------------------------------------

    public function register_menus(): void {
        // Top-level menu under WooCommerce
        add_submenu_page(
            'woocommerce',
            __( 'CB Email Sender', 'cb-email-sender' ),
            __( 'Email Sender', 'cb-email-sender' ),
            'manage_woocommerce',
            CB_EMAIL_SENDER_SLUG,
            [ $this, 'page_composer' ]
        );

        add_submenu_page(
            'woocommerce',
            __( 'Email Settings', 'cb-email-sender' ),
            __( 'Email Settings', 'cb-email-sender' ),
            'manage_woocommerce',
            CB_EMAIL_SENDER_SLUG . '-settings',
            [ $this, 'page_settings' ]
        );

        add_submenu_page(
            'woocommerce',
            __( 'Email Log', 'cb-email-sender' ),
            __( 'Email Log', 'cb-email-sender' ),
            'manage_woocommerce',
            CB_EMAIL_SENDER_SLUG . '-log',
            [ $this, 'page_log' ]
        );
    }

    // -------------------------------------------------------------------------
    // Asset enqueueing
    // -------------------------------------------------------------------------

    public function enqueue_assets( string $hook ): void {
        // Only load on our pages
        $our_pages = [
            'woocommerce_page_' . CB_EMAIL_SENDER_SLUG,
            'woocommerce_page_' . CB_EMAIL_SENDER_SLUG . '-settings',
            'woocommerce_page_' . CB_EMAIL_SENDER_SLUG . '-log',
        ];
        if ( ! in_array( $hook, $our_pages, true ) ) {
            return;
        }

        wp_enqueue_style(
            'cb-email-sender-admin',
            CB_EMAIL_SENDER_URL . 'admin/css/admin.css',
            [],
            CB_EMAIL_SENDER_VERSION
        );

        // TinyMCE (built-in WP)
        wp_enqueue_editor();
        wp_enqueue_media();

        wp_enqueue_script(
            'cb-email-sender-admin',
            CB_EMAIL_SENDER_URL . 'admin/js/admin.js',
            [ 'jquery', 'wp-tinymce' ],
            CB_EMAIL_SENDER_VERSION,
            true
        );

        wp_localize_script( 'cb-email-sender-admin', 'cbEmailSender', [
            'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
            'composerNonce' => wp_create_nonce( 'cb_composer_nonce' ),
            'settingsNonce' => wp_create_nonce( 'cb_settings_nonce' ),
            'logNonce'      => wp_create_nonce( 'cb_email_log_nonce' ),
            'strings'       => [
                'sending'        => __( 'Sending…', 'cb-email-sender' ),
                'send'           => __( 'Send Email', 'cb-email-sender' ),
                'saving'         => __( 'Saving…', 'cb-email-sender' ),
                'save'           => __( 'Save Settings', 'cb-email-sender' ),
                'testing'        => __( 'Testing…', 'cb-email-sender' ),
                'test'           => __( 'Test Connection', 'cb-email-sender' ),
                'confirmClear'   => __( 'Clear all log entries? This cannot be undone.', 'cb-email-sender' ),
                'confirmDelete'  => __( 'Delete this log entry?', 'cb-email-sender' ),
                'confirmResend'  => __( 'Resend this email?', 'cb-email-sender' ),
            ],
        ] );
    }

    // -------------------------------------------------------------------------
    // Page renderers
    // -------------------------------------------------------------------------

    public function page_composer(): void {
        require_once CB_EMAIL_SENDER_DIR . 'admin/views/view-composer.php';
    }

    public function page_settings(): void {
        require_once CB_EMAIL_SENDER_DIR . 'admin/views/view-settings.php';
    }

    public function page_log(): void {
        // Pagination / filter params
        $page    = max( 1, absint( $_GET['paged']  ?? 1 ) );
        $search  = sanitize_text_field( $_GET['s']      ?? '' );
        $status  = sanitize_text_field( $_GET['status'] ?? '' );

        $args = [
            'per_page' => 20,
            'page'     => $page,
            'search'   => $search,
            'status'   => $status,
        ];

        $rows  = CB_Email_Log::get_rows( $args );
        $total = CB_Email_Log::count( $args );
        $pages = ceil( $total / 20 );

        require_once CB_EMAIL_SENDER_DIR . 'admin/views/view-log.php';
    }

    // -------------------------------------------------------------------------
    // AJAX: save settings
    // -------------------------------------------------------------------------

    public function ajax_save_settings(): void {
        check_ajax_referer( 'cb_settings_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $saved = CB_Settings::save( $_POST );

        if ( $saved ) {
            wp_send_json_success( [ 'message' => 'Settings saved successfully.' ] );
        } else {
            // update_option returns false when nothing changed – still OK
            wp_send_json_success( [ 'message' => 'Settings saved (no changes detected).' ] );
        }
    }

    // -------------------------------------------------------------------------
    // AJAX: test SMTP connection
    // -------------------------------------------------------------------------

    public function ajax_test_connection(): void {
        check_ajax_referer( 'cb_settings_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }

        $result = CB_SMTP_Handler::test_connection();

        if ( $result['success'] ) {
            wp_send_json_success( [ 'message' => $result['message'] ] );
        } else {
            wp_send_json_error( $result['message'] );
        }
    }
}
