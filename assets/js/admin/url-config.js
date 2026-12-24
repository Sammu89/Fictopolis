        jQuery(document).ready(function($) {
            const { __ } = wp.i18n;

            var homeUrl = fanficUrlConfig.homeUrl;
            var previewConfig = fanficUrlConfig.preview;
            var currentSlugs = fanficUrlConfig.currentSlugs;

            // Radio card selection visual feedback
            $('.fanfic-radio-card input[type="radio"]').on('change', function() {
                $('.fanfic-radio-card').removeClass('selected');
                $(this).closest('.fanfic-radio-card').addClass('selected');
            });

            /**
             * Get slug value from input or current value
             * All inputs now use consistent ID pattern: #fanfic_{key}_slug
             */
            function getSlugValue(key) {
                // ONE standard pattern for ALL inputs
                var $input = $('#fanfic_' + key + '_slug');

                if ($input.length) {
                    var value = $input.val();
                    if (value && value.trim()) {
                        return value.trim();
                    }
                }

                // Fallback to current slug value or key
                return currentSlugs[key] || key;
            }

            /**
             * Build preview URL from template
             */
            function buildPreviewUrl(template) {
                var url = template.replace('{home}', homeUrl);

                // Replace all slug placeholders
                $.each(currentSlugs, function(key, value) {
                    var actualValue = getSlugValue(key);
                    url = url.replace('{' + key + '}', '<span class="fanfic-dynamic-slug">' + actualValue + '</span>');
                });

                return url;
            }

            /**
             * Update all URL previews
             * All preview elements now use consistent ID pattern: #{key-with-hyphens}-preview-code
             */
            function updatePreviews() {
                $.each(previewConfig, function(key, config) {
                    // Convert underscores to hyphens for HTML ID (story_path → story-path)
                    var keyWithHyphens = key.replace(/_/g, '-');
                    var $preview = $('#' + keyWithHyphens + '-preview-code');

                    if ($preview.length) {
                        var previewUrl = buildPreviewUrl(config.template);
                        $preview.html(previewUrl);
                    }
                });
            }

            /**
             * Validate a slug input
             */
            function validateSlug($input) {
                var slug = $input.val().trim();
                var validationDiv = $input.siblings('.fanfic-slug-validation');

                if (!validationDiv.length) {
                    validationDiv = $('<div class="fanfic-slug-validation"></div>');
                    $input.parent().append(validationDiv);
                }

                // Check length
                if (slug.length > 50) {
                    validationDiv.removeClass('success').addClass('error')
                        .text(__('Too long! Maximum 50 characters.', 'fanfiction-manager'));
                    return false;
                }

                // Check format
                if (!/^[a-z0-9\-]+$/.test(slug)) {
                    validationDiv.removeClass('success').addClass('error')
                        .text(__('Only lowercase letters, numbers, and hyphens allowed.', 'fanfiction-manager'));
                    return false;
                }

                // Check if empty
                if (slug.length === 0) {
                    validationDiv.removeClass('success error').text('');
                    return false;
                }

                validationDiv.removeClass('error').addClass('success')
                    .text('✓ ' + __('Valid slug', 'fanfiction-manager'));
                return true;
            }

            // Attach event handlers
            $('.fanfic-slug-input').on('input', function() {
                updatePreviews();
                validateSlug($(this));
            });

            // Form submission validation
            $('#fanfic-url-config-form, #fanfic-wizard-form-step-2').on('submit', function(e) {
                var isValid = true;

                $('.fanfic-slug-input').each(function() {
                    if (!validateSlug($(this))) {
                        isValid = false;
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    alert(__('Please fix validation errors before saving.', 'fanfiction-manager'));
                }
            });

            // Initial update on page load
            updatePreviews();
        });
