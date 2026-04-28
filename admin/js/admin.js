/* global cbEmailSender, tinymce, jQuery */
(function ($) {
    'use strict';

    const cfg = window.cbEmailSender || {};

    // =========================================================================
    // Utility helpers
    // =========================================================================

    function setNotice(container, type, html) {
        $(container).html(
            '<div class="cb-notice cb-notice-' + type + '">' + html + '</div>'
        );
    }

    function clearNotice(container) {
        $(container).html('');
    }

    function btnLoading($btn, loadingText) {
        $btn.addClass('loading').prop('disabled', true);
        $btn.find('.cb-btn-text').text(loadingText);
    }

    function btnReset($btn, originalText) {
        $btn.removeClass('loading').prop('disabled', false);
        $btn.find('.cb-btn-text').text(originalText);
    }

    function getTinyContent(editorId) {
        if (typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
            return tinymce.get(editorId).getContent();
        }
        return $('#' + editorId).val();
    }

    function setTinyContent(editorId, html) {
        if (typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
            tinymce.get(editorId).setContent(html);
        } else {
            $('#' + editorId).val(html);
        }
    }

    // =========================================================================
    // EMAIL COMPOSER
    // =========================================================================

    const $composerForm = $('#cb-composer-form');

    if ($composerForm.length) {

        // --- Send email ---
        $composerForm.on('submit', function (e) {
            e.preventDefault();

            const $btn = $composerForm.find('#cb-send-btn');
            const message = getTinyContent('cb-message');

            clearNotice('#cb-send-status');

            if (!message.replace(/<[^>]*>/g, '').trim()) {
                setNotice('#cb-send-status', 'error', 'Message body cannot be empty.');
                return;
            }

            btnLoading($btn, cfg.strings.sending);

            $.ajax({
                url:    cfg.ajaxUrl,
                method: 'POST',
                data:   {
                    action:   'cb_send_email',
                    nonce:    cfg.composerNonce,
                    to:       $('#cb-to').val(),
                    cc:       $('#cb-cc').val(),
                    bcc:      $('#cb-bcc').val(),
                    subject:  $('#cb-subject').val(),
                    message:  message,
                },
                success: function (res) {
                    if (res.success) {
                        setNotice('#cb-send-status', 'success', '&#10003; ' + res.data.message);
                        $composerForm[0].reset();
                        setTinyContent('cb-message', '');
                        $('#cb-cc-row, #cb-bcc-row').slideUp(200);
                        $('#cb-toggle-cc').text('+ Add CC');
                        $('#cb-toggle-bcc').text('+ Add BCC');
                    } else {
                        setNotice('#cb-send-status', 'error', '&#10007; ' + res.data);
                    }
                },
                error: function () {
                    setNotice('#cb-send-status', 'error', 'Request failed. Please try again.');
                },
                complete: function () {
                    btnReset($btn, cfg.strings.send);
                },
            });
        });

        // --- CC / BCC toggles ---
        $('#cb-toggle-cc').on('click', function () {
            const $row = $('#cb-cc-row');
            if ($row.is(':visible')) {
                $row.slideUp(180);
                $(this).text('+ Add CC');
                $('#cb-cc').val('');
            } else {
                $row.slideDown(180, function () { $('#cb-cc').focus(); });
                $(this).text('− Remove CC');
            }
        });

        $('#cb-toggle-bcc').on('click', function () {
            const $row = $('#cb-bcc-row');
            if ($row.is(':visible')) {
                $row.slideUp(180);
                $(this).text('+ Add BCC');
                $('#cb-bcc').val('');
            } else {
                $row.slideDown(180, function () { $('#cb-bcc').focus(); });
                $(this).text('− Remove BCC');
            }
        });

    }

    // =========================================================================
    // SETTINGS PAGE
    // =========================================================================

    const $settingsForm = $('#cb-settings-form');

    if ($settingsForm.length) {

        // --- Save settings ---
        $settingsForm.on('submit', function (e) {
            e.preventDefault();

            const $btn = $('#cb-save-settings-btn');
            btnLoading($btn, cfg.strings.saving);
            clearNotice('#cb-settings-status');

            const data = $settingsForm.serialize();

            $.ajax({
                url:    cfg.ajaxUrl,
                method: 'POST',
                data:   data + '&action=cb_save_settings&nonce=' + cfg.settingsNonce,
                success: function (res) {
                    if (res.success) {
                        setNotice('#cb-settings-status', 'success', '&#10003; ' + res.data.message);
                    } else {
                        setNotice('#cb-settings-status', 'error', '&#10007; ' + res.data);
                    }
                },
                error: function () {
                    setNotice('#cb-settings-status', 'error', 'Request failed. Please try again.');
                },
                complete: function () {
                    btnReset($btn, cfg.strings.save);
                },
            });
        });

        // --- Test connection ---
        $('#cb-test-connection-btn').on('click', function () {
            const $btn = $(this);
            btnLoading($btn, cfg.strings.testing);
            clearNotice('#cb-connection-result');

            $.ajax({
                url:    cfg.ajaxUrl,
                method: 'POST',
                data:   {
                    action: 'cb_test_connection',
                    nonce:  cfg.settingsNonce,
                },
                success: function (res) {
                    if (res.success) {
                        setNotice('#cb-connection-result', 'success', '&#10003; ' + res.data.message);
                    } else {
                        setNotice('#cb-connection-result', 'error', '&#10007; ' + res.data);
                    }
                },
                error: function () {
                    setNotice('#cb-connection-result', 'error', 'Request failed. Please try again.');
                },
                complete: function () {
                    btnReset($btn, cfg.strings.test);
                },
            });
        });

        // --- Toggle password visibility ---
        $('#cb-toggle-password').on('click', function () {
            const $input = $('#cb-smtp-password');
            const isText = $input.attr('type') === 'text';
            $input.attr('type', isText ? 'password' : 'text');
            $(this).text(isText ? 'Show' : 'Hide');
        });

        // --- Encryption change → auto-set port ---
        $('#cb-smtp-encryption').on('change', function () {
            const enc  = $(this).val();
            const $port = $('#cb-smtp-port');
            if (enc === 'ssl')        $port.val(465);
            else if (enc === 'tls')   $port.val(587);
            else                      $port.val(25);
        });
    }

    // =========================================================================
    // EMAIL LOG PAGE
    // =========================================================================

    const $logPage = $('#cb-log-page');

    if ($logPage.length) {

        // --- Search form: auto-submit on Enter ---
        $('#cb-log-search').on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitLogSearch();
            }
        });

        $('#cb-log-search-btn').on('click', function (e) {
            e.preventDefault();
            submitLogSearch();
        });

        function submitLogSearch() {
            const s      = $('#cb-log-search').val();
            const status = $('#cb-log-status-filter').val();
            const url    = new URL(window.location.href);
            url.searchParams.set('s', s);
            url.searchParams.set('status', status);
            url.searchParams.delete('paged');
            window.location.href = url.toString();
        }

        $('#cb-log-status-filter').on('change', function () {
            submitLogSearch();
        });

        // --- Delete single entry ---
        $(document).on('click', '.cb-log-delete', function (e) {
            e.preventDefault();
            if (!confirm(cfg.strings.confirmDelete)) return;

            const $row = $(this).closest('tr');
            const id   = $(this).data('id');

            $.post(cfg.ajaxUrl, {
                action: 'cb_email_log_delete',
                nonce:  cfg.logNonce,
                log_id: id,
            }, function (res) {
                if (res.success) {
                    $row.fadeOut(300, function () { $(this).remove(); });
                } else {
                    alert('Delete failed: ' + res.data);
                }
            });
        });

        // --- Clear all ---
        $('#cb-log-clear-btn').on('click', function () {
            if (!confirm(cfg.strings.confirmClear)) return;

            const $btn = $(this);
            $btn.prop('disabled', true).text('Clearing…');

            $.post(cfg.ajaxUrl, {
                action: 'cb_email_log_clear',
                nonce:  cfg.logNonce,
            }, function (res) {
                if (res.success) {
                    $('#cb-log-table-body tr').fadeOut(300, function () { $(this).remove(); });
                    setTimeout(function () {
                        $('#cb-log-tbody-wrap').html('<tr><td colspan="6"><div class="cb-empty-state"><p>No emails logged yet.</p></div></td></tr>');
                    }, 350);
                    $btn.prop('disabled', false).text('Clear All');
                } else {
                    alert('Clear failed: ' + res.data);
                    $btn.prop('disabled', false).text('Clear All');
                }
            });
        });

        // --- Resend ---
        $(document).on('click', '.cb-log-resend', function (e) {
            e.preventDefault();
            if (!confirm(cfg.strings.confirmResend)) return;

            const $btn = $(this);
            const id   = $btn.data('id');
            $btn.prop('disabled', true).text('Sending…');

            $.post(cfg.ajaxUrl, {
                action: 'cb_email_log_resend',
                nonce:  cfg.logNonce,
                log_id: id,
            }, function (res) {
                if (res.success) {
                    alert(res.data.message);
                } else {
                    alert('Resend failed: ' + res.data);
                }
                $btn.prop('disabled', false).text('Resend');
            });
        });

        // --- Preview modal ---
        $(document).on('click', '.cb-log-preview', function (e) {
            e.preventDefault();
            const subject    = $(this).data('subject');
            const recipients = $(this).data('recipients');
            const date       = $(this).data('date');
            const htmlContent = decodeURIComponent($(this).data('message'));

            const modal = $(
                '<div class="cb-modal-overlay" id="cb-preview-modal">' +
                '  <div class="cb-modal">' +
                '    <div class="cb-modal-head">' +
                '      <h3>Email Preview</h3>' +
                '      <button class="cb-modal-close" id="cb-modal-close-btn">&times;</button>' +
                '    </div>' +
                '    <div class="cb-modal-body">' +
                '      <div class="cb-modal-meta">' +
                '        <span class="label">Subject:</span><span>' + $('<span>').text(subject).html() + '</span>' +
                '        <span class="label">To:</span><span>' + $('<span>').text(recipients).html() + '</span>' +
                '        <span class="label">Sent:</span><span>' + $('<span>').text(date).html() + '</span>' +
                '      </div>' +
                '      <div class="cb-modal-preview"><iframe id="cb-preview-iframe" sandbox="allow-same-origin"></iframe></div>' +
                '    </div>' +
                '    <div class="cb-modal-foot">' +
                '      <button class="cb-btn cb-btn-outline cb-modal-close-foot">Close</button>' +
                '    </div>' +
                '  </div>' +
                '</div>'
            );

            $('body').append(modal);

            // Write HTML into iframe safely
            const iframe = document.getElementById('cb-preview-iframe');
            const doc    = iframe.contentDocument || iframe.contentWindow.document;
            doc.open();
            doc.write(htmlContent);
            doc.close();

            // Close handlers
            $('#cb-modal-close-btn, .cb-modal-close-foot').on('click', closeModal);
            $('#cb-preview-modal').on('click', function (ev) {
                if ($(ev.target).is('#cb-preview-modal')) closeModal();
            });
        });

        function closeModal() {
            $('#cb-preview-modal').fadeOut(150, function () { $(this).remove(); });
        }

        // ESC key closes modal
        $(document).on('keydown.cb-modal', function (e) {
            if (e.key === 'Escape') closeModal();
        });
    }

})(jQuery);
