jQuery(document).ready(function($) {
	const { __, sprintf } = wp.i18n;

	// Toggle actions dropdown
	$('.fictop-actions-toggle').on('click', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var $menu = $(this).siblings('.fictop-actions-menu');
		$('.fictop-actions-menu').not($menu).hide();
		$menu.toggle();
	});

	// Close dropdown when clicking outside
	$(document).on('click', function() {
		$('.fictop-actions-menu').hide();
	});

	// Ban user
	$(document).on('click', '.fictop-action-ban', function(e) {
		e.preventDefault();
		if (window.FictopAdminBanModal && typeof window.FictopAdminBanModal.openFromTrigger === 'function') {
			window.FictopAdminBanModal.openFromTrigger($(this));
			return;
		}

		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to ban this user? They will still be able to log in but cannot create or edit content.', 'fictopolis'))) {
			return;
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fictop_ban_user',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error banning user.', 'fictopolis'));
				}
			}
		});
	});

	// Unban user
	$(document).on('click', '.fictop-action-unban', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to unban this user?', 'fictopolis'))) {
			return;
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fictop_unban_user',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error unbanning user.', 'fictopolis'));
				}
			}
		});
	});

	// Promote user
	$(document).on('click', '.fictop-action-promote', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');
		var targetRole = $(this).data('target');

		if (!confirm(__('Are you sure you want to promote this user?', 'fictopolis'))) {
			return;
		}

		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'fictop_promote_user',
				user_id: userId,
				target_role: targetRole,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error promoting user.', 'fictopolis'));
				}
			}
		});
	});

	// Remove moderator role
	$(document).on('click', '.fictop-action-remove-moderator', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to remove the moderator role from this user? They will become an author if they have visible stories, otherwise they will become a reader.', 'fictopolis'))) {
			return;
		}

		$.ajax({
			url: (typeof fictopolisAdmin !== 'undefined' && fictopolisAdmin.ajaxUrl) ? fictopolisAdmin.ajaxUrl : ajaxurl,
			type: 'POST',
			data: {
				action: 'fictop_remove_moderator_role',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error removing moderator role.', 'fictopolis'));
				}
			},
			error: function() {
				alert(__('An error occurred.', 'fictopolis'));
			}
		});
	});

	// Remove admin role
	$(document).on('click', '.fictop-action-remove-admin', function(e) {
		e.preventDefault();
		var userId = $(this).data('user-id');
		var nonce = $(this).data('nonce');

		if (!confirm(__('Are you sure you want to remove the admin role from this user? They will become a moderator if they had no previous WordPress role, or revert to their previous role.', 'fictopolis'))) {
			return;
		}

		$.ajax({
			url: (typeof fictopolisAdmin !== 'undefined' && fictopolisAdmin.ajaxUrl) ? fictopolisAdmin.ajaxUrl : ajaxurl,
			type: 'POST',
			data: {
				action: 'fictop_remove_admin_role',
				user_id: userId,
				nonce: nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || __('Error removing admin role.', 'fictopolis'));
				}
			},
			error: function() {
				alert(__('An error occurred.', 'fictopolis'));
			}
		});
	});

// Promote global user to moderator or admin
$(document).on('click', '.fictop-promote-global', function(e) {
	e.preventDefault();
	var userId = $(this).data('user-id');
	var nonce = $(this).data('nonce');
	var targetRole = $(this).data('role');
	var roleLabel = (targetRole === 'fictopolis_admin') ? __('Admin', 'fictopolis') : __('Moderator', 'fictopolis');


	if (!confirm(
		/* translators: %s: role name */
		sprintf(__('Are you sure you want to promote this user to %s?', 'fictopolis'), roleLabel)
	)) {
		return;
	}

	$.ajax({
		url: (typeof fictopolisAdmin !== 'undefined' && fictopolisAdmin.ajaxUrl) ? fictopolisAdmin.ajaxUrl : ajaxurl,
		type: 'POST',
		data: {
			action: 'fictop_promote_global_user',
			user_id: userId,
			target_role: targetRole,
			nonce: nonce
		},
		success: function(response) {
			if (response.success) {
				alert(response.data.message || __('User promoted successfully!', 'fictopolis'));
				location.reload();
			} else {
				alert(response.data.message || __('Error promoting user.', 'fictopolis'));
			}
		},
		error: function(jqXHR, textStatus, errorThrown) {
			alert(__('An error occurred while promoting the user.', 'fictopolis'));
		}
	});
});
});
