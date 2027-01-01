# Shortcodes

This list contains every shortcode tag registered in the plugin.

- Some shortcodes only show output in the right context (for example, on a story page, chapter page, or when logged in).
- Some shortcodes return nothing when there is no data to show.
- **[fictopolis-story-custom-{taxonomy-slug}]** is dynamic and is created automatically for each active custom taxonomy.

## Story and Chapter Content

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-story-title] | Shows the parent story title. On story/chapter pages it can also include the author/date meta and edit/status area. |
| [fictopolis-chapter-title] | Shows the chapter title, or falls back to Prologue/Chapter N/Epilogue when no custom title exists. |
| [fictopolis-chapter-published] | Shows the chapter publish date. |
| [fictopolis-chapter-updated] | Shows the chapter last-updated date (only when it changed after the day of its publication). |
| [fictopolis-chapter-content] | Shows the full chapter body content, including normal WordPress content formatting. |
| [fictopolis-chapter-image] | Shows the chapter image if one is set. |
| [fictopolis-chapter-label] | Shows "Chapter 1", "Prologue" or "Epilogue" when the chapter also has a title. |
| [fictopolis-chapter-length] | Shows the number of words and the reading time of the chapter. |
| [fictopolis-chapter-state] | Shows the words Read and Favorite, with an icon, when they are true for the current reader. |
| [fictopolis-chapter-translations] | Shows available translated versions of the current chapter (single link or language dropdown). |

## Story Metadata and Presentation

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-story-author] | Shows linked author name(s), including accepted co-authors when enabled. |
| [fictopolis-story-intro] | Shows the story introduction/excerpt, with optional author notes placement. |
| [fictopolis-story-genres] | Shows story genres as pill-style linked badges. |
| [fictopolis-story-fandoms] | Shows fandom labels (or Original Work when marked as original). |
| [fictopolis-story-language] | Shows the story language label. |
| [fictopolis-story-status] | Shows a status badge (for example Ongoing or Finished, depending on taxonomy terms). |
| [fictopolis-story-published] | Shows story publication date. |
| [fictopolis-story-updated] | Shows the date of the last update of the story, only when it changed after the day of its publication. |
| [fictopolis-story-word-count] | Shows total estimated words across published chapters. |
| [fictopolis-story-chapter-count] | Shows number of published chapters. |
| [fictopolis-story-view-count] | Shows story total views. |
| [fictopolis-story-like-count] | Shows story total likes. |
| [fictopolis-story-featured-badge] | Shows the word Featured, with an icon, if the story is featured. |
| [fictopolis-story-cover] | Shows the cover of the story: its image, the cover that the author drew, or a plain one with the title. |
| [fictopolis-story-cover-small] | Shows a small cover that decorates the page, such as the blurred background of the story page. |
| [fictopolis-story-warnings] | Shows content warnings, optionally including age hints and a None declared state. |
| [fictopolis-story-tags] | Shows visible story tags as text badges. |
| [fictopolis-story-age-badge] | Shows a derived age-rating badge based on warnings/default policy. |
| [fictopolis-story-series] | Shows the story's part number in each of its series, with links to the previous and next story. |
| [fictopolis-story-collections] | Shows the public collections the story is in and, to logged-in users, a form to add it to one. |
| [fictopolis-author-more-stories] | Shows up to 8 other stories by the author, last updated first. |
| [fictopolis-story-translations] | Shows available translated versions of the story (single link or language dropdown). |

## Chapter Navigation

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-chapter-nav] | Shows previous/next chapter controls plus a chapter jump dropdown. |
| [fictopolis-story-chapter-list] | Shows a chapter table with chapter links and key stats (views, words, rating, likes, comments, updated date). |
| [fictopolis-story-first-chapter] | Shows a Start Reading link to the first chapter. |
| [fictopolis-story-latest-chapter] | Shows a link to the most recent chapter. |
| [fictopolis-story-chapter-dropdown] | Shows a jump to chapter dropdown for all chapters in a story. |

## Comments

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-story-comments] | Shows a complete story-specific comments block (list + form + states). |
| [fictopolis-chapter-comments] | Shows a complete chapter-specific comments block (list + form + states). |

