<?php
defined( 'ABSPATH' ) || exit;

/**
 * Handles composing and sending emails from the admin GUI.
 */
class CB_Composer {

    // -------------------------------------------------------------------------
    // Send an email from the composer form
    // -------------------------------------------------------------------------

    public static function send( array $data ): array {
        // Validate
        $to = sanitize_textarea_field( $data['to'] ?? '' );
        if ( empty( $to ) ) {
            return [ 'success' => false, 'message' => 'Recipient (To) is required.' ];
        }

        // Parse comma/semicolon-separated addresses and validate each
        $to_list = array_filter( array_map( 'trim', preg_split( '/[,;]+/', $to ) ) );
        foreach ( $to_list as $addr ) {
            // strip display name, e.g. "Jane <jane@example.com>"
            if ( preg_match( '/<(.+)>/', $addr, $m ) ) {
                $addr = $m[1];
            }
            if ( ! is_email( $addr ) ) {
                return [ 'success' => false, 'message' => 'Invalid email address: ' . esc_html( $addr ) ];
            }
        }

        $subject = sanitize_text_field( $data['subject'] ?? '' );
        if ( empty( $subject ) ) {
            return [ 'success' => false, 'message' => 'Subject is required.' ];
        }

        $message = wp_kses_post( $data['message'] ?? '' );
        if ( empty( trim( wp_strip_all_tags( $message ) ) ) ) {
            return [ 'success' => false, 'message' => 'Message body cannot be empty.' ];
        }

        // Build headers
        $headers = [ 'Content-Type: text/html; charset=UTF-8' ];

        $cc = sanitize_textarea_field( $data['cc'] ?? '' );
        if ( ! empty( $cc ) ) {
            foreach ( array_filter( array_map( 'trim', preg_split( '/[,;]+/', $cc ) ) ) as $addr ) {
                $headers[] = 'Cc: ' . $addr;
            }
        }

        $bcc = sanitize_textarea_field( $data['bcc'] ?? '' );
        if ( ! empty( $bcc ) ) {
            foreach ( array_filter( array_map( 'trim', preg_split( '/[,;]+/', $bcc ) ) ) as $addr ) {
                $headers[] = 'Bcc: ' . $addr;
            }
        }

        $sent = wp_mail( $to_list, $subject, $message, $headers );

        if ( $sent ) {
            return [ 'success' => true, 'message' => 'Email sent successfully.' ];
        }

        global $phpmailer;
        $error_info = isset( $phpmailer ) ? $phpmailer->ErrorInfo : 'Unknown error.';
        return [ 'success' => false, 'message' => 'Failed to send: ' . esc_html( $error_info ) ];
    }

    // -------------------------------------------------------------------------
    // AJAX handler – called from the composer JS
    // -------------------------------------------------------------------------

    public static function register_ajax(): void {
        add_action( 'wp_ajax_cb_send_email', [ __CLASS__, 'ajax_send' ] );
    }

    public static function ajax_send(): void {
        check_ajax_referer( 'cb_composer_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified above
        $result = self::send( $_POST );
        if ( $result['success'] ) {
            wp_send_json_success( [ 'message' => $result['message'] ] );
        } else {
            wp_send_json_error( $result['message'] );
        }
    }
}

CB_Composer::register_ajax();
