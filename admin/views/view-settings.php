<?php
defined( 'ABSPATH' ) || exit;
$s = CB_Settings::get_all();
?>

<div class="cb-wrap" id="cb-settings-page">

    <!-- Page Header -->
    <div class="cb-page-header">
        <div class="cb-logo">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
            </svg>
        </div>
        <div>
            <h1><?php esc_html_e( 'Email Settings', 'cb-email-sender' ); ?></h1>
            <p><?php esc_html_e( 'Configure your Exchange SMTP account and sender details.', 'cb-email-sender' ); ?></p>
        </div>
    </div>

    <!-- Tab nav -->
    <nav class="cb-tabs">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG ) ); ?>">
            <?php esc_html_e( 'Compose', 'cb-email-sender' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG . '-log' ) ); ?>">
            <?php esc_html_e( 'Email Log', 'cb-email-sender' ); ?>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CB_EMAIL_SENDER_SLUG . '-settings' ) ); ?>" class="active">
            <?php esc_html_e( 'Settings', 'cb-email-sender' ); ?>
        </a>
    </nav>

    <div id="cb-settings-status"></div>

    <form id="cb-settings-form">

        <div class="cb-grid-2" style="align-items:start;">

            <!-- Left column -->
            <div>

                <!-- SMTP / Exchange -->
                <div class="cb-card">
                    <div class="cb-card-header">
                        <h2><?php esc_html_e( 'Exchange / SMTP Server', 'cb-email-sender' ); ?></h2>
                    </div>
                    <div class="cb-card-body">

                        <p class="cb-settings-section-title"><?php esc_html_e( 'Server Details', 'cb-email-sender' ); ?></p>

                        <div class="cb-field">
                            <label for="cb-smtp-host"><?php esc_html_e( 'SMTP Host', 'cb-email-sender' ); ?></label>
                            <input type="text" id="cb-smtp-host" name="smtp_host"
                                   value="<?php echo esc_attr( $s['smtp_host'] ); ?>"
                                   placeholder="smtp.office365.com">
                        </div>

                        <div class="cb-grid-2">
                            <div class="cb-field">
                                <label for="cb-smtp-port"><?php esc_html_e( 'Port', 'cb-email-sender' ); ?></label>
                                <input type="number" id="cb-smtp-port" name="smtp_port"
                                       value="<?php echo esc_attr( $s['smtp_port'] ); ?>"
                                       min="1" max="65535">
                            </div>
                            <div class="cb-field">
                                <label for="cb-smtp-encryption"><?php esc_html_e( 'Encryption', 'cb-email-sender' ); ?></label>
                                <select id="cb-smtp-encryption" name="smtp_encryption">
                                    <option value="tls"  <?php selected( $s['smtp_encryption'], 'tls'  ); ?>>STARTTLS (port 587)</option>
                                    <option value="ssl"  <?php selected( $s['smtp_encryption'], 'ssl'  ); ?>>SSL/TLS (port 465)</option>
                                    <option value="none" <?php selected( $s['smtp_encryption'], 'none' ); ?>><?php esc_html_e( 'None (not recommended)', 'cb-email-sender' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <p class="cb-settings-section-title"><?php esc_html_e( 'Authentication', 'cb-email-sender' ); ?></p>

                        <div class="cb-field">
                            <label class="cb-toggle">
                                <input type="checkbox" name="smtp_auth" id="cb-smtp-auth" value="1"
                                       <?php checked( $s['smtp_auth'] ); ?>>
                                <span><?php esc_html_e( 'Use SMTP Authentication', 'cb-email-sender' ); ?></span>
                            </label>
                        </div>

                        <div class="cb-field">
                            <label for="cb-smtp-username"><?php esc_html_e( 'Username (email address)', 'cb-email-sender' ); ?></label>
                            <input type="email" id="cb-smtp-username" name="smtp_username"
                                   value="<?php echo esc_attr( $s['smtp_username'] ); ?>"
                                   placeholder="you@yourdomain.com" autocomplete="username">
                        </div>

                        <div class="cb-field">
                            <label for="cb-smtp-password">
                                <?php esc_html_e( 'Password', 'cb-email-sender' ); ?>
                                <span class="cb-hint"><?php esc_html_e( 'Leave blank to keep existing password.', 'cb-email-sender' ); ?></span>
                            </label>
                            <div style="position:relative;">
                                <input type="password" id="cb-smtp-password" name="smtp_password"
                                       placeholder="<?php esc_attr_e( '(unchanged)', 'cb-email-sender' ); ?>"
                                       autocomplete="new-password"
                                       style="padding-right:70px;">
                                <button type="button" id="cb-toggle-password"
                                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:12px;color:var(--cb-accent);font-weight:600;">
                                    <?php esc_html_e( 'Show', 'cb-email-sender' ); ?>
                                </button>
                            </div>
                        </div>

                        <!-- Test connection -->
                        <div style="margin-top:8px;">
                            <button type="button" id="cb-test-connection-btn" class="cb-btn cb-btn-outline">
                                <span class="cb-spinner"></span>
                                <span class="cb-btn-text"><?php esc_html_e( 'Test Connection', 'cb-email-sender' ); ?></span>
                            </button>
                        </div>
                        <div id="cb-connection-result" style="margin-top:10px;"></div>

                    </div>
                </div>

                <!-- Log settings -->
                <div class="cb-card">
                    <div class="cb-card-header">
                        <h2><?php esc_html_e( 'Email Log', 'cb-email-sender' ); ?></h2>
                    </div>
                    <div class="cb-card-body">
                        <div class="cb-field">
                            <label class="cb-toggle">
                                <input type="checkbox" name="log_enabled" value="1"
                                       <?php checked( $s['log_enabled'] ); ?>>
                                <span><?php esc_html_e( 'Enable email logging', 'cb-email-sender' ); ?></span>
                            </label>
                        </div>
                        <div class="cb-field">
                            <label for="cb-log-retention">
                                <?php esc_html_e( 'Log retention', 'cb-email-sender' ); ?>
                                <span class="cb-hint"><?php esc_html_e( 'days', 'cb-email-sender' ); ?></span>
                            </label>
                            <input type="number" id="cb-log-retention" name="log_retention"
                                   value="<?php echo esc_attr( $s['log_retention'] ); ?>"
                                   min="1" max="3650" style="max-width:120px;">
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right column -->
            <div>

                <!-- From Address -->
                <div class="cb-card">
                    <div class="cb-card-header">
                        <h2><?php esc_html_e( 'Sender Identity', 'cb-email-sender' ); ?></h2>
                    </div>
                    <div class="cb-card-body">

                        <div class="cb-notice cb-notice-info" style="margin-bottom:20px;">
                            <?php esc_html_e( 'These details override the From address on every email sent by WordPress and WooCommerce — including order confirmations, password resets, and notifications.', 'cb-email-sender' ); ?>
                        </div>

                        <div class="cb-field">
                            <label for="cb-from-email"><?php esc_html_e( 'From Email Address', 'cb-email-sender' ); ?></label>
                            <input type="email" id="cb-from-email" name="from_email"
                                   value="<?php echo esc_attr( $s['from_email'] ); ?>"
                                   placeholder="noreply@yourdomain.com">
                        </div>

                        <div class="cb-field">
                            <label for="cb-from-name"><?php esc_html_e( 'From Name', 'cb-email-sender' ); ?></label>
                            <input type="text" id="cb-from-name" name="from_name"
                                   value="<?php echo esc_attr( $s['from_name'] ); ?>"
                                   placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
                        </div>

                        <p class="cb-settings-section-title"><?php esc_html_e( 'Reply-To (optional)', 'cb-email-sender' ); ?></p>

                        <div class="cb-field">
                            <label for="cb-reply-to-email"><?php esc_html_e( 'Reply-To Email', 'cb-email-sender' ); ?></label>
                            <input type="email" id="cb-reply-to-email" name="reply_to_email"
                                   value="<?php echo esc_attr( $s['reply_to_email'] ); ?>"
                                   placeholder="support@yourdomain.com">
                        </div>

                        <div class="cb-field">
                            <label for="cb-reply-to-name"><?php esc_html_e( 'Reply-To Name', 'cb-email-sender' ); ?></label>
                            <input type="text" id="cb-reply-to-name" name="reply_to_name"
                                   value="<?php echo esc_attr( $s['reply_to_name'] ); ?>"
                                   placeholder="Support Team">
                        </div>

                    </div>
                </div>

                <!-- Quick reference -->
                <div class="cb-card">
                    <div class="cb-card-header">
                        <h2><?php esc_html_e( 'Exchange Quick Reference', 'cb-email-sender' ); ?></h2>
                    </div>
                    <div class="cb-card-body" style="font-size:13px;line-height:1.8;">
                        <table style="width:100%;border-collapse:collapse;">
                            <thead>
                                <tr style="border-bottom:1px solid var(--cb-border);">
                                    <th style="text-align:left;padding:4px 0;color:var(--cb-muted);font-size:11px;text-transform:uppercase;"><?php esc_html_e( 'Provider', 'cb-email-sender' ); ?></th>
                                    <th style="text-align:left;padding:4px 8px;color:var(--cb-muted);font-size:11px;text-transform:uppercase;"><?php esc_html_e( 'Host', 'cb-email-sender' ); ?></th>
                                    <th style="text-align:left;padding:4px 0;color:var(--cb-muted);font-size:11px;text-transform:uppercase;"><?php esc_html_e( 'Port / Enc', 'cb-email-sender' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="padding:6px 0;font-weight:600;">Office 365</td>
                                    <td style="padding:6px 8px;font-family:monospace;font-size:12px;">smtp.office365.com</td>
                                    <td style="padding:6px 0;">587 / STARTTLS</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;font-weight:600;">Exchange On-Premise</td>
                                    <td style="padding:6px 8px;font-family:monospace;font-size:12px;">mail.yourdomain.com</td>
                                    <td style="padding:6px 0;">587 or 465</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;font-weight:600;">Outlook.com</td>
                                    <td style="padding:6px 8px;font-family:monospace;font-size:12px;">smtp-mail.outlook.com</td>
                                    <td style="padding:6px 0;">587 / STARTTLS</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <!-- Save button -->
        <div style="display:flex;align-items:center;gap:14px;margin-top:8px;padding:20px 0;">
            <button type="submit" id="cb-save-settings-btn" class="cb-btn cb-btn-primary">
                <span class="cb-spinner"></span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="white" style="flex-shrink:0;">
                    <path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/>
                </svg>
                <span class="cb-btn-text"><?php esc_html_e( 'Save Settings', 'cb-email-sender' ); ?></span>
            </button>
        </div>

    </form>
</div>
