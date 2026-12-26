# Block and Moderation Messaging System

## Overview

The system provides three restriction levels for content and accounts, a two-way author/moderator chat workflow for blocked authors, a correction flow that lets blocked owners fix their content and ask for a new review, and a moderator compare view to review what changed before deciding whether to unblock.

---

## Restriction States

### Hide

Removes content from public view without locking the author out.

- Readers lose access.
- The author can still edit and restore visibility.

Applies to stories and chapters.

### Block

Freezes content under moderator control while allowing the owner to correct it.

- Readers lose access.
- The author can correct the story or chapter, ask for a new review and write to the moderators (see Author Correction Flow).
- The author cannot change the post status (cannot force publish or restore visibility).
- Moderators retain full access.

Applies to stories and chapters.

### Suspend

Applies a restriction to the whole user account.

- The user can log in and view their dashboard.
- They cannot create or edit anything while suspended.
- They cannot comment.
- All of their stories become blocked automatically.
- Moderators can still unblock individual stories while the user remains suspended.

---

## Storage Model

### Story block state

| Meta key | Type | Description |
|---|---|---|
| `_fictop_story_blocked` | `1` / empty | Whether the story is blocked |
| `_fictop_block_type` | string | Block category code (e.g. `content_violation`) |
| `_fictop_block_reason` | string | Reason code |
| `_fictop_block_reason_text` | string | Human-readable reason shown to author |
| `_fictop_blocked_timestamp` | int | Unix timestamp of block time |
| `_fictop_block_snapshot` | JSON | Content at block time (see Snapshot) |
| `_fictop_re_review_requested` | Time / empty | When the author asked for a new review |

### Chapter block state

| Meta key | Type | Description |
|---|---|---|
| `_fictop_chapter_blocked` | `1` / empty | Whether the chapter is blocked |
| `_fictop_block_type` | string | Block category code |
| `_fictop_block_reason` | string | Reason code |
| `_fictop_block_reason_text` | string | Human-readable reason |
| `_fictop_blocked_timestamp` | int | Unix timestamp of block time |

### Account suspension state

| User meta key | Type | Description |
|---|---|---|
| `fictop_banned` | `1` / empty | Whether the user is suspended |
| `fictop_banned_by` | int | Moderator user ID who suspended |
| `fictop_banned_at` | int | Unix timestamp |
| `fictop_suspension_reason` | string | Reason code |
| `fictop_suspension_reason_text` | string | Human-readable reason shown to author |
| `fictop_original_role` | string | Role to restore on unsuspend |

---

## Author Correction Flow

**File**: `includes/class-fictop-block-review.php` (`Fictop_Block_Review`)

- `can_correct( $post_id )`: the author of the blocked story or chapter, unless the block comes from a suspension (`_fictop_block_type` = `ban`). Co-authors cannot. `fictop_current_user_can_edit()` stays false for blocked content, so everything else (hiding, deleting, new chapters) stays closed.
- The story and chapter handlers accept the save when `can_correct()` is true. They keep the current status and ignore a change of date.
- `get_notice()` is the notice that the author reads on the page and in the form: blocked, waiting for the moderators, or something still to correct.

### Snapshot

`save_snapshot()` keeps everything that the author can change, in `_fictop_block_snapshot`. The text of each chapter goes to a revision. `forget()` deletes it all when the block ends.

### New review

`request()` needs a change since the block and since the last refusal. It writes to the moderators in the existing conversation and sets `_fictop_re_review_requested` to the time.

In Author Messages the moderator sees what changed, and:

- unblocks. The page sends the version that the moderator read (`get_version()`). If the author saved something since, the answer is the new comparison and the story stays blocked. The other places that unblock do not check the version;
- or asks for new corrections, with a text for the author. `_fictop_re_review_refused` keeps the refused version.

---

## Moderation Messaging System

The messaging system handles authenticated appeals from blocked or suspended authors through an open thread (chat) per restricted target. It is entirely separate from the public reports queue.

### Database table: `wp_fictop_moderation_messages` (thread header)

| Column | Type | Description |
|---|---|---|
| `id` | int | Primary key |
| `author_id` | int | Author who sent the message |
| `target_type` | varchar(50) | `story`, `chapter`, or `user` |
| `target_id` | int | ID of the blocked story, chapter, or user |
| `message` | text | Latest author message preview (max 1000 chars) |
| `status` | varchar(20) | `unread`, `ignored`, `resolved`, `deleted` |
| `unread_for_moderator` | tinyint(1) | `1` when moderators have unread author messages |
| `unread_for_author` | tinyint(1) | `1` when author has unread moderator replies |
| `moderator_id` | int | Moderator who acted on the message |
| `moderator_note` | text | Optional note left by moderator on action |
| `author_reply` | text | Latest moderator reply preview |
| `created_at` | datetime | Submission timestamp |
| `last_message_at` | datetime | Last public chat activity timestamp |
| `updated_at` | datetime | Last update timestamp |

