# Shortcodes

This list contains every shortcode tag registered in the plugin.

- Some shortcodes only show output in the right context (for example, on a story page, chapter page, or when logged in).
- Some shortcodes return nothing when there is no data to show.
- **[fic-story-custom-{taxonomy-slug}]** is dynamic and is created automatically for each active custom taxonomy.

## Story and Chapter Content

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-story-title] | Shows the parent story title. On story/chapter pages it can also include the author/date meta and edit/status area. |
| [fic-chapter-title] | Shows the chapter title, or falls back to Prologue/Chapter N/Epilogue when no custom title exists. |
| [fic-chapter-published] | Shows the chapter publish date. |
| [fic-chapter-updated] | Shows the chapter last-updated date (only when it changed after the day of its publication). |
| [fic-chapter-content] | Shows the full chapter body content, including normal WordPress content formatting. |
| [fic-chapter-image] | Shows the chapter image if one is set. |
| [fic-chapter-label] | Shows "Chapter 1", "Prologue" or "Epilogue" when the chapter also has a title. |
| [fic-chapter-length] | Shows the number of words and the reading time of the chapter. |
| [fic-chapter-state] | Shows the words Read and Favorite, with an icon, when they are true for the current reader. |
| [fic-chapter-translations] | Shows available translated versions of the current chapter (single link or language dropdown). |

## Story Metadata and Presentation

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-story-author] | Shows linked author name(s), including accepted co-authors when enabled. |
| [fic-story-intro] | Shows the story introduction/excerpt, with optional author notes placement. |
| [fic-story-genres] | Shows story genres as pill-style linked badges. |
| [fic-story-fandoms] | Shows fandom labels (or Original Work when marked as original). |
| [fic-story-language] | Shows the story language label. |
| [fic-story-status] | Shows a status badge (for example Ongoing or Finished, depending on taxonomy terms). |
| [fic-story-published] | Shows story publication date. |
| [fic-story-updated] | Shows the date of the last update of the story, only when it changed after the day of its publication. |
| [fic-story-word-count] | Shows total estimated words across published chapters. |
| [fic-story-chapter-count] | Shows number of published chapters. |
| [fic-story-view-count] | Shows story total views. |
| [fic-story-like-count] | Shows story total likes. |
| [fic-story-featured-badge] | Shows the word Featured, with an icon, if the story is featured. |
| [fic-story-cover] | Shows the cover of the story: its image, the cover that the author drew, or a plain one with the title. |
| [fic-story-cover-small] | Shows a small cover that decorates the page, such as the blurred background of the story page. |
| [fic-story-warnings] | Shows content warnings, optionally including age hints and a None declared state. |
| [fic-story-tags] | Shows visible story tags as text badges. |
| [fic-story-age-badge] | Shows a derived age-rating badge based on warnings/default policy. |
| [fic-story-series] | Shows the story's part number in each of its series, with links to the previous and next story. |
| [fic-story-collections] | Shows the public collections the story is in and, to logged-in users, a form to add it to one. |
| [fic-author-more-stories] | Shows up to 8 other stories by the author, last updated first. |
| [fic-story-translations] | Shows available translated versions of the story (single link or language dropdown). |

## Chapter Navigation

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-chapter-nav] | Shows previous/next chapter controls plus a chapter jump dropdown. |
| [fic-story-chapter-list] | Shows a chapter table with chapter links and key stats (views, words, rating, likes, comments, updated date). |
| [fic-story-first-chapter] | Shows a Start Reading link to the first chapter. |
| [fic-story-latest-chapter] | Shows a link to the most recent chapter. |
| [fic-story-chapter-dropdown] | Shows a jump to chapter dropdown for all chapters in a story. |

## Comments

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-story-comments] | Shows a complete story-specific comments block (list + form + states). |
| [fic-chapter-comments] | Shows a complete chapter-specific comments block (list + form + states). |

## Account, Auth, Ratings, and Reporting Forms

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-login-form] | Shows frontend login form (username/email, password, remember me, submit). |
| [fic-register-form] | Shows frontend user registration form with validation messages. |
| [fic-password-reset-form] | Shows password reset request form by email. |
| [fic-chapter-rating-form] | Shows interactive chapter star rating widget and rating totals. |

## Search and Archive

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-home] | Shows the blocks of the home page, as chosen in Appearance > Home page (Customizer): featured stories, continue reading, search, recently updated, most followed, popular fandoms, welcome. |
| [fic-search-bar] | Shows the stories search/filter interface (search, taxonomies, status, language, warnings, advanced filters, active filters). |
| [fic-search-results] | Shows story results grid with pagination, no-results state, and taxonomy directory mode when applicable. |

## Author Profile and Author Story Lists

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-author-name] | Shows the author display name. |
| [fic-author-bio] | Shows author biography text, or nothing without one. |
| [fic-author-avatar] | Shows author avatar image. |
| [fic-author-member-since] | Shows the author's registration date. |
| [fic-author-summary] | Shows the numbers of the author and when they joined, in one line. |
| [fic-author-works] | Shows the stories, series and public collections of the author, each in its tab. People who choose it in Edit Profile also show a tab with the stories they follow and their favorite chapters. On their own profile, a person always sees that tab, and one with their reading history. |
| [fic-author-story-count] | Shows number of published stories by the author. |
| [fic-author-chapter-count] | Shows total published chapters across the author's stories. |
| [fic-author-word-count] | Shows total estimated words across the author's chapters. |
| [fic-author-view-count] | Shows cumulative views across the author's stories. |
| [fic-author-rating] | Shows average rating value (or stars mode when configured). |
| [fic-author-story-list] | Shows a paginated list of the author's stories. |
| [fic-author-coauthored-stories] | Shows stories where the author is an accepted co-author. |
| [fic-author-completed-stories] | Shows the author's completed stories only. |
| [fic-author-ongoing-stories] | Shows the author's ongoing stories only. |
| [fic-author-featured-stories] | Shows the author's featured stories only. |

## Action Buttons

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-action-buttons] | Shows a context-aware action bar (for example follow, or subscribe by email without an account, favorite on chapters, like/dislike, mark as read, share, report, edit), depending on whether the page is a story, chapter, or author context and current permissions/settings. |
| [fic-chapter-like-dislike] | Shows the like and dislike buttons on a chapter page. |

## Rankings, Counts, and Leaderboards

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-story-rating] | Shows compact story average rating with vote count (or No ratings yet). |
| [fic-top-rated-stories] | Shows Top Rated Stories cards list. |
| [fic-story-follow-button] | Shows the button to follow a story. Without an account it is a button to receive its new chapters by email. |
| [fic-story-follow-count] | Shows follow count text for a story. |
| [fic-most-followed-stories] | Shows leaderboard of most-followed stories. |
| [fic-chapter-view-count] | Shows chapter views count text. |
| [fic-most-viewed-stories] | Shows leaderboard of most-viewed stories. |
| [fic-trending-stories] | Shows trending stories list. |
| [fic-author-stats] | Shows author statistics panel (stories, chapters, total views). |

## Combined and Dynamic Taxonomy Outputs

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-story-classifications] | Shows a grouped taxonomy summary block for the current story (warnings, fandoms, language, and active custom taxonomies). |
| [fic-story-custom-{taxonomy-slug}] | Dynamic shortcode created for each active custom taxonomy. It shows that taxonomy's selected term(s) for the current story (single-select as one value, multi-select as comma-separated values). |

## Reader

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fic-reading-history] | Shows logged-in user's recently read chapters/stories. |
