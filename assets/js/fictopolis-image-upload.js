/**
 * Fictopolis - WordPress Media Library Integration with Dropzone UI
 *
 * Provides a reusable interface for image uploads using WordPress's native
 * media library modal with an intuitive dropzone interface.
 *
 * @package Fictopolis
 * @since 1.2.0 (Phase 7)
 */

(function ($) {
    'use strict';

    const { __ } = wp.i18n;

    /**
     * Initialize WordPress Media Library integration
     *
     * @param {string} dropzoneSelector - CSS selector for the dropzone element
     * @param {string} targetSelector - CSS selector for the URL input field
     * @param {Object} options - Configuration options
     * @returns {Object} - Public API for the uploader
     */
    window.FictopMediaUploader = function(dropzoneSelector, targetSelector, options) {
        var self = this;

        // Default options
        var defaults = {
            title: __('Select or Upload Image', 'fictopolis'),
            buttonText: __('Use This Image', 'fictopolis'),
            multiple: false,
            library: {
                type: 'image'
            },
            onSelect: null, // Callback when image is selected
            onError: null   // Callback for errors
        };

        // Merge options
        this.options = $.extend({}, defaults, options || {});
        this.$dropzone = $(dropzoneSelector);
        this.$target = $(targetSelector);
        this.mediaFrame = null;
        this.$hint = this.$dropzone.data('hint') ? $(this.$dropzone.data('hint')) : this.$dropzone.find('.fictop-dropzone-placeholder-hint');
        this.hintText = this.$hint.text();

        // Validate elements
        if (this.$dropzone.length === 0) {
            console.error('FictopMediaUploader: Dropzone element not found:', dropzoneSelector);
            return null;
        }

        if (this.$target.length === 0) {
            console.error('FictopMediaUploader: Target input not found:', targetSelector);
            return null;
        }

        /**
         * Initialize the media frame
         */
        this.initMediaFrame = function() {
            // If the media frame already exists, reopen it
            if (self.mediaFrame) {
                self.mediaFrame.open();
                return;
            }

            // Create the media frame
            self.mediaFrame = wp.media({
                title: self.options.title,
                button: {
                    text: self.options.buttonText
                },
                multiple: self.options.multiple,
                library: self.options.library
            });

            // When an image is selected, run a callback
            self.mediaFrame.on('select', function() {
                var attachment = self.mediaFrame.state().get('selection').first().toJSON();
                self.handleImageSelect(attachment);
            });

            // Open the modal
            self.mediaFrame.open();
        };

        /**
         * Handle image selection from media library
         *
         * @param {Object} attachment - The selected attachment object
         */
        this.handleImageSelect = function(attachment) {
            if (!attachment || !attachment.url) {
                self.handleError(__('Invalid image selection', 'fictopolis'));
                return;
            }

            // Populate the target URL field
            self.$target.val(attachment.url).trigger('change');

            // Update dropzone preview if it exists
            self.updatePreview(attachment.url);

            // Remove error state
            self.$dropzone.removeClass('fictop-dropzone-error');

            // Execute custom callback if provided
            if (typeof self.options.onSelect === 'function') {
                self.options.onSelect(attachment);
            }
        };

        /**
         * Update dropzone preview image
         *
         * @param {string} imageUrl - URL of the image to preview
         */
        this.updatePreview = function(imageUrl) {
            // The field of a cover shows its own picture: see fictopolis-cover-maker.js
            if (self.$dropzone.hasClass('fictop-cover-field-preview')) {
                return;
            }

            var $preview = self.$dropzone.find('.fictop-dropzone-preview');
            var $placeholder = self.$dropzone.find('.fictop-dropzone-placeholder');

            if ($preview.length === 0) {
                // Create preview element if it doesn't exist
                $preview = $('<div class="fictop-dropzone-preview"><img src="" /><button type="button" class="fictop-dropzone-remove">&times;</button></div>');
                $preview.find('img').attr('alt', __('Preview', 'fictopolis'));
                $preview.find('button').attr('aria-label', __('Remove image', 'fictopolis'));
                self.$dropzone.append($preview);

                // Add remove button handler
                $preview.find('.fictop-dropzone-remove').on('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    self.clearImage();
                });
            }

            $preview.find('img').attr('src', imageUrl);
            $preview.show();
            $placeholder.hide();
        };

        /**
         * Clear the selected image
         */
        this.clearImage = function() {
            self.$target.val('').trigger('change');

            var $preview = self.$dropzone.find('.fictop-dropzone-preview');
            var $placeholder = self.$dropzone.find('.fictop-dropzone-placeholder');

            $preview.hide();
            $placeholder.show();
        };

        /**
         * Handle errors
         *
         * @param {string} message - Error message
         */
        this.handleError = function(message) {
            self.$dropzone.addClass('fictop-dropzone-error');
            self.$hint.text(message);

            if (typeof self.options.onError === 'function') {
                self.options.onError(message);
            } else {
                console.error('FictopMediaUploader:', message);
            }
        };

        /**
         * Handle drag over event
         */
        this.handleDragOver = function(e) {
            e.preventDefault();
            e.stopPropagation();
            self.$dropzone.addClass('fictop-dropzone-dragover');
        };

        /**
         * Handle drag leave event
         */
        this.handleDragLeave = function(e) {
            e.preventDefault();
            e.stopPropagation();
            self.$dropzone.removeClass('fictop-dropzone-dragover');
        };

        /**
         * Handle drop event - upload the dropped file directly
         */
        this.handleDrop = function(e) {
            e.preventDefault();
            e.stopPropagation();
            self.$dropzone.removeClass('fictop-dropzone-dragover');

            // Get the dropped files
            var files = e.originalEvent.dataTransfer.files;

            if (files.length === 0) {
                self.handleError(__('No files were dropped', 'fictopolis'));
                return;
            }

            // Take only the first file if multiple were dropped
            self.uploadFile(files[0]);
        };

        /**
         * Let the user pick a file from their device
         */
        this.pickFile = function() {
            $('<input type="file" accept="image/jpeg,image/png,image/gif,image/webp">').on('change', function() {
                if (this.files.length) {
                    self.uploadFile(this.files[0]);
                }
            }).trigger('click');
        };

        /**
         * Upload an image through the plugin, which checks and optimizes it
         *
         * @param {File} file - The file to upload
         */
        this.uploadFile = function(file) {
            if (!file.type.match('image.*')) {
                self.handleError(fictopUploader.notAnImage);
                return;
            }

            if (file.size > Number(fictopUploader.maxBytes)) {
                self.handleError(fictopUploader.tooLarge);
                return;
            }

            var formData = new FormData();
            formData.append('action', 'fictop_ajax_image_upload');
            formData.append('nonce', fictopUploader.nonce);
            formData.append('upload_file_key', 'fictop_cover_file');
            formData.append('context', fictopUploader.context);
            formData.append('fictop_cover_file', file);

            self.$dropzone.removeClass('fictop-dropzone-error').addClass('fictop-dropzone-uploading');
            self.$hint.text(fictopUploader.uploading);

            $.ajax({
                url: fictopUploader.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false
            }).done(function(response) {
                var url = response && response.data && response.data.data && response.data.data.url;
                if (!url) {
                    self.handleError(fictopUploader.uploadFailed);
                    return;
                }
                self.$hint.text(self.hintText);
                self.handleImageSelect({ url: url });
            }).fail(function(xhr) {
                var data = xhr.responseJSON && xhr.responseJSON.data;
                self.handleError(data && data.message ? data.message : fictopUploader.uploadFailed);
            }).always(function() {
                self.$dropzone.removeClass('fictop-dropzone-uploading');
            });
        };

        /**
         * Bind all event handlers
         */
        this.bindEvents = function() {
            // Click to open the media library, or a file picker without library access
            self.$dropzone.on('click', function(e) {
                e.preventDefault();
                if (fictopUploader.useLibrary) {
                    self.initMediaFrame();
                } else {
                    self.pickFile();
                }
            });

            // Drag and drop events
            self.$dropzone.on('dragover', self.handleDragOver);
            self.$dropzone.on('dragleave', self.handleDragLeave);
            self.$dropzone.on('drop', self.handleDrop);

            // Prevent default drag behavior on document
            $(document).on('dragover drop', function(e) {
                if ($(e.target).closest(dropzoneSelector).length === 0) {
                    e.preventDefault();
                }
            });
        };

        /**
         * Initialize the uploader
         */
        this.init = function() {
            // Check if WordPress media library is available
            if (fictopUploader.useLibrary && (typeof wp === 'undefined' || typeof wp.media === 'undefined')) {
                console.error('FictopMediaUploader: WordPress media library not available');
                return;
            }

            // Bind events
            self.bindEvents();

            // Initialize preview if URL already exists
            var existingUrl = self.$target.val();
            if (existingUrl) {
                self.updatePreview(existingUrl);
            }
        };

        // Auto-initialize
        this.init();

        // Return public API
        return {
            open: self.initMediaFrame,
            clear: self.clearImage,
            destroy: function() {
                self.$dropzone.off('click dragover dragleave drop');
                if (self.mediaFrame) {
                    self.mediaFrame.off('select');
                }
            }
        };
    };

    /**
     * jQuery plugin wrapper for easier initialization
     */
    $.fn.fictopMediaUploader = function(targetSelector, options) {
        return this.each(function() {
            var $this = $(this);
            var uploader = new window.FictopMediaUploader('#' + $this.attr('id'), targetSelector, options);
            $this.data('fictopMediaUploader', uploader);
        });
    };

    /**
     * Auto-initialize all dropzones on page load
     */
    $(function() {
        // Auto-initialize dropzones with data attributes
        $('.fictop-image-dropzone').each(function() {
            var $dropzone = $(this);
            var targetSelector = $dropzone.data('target');
            var title = $dropzone.data('title') || __('Select or Upload Image', 'fictopolis');

            if (targetSelector) {
                new window.FictopMediaUploader('#' + $dropzone.attr('id'), targetSelector, {
                    title: title,
                    buttonText: __('Use This Image', 'fictopolis')
                });
            }
        });
    });

})(jQuery);
