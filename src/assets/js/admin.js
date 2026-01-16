/**
 * BB Toolbox Admin JavaScript
 */

(function($) {
    'use strict';

    var BBToolbox = {
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Toggle password visibility
            $(document).on('click', '.bb-toolbox-toggle-visibility', this.toggleVisibility);

            // Delete license
            $(document).on('click', '.bb-toolbox-delete-btn', this.deleteLicense);

            // AJAX form submission
            $(document).on('submit', '.bb-toolbox-license-form', this.handleFormSubmit);
        },

        /**
         * Toggle password field visibility
         */
        toggleVisibility: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var $input = $btn.siblings('.bb-toolbox-license-input');
            var $icon = $btn.find('.dashicons');

            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
            } else {
                $input.attr('type', 'password');
                $icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
            }
        },

        /**
         * Delete license via AJAX
         */
        deleteLicense: function(e) {
            e.preventDefault();

            if (!confirm(bbToolbox.strings.confirmDelete)) {
                return;
            }

            var $btn = $(this);
            var $card = $btn.closest('.bb-toolbox-license-card');
            var pluginSlug = $btn.data('plugin');

            $card.addClass('bb-toolbox-saving');

            $.ajax({
                url: bbToolbox.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bb_toolbox_delete_license',
                    nonce: bbToolbox.nonce,
                    plugin_slug: pluginSlug
                },
                success: function(response) {
                    if (response.success) {
                        BBToolbox.showNotice($card, 'success', response.data.message);

                        // Clear the input
                        $card.find('.bb-toolbox-license-input').val('').attr('placeholder', 'Enter license key...');

                        // Remove the delete button
                        $btn.remove();

                        // Update badge
                        BBToolbox.updateBadge($card, 'needs_license');
                    } else {
                        BBToolbox.showNotice($card, 'error', response.data.message);
                    }
                },
                error: function() {
                    BBToolbox.showNotice($card, 'error', bbToolbox.strings.error);
                },
                complete: function() {
                    $card.removeClass('bb-toolbox-saving');
                }
            });
        },

        /**
         * Handle form submission via AJAX
         */
        handleFormSubmit: function(e) {
            e.preventDefault();

            var $form = $(this);
            var $card = $form.closest('.bb-toolbox-license-card');
            var $btn = $form.find('.bb-toolbox-save-btn');
            var pluginSlug = $form.find('input[name="plugin_slug"]').val();
            var licenseKey = $form.find('.bb-toolbox-license-input').val();

            $btn.addClass('is-busy').prop('disabled', true);
            $card.addClass('bb-toolbox-saving');

            $.ajax({
                url: bbToolbox.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'bb_toolbox_save_license',
                    nonce: bbToolbox.nonce,
                    plugin_slug: pluginSlug,
                    license_key: licenseKey
                },
                success: function(response) {
                    if (response.success) {
                        BBToolbox.showNotice($card, 'success', response.data.message);

                        // Update UI based on whether license exists
                        if (response.data.has_license) {
                            if ($card.find('.bb-toolbox-delete-btn').length === 0) {
                                $btn.after('<button type="button" class="button bb-toolbox-delete-btn" data-plugin="' + pluginSlug + '">Delete</button>');
                            }
                            BBToolbox.updateBadge($card, 'licensed');
                        } else {
                            $card.find('.bb-toolbox-delete-btn').remove();
                            BBToolbox.updateBadge($card, 'needs_license');
                        }
                    } else {
                        BBToolbox.showNotice($card, 'error', response.data.message);
                    }
                },
                error: function() {
                    BBToolbox.showNotice($card, 'error', bbToolbox.strings.error);
                },
                complete: function() {
                    $btn.removeClass('is-busy').prop('disabled', false);
                    $card.removeClass('bb-toolbox-saving');
                }
            });
        },

        /**
         * Show inline notice
         */
        showNotice: function($card, type, message) {
            // Remove existing notices
            $card.find('.bb-toolbox-inline-notice').remove();

            var $notice = $('<div class="bb-toolbox-inline-notice bb-toolbox-inline-notice-' + type + '">' + message + '</div>');

            $card.find('.bb-toolbox-form-actions').before($notice);

            // Auto-remove after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * Update status badge
         */
        updateBadge: function($card, status) {
            var $badge = $card.find('.bb-toolbox-badge');
            var badges = {
                'licensed': '<span class="bb-toolbox-badge bb-toolbox-badge-success">Licensed</span>',
                'needs_license': '<span class="bb-toolbox-badge bb-toolbox-badge-warning">Needs License</span>',
                'inactive': '<span class="bb-toolbox-badge bb-toolbox-badge-info">Plugin Inactive</span>',
                'not_installed': '<span class="bb-toolbox-badge bb-toolbox-badge-muted">Not Installed</span>'
            };

            if (badges[status]) {
                $badge.replaceWith(badges[status]);
            }
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        BBToolbox.init();
    });

})(jQuery);
