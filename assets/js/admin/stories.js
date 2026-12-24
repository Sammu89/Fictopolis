            jQuery(document).ready(function($) {
                const { __ } = wp.i18n;

                function run_bulk_action(action, $button) {
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story.', 'fanfiction-manager'));
                        return;
                    }

                    if (action === 'delete') {
                        if (!confirm(__('Are you sure you want to delete the selected stories? This action cannot be undone.', 'fanfiction-manager'))) {
                            return;
                        }
                    }

                    // Block action now uses modal, skip confirm
                    if (action === 'block') {
                        return; // Handled by modal workflow
                    }

                    if (action === 'unblock') {
                        if (!confirm(__('Unblock selected stories? Authors will regain access.', 'fanfiction-manager'))) {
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
                        alert(__('Please select at least one story to block.', 'fanfiction-manager'));
                        return;
                    }

                    $blockButton = $(this);
                    $('#fanfic-block-reason-select').val('');
                    $('#fanfic-block-reason-modal').fadeIn(200);
                    $('body').addClass('fanfic-admin-modal-open');
                });

                // Confirm block with reason
                $('#fanfic-confirm-block').on('click', function() {
                    var reason = $('#fanfic-block-reason-select').val();
                    if (!reason) {
                        $('#fanfic-block-reason-modal .fanfic-admin-modal-message')
                            .html('<span style="color: red;">' + __('Please select a reason for blocking.', 'fanfiction-manager') + '</span>');
                        return;
                    }

                    // Store the reason in hidden field
                    $('#fanfic-block-reason-value').val(reason);

                    // Close modal
                    $('#fanfic-block-reason-modal').fadeOut(200);
                    $('body').removeClass('fanfic-admin-modal-open');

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
                        alert(__('Please select at least one story to change the author.', 'fanfiction-manager'));
                        return;
                    }

                    $('#fanfic-change-author-modal').fadeIn(200);
                    $('body').addClass('fanfic-admin-modal-open');
                });

                // Handle "Change Genre" bulk action
                $('.bulk-apply-genre').on('click', function(e) {
                    e.preventDefault();
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story to apply a genre to.', 'fanfiction-manager'));
                        return;
                    }

                    $('#fanfic-apply-genre-modal').fadeIn(200);
                    $('body').addClass('fanfic-admin-modal-open');
                });

                // Handle "Change Status" bulk action
                $('.bulk-change-status').on('click', function(e) {
                    e.preventDefault();
                    var checked_ids = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (checked_ids.length === 0) {
                        alert(__('Please select at least one story to change the status of.', 'fanfiction-manager'));
                        return;
                    }

                    $('#fanfic-change-status-modal').fadeIn(200);
                    $('body').addClass('fanfic-admin-modal-open');
                });

                // Close modals
                $(document).on('click', '.fanfic-admin-modal-cancel, .fanfic-admin-modal-overlay', function(e) {
                    if (e.target !== this) return;
                    e.preventDefault();
                    $(this).closest('.fanfic-admin-modal').fadeOut(200);
                    $('body').removeClass('fanfic-admin-modal-open');
                });

                // Search/filter authors in modal (suggestions)
                var $authorInput = $('#fanfic-author-search-input');
                var $authorSuggestions = $('.fanfic-author-suggestions');
                var $authorSelect = $('#fanfic-new-author-select');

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
                        var $btn = $('<button type="button" class="fanfic-author-suggestion"></button>');
                        $btn.text($option.text());
                        $btn.attr('data-id', $option.val());
                        $authorSuggestions.append($btn);
                    });

                    $authorSuggestions.show();
                }

                $authorInput.on('input', function() {
                    renderAuthorSuggestions($(this).val().trim());
                });

                $authorSuggestions.on('click', '.fanfic-author-suggestion', function() {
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
                $('#fanfic-confirm-author-change').on('click', function(e) {
                    e.preventDefault();
                    var $button = $(this);
                    var $message = $('#fanfic-change-author-modal .fanfic-admin-modal-message');
                    var newAuthorId = $('#fanfic-new-author-select').val();
                    var storyIds = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (!newAuthorId) {
                        $message.html('<p class="error">' + __('Please select a new author.', 'fanfiction-manager') + '</p>');
                        return;
                    }

                    $button.prop('disabled', true);
                    $message.html('<p class="info">' + __('Saving...', 'fanfiction-manager') + '</p>');

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'fanfic_bulk_change_author',
                            story_ids: storyIds,
                            new_author_id: newAuthorId,
                            nonce: fanficStoriesAdmin.nonceBulkChangeAuthor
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
                            $message.html('<p class="error">' + __('An unexpected error occurred. Please try again.', 'fanfiction-manager') + '</p>');
                            $button.prop('disabled', false);
                        }
                    });
                });

                // Handle the confirmation click in the genre modal
                $('#fanfic-confirm-apply-genre').on('click', function(e) {
                    e.preventDefault();
                    var $button = $(this);
                    var $message = $('#fanfic-apply-genre-modal .fanfic-admin-modal-message');
                    var genreIds = $('#fanfic-genre-select').val() || [];
                    var storyIds = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (!genreIds.length) {
                        $message.html('<p class="error">' + __('Please select at least one genre.', 'fanfiction-manager') + '</p>');
                        return;
                    }

                    $button.prop('disabled', true);
                    $message.html('<p class="info">' + __('Changing genre...', 'fanfiction-manager') + '</p>');

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'fanfic_bulk_apply_genre',
                            story_ids: storyIds,
                            genre_ids: genreIds,
                            nonce: fanficStoriesAdmin.nonceBulkApplyGenre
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
                            $message.html('<p class="error">' + __('An unexpected error occurred. Please try again.', 'fanfiction-manager') + '</p>');
                            $button.prop('disabled', false);
                        }
                    });
                });

                // Handle the confirmation click in the status modal
                $('#fanfic-confirm-change-status').on('click', function(e) {
                    e.preventDefault();
                    var $button = $(this);
                    var $message = $('#fanfic-change-status-modal .fanfic-admin-modal-message');
                    var statusId = $('#fanfic-status-select').val();
                    var storyIds = $('input[name="story[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();

                    if (!statusId) {
                        $message.html('<p class="error">' + __('Please select a status.', 'fanfiction-manager') + '</p>');
                        return;
                    }

                    $button.prop('disabled', true);
                    $message.html('<p class="info">' + __('Changing status...', 'fanfiction-manager') + '</p>');

                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'fanfic_bulk_change_status',
                            story_ids: storyIds,
                            status_id: statusId,
                            nonce: fanficStoriesAdmin.nonceBulkChangeStatus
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
                            $message.html('<p class="error">' + __('An unexpected error occurred. Please try again.', 'fanfiction-manager') + '</p>');
                            $button.prop('disabled', false);
                        }
                    });
                });
            });
