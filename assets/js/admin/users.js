jQuery(document).ready(function($) {
	const { __, sprintf } = wp.i18n;

	// Toggle actions dropdown
	$('.fanfic-actions-toggle').on('click', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var $menu = $(this).siblings('.fanfic-actions-menu');
		$('.fanfic-actions-menu').not($menu).hide();
		$menu.toggle();
	});

	// Close dropdown when clicking outside
	$(document).on('click', function() {
		$('.fanfic-actions-menu').hide();
	});

	// Ban user
	$(document).on('click', '.fanfic-action-ban', function(e) {
		e.preventDefault();
		if (window.FanficAdminBanModal && typeof window.FanficAdminBanModal.openFromTrigger === 'function') {
			window.FanficAdminBanModal.openFromTrigger($(this));
			return;
		}

		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to ban this user? They will still be able to log in but cannot create or edit content.', 'fanfiction-manager'))) {
			return;
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_ban_user',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error banning user.', 'fanfiction-manager'));
				}
			}
		});
	});

	// Unban user
	$(document).on('click', '.fanfic-action-unban', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to unban this user?', 'fanfiction-manager'))) {
			return;
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_unban_user',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error unbanning user.', 'fanfiction-manager'));
				}
			}
		});
	});

	// Promote user
	$(document).on('click', '.fanfic-action-promote', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');
		var targetRole = $(this).data('target');

		if (!confirm(__('Are you sure you want to promote this user?', 'fanfiction-manager'))) {
			return;
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_promote_user',
				user_id: userId,
				target_role: targetRole,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error promoting user.', 'fanfiction-manager'));
				}
			}
		});
	});

	// Remove moderator role
	$(document).on('click', '.fanfic-action-remove-moderator', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to remove the moderator role from this user? They will become an author if they have visible stories, otherwise they will become a reader.', 'fanfiction-manager'))) {
			return;
		}

		$.ajax({
			url: (typeof fanfictionAdmin !== 'undefined' && fanfictionAdmin.ajaxUrl) ? fanfictionAdmin.ajaxUrl : ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_remove_moderator_role',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error removing moderator role.', 'fanfiction-manager'));
				}
			},
			error: function() {
				alert(__('An error occurred.', 'fanfiction-manager'));
			}
		});
	});

	// Remove admin role
	$(document).on('click', '.fanfic-action-remove-admin', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to remove the admin role from this user? They will become a moderator if they had no previous WordPress role, or revert to their previous role.', 'fanfiction-manager'))) {
			return;
		}

		$.ajax({
			url: (typeof fanfictionAdmin !== 'undefined' && fanfictionAdmin.ajaxUrl) ? fanfictionAdmin.ajaxUrl : ajaxurl,
			type: 'POST',
			data: {
				action: 'fanfic_remove_admin_role',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error removing admin role.', 'fanfiction-manager'));
				}
			},
			error: function() {
				alert(__('An error occurred.', 'fanfiction-manager'));
			}
		});
	});

// Promote global user to moderator or admin
$(document).on('click', '.fanfic-promote-global', function(e) {
	e.preventDefault();
	var userId = $(this).data('user-id');
	var nonce = $(this).data('nonce');
	var targetRole = $(this).data('role');
	var roleLabel = (targetRole === 'fanfiction_admin') ? __('Admin', 'fanfiction-manager') : __('Moderator', 'fanfiction-manager');


	if (!confirm(
		/* translators: %s: role name */
		sprintf(__('Are you sure you want to promote this user to %s?', 'fanfiction-manager'), roleLabel)
	)) {
		return;
	}

	$.ajax({
		url: (typeof fanfictionAdmin !== 'undefined' && fanfictionAdmin.ajaxUrl) ? fanfictionAdmin.ajaxUrl : ajaxurl,
		type: 'POST',
		data: {
			action: 'fanfic_promote_global_user',
			user_id: userId,
			target_role: targetRole,
			nonce: nonce
		},
		success: function(response) {
			if (response.success) {
				alert(response.data.message || __('User promoted successfully!', 'fanfiction-manager'));
				location.reload();
			} else {
				alert(response.data.message || __('Error promoting user.', 'fanfiction-manager'));
			}
		},
		error: function(jqXHR, textStatus, errorThrown) {
			alert(__('An error occurred while promoting the user.', 'fanfiction-manager'));
		}
	});
});
});
