# Shortcode Architecture

## Shortcode System Design
All content display is handled through shortcodes stored as grouped shortcode PHP files. This approach provides:
- **Maintainability:** Modifying a shortcode's output updates it everywhere it's used across the site.
- **Reusability:** The same shortcode displays correctly in any template (story page, archive, sidebar widget, etc.).
- **Developer Accessibility:** Developers can easily locate and modify specific display components.
- **Translation Support:** Shortcodes handle text wrapping for translation.

Each shortcode is implemented as a class method in organized shortcode handler classes (e.g., `shortcodes_story`, `shortcodes_author`).

## Names

The name says whose data the shortcode shows, not the page it is on:

- `fic-` for general or shared ones, such as `[fic-search-bar]`.
- `fic-story-`, `fic-chapter-` and `fic-author-` for what belongs to a story, a chapter or an author.
- `fic-story-custom-` plus the slug, for the classifications that a site creates.

Numbers end in `-count`, dates are `-published` and `-updated`, and lists end in `-list` or `-stories`.

## Core Shortcode Categories

**Story Information Shortcodes** display static story metadata:
- `[fic-story-title]` - The story's title (includes edit buttons on story/chapter views).
- `[fic-story-author]` - Author name linked to their profile.
- `[fic-story-intro]` - Story introduction/description (excerpt field, plain text only).
- `[fic-story-status]` - Story status badge (Finished/Ongoing/On Hiatus/Abandoned).
- `[fic-story-published]` - Story publication date with customizable format.
- `[fic-story-updated]` - Last update of the story or its chapters. Empty when it was on the day of the publication.
- `[fic-story-word-count]` - Total word count across all chapters.
- `[fic-story-chapter-count]` - Count of published chapters (excluding prologue/epilogue).
- `[fic-story-view-count]` - Story view counter (sum of all chapters views on the story).
- `[fic-story-follow-count]` - Number of followers of the story.

**Taxonomy Shortcodes** display categorization:
- `[fic-story-status]` - Built-in status taxonomy.

**Interactive Shortcodes** provide user interaction capabilities:
- `[fic-chapter-rating-form]` - 1-5 star rating for individual chapters.
- `[fic-action-buttons]` - Action buttons for the current story, chapter or author profile: follow (or subscribe by email, without an account), favorite, like, mark as read, share, report, edit.

**Navigation Shortcodes** provide reading navigation:
- `[fic-chapter-nav]` - Previous/Next chapter buttons plus dropdown chapter selector.
- `[fic-story-chapter-list]` - Full list of all chapters (prologue, chapters 1-N, epilogue) with direct links.
- `[fic-story-chapter-dropdown]` - Dropdown select menu of all chapters.
- `[fic-story-first-chapter]` - Link to the prologue (if exists) or Chapter 1.
- `[fic-story-latest-chapter]` - Link to the most recently published chapter.

**Author Shortcodes** display author profile information:
- `[fic-author-name]` - Author's chosen display name.
- `[fic-author-bio]` - Author biography (plain text).
- `[fic-author-avatar]` - Author profile image URL (or placeholder).
- `[fic-author-member-since]` - "Member since" date.
- `[fic-author-summary]` - Numbers of the author and date of entry, in one line.
- `[fic-author-works]` - Stories, series and public collections, each in its tab.
- `[fic-author-story-count]` - Total number of published stories.
- `[fic-author-chapter-count]` - Total chapters across all stories.
- `[fic-author-word-count]` - Total word count across all stories.
- `[fic-author-rating]` - Mean rating of all author's chapters.
- `[fic-author-story-list]` - Paginated list of author's stories (published only, except author viewing own profile).
- `[fic-author-completed-stories]` - Filtered list of only completed stories.
- `[fic-author-ongoing-stories]` - Filtered list of only ongoing stories.
- `[fic-author-featured-stories]` - Stories marked as featured from this author (even if no longer featured, they were at a certain point and must appear here).

**List & Filter Shortcodes** enable content discovery:

**Comment & Rating Shortcodes:**
- `[fic-story-comments]` - Full comments section for stories (threaded, 4-level depth, edit/delete grace period 30 min).
- `[fic-chapter-comments]` - Full comments section for chapters.

**User Dashboard Shortcodes:**
- `[fic-author-more-stories]` - Up to 8 other stories by the author of the current story, last updated first.
- `[fic-reading-history]` - Recently read chapters with last-read timestamps.
- `[fic-most-followed-stories]` - Platform-wide list of most-followed stories.