### Database table: `wp_fictop_moderation_message_entries` (chat messages)

| Column | Type | Description |
|---|---|---|
| `id` | int | Primary key |
| `message_id` | int | Parent thread ID (`wp_fictop_moderation_messages.id`) |
| `sender_id` | int | Sender user ID |
| `sender_role` | varchar(20) | `author`, `moderator`, or `system` |
| `message` | text | Entry body (max 1000 chars) |
| `is_internal` | tinyint(1) | Internal-only flag (currently `0` for public chat entries) |
| `created_at` | datetime | Entry timestamp |

### Message service: `Fictop_Moderation_Messages`

**File**: `includes/class-fictop-moderation-messages.php`

Static methods:

| Method | Description |
|---|---|
| `create_message()` | Create a new thread and insert first author entry |
| `send_author_message()` | Append author entry to active thread or create a new one |
| `send_moderator_message()` | Append moderator reply to open thread |
| `get_active_message()` | Get the active `status = unread` thread for author + target |
| `get_messages()` | List messages with status filter and pagination |
| `get_message()` | Fetch a single message by ID |
| `get_message_entries()` | Load ordered chat entries for a thread |
| `has_active_message()` | Check whether an unread message already exists for a target |
| `active_thread_has_unread_for_author()` | Check unread moderator reply flag for author UI |
| `mark_thread_read_for_moderator()` | Clear moderator unread flag after thread view |
| `mark_thread_read_for_author()` | Clear author unread flag after thread view |
| `count_needing_moderator()` | Count open threads where `unread_for_moderator = 1` |
| `update_status()` | Change message status (ignored, resolved, deleted) |
| `count_messages()` | Count messages matching a filter |
| `get_status_counts()` | Return counts by status for badge display |
| `cleanup_old_messages()` | Delete old closed threads and their entries |

### Author message submission

**AJAX action**: `fictop_send_moderation_message`

Rules:
- Requires nonce and logged-in user.
- User must own the blocked story or chapter, or be the suspended account holder.
- Restriction must still be active at submit time.
- Message must be non-empty and ≤ 1000 characters.
- If an active thread exists for that target, message is appended to it.
- If not, a new thread is created.

### Thread load endpoint

**AJAX action**: `fictop_get_moderation_thread`

Supports both contexts:
- **Author side**: load active thread by `target_type` + `target_id`.
- **Moderator side**: load specific thread by `message_id`.

The response includes thread status, permissions (`can_send`), unread flags for each side, and ordered `entries`.

### Moderator thread reply endpoint

**AJAX action**: `fictop_send_moderation_reply`

Rules:
- Requires nonce, login, and `moderate_fictopolis` capability.
- Thread must exist and still be open (`status = unread`).
- Reply must be 1..1000 chars.
- Appends a `moderator` entry, updates unread flags, stores latest reply preview, and creates `TYPE_MOD_MESSAGE_REPLY` notification for the author.

**File**: `includes/class-fictop-ajax-handlers.php`

### Canonical restriction context

**Function**: `fictop_get_restriction_context($target_type, $target_id)` — `includes/functions.php`

Returns a unified array for any target type:

```
is_restricted      bool
restriction_type   string
target_type        string
target_id          int
reason_message     string
has_active_message bool
active_message_id  int
has_unread_moderator_reply bool
owner_id           int
moderator_reply    string
```

This is used by templates to populate author-facing banners consistently across story view, chapter view, story form, chapter form, and the account suspension notice.

### Author-facing banners

All restriction surfaces render through `fictop_render_restriction_banner()`, which uses the restriction context to show:
- Restriction title and type
- Human-readable reason text
- Timestamp
- `Message Moderation` when no active thread exists.
- `Open Moderation Chat` when an active thread exists.
- Unread visual state when moderator has replied and author has not opened the thread yet.

Surfaces covered: story view, chapter view, story edit form, chapter edit form, account suspension notice in the site header area.

---

## Moderator Messages Tab

The moderation page at `wp-admin` has four tabs: Reports, Author Messages, Log, and Blocks.

### Messages table: `Fictop_Messages_Table`

**File**: `includes/class-fictop-messages-table.php`

Opens on the pending conversations, which stay there until a moderator unblocks, ignores or deletes them. Extends `WP_List_Table`. Columns: date, title, author, view message, review submitted, actions.

