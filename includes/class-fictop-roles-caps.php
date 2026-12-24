<?php
/**
 * Custom User Roles and Capabilities
 *
 * Defines custom user roles and capabilities for the Fictopolis plugin.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Roles_Caps
 *
 * Manages custom user roles and capabilities for the fanfiction system.
 *
 * @since 1.0.0
 */
class Fictop_Roles_Caps {

	/**
	 * Initialize the class and set up hooks.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_filter( 'map_meta_cap', array( __CLASS__, 'map_meta_cap' ), 10, 4 );
	}

	/**
	 * Create custom roles and assign capabilities.
	 *
	 * This method should be called on plugin activation.
	 * Note: Role display names use non-translated strings to avoid
	 * translation loading warnings during activation. Names are updated
	 * after init hook fires via update_role_names().
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function create_roles() {
		// Get base capabilities for subscriber role
		$subscriber = get_role( 'subscriber' );
		$subscriber_caps = $subscriber ? $subscriber->capabilities : array( 'read' => true );

		// Get base capabilities for editor role
		$editor = get_role( 'editor' );
		$editor_caps = $editor ? $editor->capabilities : array( 'read' => true );

		// Remove read capability to prevent admin access for authors
		$author_base_caps = array( 'read' => true );

		// Create Fanfiction Author role
		$author_caps = array_merge(
			$author_base_caps,
			array(
				'edit_fictopolis_stories'      => true,
				'publish_fictopolis_stories'   => true,
				'delete_fictopolis_stories'    => true,
				'edit_fictopolis_chapters'     => true,
				'publish_fictopolis_chapters'  => true,
				'delete_fictopolis_chapters'   => true,
			)
		);

		add_role(
			'fictopolis_author',
			'Fanfiction Author',
			$author_caps
		);

		// Create Fanfiction Reader role
		// This role has the same capabilities as fictopolis_author
		// It's used purely for tracking/statistical purposes (users who haven't published stories yet)
		$reader_caps = array_merge(
			$author_base_caps,
			array(
				'edit_fictopolis_stories'      => true,
				'publish_fictopolis_stories'   => true,
				'delete_fictopolis_stories'    => true,
				'edit_fictopolis_chapters'     => true,
				'publish_fictopolis_chapters'  => true,
				'delete_fictopolis_chapters'   => true,
			)
		);

		add_role(
			'fictopolis_reader',
			'Fanfiction Reader',
			$reader_caps
		);

		// Create Fanfiction Moderator role
		// Moderators manage stories and users of the plugin, not the posts, pages and media of the site.
		// They block or hide the stories of others. Only administrators delete them.
		$moderator_caps = array_merge(
			$author_base_caps,
			array(
				'edit_fictopolis_stories'          => true,
				'edit_others_fictopolis_stories'   => true,
				'publish_fictopolis_stories'       => true,
				'delete_fictopolis_stories'        => true,
				'edit_fictopolis_chapters'         => true,
				'edit_others_fictopolis_chapters'  => true,
				'publish_fictopolis_chapters'      => true,
				'delete_fictopolis_chapters'       => true,
				'moderate_fictopolis'              => true,
			)
		);

		add_role(
			'fictopolis_moderator',
			'Fanfiction Moderator',
			$moderator_caps
		);

		// Create Fanfiction Admin role
		// Admin role has full control over plugin settings and inherits all moderator permissions
		$admin_caps = array_merge(
			$editor_caps,
			$moderator_caps,
			array(
				'delete_others_fictopolis_stories'  => true,
				'delete_others_fictopolis_chapters' => true,
				'manage_fictopolis_settings'    => true,
				'manage_fictopolis_taxonomies'  => true,
				'manage_fictopolis_url_config'  => true,
				'manage_fictopolis_emails'      => true,
				'manage_fictopolis_css'         => true,
			)
		);

		add_role(
			'fictopolis_admin',
			'Fanfiction Admin',
			$admin_caps
		);

		// Create Fanfiction Banned User role
		// Banned users can only log in (read capability) but cannot do anything else
		$banned_caps = array(
			'read' => true,
		);

		add_role(
			'fictopolis_banned_user',
			'Fanfiction Banned User',
			$banned_caps
		);

		// NOTE: WordPress administrators do NOT get fanfiction capabilities added to their role.
		// Instead, they inherit all permissions automatically via the cascade system in map_meta_cap().
		// This uses the hierarchy: WordPress Admin >> Fanfiction Admin > Fanfiction Moderator > Fanfiction Author > Fanfiction Reader
	}

	/**
	 * Check if a role of WordPress or of another plugin manages the content of the site.
	 *
	 * @since 1.0.51
	 * @param string $role Role slug.
	 * @return bool
	 */
	public static function is_site_staff_role( $role ) {
		$role_object = 0 === strpos( $role, 'fictopolis_' ) ? null : get_role( $role );

		return $role_object && $role_object->has_cap( 'edit_others_posts' );
	}

