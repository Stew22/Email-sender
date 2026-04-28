<?php
defined( 'ABSPATH' ) || exit;

/**
 * Handles email send history stored in a custom DB table.
 */
class CB_Email_Log {

    const TABLE_NAME = 'cb_email_log';

    private static ?self $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // AJAX: delete a single log entry
        add_action( 'wp_ajax_cb_email_log_delete', [ $this, 'ajax_delete' ] );
        // AJAX: clear all logs
        add_action( 'wp_ajax_cb_email_log_clear', [ $this, 'ajax_clear' ] );
        // AJAX: resend an email from log
        add_action( 'wp_ajax_cb_email_log_resend', [ $this, 'ajax_resend' ] );
    }

    // -------------------------------------------------------------------------
    // Schema
    // -------------------------------------------------------------------------

    public static function create_table(): void {
        global $wpdb;
        $table   = $wpdb->prefix . self::TABLE_NAME;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            sent_at     DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status      VARCHAR(10)         NOT NULL DEFAULT 'sent',
            recipients  TEXT                NOT NULL,
            subject     VARCHAR(500)        NOT NULL DEFAULT '',
            message     LONGTEXT            NOT NULL,
            headers     TEXT                NOT NULL,
            attachments TEXT                NOT NULL,
            error       TEXT                NOT NULL DEFAULT '',
            PRIMARY KEY (id),
            KEY idx_status  (status),
            KEY idx_sent_at (sent_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    // -------------------------------------------------------------------------
    // Write
    // -------------------------------------------------------------------------

    public static function insert( array $mail_data, string $status = 'sent', string $error = '' ): int {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $to      = $mail_data['to'] ?? '';
        $subject = $mail_data['subject'] ?? '';
        $message = $mail_data['message'] ?? '';
        $headers = $mail_data['headers'] ?? [];
        $attach  = $mail_data['attachments'] ?? [];

        if ( is_array( $to ) ) {
            $to = implode( ', ', $to );
        }
        if ( is_array( $headers ) ) {
            $headers = implode( "\n", $headers );
        }
        if ( is_array( $attach ) ) {
            $attach = implode( ', ', $attach );
        }

        $wpdb->insert(
            $table,
            [
                'sent_at'     => current_time( 'mysql' ),
                'status'      => sanitize_text_field( $status ),
                'recipients'  => sanitize_textarea_field( $to ),
                'subject'     => sanitize_text_field( $subject ),
                'message'     => wp_kses_post( $message ),
                'headers'     => sanitize_textarea_field( $headers ),
                'attachments' => sanitize_textarea_field( $attach ),
                'error'       => sanitize_textarea_field( $error ),
            ],
            [ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
        );

        return (int) $wpdb->insert_id;
    }

    // -------------------------------------------------------------------------
    // Read
    // -------------------------------------------------------------------------

    public static function get_rows( array $args = [] ): array {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;

        $defaults = [
            'per_page' => 20,
            'page'     => 1,
            'status'   => '',
            'search'   => '',
            'orderby'  => 'sent_at',
            'order'    => 'DESC',
        ];
        $args = wp_parse_args( $args, $defaults );

        $where  = [];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( ! empty( $args['search'] ) ) {
            $where[]  = '(recipients LIKE %s OR subject LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';

        $allowed_orderby = [ 'sent_at', 'subject', 'status', 'recipients' ];
        $orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'sent_at';
        $order   = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

        $offset = ( max( 1, (int) $args['page'] ) - 1 ) * (int) $args['per_page'];
        $limit  = absint( $args['per_page'] );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = "SELECT * FROM {$table} {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_results( $wpdb->prepare( $query, $params ), ARRAY_A ) ?: [];
    }

    public static function count( array $args = [] ): int {
        global $wpdb;
        $table  = $wpdb->prefix . self::TABLE_NAME;
        $where  = [];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( ! empty( $args['search'] ) ) {
            $where[]  = '(recipients LIKE %s OR subject LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = "SELECT COUNT(*) FROM {$table} {$where_sql}";

        if ( $params ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            return (int) $wpdb->get_var( $wpdb->prepare( $query, $params ) );
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return (int) $wpdb->get_var( $query );
    }

    public static function get_row( int $id ): ?array {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
        return $row ?: null;
    }

    // -------------------------------------------------------------------------
    // Maintenance
    // -------------------------------------------------------------------------

    public static function prune( int $days = 90 ): void {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$table} WHERE sent_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ) );
    }

    // -------------------------------------------------------------------------
    // AJAX handlers
    // -------------------------------------------------------------------------

    public function ajax_delete(): void {
        check_ajax_referer( 'cb_email_log_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }
        global $wpdb;
        $id    = absint( $_POST['log_id'] ?? 0 );
        $table = $wpdb->prefix . self::TABLE_NAME;
        $wpdb->delete( $table, [ 'id' => $id ], [ '%d' ] );
        wp_send_json_success();
    }

    public function ajax_clear(): void {
        check_ajax_referer( 'cb_email_log_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_NAME;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query( "TRUNCATE TABLE {$table}" );
        wp_send_json_success();
    }

    public function ajax_resend(): void {
        check_ajax_referer( 'cb_email_log_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }
        $id  = absint( $_POST['log_id'] ?? 0 );
        $row = self::get_row( $id );
        if ( ! $row ) {
            wp_send_json_error( 'Log entry not found.' );
        }
        $headers = array_filter( explode( "\n", $row['headers'] ) );
        // Ensure HTML content type
        $has_content_type = false;
        foreach ( $headers as $h ) {
            if ( stripos( $h, 'content-type' ) !== false ) {
                $has_content_type = true;
                break;
            }
        }
        if ( ! $has_content_type ) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        }

        $sent = wp_mail( $row['recipients'], $row['subject'], $row['message'], $headers );
        if ( $sent ) {
            wp_send_json_success( [ 'message' => 'Email resent successfully.' ] );
        } else {
            wp_send_json_error( 'Failed to resend email.' );
        }
    }
}
