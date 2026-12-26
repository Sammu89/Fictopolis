# Interaction System: Views, Likes, Dislikes, Ratings, and Follows

This document describes how interaction writes and ranking counters work in Fictopolis, including immediate anonymous persistence.

## 1. Core Model

The system has two layers:

- **Per-interaction rows** in `wp_fictop_interactions`.
- **Aggregated counters** in `wp_fictop_chapter_search_index` and `wp_fictop_story_search_index`.

All ranking/listing features read from aggregate tables. Interaction rows are used for dedupe, identity attribution, and user state.

## 2. Interactions Table (`wp_fictop_interactions`)

Current schema is identity-flexible:

- `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `user_id` BIGINT UNSIGNED NULL
- `anon_hash` BINARY(32) NULL
- `chapter_id` BIGINT UNSIGNED NOT NULL
- `interaction_type` ENUM('like','dislike','rating','view','read','follow') NOT NULL
- `value` DECIMAL(3,1) NULL (used by `rating`)
- `created_at`, `updated_at`

Indexes:

- `UNIQUE uq_user_chapter_type (user_id, chapter_id, interaction_type)`
- `UNIQUE uq_anon_chapter_type (anon_hash, chapter_id, interaction_type)`
- `KEY idx_chapter (chapter_id)`
- `KEY idx_gc_anon (user_id, updated_at, id)`
- `KEY idx_anon_hash_updated (anon_hash, updated_at)`

Identity rules:

- Logged-in interactions use `user_id` and `anon_hash = NULL`.
- Anonymous interactions use `anon_hash` and `user_id = NULL`.

## 3. Anonymous Interaction Flow

### 3.1 Frontend

- Browser keeps a persistent anonymous UUID in `localStorage` (`fictop_anonymous_uuid`).
- Like/dislike/rating AJAX requests send `anonymous_uuid` when user is logged out.
- Local storage still mirrors chapter interaction state for UI and cross-tab consistency.

### 3.2 Backend

- UUID is never stored raw in DB.
- Server hashes UUID using HMAC-SHA256 (`wp_salt('auth')`) and stores binary hash in `anon_hash`.
- Writes are upserts keyed by either:
  - `(user_id, chapter_id, interaction_type)` or
  - `(anon_hash, chapter_id, interaction_type)`.

This allows immediate anonymous persistence and real-time aggregate updates.

## 4. Aggregate Counter Updates

- `record_like` / `record_dislike` update interaction row(s) and call `apply_like_increment` / `apply_dislike_increment`.
- `record_rating` updates the interaction row and calls `apply_rating_update`.
- Weekly/monthly stamps (`*_week_stamp`, `*_month_stamp`) control rolling period resets.

Views remain aggregate-first (`record_view`) and are not deduped through anonymous interaction rows.

## 5. Accounts and Browsers

For someone with an account, the database is the only source of truth. The page sends the current state of the chapter (`fictopInteractions.chapter`), and `FictopLocalStore` only keeps a copy of it, under a key of that account (`fictop_interactions_<user id>`). Visitors use `fictop_interactions`.

When someone logs in on a browser that holds visitor data, `Fictop_Interactions::receive_visitor_data( $user_id, $read_revisions, $anonymous_uuid )` gives the likes, ratings and read marks of the visitor to the account, and the browser forgets them. What the account already has always wins, and nothing is ever deleted because a browser does not know about it.

## 6. Public AJAX Actions

`fictop_record_interaction` is public (nonce + rate limit still enforced), so anonymous users can write likes/dislikes/ratings immediately.

Security public-action whitelist includes:

- `fictop_record_interaction`
- `fictop_record_view`
- `fictop_get_chapter_stats`
- `fictop_subscribe_email`
- `fictop_verify_subscription`
- `fictop_report_content`
- `fictop_search`

## 7. Follow, Favorite and Subscribe

| Button | Where | With an account | Without an account |
| --- | --- | --- | --- |
| Follow | Story, series, author | Notices on the site and by email | Shown as "Subscribe": asks for an email address |
| Favorite | Chapter | Listed in the dashboard, and a notice when the chapter changes. Does not follow the story | Not shown |

### 7.1 With an Account

`fictop_toggle_follow` needs a login. It writes to `wp_fictop_interactions`:

- `interaction_type = 'follow'`: `chapter_id` stores the ID of the story, series or chapter. A row with a chapter ID is a favorite.
- `interaction_type = 'follow_author'`: `chapter_id` stores the user ID of the author.

Only stories have a stored counter (`follow_count` in the story search index).

### 7.2 Without an Account

`fictop_subscribe_email` stores the address in the email subscriptions, unconfirmed, and sends a link to confirm it. No follow is stored, so these people do not count as followers.

### 7.3 States Shown to the Reader

Titles have no icons. `fictop_get_state_html()` builds the small grey icon and word (Featured, Following, Favorite, Read) for the line next to or below a title. The page always contains the element, hidden when it is off, so `setState()` in `fictopolis-interactions.js` only shows or hides it.

### 7.4 Dashboard

`templates/dashboard/follows.php` lists the stories, series and authors that the person follows, and their favorite chapters.

## 8. Table Size Control (No Aggregate Decrement for Cleanup)

Cleanup policy is cap-based for anonymous rows in `wp_fictop_interactions`:

- Hard cap: **150,000** anonymous rows (`user_id IS NULL`).
- Target after trimming: **100,000** rows.
- Deletion batch: **1,000 rows/job**.
- Order: oldest first (`updated_at`, `id` ascending).
- Mechanism: cron continuation jobs until target is reached.

Important: cleanup deletes interaction rows only; aggregate counters are intentionally not decremented.

## 9. Practical Implications

- Anonymous interactions count globally immediately.
- After very old anonymous rows are trimmed, those users may no longer be able to edit previous anonymous interactions server-side.
- LocalStorage continues to prevent duplicate actions in the same browser/profile while data is present.
