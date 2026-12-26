# User Roles & Permissions

The plugin defines distinct user roles, each with specific capabilities. Roles build progressively (e.g., higher roles inherit lower ones).

## Access to the WordPress admin

Only moderators and administrators use the WordPress admin. Readers, authors, suspended users and subscribers do everything on the pages of the site, and go to their dashboard if they open `wp-admin`. A user who also has another role, such as editor, keeps the admin. See `includes/class-fictop-account-pages.php`.

## Individual use

For a site where only its owner publishes. It is chosen in the first step of the wizard, or in Settings > General with "Who can have an account on this site?" (anyone, only people I add, only me). See `includes/class-fictop-individual-mode.php`.

- Registrations are closed, on the pages of the plugin and on `wp-login.php`. Accounts that already exist still work.
- Co-authors, invitations to series, content reports, the Members and Reports screens, the list of members and the links to log in and register are hidden.
- Comments, likes and ratings start turned off. The stars follow the "Likes" option while the mode is on.
- `Fictop_Settings::get_setting()` returns false for `COMMUNITY_SETTINGS`, and the stored values stay as they were.

## Roles

**Normal, Non-Logged-In User**
- Not a user role per se.
- Can rate chapters (one rating per IP), comment on content (if they leave their email).

**Fictop_Reader**
- Default role for registered users who haven't published stories.
- Can follow stories, follow authors, rate chapters, comment on content.
- Can manage their personal profile (bio and avatar URL, no file uploads).
- Can view their dashboard (follows, reading history, followed authors).
- Can control notification preferences.

**Fictop_Author**
- Automatically assigned when a user publishes their first validated story.
- Can create, edit, and delete their own stories and chapters.
- Can manage their complete profile.
- A daily WP-Cron job checks if Fictop_Author users have zero published stories. If so, they are demoted to Fictop_Reader, regardless of draft stories. Draft stories remain accessible in the author’s dashboard but do not prevent demotion.
- If a user with Fictop_Reader role publishes a valid story, they are automatically assigned the Fictop_Author role. This applies to both first-time publishers and users previously demoted to Fictop_Reader by the daily WP-Cron job (e.g., after deleting all published stories).
- Inherits all Fictop_Reader permissions (can still follow, follow, comment on other stories).

**Fictop_Mod**
- Can view and edit any story or chapter on the platform (with edit stamps showing who modified what).
- Can access the moderation queue to review, approve, or delete reported content (WordPress backend).
- Can suspend or unsuspend users (by changing their role to Fictop_Banned_Users) in Fictopolis > Members or on their profile page.
- Can view author profiles and manage platform user list. Cannot appoint moderators, or suspend or reinstate someone of equal or higher rank. Editors of the WordPress site rank like moderators.
- Can block, hide and feature stories, and change their genre and status. Cannot delete the stories and chapters of other people, or change the author of a story.
- Has no rights over the pages, posts, media and categories of the WordPress site.
- Inherits all Fictop_Author and Fictop_Reader permissions.

**Fictop_Admin**
- Shown as "Fictopolis Admin".
- Full access to plugin settings and configuration (`manage_fictopolis_settings`). Only WordPress admins run the setup wizard and delete all the data of the plugin.
- Has no rights over the pages, posts, media and categories of the WordPress site.
- Can manage genres, statuses and custom taxonomies (create, edit, delete).
- Can configure notification templates and preferences.
- Can manage URL slugs and rewrite rules.
- Can access all moderation functions.
- Can permanently delete any story or chapter and change the author of a story. Both go to the moderation log.
- Inherits all Fictop_Mod permissions.
- WordPress admins are automatically Fictop_Admin, but the inverse might not be true.

**Fictop_Banned_Users**
- Special role assigned when a moderator or admin suspends a user.
- Suspended users can still log in and view their own stories (read-only, in their dashboard on story listing).
- A persistent sticky notice displays: "Your account has been suspended".
- Cannot access the WordPress admin dashboard at all.
- Their stories do not appear in public listings, archives, or search results (except to mods/admins).
- Cannot create, edit, or delete any content.
- Cannot appear in "most followed authors" lists.
- Banned users (Fictop_Banned_Users role) cannot receive notifications (e.g., for comments, followers, or followed authors’ chapters). Their stories, hidden from public view (except to mods/admins and themselves), do not allow new comments. Existing comments remain visible to the banned user and mods/admins but cannot be added to.

## Deleted Accounts
- When a user is deleted in WordPress with "Delete all content", the stories that are only theirs are deleted for good, with their chapters.
- A story with an accepted co-author passes to the co-author, with its chapters and images. The oldest co-author who is not suspended receives it.
- Chapters they wrote in the story of someone else stay in that story.
- Series stay without an owner.
- With "Attribute all content to", everything goes to the chosen user.

## Permissions Granularity
- No content-level permissions (e.g., mod can edit stories but not suspend users)—admins and mods can both suspend users.
- No different "mod levels" (junior mod, senior mod)—all same level.
- Authors cannot invite co-authors to collaborate on stories (idea for upgrade—see ideas-for-upgrade.md).
- No story permissions (private/friends-only/public).