## Account, Auth, Ratings, and Reporting Forms

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-login-form] | Shows frontend login form (username/email, password, remember me, submit). |
| [fictopolis-register-form] | Shows frontend user registration form with validation messages. |
| [fictopolis-password-reset-form] | Shows password reset request form by email. |
| [fictopolis-chapter-rating-form] | Shows interactive chapter star rating widget and rating totals. |

## Search and Archive

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-home] | Shows the blocks of the home page, as chosen in Appearance > Home page (Customizer): featured stories, continue reading, search, recently updated, most followed, popular fandoms, welcome. |
| [fictopolis-search-bar] | Shows the stories search/filter interface (search, taxonomies, status, language, warnings, advanced filters, active filters). |
| [fictopolis-search-results] | Shows story results grid with pagination, no-results state, and taxonomy directory mode when applicable. |

## Author Profile and Author Story Lists

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-author-name] | Shows the author display name. |
| [fictopolis-author-bio] | Shows author biography text, or nothing without one. |
| [fictopolis-author-avatar] | Shows author avatar image. |
| [fictopolis-author-member-since] | Shows the author's registration date. |
| [fictopolis-author-summary] | Shows the numbers of the author and when they joined, in one line. |
| [fictopolis-author-works] | Shows the stories, series and public collections of the author, each in its tab. People who choose it in Edit Profile also show a tab with the stories they follow and their favorite chapters. On their own profile, a person always sees that tab, and one with their reading history. |
| [fictopolis-author-story-count] | Shows number of published stories by the author. |
| [fictopolis-author-chapter-count] | Shows total published chapters across the author's stories. |
| [fictopolis-author-word-count] | Shows total estimated words across the author's chapters. |
| [fictopolis-author-view-count] | Shows cumulative views across the author's stories. |
| [fictopolis-author-rating] | Shows average rating value (or stars mode when configured). |
| [fictopolis-author-story-list] | Shows a paginated list of the author's stories. |
| [fictopolis-author-coauthored-stories] | Shows stories where the author is an accepted co-author. |
| [fictopolis-author-completed-stories] | Shows the author's completed stories only. |
| [fictopolis-author-ongoing-stories] | Shows the author's ongoing stories only. |
| [fictopolis-author-featured-stories] | Shows the author's featured stories only. |

## Action Buttons

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-action-buttons] | Shows a context-aware action bar (for example follow, or subscribe by email without an account, favorite on chapters, like/dislike, mark as read, share, report, edit), depending on whether the page is a story, chapter, or author context and current permissions/settings. |
| [fictopolis-chapter-like-dislike] | Shows the like and dislike buttons on a chapter page. |

## Rankings, Counts, and Leaderboards

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-story-rating] | Shows compact story average rating with vote count (or No ratings yet). |
| [fictopolis-top-rated-stories] | Shows Top Rated Stories cards list. |
| [fictopolis-story-follow-button] | Shows the button to follow a story. Without an account it is a button to receive its new chapters by email. |
| [fictopolis-story-follow-count] | Shows follow count text for a story. |
| [fictopolis-most-followed-stories] | Shows leaderboard of most-followed stories. |
| [fictopolis-chapter-view-count] | Shows chapter views count text. |
| [fictopolis-most-viewed-stories] | Shows leaderboard of most-viewed stories. |
| [fictopolis-trending-stories] | Shows trending stories list. |
| [fictopolis-author-stats] | Shows author statistics panel (stories, chapters, total views). |

## Combined and Dynamic Taxonomy Outputs

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-story-classifications] | Shows a grouped taxonomy summary block for the current story (warnings, fandoms, language, and active custom taxonomies). |
| [fictopolis-story-custom-{taxonomy-slug}] | Dynamic shortcode created for each active custom taxonomy. It shows that taxonomy's selected term(s) for the current story (single-select as one value, multi-select as comma-separated values). |

## Reader

| Shortcode | What It Outputs (WordPress User POV) |
| --- | --- |
| [fictopolis-reading-history] | Shows logged-in user's recently read chapters/stories. |
