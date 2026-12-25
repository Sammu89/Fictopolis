# Daily Cron Hour: Actions and Hooks

## Purpose
This document explains which maintenance jobs run at the user-configured **Daily Cron Hour** (`fictop_settings[cron_hour]`) and what each job does.

## Daily Cron Hour Source
- Setting key: `fictop_settings[cron_hour]`
- Allowed range: `0-23`
- Admin UI: Settings > Advanced -> **Time of the daily cleanup**

## Jobs That Run on `cron_hour`

All jobs below now use:
- Staggered start offsets (not all at minute `:00`)
- Lock guards to avoid concurrent duplicate workers
- Continuation single-events so large workloads finish in background across multiple requests
- Adaptive per-request time budgets based on PHP `max_execution_time` (keeps workers under host limits)

### 1) Author Auto-Demotion
- Hook: `fictop_daily_author_demotion`
- Continuation hook: `fictop_daily_author_demotion_continue`
- Class: `Fictop_Author_Demotion`
- File: `includes/class-fictop-author-demotion.php`
- Frequency: daily
- Start offset: `+0 min` from `cron_hour`
- What it does:
  - Scans users with role `fictopolis_author`
  - If author has `0` published `fictopolis_story` posts, demotes role
  - Stores demotion metadata

### 2) Orphaned Media Cleanup
- Hook: `fictop_cleanup_orphaned_media`
- Continuation hook: `fictop_cleanup_orphaned_media_continue`
- Class: `Fictop_Media_Cleanup`
- File: `includes/class-fictop-media-cleanup.php`
- Frequency: daily
- Start offset: `+20 min` from `cron_hour`
- What it does:
  - Scans images uploaded in the forms of the plugin more than a day ago (post meta `_fictop_upload`)
  - Deletes the ones that nothing on the site uses. Other images are never touched
  - Timeboxed batches with continuation to reduce long runtime risk

### 3) Old Notifications Cleanup
- Hook: `fictop_cleanup_old_notifications`
- Continuation hook: `fictop_cleanup_old_notifications_continue`
- Class: `Fictop_Notifications`
- File: `includes/class-fictop-notifications.php`
- Frequency: daily
- Start offset: `+40 min` from `cron_hour`
- What it does:
  - Deletes notifications older than 90 days from `fictop_notifications` in bounded batches
  - Writes cleanup log message when deletions occur

### 4) Ratings/Likes Anonymization
- Hook: `fictop_anonymize_old_data`
- Continuation hook: `fictop_anonymize_old_data_continue`
- Class: `Fictop_Cron_Cleanup`
- File: `includes/class-fictop-cron-cleanup.php`
- Frequency: daily
- Start offset: `+50 min` from `cron_hour`
- What it does:
  - Clears `identifier_hash` for anonymous ratings/likes older than 30 days in resumable batches
  - Invalidates related chapter/story rating-like caches

### 5) Story Status Inactivity Automation
- Hook: `fictop_auto_transition_story_statuses`
- Continuation hook: `fictop_auto_transition_story_statuses_continue`
- Class: `Fictop_Story_Status_Automation`
- File: `includes/class-fictop-story-status-automation.php`
- Frequency: daily
- Start offset: `+10 min` from `cron_hour`
- What it does:
  - Uses search tables (`fictop_story_search_index` + `fictop_story_filter_map`) to detect stale stories without per-story query fan-out
  - If status facet is `ongoing` and `updated_date` is older than 4 months, switches status to `on-hiatus`
  - If status facet is `on-hiatus` and `updated_date` is older than 10 months, switches status to `abandoned`
  - Rebuilds the story search index row after each transition to keep search/filter data synced

## Reschedule Behavior on Hour Change
When `fictop_settings` updates and `cron_hour` changes, these jobs re-schedule to the new hour:
- `fictop_daily_author_demotion`
- `fictop_cleanup_orphaned_media`
- `fictop_cleanup_transients`
- `fictop_cleanup_old_notifications`
- `fictop_anonymize_old_data`
- `fictop_auto_transition_story_statuses`

Continuation hooks are also cleared/reused safely to avoid duplicate workers.
Continuation events are scheduled approximately every 1 minute while work remains.

## Legacy/Duplicate Cleanup
- Removed duplicate daily demotion scheduler:
  - Legacy hook: `fictop_daily_user_role_check`
  - Demotion is now centralized in `fictop_daily_author_demotion`

## Notes
- WP-Cron runs when traffic hits the site. If the site has low traffic, tasks may run later than exact hour.
- The "Do the daily cleanup now" button runs each of the tasks above once, without changing the daily schedule.