	/**
	 * Get hierarchy rank for a role.
	 *
	 * @since 1.0.0
	 * @param string $role Role slug.
	 * @return int
	 */
	private static function get_role_rank( $role ) {
		$ranks = array(
			'administrator'        => 300,
			'fictopolis_admin'     => 200,
			'fictopolis_moderator' => 100,
			'fictopolis_author'    => 20,
			'fictopolis_reader'    => 10,
			'fictopolis_banned_user' => 0,
		);

		if ( isset( $ranks[ $role ] ) ) {
			return (int) $ranks[ $role ];
		}

		// Editors of the site rank like moderators, so moderators cannot suspend them.
		return self::is_site_staff_role( $role ) ? 100 : -1;
	}

	/**
	 * Get highest ranked role from a role list.
	 *
	 * @since 1.0.0
	 * @param array $roles Role slugs.
	 * @return string
	 */
	public static function get_highest_ranked_role( $roles ) {
		if ( ! is_array( $roles ) || empty( $roles ) ) {
			return '';
		}

		$highest_role = '';
		$highest_rank = -1;

		foreach ( $roles as $role ) {
			$rank = self::get_role_rank( $role );
			if ( $rank > $highest_rank ) {
				$highest_rank = $rank;
				$highest_role = $role;
			}
		}

		if ( '' === $highest_role && ! empty( $roles[0] ) ) {
			return sanitize_key( $roles[0] );
		}

		return $highest_role;
	}

	/**
	 * Get effective hierarchy rank for a user.
	 *
	 * For banned users, original role is considered so rank checks are still enforced.
	 *
	 * @since 1.0.0
	 * @param WP_User $user User object.
	 * @return int
	 */
	private static function get_user_effective_rank( $user ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return -1;
		}

		$highest_role = self::get_highest_ranked_role( (array) $user->roles );
		$rank = self::get_role_rank( $highest_role );

		if ( in_array( 'fictopolis_banned_user', (array) $user->roles, true ) ) {
			$original_role = get_user_meta( $user->ID, 'fictop_original_role', true );
			if ( is_array( $original_role ) ) {
				$original_role = self::get_highest_ranked_role( $original_role );
			}

			if ( is_string( $original_role ) && '' !== $original_role ) {
				$rank = max( $rank, self::get_role_rank( $original_role ) );
			}
		}

