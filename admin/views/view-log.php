<?php
defined( 'ABSPATH' ) || exit;
// Variables $rows, $total, $pages, $page, $search, $status are set in CB_Admin::page_log()
?>

<div class="cb-wrap" id="cb-log-page">

    <!-- Page Header -->
    <div class="cb-page-header">
        <div class="cb-logo">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
            </svg>
        </div>
        <div>
            <h1><?php esc_html_e( 'Email Log', 'cb-email-sender' ); ?></h1>
            <p>
                <?php
                printf(
                    /* translators: %d: total email count */
                    esc_html__( '%d emails recorded', 'cb-email-sender' ),
                    (int) $total
                );
                ?>
            </p>
        </div>
    </div>

    <!-- Tab nav -->
    <nav class="cb-tabs">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG ) ); ?>">
            <?php esc_html_e( 'Compose', 'cb-email-sender' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG . '-log' ) ); ?>" class="active">
            <?php esc_html_e( 'Email Log', 'cb-email-sender' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG . '-settings' ) ); ?>">
            <?php esc_html_e( 'Settings', 'cb-email-sender' ); ?>
        </a>
    </nav>

    <div class="cb-card">
        <!-- Toolbar -->
        <div class="cb-card-header">
            <div class="cb-log-toolbar">
                <input type="search" id="cb-log-search"
                       placeholder="<?php esc_attr_e( 'Search subject or recipient…', 'cb-email-sender' ); ?>"
                       value="<?php echo esc_attr( $search ); ?>">

                <select id="cb-log-status-filter" class="cb-status-filter">
                    <option value=""     <?php selected( $status, '' );       ?>><?php esc_html_e( 'All Statuses', 'cb-email-sender' ); ?></option>
                    <option value="sent"   <?php selected( $status, 'sent' );   ?>><?php esc_html_e( 'Sent', 'cb-email-sender' ); ?></option>
                    <option value="failed" <?php selected( $status, 'failed' ); ?>><?php esc_html_e( 'Failed', 'cb-email-sender' ); ?></option>
                </select>

                <button type="button" id="cb-log-search-btn" class="cb-btn cb-btn-outline cb-btn-sm">
                    <?php esc_html_e( 'Search', 'cb-email-sender' ); ?>
                </button>
            </div>

            <?php if ( ! empty( $rows ) ) : ?>
                <button type="button" id="cb-log-clear-btn" class="cb-btn cb-btn-danger cb-btn-sm">
                    <?php esc_html_e( 'Clear All', 'cb-email-sender' ); ?>
                </button>
            <?php endif; ?>
        </div>

        <!-- Table -->
        <?php if ( empty( $rows ) ) : ?>
            <div class="cb-empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <rect x="2" y="4" width="20" height="16" rx="2"/>
                    <path d="M2 8l10 6 10-6"/>
                </svg>
                <p><?php esc_html_e( 'No emails logged yet. Emails will appear here once they are sent.', 'cb-email-sender' ); ?></p>
            </div>
        <?php else : ?>
            <div style="overflow-x:auto;">
                <table class="cb-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Date', 'cb-email-sender' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'cb-email-sender' ); ?></th>
                            <th><?php esc_html_e( 'To', 'cb-email-sender' ); ?></th>
                            <th><?php esc_html_e( 'Subject', 'cb-email-sender' ); ?></th>
                            <th><?php esc_html_e( 'Error', 'cb-email-sender' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'cb-email-sender' ); ?></th>
                        </tr>
                    </thead>
                    <tbody id="cb-log-table-body">
                        <?php foreach ( $rows as $row ) :
                            $badge_class = $row['status'] === 'sent' ? 'cb-badge-sent' : 'cb-badge-failed';
                        ?>
                        <tr>
                            <td style="white-space:nowrap;color:var(--cb-muted);font-size:12px;">
                                <?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row['sent_at'] ) ) ); ?>
                            </td>
                            <td>
                                <span class="cb-badge <?php echo esc_attr( $badge_class ); ?>">
                                    <?php echo esc_html( ucfirst( $row['status'] ) ); ?>
                                </span>
                            </td>
                            <td>
                                <div class="cb-log-recipients" title="<?php echo esc_attr( $row['recipients'] ); ?>">
                                    <?php echo esc_html( $row['recipients'] ); ?>
                                </div>
                            </td>
                            <td>
                                <div class="cb-log-subject" title="<?php echo esc_attr( $row['subject'] ); ?>">
                                    <?php echo esc_html( $row['subject'] ); ?>
                                </div>
                            </td>
                            <td style="font-size:12px;color:var(--cb-error);">
                                <?php echo ! empty( $row['error'] ) ? esc_html( wp_trim_words( $row['error'], 10 ) ) : '—'; ?>
                            </td>
                            <td>
                                <div class="cb-log-actions">
                                    <button class="cb-btn cb-btn-outline cb-btn-sm cb-log-preview"
                                            data-subject="<?php echo esc_attr( $row['subject'] ); ?>"
                                            data-recipients="<?php echo esc_attr( $row['recipients'] ); ?>"
                                            data-date="<?php echo esc_attr( $row['sent_at'] ); ?>"
                                            data-message="<?php echo rawurlencode( $row['message'] ); ?>">
                                        <?php esc_html_e( 'Preview', 'cb-email-sender' ); ?>
                                    </button>
                                    <button class="cb-btn cb-btn-outline cb-btn-sm cb-log-resend"
                                            data-id="<?php echo (int) $row['id']; ?>">
                                        <?php esc_html_e( 'Resend', 'cb-email-sender' ); ?>
                                    </button>
                                    <button class="cb-btn cb-btn-danger cb-btn-sm cb-log-delete"
                                            data-id="<?php echo (int) $row['id']; ?>">
                                        <?php esc_html_e( 'Delete', 'cb-email-sender' ); ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ( $pages > 1 ) :
                $base_url = add_query_arg( [
                    'page'   => CB_EMAIL_SENDER_SLUG . '-log',
                    's'      => $search,
                    'status' => $status,
                ], admin_url( 'admin.php' ) );
            ?>
            <div class="cb-pagination">
                <span>
                    <?php
                    printf(
                        /* translators: 1: current page, 2: total pages */
                        esc_html__( 'Page %1$d of %2$d', 'cb-email-sender' ),
                        (int) $page,
                        (int) $pages
                    );
                    ?>
                </span>
                <div class="cb-page-links">
                    <?php if ( $page > 1 ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( 'paged', $page - 1, $base_url ) ); ?>">&larr;</a>
                    <?php endif; ?>

                    <?php
                    $start = max( 1, $page - 2 );
                    $end   = min( $pages, $page + 2 );
                    for ( $i = $start; $i <= $end; $i++ ) :
                        if ( $i === (int) $page ) : ?>
                            <span class="current"><?php echo (int) $i; ?></span>
                        <?php else : ?>
                            <a href="<?php echo esc_url( add_query_arg( 'paged', $i, $base_url ) ); ?>"><?php echo (int) $i; ?></a>
                        <?php endif;
                    endfor;
                    ?>

                    <?php if ( $page < $pages ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( 'paged', $page + 1, $base_url ) ); ?>">&rarr;</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>
