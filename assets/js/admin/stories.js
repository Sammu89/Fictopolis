            jQuery(document).ready(function($) {
                const { __ } = wp.i18n;

                function run_bulk_action(action, $button) {
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story.', 'fictopolis'));
                        return;
                    }

                    if (action === 'delete') {
                        if (!confirm(__('Are you sure you want to delete the selected stories? This action cannot be undone.', 'fictopolis'))) {
                            return;
                        }
                    }

                    // Block action now uses modal, skip confirm
                    if (action === 'block') {
                        return; // Handled by modal workflow
                    }

                    if (action === 'unblock') {
                        if (!confirm(__('Unblock selected stories? Authors will regain access.', 'fictopolis'))) {
                            return;
                        }
                    }

                    var $form = $button ? $button.closest('form') : $(document).closest('form');
                    $form.find('#bulk-action-selector-top, #bulk-action-selector-bottom').val(action);
                    $form.find('#doaction, #doaction2').first().trigger('click');
                }

                $('.bulk-publish').on('click', function(e) { e.preventDefault(); run_bulk_action('publish', $(this)); });
                $('.bulk-set-draft').on('click', function(e) { e.preventDefault(); run_bulk_action('set_draft', $(this)); });
                $('.bulk-feature').on('click', function(e) { e.preventDefault(); run_bulk_action('feature', $(this)); });
                $('.bulk-unblock').on('click', function(e) { e.preventDefault(); run_bulk_action('unblock', $(this)); });
                $('.bulk-delete').on('click', function(e) { e.preventDefault(); run_bulk_action('delete', $(this)); });

                // Handle "Block" bulk action - show modal for reason selection
                var $blockButton = null;
                $('.bulk-block').on('click', function(e) {
                    e.preventDefault();
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story to block.', 'fictopolis'));
                        return;
                    }

                    $blockButton = $(this);
                    $('#fictop-block-reason-select').val('');
                    $('#fictop-block-reason-modal').fadeIn(200);
                    $('body').addClass('fictop-admin-modal-open');
                });

                // Confirm block with reason
                $('#fictop-confirm-block').on('click', function() {
                    var reason = $('#fictop-block-reason-select').val();
                    if (!reason) {
                        $('#fictop-block-reason-modal .fictop-admin-modal-message')
                            .html('<span style="color: red;">' + __('Please select a reason for blocking.', 'fictopolis') + '</span>');
                        return;
                    }

                    // Store the reason in hidden field
                    $('#fictop-block-reason-value').val(reason);

                    // Close modal
                    $('#fictop-block-reason-modal').fadeOut(200);
                    $('body').removeClass('fictop-admin-modal-open');

                    // Run the block action
                    var $form = $blockButton ? $blockButton.closest('form') : $(document).closest('form');
                    $form.find('#bulk-action-selector-top, #bulk-action-selector-bottom').val('block');
                    $form.find('#doaction, #doaction2').first().trigger('click');
                });

                // Handle "Change Author" bulk action
                $('.bulk-change-author').on('click', function(e) {
                    e.preventDefault();
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story to change the author.', 'fictopolis'));
                        return;
                    }

                    $('#fictop-change-author-modal').fadeIn(200);
                    $('body').addClass('fictop-admin-modal-open');
                });

                // Handle "Change Genre" bulk action
                $('.bulk-apply-genre').on('click', function(e) {
                    e.preventDefault();
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story to apply a genre to.', 'fictopolis'));
                        return;
                    }

                    $('#fictop-apply-genre-modal').fadeIn(200);
                    $('body').addClass('fictop-admin-modal-open');
                });

                // Handle "Change Status" bulk action
                $('.bulk-change-status').on('click', function(e) {
                    e.preventDefault();
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story to change the status of.', 'fictopolis'));
                        return;
                    }

                    $('#fictop-change-status-modal').fadeIn(200);
                    $('body').addClass('fictop-admin-modal-open');
                });

                // Close modals
                $(document).on('click', '.fictop-admin-modal-cancel, .fictop-admin-modal-overlay', function(e) {
                    if (e.target !== this) return;
                    e.preventDefault();
                    $(this).closest('.fictop-admin-modal').fadeOut(200);
                    $('body').removeClass('fictop-admin-modal-open');
                });

                // Search/filter authors in modal (suggestions)
                var $authorInput = $('#fictop-author-search-input');
                var $authorSuggestions = $('.fictop-author-suggestions');
                var $authorSelect = $('#fictop-new-author-select');

                function renderAuthorSuggestions(query) {
                    var q = query.toLowerCase();
                    $authorSuggestions.empty();

                    if (q.length < 2) {
                        $authorSuggestions.hide();
                        return;
                    }

                    var matches = $authorSelect.find('option[value!=""]').filter(function() {
                        var name = $(this).data('name') || '';
                        return name.indexOf(q) !== -1;
                    });

                    if (!matches.length) {
                        $authorSuggestions.hide();
                        return;
                    }

                    matches.each(function() {
                        var $option = $(this);
                        var $btn = $('<button type="button" class="fictop-author-suggestion"></button>');
                        $btn.text($option.text());
                        $btn.attr('data-id', $option.val());
                        $authorSuggestions.append($btn);
                    });

                    $authorSuggestions.show();
                }

                $authorInput.on('input', function() {
                    renderAuthorSuggestions($(this).val().trim());
                });

                $authorSuggestions.on('click', '.fictop-author-suggestion', function() {
                    var id = $(this).attr('data-id');
                    $authorSelect.val(id);
                    $authorSuggestions.hide().empty();
                });

                $authorInput.on('blur', function() {
                    setTimeout(function() {
                        $authorSuggestions.hide().empty();
                    }, 150);
                });

                // Handle the confirmation click in the author modal
                $('#fictop-confirm-author-change').on('click', function(e) {
                    e.preventDefault();
                    var $button = $(this);
                    var $message = $('#fictop-change-author-modal .fictop-admin-modal-message');
                    var newAuthorId = $('#fictop-new-author-select').val();
                    var storyIds = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (!newAuthorId) {
                        $message.html('<p class="error">' + __('Please select a new author.', 'fictopolis') + '</p>');
                        return;
                    }

                    $button.prop('disabled', true);
                    $message.html('<p class="info">' + __('Saving...', 'fictopolis') + '</p>');

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'fictop_bulk_change_author',
                            story_ids: storyIds,
                            new_author_id: newAuthorId,
                            nonce: fictopStoriesAdmin.nonceBulkChangeAuthor
                        },
                        success: function(response) {
                            if (response.success) {
                                $message.html('<p class="success">' + response.data.message + '</p>');
                                setTimeout(function() { location.reload(); }, 1000);
                            } else {
                                $message.html('<p class="error">' + response.data.message + '</p>');
                                $button.prop('disabled', false);
                            }
                        },
                        error: function() {
                            $message.html('<p class="error">' + __('An unexpected error occurred. Please try again.', 'fictopolis') + '</p>');
                            $button.prop('disabled', false);
                        }
                    });
                });

                // Handle the confirmation click in the genre modal
                $('#fictop-confirm-apply-genre').on('click', function(e) {
                    e.preventDefault();
                    var $button = $(this);
                    var $message = $('#fictop-apply-genre-modal .fictop-admin-modal-message');
                    var genreIds = $('#fictop-genre-select').val() || [];
                    var storyIds = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (!genreIds.length) {
                        $message.html('<p class="error">' + __('Please select at least one genre.', 'fictopolis') + '</p>');
                        return;
                    }

                    $button.prop('disabled', true);
                    $message.html('<p class="info">' + __('Changing genre...', 'fictopolis') + '</p>');

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'fictop_bulk_apply_genre',
                            story_ids: storyIds,
                            genre_ids: genreIds,
                            nonce: fictopStoriesAdmin.nonceBulkApplyGenre
                        },
                        success: function(response) {
                            if (response.success) {
                                $message.html('<p class="success">' + response.data.message + '</p>');
                                setTimeout(function() { location.reload(); }, 1000);
                            } else {
                                $message.html('<p class="error">' + response.data.message + '</p>');
                                $button.prop('disabled', false);
                            }
                        },
                        error: function() {
                            $message.html('<p class="error">' + __('An unexpected error occurred. Please try again.', 'fictopolis') + '</p>');
                            $button.prop('disabled', false);
                        }
                    });
                });

                // Handle the confirmation click in the status modal
                $('#fictop-confirm-change-status').on('click', function(e) {
                    e.preventDefault();
                    var $button = $(this);
                    var $message = $('#fictop-change-status-modal .fictop-admin-modal-message');
                    var statusId = $('#fictop-status-select').val();
                    var storyIds = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (!statusId) {
                        $message.html('<p class="error">' + __('Please select a status.', 'fictopolis') + '</p>');
                        return;
                    }

                    $button.prop('disabled', true);
                    $message.html('<p class="info">' + __('Changing status...', 'fictopolis') + '</p>');

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'fictop_bulk_change_status',
                            story_ids: storyIds,
                            status_id: statusId,
                            nonce: fictopStoriesAdmin.nonceBulkChangeStatus
                        },
                        success: function(response) {
                            if (response.success) {
                                $message.html('<p class="success">' + response.data.message + '</p>');
                                setTimeout(function() { location.reload(); }, 1000);
                            } else {
                                $message.html('<p class="error">' + response.data.message + '</p>');
                                $button.prop('disabled', false);
                            }
                        },
                        error: function() {
                            $message.html('<p class="error">' + __('An unexpected error occurred. Please try again.', 'fictopolis') + '</p>');
                            $button.prop('disabled', false);
                        }
                    });
                });
            });
