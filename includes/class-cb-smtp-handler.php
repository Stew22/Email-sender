<?php
defined( 'ABSPATH' ) || exit;

/**
 * Hooks into WordPress's PHPMailer to route ALL email through the configured Exchange SMTP account.
 */
class CB_SMTP_Handler {

    private static ?self $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Override from-address on every wp_mail() call
        add_filter( 'wp_mail_from',      [ $this, 'override_from_email' ], 99 );
        add_filter( 'wp_mail_from_name', [ $this, 'override_from_name' ],  99 );

        // Configure PHPMailer to use Exchange SMTP
        add_action( 'phpmailer_init', [ $this, 'configure_phpmailer' ], 99 );

        // Log every email after it is sent (or fails)
        add_action( 'wp_mail_succeeded', [ $this, 'log_success' ] );
        add_action( 'wp_mail_failed',    [ $this, 'log_failure' ] );
    }

    // -------------------------------------------------------------------------
    // From-address overrides
    // -------------------------------------------------------------------------

    public function override_from_email( string $original ): string {
        $email = CB_Settings::get( 'from_email', '' );
        return ( ! empty( $email ) && is_email( $email ) ) ? $email : $original;
    }

    public function override_from_name( string $original ): string {
        $name = CB_Settings::get( 'from_name', '' );
        return ! empty( $name ) ? $name : $original;
    }

    // -------------------------------------------------------------------------
    // PHPMailer SMTP configuration
    // -------------------------------------------------------------------------

    public function configure_phpmailer( PHPMailer\PHPMailer\PHPMailer $mailer ): void {
        $host       = CB_Settings::get( 'smtp_host', '' );
        $port       = (int) CB_Settings::get( 'smtp_port', 587 );
        $encryption = CB_Settings::get( 'smtp_encryption', 'tls' );
        $auth       = (bool) CB_Settings::get( 'smtp_auth', true );
        $username   = CB_Settings::get( 'smtp_username', '' );
        $password   = CB_Settings::get_password();

        // Only configure if host is set; otherwise leave WP defaults
        if ( empty( $host ) || empty( $username ) ) {
            return;
        }

        $mailer->isSMTP();
        $mailer->Host       = $host;
        $mailer->Port       = $port;
        $mailer->SMTPAuth   = $auth;
        $mailer->Username   = $username;
        $mailer->Password   = $password;

        switch ( $encryption ) {
            case 'ssl':
                $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                break;
            case 'tls':
                $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                break;
            default:
                $mailer->SMTPSecure = '';
                $mailer->SMTPAutoTLS = false;
        }

        // Reply-To
        $rt_email = CB_Settings::get( 'reply_to_email', '' );
        $rt_name  = CB_Settings::get( 'reply_to_name', '' );
        if ( ! empty( $rt_email ) && is_email( $rt_email ) ) {
            $mailer->addReplyTo( $rt_email, $rt_name );
        }

        // Debugging – only enabled via WP_DEBUG to avoid log noise
        $mailer->SMTPDebug = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 2 : 0;
    }

    // -------------------------------------------------------------------------
    // Logging callbacks
    // -------------------------------------------------------------------------

    public function log_success( array $mail_data ): void {
        if ( ! CB_Settings::get( 'log_enabled', true ) ) return;
        CB_Email_Log::insert( $mail_data, 'sent' );
    }

    public function log_failure( WP_Error $error ): void {
        if ( ! CB_Settings::get( 'log_enabled', true ) ) return;
        $mail_data = $error->get_error_data() ?: [];
        CB_Email_Log::insert( $mail_data, 'failed', $error->get_error_message() );
    }

    // -------------------------------------------------------------------------
    // Test connection utility (called via AJAX)
    // -------------------------------------------------------------------------

    public static function test_connection(): array {
        require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
        require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
        require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';

        $host       = CB_Settings::get( 'smtp_host', '' );
        $port       = (int) CB_Settings::get( 'smtp_port', 587 );
        $encryption = CB_Settings::get( 'smtp_encryption', 'tls' );
        $username   = CB_Settings::get( 'smtp_username', '' );
        $password   = CB_Settings::get_password();
        $from_email = CB_Settings::get( 'from_email', $username );
        $from_name  = CB_Settings::get( 'from_name', 'CB Email Sender' );

        if ( empty( $host ) || empty( $username ) ) {
            return [ 'success' => false, 'message' => 'SMTP host or username is not configured.' ];
        }

        if ( empty( $password ) ) {
            return [ 'success' => false, 'message' => 'No password saved. Enter your password and save settings first.' ];
        }

        // Capture debug output so we can return meaningful errors
        $debug_log = [];

        try {
            $mailer = new PHPMailer\PHPMailer\PHPMailer( true );
            $mailer->isSMTP();
            $mailer->Host       = $host;
            $mailer->Port       = $port;
            $mailer->SMTPAuth   = true;
            $mailer->Username   = $username;
            $mailer->Password   = $password;
            $mailer->Timeout    = 15;

            switch ( $encryption ) {
                case 'ssl':
                    $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                    break;
                case 'tls':
                    $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    break;
                default:
                    $mailer->SMTPSecure = '';
                    $mailer->SMTPAutoTLS = false;
            }

            // Capture SMTP debug output instead of echoing it
            $mailer->SMTPDebug  = 2;
            $mailer->Debugoutput = function( $str ) use ( &$debug_log ) {
                $debug_log[] = trim( $str );
            };

            $mailer->setFrom( $from_email ?: $username, $from_name );
            $mailer->addAddress( $username ); // send test to self
            $mailer->Subject = 'CB Email Sender – Connection Test';
            $mailer->isHTML( true );
            $mailer->Body = '<p>This is an automated test email confirming your Exchange SMTP connection is working correctly.</p>';

            $mailer->send();

            return [
                'success' => true,
                'message' => 'Connection successful and test email sent to ' . esc_html( $username ) . '. Check your inbox.',
            ];

        } catch ( PHPMailer\PHPMailer\Exception $e ) {
            // Extract the most useful line from the debug log
            $detail = '';
            foreach ( array_reverse( $debug_log ) as $line ) {
                if ( preg_match( '/535|534|530|534|AUTH|auth|fail|invalid|denied|password|credentials/i', $line ) ) {
                    $detail = $line;
                    break;
                }
            }

            $message = $e->getMessage();

            // Translate common Exchange error codes into plain English
            if ( str_contains( $message, '535' ) || str_contains( $detail, '535' ) ) {
                $message = '535 Authentication failed. Most likely causes: (1) SMTP AUTH is disabled for this mailbox in Microsoft 365 Admin — see the checklist below. (2) MFA is on — use an App Password instead of your regular password. (3) Wrong password.';
            } elseif ( str_contains( $message, '534' ) ) {
                $message = '534 Authentication required. Enable SMTP AUTH for this mailbox in Microsoft 365 Admin Center.';
            } elseif ( str_contains( $message, '530' ) ) {
                $message = '530 Authentication required. Check that SMTP AUTH is enabled and credentials are correct.';
            } elseif ( str_contains( $message, 'Connection refused' ) || str_contains( $message, 'timed out' ) ) {
                $message = 'Could not reach ' . esc_html( $host ) . ':' . $port . '. Check the host and port, and that your server is not blocking outbound SMTP.';
            }

            return [ 'success' => false, 'message' => $message ];
        }
    }
}
