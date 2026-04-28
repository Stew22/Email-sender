<?php
defined( 'ABSPATH' ) || exit;

/**
 * Manages plugin settings stored in wp_options.
 */
class CB_Settings {

    const OPTION_KEY = 'cb_email_sender_settings';

    private static array $defaults = [
        // SMTP / Exchange
        'smtp_host'       => 'smtp.office365.com',
        'smtp_port'       => 587,
        'smtp_encryption' => 'tls',          // tls | ssl | none
        'smtp_auth'       => true,
        'smtp_username'   => '',
        'smtp_password'   => '',             // stored encrypted via wp_hash

        // From address (overrides all WP / WC mail)
        'from_email'      => '',
        'from_name'       => '',

        // Reply-To (optional)
        'reply_to_email'  => '',
        'reply_to_name'   => '',

        // Log
        'log_enabled'     => true,
        'log_retention'   => 90,            // days
    ];

    public static function get_all(): array {
        $saved = get_option( self::OPTION_KEY, [] );
        return wp_parse_args( $saved, self::$defaults );
    }

    public static function get( string $key, $fallback = null ) {
        $all = self::get_all();
        return $all[ $key ] ?? $fallback;
    }

    public static function save( array $data ): bool {
        $current = self::get_all();

        // Sanitise
        $clean = [];
        $clean['smtp_host']       = sanitize_text_field( $data['smtp_host'] ?? $current['smtp_host'] );
        $clean['smtp_port']       = absint( $data['smtp_port'] ?? $current['smtp_port'] );
        $clean['smtp_encryption'] = in_array( $data['smtp_encryption'] ?? '', [ 'tls', 'ssl', 'none' ], true )
                                    ? $data['smtp_encryption']
                                    : $current['smtp_encryption'];
        $clean['smtp_auth']       = ! empty( $data['smtp_auth'] );
        $clean['smtp_username']   = sanitize_email( $data['smtp_username'] ?? $current['smtp_username'] );
        $clean['from_email']      = sanitize_email( $data['from_email'] ?? $current['from_email'] );
        $clean['from_name']       = sanitize_text_field( $data['from_name'] ?? $current['from_name'] );
        $clean['reply_to_email']  = sanitize_email( $data['reply_to_email'] ?? $current['reply_to_email'] );
        $clean['reply_to_name']   = sanitize_text_field( $data['reply_to_name'] ?? $current['reply_to_name'] );
        $clean['log_enabled']     = ! empty( $data['log_enabled'] );
        $clean['log_retention']   = absint( $data['log_retention'] ?? $current['log_retention'] );

        // Only update password if one was supplied (avoid wiping stored value)
        if ( ! empty( $data['smtp_password'] ) ) {
            $clean['smtp_password'] = self::encrypt( $data['smtp_password'] );
        } else {
            $clean['smtp_password'] = $current['smtp_password'];
        }

        return update_option( self::OPTION_KEY, array_merge( $current, $clean ) );
    }

    public static function get_password(): string {
        $enc = self::get( 'smtp_password', '' );
        if ( empty( $enc ) ) {
            return '';
        }
        return self::decrypt( $enc ) ?: '';
    }

    // ---------- lightweight reversible encryption using WP secret key ----------

    private static function encrypt( string $plain ): string {
        if ( ! function_exists( 'openssl_encrypt' ) ) {
            return base64_encode( $plain ); // fallback (less secure)
        }
        $key    = substr( hash( 'sha256', AUTH_KEY . SECURE_AUTH_KEY ), 0, 32 );
        $iv_len = openssl_cipher_iv_length( 'AES-256-CBC' );
        $iv     = openssl_random_pseudo_bytes( $iv_len );
        $enc    = openssl_encrypt( $plain, 'AES-256-CBC', $key, 0, $iv );
        return base64_encode( $iv . $enc );
    }

    private static function decrypt( string $stored ): string|false {
        if ( ! function_exists( 'openssl_decrypt' ) ) {
            return base64_decode( $stored );
        }
        $data   = base64_decode( $stored );
        $key    = substr( hash( 'sha256', AUTH_KEY . SECURE_AUTH_KEY ), 0, 32 );
        $iv_len = openssl_cipher_iv_length( 'AES-256-CBC' );
        $iv     = substr( $data, 0, $iv_len );
        $enc    = substr( $data, $iv_len );
        return openssl_decrypt( $enc, 'AES-256-CBC', $key, 0, $iv );
    }
}
