# Shortcode Architecture

## Shortcode System Design
All content display is handled through shortcodes stored as grouped shortcode PHP files. This approach provides:
- **Maintainability:** Modifying a shortcode's output updates it everywhere it's used across the site.
- **Reusability:** The same shortcode displays correctly in any template (story page, archive, sidebar widget, etc.).
- **Developer Accessibility:** Developers can easily locate and modify specific display components.
- **Translation Support:** Shortcodes handle text wrapping for translation.

Each shortcode is implemented as a class method in organized shortcode handler classes (e.g., `shortcodes_story`, `shortcodes_author`).

## Core Shortcode Categories

**Story Information Shortcodes** display static story metadata:
- `[fictop-story-title]` - The story's title (includes edit buttons on story/chapter views).
- `[story-author-link]` - Author name linked to their profile.
- `[story-intro]` - Story introduction/description (excerpt field, plain text only).
- `[story-status]` - Story status badge (Finished/Ongoing/On Hiatus/Abandoned).
- `[story-publication-date]` - Story publication date with customizable format.
- `[story-last-updated]` - Last chapter or metadata update date.
- `[story-word-count-estimate]` - Total word count across all chapters.
- `[story-chapters]` - Count of published chapters (excluding prologue/epilogue).
- `[story-views]` - Story view counter (sum of all chapters views on the story).
- `[story-follow-count]` - Number of followers of the story.

**Taxonomy Shortcodes** display categorization:
- `[story-status]` - Built-in status taxonomy.

**Interactive Shortcodes** provide user interaction capabilities:
- `[chapter-rating-form]` - 1-5 star rating for individual chapters.
- `[fictopolis-action-buttons]` - Action buttons for the current story, chapter or author profile: follow or bookmark, like, mark as read, share, report, edit.

**Navigation Shortcodes** provide reading navigation:
- `[chapters-nav]` - Previous/Next chapter buttons plus dropdown chapter selector.
- `[chapters-list]` - Full list of all chapters (prologue, chapters 1-N, epilogue) with direct links.
- `[story-chapters-dropdown]` - Dropdown select menu of all chapters.
- `[first-chapter]` - Link to the prologue (if exists) or Chapter 1.
- `[latest-chapter]` - Link to the most recently published chapter.

**Author Shortcodes** display author profile information:
- `[author-display-name]` - Author's chosen display name.
- `[author-bio]` - Author biography (plain text).
- `[author-avatar]` - Author profile image URL (or placeholder).
- `[author-registration-date]` - "Member since" date.
- `[author-summary]` - Numbers of the author and date of entry, in one line.
- `[author-works]` - Stories, series and public collections, each in its tab.
- `[author-story-count]` - Total number of published stories.
- `[author-total-chapters]` - Total chapters across all stories.
- `[author-total-words]` - Total word count across all stories.
- `[author-average-rating]` - Mean rating of all author's chapters.
- `[author-story-list]` - Paginated list of author's stories (published only, except author viewing own profile).
- `[author-completed-stories]` - Filtered list of only completed stories.
- `[author-ongoing-stories]` - Filtered list of only ongoing stories.
- `[author-featured-stories]` - Stories marked as featured from this author (even if no longer featured, they were at a certain point and must appear here).

**List & Filter Shortcodes** enable content discovery:

**Comment & Rating Shortcodes:**
- `[story-comments]` - Full comments section for stories (threaded, 4-level depth, edit/delete grace period 30 min).
- `[chapter-comments]` - Full comments section for chapters.

**User Dashboard Shortcodes:**
- `[more-from-author]` - Up to 8 other stories by the author of the current story, last updated first.
- `[user-reading-history]` - Recently read chapters with last-read timestamps.
- `[most-followed-stories]` - Platform-wide list of most-followed stories.
