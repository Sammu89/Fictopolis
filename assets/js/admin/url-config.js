        jQuery(document).ready(function($) {
            const { __ } = wp.i18n;

            var homeUrl = fictopUrlConfig.homeUrl;
            var previewConfig = fictopUrlConfig.preview;
            var currentSlugs = fictopUrlConfig.currentSlugs;

            // Radio card selection visual feedback
            $('.fictop-radio-card input[type="radio"]').on('change', function() {
                $('.fictop-radio-card').removeClass('selected');
                $(this).closest('.fictop-radio-card').addClass('selected');
            });

            /**
             * Get slug value from input or current value
             * All inputs now use consistent ID pattern: #fictop_{key}_slug
             */
            function getSlugValue(key) {
                // ONE standard pattern for ALL inputs
                var $input = $('#fictop_' + key + '_slug');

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
                    url = url.replace('{' + key + '}', '<span class="fictop-dynamic-slug">' + actualValue + '</span>');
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
                var validationDiv = $input.siblings('.fictop-slug-validation');

                if (!validationDiv.length) {
                    validationDiv = $('<div class="fictop-slug-validation"></div>');
                    $input.parent().append(validationDiv);
                }

                // Check length
                if (slug.length > 50) {
                    validationDiv.removeClass('success').addClass('error')
                        .text(__('Too long! Maximum 50 characters.', 'fictopolis'));
                    return false;
                }

                // Check format
                if (!/^[a-z0-9\-]+$/.test(slug)) {
                    validationDiv.removeClass('success').addClass('error')
                        .text(__('Only lowercase letters, numbers, and hyphens allowed.', 'fictopolis'));
                    return false;
                }

                // Check if empty
                if (slug.length === 0) {
                    validationDiv.removeClass('success error').text('');
                    return false;
                }

                validationDiv.removeClass('error').addClass('success')
                    .text('✓ ' + __('Valid slug', 'fictopolis'));
                return true;
            }

            // Attach event handlers
            $('.fictop-slug-input').on('input', function() {
                updatePreviews();
                validateSlug($(this));
            });

            // Form submission validation
            $('#fictop-url-config-form, #fictop-wizard-form-step-2').on('submit', function(e) {
                var isValid = true;

                $('.fictop-slug-input').each(function() {
                    if (!validateSlug($(this))) {
                        isValid = false;
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    alert(__('Please fix validation errors before saving.', 'fictopolis'));
                }
            });

            // Initial update on page load
            updatePreviews();
        });