`View message` opens a modal that loads the full conversation via `fictop_get_moderation_thread`. In that modal, moderators can send live replies through `fictop_send_moderation_reply`.

### Moderator actions

Status-changing actions (Unblock, Ignore, Delete) flow through a single consolidated AJAX endpoint:

**AJAX action**: `fictop_mod_message_action`
**Handler**: `ajax_mod_message_action()` — `includes/class-fictop-ajax-handlers.php`

Requires `moderate_fictopolis` capability and nonce. Supported actions:

| Action | Effect |
|---|---|
| `unblock` | Calls the canonical unblock/unsuspend path for the target story, chapter, or user. Stores optional moderator note. |
| `ignore` | Marks message as ignored. For stories and chapters, clears `_fictop_re_review_requested` so author can resubmit. |
| `delete` | Marks message as deleted. For stories and chapters, clears `_fictop_re_review_requested`. |

Ignore/Delete actions write message-specific moderation log entries (`message_ignored`, `message_deleted`). Unblock uses the canonical unblock path for story/chapter/user. It refuses to reinstate a user of equal or higher rank than the moderator (`Fictop_Roles_Caps::can_current_user_change_target_status()`).

---

## Message Lifecycle

```
[author starts or continues chat]
              |
              v
      thread status: unread
              |
      [chat entries append]
 author -> moderator sets unread_for_moderator = 1
 moderator -> author sets unread_for_author = 1
              |
              v
        moderator decision
      +---------+---------+---------+
      |         |         |         |
      v         v         v         v
   continue   ignore    delete    unblock
     chat      close     close     resolve
      |         |         |         |
      |         +---- restriction stays
      |               author may re-message
      +---- while open, both sides can reply
```

- `unread`: open thread; chat is allowed
- `ignored`: restriction stays; author may resubmit
- `deleted`: dismissed; author may resubmit
- `resolved` (via unblock): restriction removed, snapshot and re-review marker cleaned up

---

## Moderation Log

The log table (`wp_fictop_moderation_log`) uses `target_type varchar(50)` to support `user`, `story`, and `chapter` targets equally.

Message ignore/delete actions write dedicated entries, while unblock actions use the normal unblock/suspension paths. Log rows record moderator ID, action type, target type, target ID, and optional reason/note. Deleted stories and chapters (`story_deleted`, `chapter_deleted`), author changes (`author_changed`), unblocked comments (`comment_unblocked`) and closed chats also have entries.

**File**: `includes/class-fictop-moderation-log.php`

---

## Key Files Reference

| File | Role |
|---|---|
| `includes/functions.php` | `fictop_apply_post_block()`, `fictop_remove_post_block()`, `fictop_current_user_can_edit()`, `fictop_filter_revisions_to_keep()`, `fictop_get_restriction_context()` |
| `includes/class-fictop-block-review.php` | Correction, new review, snapshot and comparison |
| `includes/class-fictop-post-types.php` | Declares `revisions` support on both post types |
| `includes/class-fictop-core.php` | Registers `wp_revisions_to_keep` filter |
| `includes/class-fictop-moderation-messages.php` | Thread + entries service (chat CRUD + unread flags) |
| `includes/class-fictop-messages-table.php` | Admin messages list table |
| `includes/class-fictop-moderation.php` | Moderation page with Messages tab |
| `includes/class-fictop-ajax-handlers.php` | `fictop_send_moderation_message`, `fictop_get_moderation_thread`, `fictop_send_moderation_reply`, `fictop_mod_message_action` |
| `includes/class-fictop-database-setup.php` | `wp_fictop_moderation_messages` + `wp_fictop_moderation_message_entries` schema |
| `includes/class-fictop-users-admin.php` | Suspension reason capture and storage |
| `includes/handlers/class-fictop-story-handler.php` | Blocked edit save path for stories |
| `includes/handlers/class-fictop-chapter-handler.php` | Blocked edit save path for chapters |
| `templates/template-story-form.php` | Owner edit gate and notice |
| `templates/template-chapter-form.php` | Owner edit gate for chapters |
| `assets/js/fictopolis-interactions.js` | Author moderation chat modal (load thread + send message) |
| `assets/js/fictopolis-admin.js` | Moderator thread modal, send reply, and comparison toggle |
| `assets/css/fictopolis-admin.css` | Comparison table styles |

---

## Scope Boundaries

The following are explicitly out of scope for this system:

- Nested/branching thread trees (current model is one linear chat stream per active target)
- Working-copy or shadow-post workflows
- Separate correction submission tables
- A dedicated Corrections moderation tab
- Approval-time copy-back from shadow content
