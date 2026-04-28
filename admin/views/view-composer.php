<?php defined( 'ABSPATH' ) || exit; ?>

<div class="cb-wrap" id="cb-composer-page">

    <!-- Page Header -->
    <div class="cb-page-header">
        <div class="cb-logo">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
            </svg>
        </div>
        <div>
            <h1><?php esc_html_e( 'Compose Email', 'cb-email-sender' ); ?></h1>
            <p><?php esc_html_e( 'Send an email from your Exchange account.', 'cb-email-sender' ); ?></p>
        </div>
    </div>

    <!-- Tab nav -->
    <nav class="cb-tabs">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG ) ); ?>" class="active">
            <?php esc_html_e( 'Compose', 'cb-email-sender' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG . '-log' ) ); ?>">
            <?php esc_html_e( 'Email Log', 'cb-email-sender' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG . '-settings' ) ); ?>">
            <?php esc_html_e( 'Settings', 'cb-email-sender' ); ?>
        </a>
    </nav>

    <?php
    $from_email = CB_Settings::get( 'from_email', '' );
    $from_name  = CB_Settings::get( 'from_name', '' );
    if ( empty( $from_email ) ) : ?>
        <div class="cb-notice cb-notice-warning">
            <?php esc_html_e( 'No from-address configured.', 'cb-email-sender' ); ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG . '-settings' ) ); ?>">
                <?php esc_html_e( 'Go to Settings', 'cb-email-sender' ); ?>
            </a>
        </div>
    <?php endif; ?>

    <div id="cb-send-status"></div>

    <div class="cb-card">
        <div class="cb-card-header">
            <h2><?php esc_html_e( 'New Message', 'cb-email-sender' ); ?></h2>
            <?php if ( $from_email ) : ?>
                <span style="font-size:12px;color:var(--cb-muted);">
                    <?php esc_html_e( 'From:', 'cb-email-sender' ); ?>
                    <strong><?php echo esc_html( $from_name ? "{$from_name} <{$from_email}>" : $from_email ); ?></strong>
                </span>
            <?php endif; ?>
        </div>
        <div class="cb-card-body">
            <form id="cb-composer-form">

                <!-- To -->
                <div class="cb-field">
                    <label for="cb-to">
                        <?php esc_html_e( 'To', 'cb-email-sender' ); ?>
                        <span class="cb-hint"><?php esc_html_e( 'Separate multiple addresses with commas', 'cb-email-sender' ); ?></span>
                    </label>
                    <div style="position:relative;">
                        <input type="text" id="cb-to" name="to" placeholder="recipient@example.com" required autocomplete="off" style="padding-right:160px;">
                        <div style="position:absolute;right:10px;top:50%;transform:translateY(-50%);display:flex;gap:8px;">
                            <button type="button" id="cb-toggle-cc"  style="background:none;border:none;cursor:pointer;font-size:12px;color:var(--cb-accent);font-weight:600;">+ Add CC</button>
                            <button type="button" id="cb-toggle-bcc" style="background:none;border:none;cursor:pointer;font-size:12px;color:var(--cb-accent);font-weight:600;">+ Add BCC</button>
                        </div>
                    </div>
                </div>

                <!-- CC / BCC (hidden by default) -->
                <div class="cb-recipients-row">
                    <div class="cb-field" id="cb-cc-row" style="display:none;">
                        <label for="cb-cc"><?php esc_html_e( 'CC', 'cb-email-sender' ); ?></label>
                        <input type="text" id="cb-cc" name="cc" placeholder="cc@example.com">
                    </div>
                    <div class="cb-field" id="cb-bcc-row" style="display:none;">
                        <label for="cb-bcc"><?php esc_html_e( 'BCC', 'cb-email-sender' ); ?></label>
                        <input type="text" id="cb-bcc" name="bcc" placeholder="bcc@example.com">
                    </div>
                </div>

                <!-- Subject -->
                <div class="cb-field">
                    <label for="cb-subject"><?php esc_html_e( 'Subject', 'cb-email-sender' ); ?></label>
                    <input type="text" id="cb-subject" name="subject" placeholder="<?php esc_attr_e( 'Email subject…', 'cb-email-sender' ); ?>" required>
                </div>

                <!-- Message body – TinyMCE -->
                <div class="cb-field">
                    <label><?php esc_html_e( 'Message', 'cb-email-sender' ); ?></label>
                    <div class="cb-editor-wrap">
                        <?php
                        wp_editor( '', 'cb-message', [
                            'textarea_name' => 'message',
                            'textarea_rows' => 16,
                            'media_buttons' => false,
                            'teeny'         => false,
                            'tinymce'       => [
                                'toolbar1' => 'bold,italic,underline,|,bullist,numlist,|,link,unlink,|,alignleft,aligncenter,alignright,|,forecolor,|,removeformat',
                                'toolbar2' => '',
                            ],
                            'quicktags' => true,
                        ] );
                        ?>
                    </div>
                </div>

                <!-- Actions -->
                <div style="display:flex;align-items:center;gap:14px;margin-top:8px;">
                    <button type="submit" id="cb-send-btn" class="cb-btn cb-btn-primary">
                        <span class="cb-spinner"></span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="white" style="flex-shrink:0;">
                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                        </svg>
                        <span class="cb-btn-text"><?php esc_html_e( 'Send Email', 'cb-email-sender' ); ?></span>
                    </button>
                    <button type="reset" class="cb-btn cb-btn-outline">
                        <?php esc_html_e( 'Clear', 'cb-email-sender' ); ?>
                    </button>
                </div>

            </form>
        </div>
    </div>

</div>