		return $rank;
	}

	/**
	 * Check if current user can change target user's status.
	 *
	 * @since 1.0.0
	 * @param WP_User $target_user Target user.
	 * @return bool
	 */
	public static function can_current_user_change_target_status( $target_user ) {
		if ( ! ( $target_user instanceof WP_User ) ) {
			return false;
		}

		$current_user = wp_get_current_user();
		if ( ! ( $current_user instanceof WP_User ) ) {
			return false;
		}

		// Banned users cannot perform moderation/admin actions, regardless of past role.
		if ( in_array( 'fictopolis_banned_user', (array) $current_user->roles, true ) ) {
			return false;
		}

		return self::get_user_effective_rank( $current_user ) > self::get_user_effective_rank( $target_user );
	}

	/**
	 * Update role display names with translations after init hook.
	 *
	 * This is called after the init hook to ensure translations are loaded.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function update_role_names() {
		$author_role = get_role( 'fictopolis_author' );
		if ( $author_role ) {
			$author_role->name = __( 'Fanfiction Author', 'fictopolis' );
		}

		$reader_role = get_role( 'fictopolis_reader' );
		if ( $reader_role ) {
			$reader_role->name = __( 'Fanfiction Reader', 'fictopolis' );
		}

		$moderator_role = get_role( 'fictopolis_moderator' );
		if ( $moderator_role ) {
			$moderator_role->name = __( 'Fanfiction Moderator', 'fictopolis' );
		}

		$admin_role = get_role( 'fictopolis_admin' );
		if ( $admin_role ) {
			$admin_role->name = __( 'Fanfiction Admin', 'fictopolis' );
		}

		$banned_role = get_role( 'fictopolis_banned_user' );
		if ( $banned_role ) {
			$banned_role->name = __( 'Fanfiction Banned User', 'fictopolis' );
		}
	}

	/**
	 * Remove custom roles.
	 *
	 * This method should be called on plugin uninstall.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function remove_roles() {
		// Remove custom roles
		remove_role( 'fictopolis_author' );
		remove_role( 'fictopolis_reader' );
		remove_role( 'fictopolis_moderator' );
		remove_role( 'fictopolis_admin' );
		remove_role( 'fictopolis_banned_user' );

		// Clean up any fanfiction capabilities that may have been added to administrator role
		// in earlier versions of the plugin
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->remove_cap( 'edit_fictopolis_stories' );
			$admin->remove_cap( 'edit_others_fictopolis_stories' );
			$admin->remove_cap( 'publish_fictopolis_stories' );
			$admin->remove_cap( 'delete_fictopolis_stories' );
			$admin->remove_cap( 'delete_others_fictopolis_stories' );
			$admin->remove_cap( 'edit_fictopolis_chapters' );
			$admin->remove_cap( 'edit_others_fictopolis_chapters' );
			$admin->remove_cap( 'publish_fictopolis_chapters' );
			$admin->remove_cap( 'delete_fictopolis_chapters' );
			$admin->remove_cap( 'delete_others_fictopolis_chapters' );
			$admin->remove_cap( 'moderate_fictopolis' );
			$admin->remove_cap( 'manage_fictopolis_settings' );
			$admin->remove_cap( 'manage_fictopolis_taxonomies' );
			$admin->remove_cap( 'manage_fictopolis_url_config' );
			$admin->remove_cap( 'manage_fictopolis_emails' );
			$admin->remove_cap( 'manage_fictopolis_css' );
		}
	}

	/**
	 * Map meta capabilities to primitive capabilities.
	 *
	 * Handles granular permission checks, such as ensuring authors
	 * can only edit their own stories and chapters.
	 *
	 * Implements cascade system: WordPress Admin >> Fanfiction Admin > Fanfiction Moderator > Fanfiction Author > Fanfiction Reader
	 * WordPress admins automatically have all fanfiction permissions without needing explicit capabilities.
	 *
	 * @since 1.0.0
	 * @param array  $caps    Primitive capabilities required.
	 * @param string $cap     Capability being checked.
	 * @param int    $user_id User ID.
	 * @param array  $args    Additional arguments.
	 * @return array Modified capabilities required.
	 */
	public static function map_meta_cap( $caps, $cap, $user_id, $args ) {
		// WordPress admins automatically have all fanfiction permissions (cascade system)
		// Check if this is a fanfiction-related capability
		$fictop_caps = array(
			'edit_post',
			'delete_post',
			'read_post',
			'publish_post',
			'read_fictopolis_story',
			'edit_fictopolis_story',
			'delete_fictopolis_story',
			'edit_fictopolis_chapter',
			'delete_fictopolis_chapter',
			'edit_fictopolis_stories',
			'edit_others_fictopolis_stories',
			'publish_fictopolis_stories',
			'delete_fictopolis_stories',
			'delete_others_fictopolis_stories',
			'edit_fictopolis_chapters',
			'edit_others_fictopolis_chapters',
			'publish_fictopolis_chapters',
			'delete_fictopolis_chapters',
			'delete_others_fictopolis_chapters',
			'moderate_fictopolis',
			'manage_fictopolis_settings',
			'manage_fictopolis_taxonomies',
			'manage_fictopolis_url_config',
			'manage_fictopolis_emails',
			'manage_fictopolis_css',
		);

		// Only check fanfiction post types for edit_post/delete_post/read_post/publish_post
		if ( in_array( $cap, array( 'edit_post', 'delete_post', 'read_post', 'publish_post' ), true ) && ! empty( $args[0] ) ) {
			$post = get_post( $args[0] );
			// Only apply admin bypass if this is a fanfiction post type
			if ( ! $post || ! in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
				// Not a fanfiction post, remove from the array so bypass doesn't apply
				$fictop_caps = array_diff( $fictop_caps, array( 'edit_post', 'delete_post', 'read_post', 'publish_post' ) );
			}
		}

		if ( in_array( $cap, $fictop_caps, true ) ) {
			// Check if user is WordPress administrator (has 'administrator' role)
			// IMPORTANT: Don't use user_can() here - it causes infinite recursion!
			$user = get_userdata( $user_id );
			$is_admin = $user && in_array( 'administrator', $user->roles, true );

			// WordPress admins bypass all checks - they have manage_options which is top-level
			if ( $is_admin ) {
				return array( 'manage_options' );
			}
		}

		// Blocked content is moderation evidence: only administrators may delete it.
		if ( in_array( $cap, array( 'delete_post', 'delete_fictopolis_story', 'delete_fictopolis_chapter' ), true ) && ! empty( $args[0] ) ) {
			$post = get_post( $args[0] );
			if ( $post && ( fictop_is_post_blocked( $post->ID ) || ( 'fictopolis_chapter' === $post->post_type && fictop_is_story_blocked( (int) $post->post_parent ) ) ) ) {
				return array( 'delete_others_fictopolis_stories' );
			}
		}

		// Handle edit_post capability for fanfiction stories and chapters
		// WordPress checks 'edit_post' (not 'edit_fictopolis_story') when verifying edit permissions
		if ( 'edit_post' === $cap && ! empty( $args[0] ) ) {
			$post = get_post( $args[0] );

			// Only handle fanfiction post types
			if ( $post && in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
				// Check if user is the post author
				if ( (int) $user_id === (int) $post->post_author ) {
					// Author can edit their own posts
					if ( 'fictopolis_story' === $post->post_type ) {
						return array( 'edit_fictopolis_stories' );
					} elseif ( 'fictopolis_chapter' === $post->post_type ) {
						return array( 'edit_fictopolis_chapters' );
					}
				} else {
					// Not the author - requires 'edit_others' capability
					if ( 'fictopolis_story' === $post->post_type ) {
						if ( class_exists( 'Fictop_Coauthors' )
							&& Fictop_Coauthors::is_enabled()
							&& Fictop_Coauthors::is_coauthor( $post->ID, $user_id ) ) {
							return array( 'edit_fictopolis_stories' );
						}
						return array( 'edit_others_fictopolis_stories' );
					} elseif ( 'fictopolis_chapter' === $post->post_type ) {
						$story_id = (int) $post->post_parent;
						if ( $story_id > 0
							&& class_exists( 'Fictop_Coauthors' )
							&& Fictop_Coauthors::is_enabled()
							&& Fictop_Coauthors::is_coauthor( $story_id, $user_id ) ) {
							return array( 'edit_fictopolis_chapters' );
						}
						return array( 'edit_others_fictopolis_chapters' );
					}
				}
			}
		}

		// Handle publish_post capability for fanfiction stories and chapters
		// WordPress checks 'publish_post' when changing post status to 'publish'
		if ( 'publish_post' === $cap && ! empty( $args[0] ) ) {
			$post = get_post( $args[0] );

			// Only handle fanfiction post types
			if ( $post && in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
				// Map to appropriate publish capability
				if ( 'fictopolis_story' === $post->post_type ) {
					return array( 'publish_fictopolis_stories' );
				} elseif ( 'fictopolis_chapter' === $post->post_type ) {
					return array( 'publish_fictopolis_chapters' );
				}
			}
		}

		// Handle delete_post capability for fanfiction stories and chapters
		// WordPress checks 'delete_post' when deleting posts
		if ( 'delete_post' === $cap && ! empty( $args[0] ) ) {
			$post = get_post( $args[0] );

			// Only handle fanfiction post types
			if ( $post && in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
				// Check if user is the post author
				if ( (int) $user_id === (int) $post->post_author ) {
					// Author can delete their own posts
					if ( 'fictopolis_story' === $post->post_type ) {
						return array( 'delete_fictopolis_stories' );
					} elseif ( 'fictopolis_chapter' === $post->post_type ) {
						return array( 'delete_fictopolis_chapters' );
					}
				} else {
					// Not the author - requires 'delete_others' capability
					if ( 'fictopolis_story' === $post->post_type ) {
						return array( 'delete_others_fictopolis_stories' );
					} elseif ( 'fictopolis_chapter' === $post->post_type ) {
						$story_id = (int) $post->post_parent;
						if ( $story_id > 0
							&& class_exists( 'Fictop_Coauthors' )
							&& Fictop_Coauthors::is_enabled()
							&& Fictop_Coauthors::is_coauthor( $story_id, $user_id ) ) {
							return array( 'delete_fictopolis_chapters' );
						}
						return array( 'delete_others_fictopolis_chapters' );
					}
				}
			}
		}

		// Handle read_post capability for fanfiction stories and chapters
		// This allows authors to view their own draft stories
		if ( 'read_post' === $cap && ! empty( $args[0] ) ) {
			$post = get_post( $args[0] );

			// Only handle fanfiction post types
			if ( $post && in_array( $post->post_type, array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
				// Published posts are readable by everyone
				if ( 'publish' === $post->post_status ) {
					return array( 'read' );
				}

				// Draft/private posts:
				// Allow the post author to read their own drafts
				if ( (int) $user_id === (int) $post->post_author ) {
					return array( 'read' );
				}

				// Allow accepted co-authors to read draft stories and chapters.
				// Allow pending co-authors read-only preview access.
				if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) {
					if ( 'fictopolis_story' === $post->post_type ) {
						if ( Fictop_Coauthors::is_coauthor( $post->ID, $user_id ) || Fictop_Coauthors::is_pending_coauthor( $post->ID, $user_id ) ) {
							return array( 'read' );
						}
					} elseif ( 'fictopolis_chapter' === $post->post_type ) {
						$story_id = (int) $post->post_parent;
						if ( $story_id > 0 && (
							Fictop_Coauthors::is_coauthor( $story_id, $user_id ) ||
							Fictop_Coauthors::is_pending_coauthor( $story_id, $user_id )
						) ) {
							return array( 'read' );
						}
					}
				}

				// Allow moderators/admins to read any draft
				if ( 'fictopolis_story' === $post->post_type ) {
					return array( 'edit_others_fictopolis_stories' );
				} elseif ( 'fictopolis_chapter' === $post->post_type ) {
					return array( 'edit_others_fictopolis_chapters' );
				}
			}
		}

		// Handle story meta capabilities - edit_fictopolis_story and delete_fictopolis_story
		// These are the singular meta capabilities that map to plural primitive capabilities
		if ( in_array( $cap, array( 'edit_fictopolis_story', 'delete_fictopolis_story' ), true ) ) {
			// If no post ID provided, require the base capability
			if ( empty( $args[0] ) ) {
				if ( 'edit_fictopolis_story' === $cap ) {
					return array( 'edit_fictopolis_stories' );
				} else {
					return array( 'delete_fictopolis_stories' );
				}
			}

			// WordPress admins should have already been granted access above,
			// but double-check here as a safety net
			// IMPORTANT: Don't use user_can() - it causes infinite recursion!
			$user = get_userdata( $user_id );
			$is_admin = $user && in_array( 'administrator', $user->roles, true );
			if ( $is_admin ) {
				return array( 'manage_options' );
			}

			$post = get_post( $args[0] );

			// If post doesn't exist or isn't a fanfiction story, require the "others" capability
			// This allows moderators/admins to access, but prevents authors from accessing invalid stories
			if ( ! $post || 'fictopolis_story' !== $post->post_type ) {
				if ( 'edit_fictopolis_story' === $cap ) {
					return array( 'edit_others_fictopolis_stories' );
				} elseif ( 'delete_fictopolis_story' === $cap ) {
					return array( 'delete_others_fictopolis_stories' );
				}
			}

			// Check if user can edit/delete others' stories
			if ( 'edit_fictopolis_story' === $cap ) {
				if ( (int) $user_id === (int) $post->post_author ) {
					$caps = array( 'edit_fictopolis_stories' );
				} elseif ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() && Fictop_Coauthors::is_coauthor( $post->ID, $user_id ) ) {
					$caps = array( 'edit_fictopolis_stories' );
				} else {
					$caps = array( 'edit_others_fictopolis_stories' );
				}
			} elseif ( 'delete_fictopolis_story' === $cap ) {
				if ( (int) $user_id === (int) $post->post_author ) {
					$caps = array( 'delete_fictopolis_stories' );
				} else {
					$caps = array( 'delete_others_fictopolis_stories' );
				}
			}
		}

		// Handle chapter capabilities
		if ( in_array( $cap, array( 'edit_fictopolis_chapter', 'delete_fictopolis_chapter' ), true ) ) {
			// WordPress admins should have already been granted access above,
			// but double-check here as a safety net
			if ( user_can( $user_id, 'manage_options' ) ) {
				return array( 'manage_options' );
			}

			$post = get_post( $args[0] );

			// If post doesn't exist or isn't a fanfiction chapter, require the "others" capability
			// This allows moderators/admins to access, but prevents authors from accessing invalid chapters
			if ( ! $post || 'fictopolis_chapter' !== $post->post_type ) {
				if ( 'edit_fictopolis_chapter' === $cap ) {
					return array( 'edit_others_fictopolis_chapters' );
				} elseif ( 'delete_fictopolis_chapter' === $cap ) {
					return array( 'delete_others_fictopolis_chapters' );
				}
			}

			// Check if user can edit/delete others' chapters
			if ( 'edit_fictopolis_chapter' === $cap ) {
				if ( (int) $user_id === (int) $post->post_author ) {
					$caps = array( 'edit_fictopolis_chapters' );
				} elseif ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) {
					$story_id = (int) $post->post_parent;
					if ( $story_id > 0 && Fictop_Coauthors::is_coauthor( $story_id, $user_id ) ) {
						$caps = array( 'edit_fictopolis_chapters' );
					} else {
						$caps = array( 'edit_others_fictopolis_chapters' );
					}
				} else {
					$caps = array( 'edit_others_fictopolis_chapters' );
				}
			} elseif ( 'delete_fictopolis_chapter' === $cap ) {
				if ( (int) $user_id === (int) $post->post_author ) {
					$caps = array( 'delete_fictopolis_chapters' );
				} elseif ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) {
					$story_id = (int) $post->post_parent;
					if ( $story_id > 0 && Fictop_Coauthors::is_coauthor( $story_id, $user_id ) ) {
						$caps = array( 'delete_fictopolis_chapters' );
					} else {
						$caps = array( 'delete_others_fictopolis_chapters' );
					}
				} else {
					$caps = array( 'delete_others_fictopolis_chapters' );
				}
			}
		}

		return $caps;
	}
}
