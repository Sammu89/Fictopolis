# Admin Interface & Configuration

## Admin Bar Menu Structure
The plugin adds a top-level "Fanfiction" item to the WordPress admin bar (not nested under Tools or Settings). The menu structure is:
Fanfiction
├─ Stories (Admin page listing all stories, when entering the story, the frontend manage story opens, giving the possibility to edit chapters)
├─ Settings (Tabbed admin page with all configuration)
│   ├─ Dashboard (Platform statistics overview)
│   ├─ General (Transient cleanup settings, Maintenance mode)
│   └─ Email templates (Email template management)
├─ Users (a list of the fanfiction users (readers, authors, mods and admin) each with a story count, and actions to ban, promote or demote
├─ Taxonomies (Manage genres, status, and custom taxonomies)
├─ URL Name Rules (Configure base slug and chapter-type slugs)
└─ Moderation Queue (View, approve, or delete reports) Reports are shown in form of entries, telling what was reported, why and by who. And have a check button that saves which admin or mod checked them as treated and what action they did (per writing) for log purposes
text## Stories Page
The Stories page displays a sortable, filterable table of all fanfiction stories:

**Columns:**
- Story Title (linked to story edit page).
- Author (linked to author's profile).
- Chapter Count (number of chapters, excluding prologue/epilogue).
- Status (Finished/Ongoing/On Hiatus/Abandoned).
- Publication Status (Published/Draft badge with icon).
- Views (total view counter).
- Genre.
- Custom taxonomies.
- Average Rating (mean of all chapter ratings).
- Last Updated (date of most recent chapter or metadata change).
- Actions (Edit, View, Delete dropdown).

**Filters:**
- By Author (dropdown of all authors with published stories).
- By Status (dropdown: Finished/Ongoing/etc.).
- Publication Status (toggle: Published Only / Include Drafts).
- By views.
- By last update.

**Child Chapter Display:**
When an admin clicks "Edit" on a story, they are prompted in a new window to the specific story management page in frontend. It's the same page authors use to manage their story, but it's also accessible to admins and mods.

## Settings Pages (Tabbed Interface)

### Home (`Fictop_Start_Admin`)
The first screen of the plugin, for moderators and administrators:
- Number of stories, chapters, authors and readers. In individual use, only stories and chapters.
- Reports and messages from authors that wait for an answer. The menu shows their total next to "Reports".
- A button that closes and opens the site (maintenance mode), only for who can change the settings. Every fictop-related page shows the Maintenance page, except to administrators. The login page stays open.

### Readers, Authors, Protection and Advanced Tabs (`Fictop_Options_Admin`)
`get_sections()` describes each option once: type, name, explanation, example and the option it depends on. The same description draws the screen and says which fields a form may change, so a tab never changes the options of another one.
- **Readers:** accounts, comments, likes, collections, reading mode, sharing, RSS, search inside the chapters, reports.
- **Authors:** individual use, co-authors, series, tags, licence, images, stories without new chapters.
- **Protection:** reCAPTCHA keys and the votes of visitors.
- **Advanced:** hour of the daily cleanup, usage statistics, daily cleanup now. Only WordPress administrators see the setup wizard and "Delete everything".

Individual use leaves out the options of a community. They keep their values.

### Appearance > General Tab
Appearance of every plugin page, stored in the `fictop_appearance` option (see `Fictop_Appearance`):
- Main color: the plugin works out the text colours that can be read on it, and darkens it for links when needed.
- Background: white, light grey, paper, a light shade of the main colour, or the background of the theme.
- Fonts: four pairs served from the plugin (no request to other sites), or the font of the theme.
- Corners: straight, soft or round.

The frontend CSS takes these choices from the `--fictop-*` properties.

Layouts, stored in the `fictop_layouts` option (see `Fictop_Layouts`): one for the story page, one for the chapter page, and one for the story lists on computers and on phones.

Home page, stored in the `fictop_home` option (see `Fictop_Home`):
- Blocks: featured stories (carousel), continue reading, search, recently updated, most followed, popular fandoms, welcome. Each one can be turned on, turned off and moved up or down.
- Welcome title and text. Empty means the default text.
- Who chooses the featured stories, and how many. Stored in `fictop_settings` (`featured_mode`, `featured_max_count`).
- When the home page has other content, a checkbox puts the blocks in its place.

The `[fictop-home]` shortcode shows the blocks. It is the default content of the main page. A block with nothing to show is left out.

Information on each page, stored in the `fictop_display_hidden` option (see `Fictop_Display`):
- Checkboxes for what the story list, the story page and the chapter page show. Everything shows by default. The option has the hidden items, so new items show.
- The story and chapter pages take the hidden parts out of the page template, also when the template was edited. The parts are found by the CSS classes and shortcodes in `Fictop_Display::TEMPLATE_PARTS`.

### Email Templates Tab
Manages email template system:
- Displays email templates as editable textareas for each notification type:
  - New Comment Notification.
  - New Story/Chapter from Followed Author.
  - New Follower Notification.
  - New Chapter Notification on followed story.
  
Each template shows available variables (e.g., `{{author_name}}`, `{{story_title}}`, `{{user_name}}`) that the system substitutes with actual values when sending.

Email batch frequency not customizable (every 30 min). No SMS notifications. No per-author notification rules.

## Categories Page
Displays a table of all content taxonomies (built-in and custom). See data-models.md for full details.

## URL Name Rules Page
Consolidated page for managing all URL-related configuration:

  Core Structure:

  1. Base Slug (fictop_base_slug) - default: fanfiction
  2. Stories Path (fictop_story_path) - default: stories
  3. Main Page Mode (new) - Stories as Homepage OR Custom Homepage

  System Page Slugs:

  4. Login - default: login
  5. Register - default: register
  6. Password Reset - default: password-reset
  7. Dashboard - default: dashboard
  8. Create Story - default: create-story
  9. Edit Story - default: edit-story
  10. Edit Chapter - default: edit-chapter
  11. Edit Profile - default: edit-profile
  12. Search - default: search
  13. Error - default: error
  14. Maintenance - default: maintenance
  15. Members (new) - default: members

  Chapter Type Slugs:

  16. Prologue - default: prologue
  17. Chapter - default: chapter
  18. Epilogue - default: epilogue

  Total: 18 modifiable elements

Slugs must be unique, alphanumeric, and no longer than 50 characters to prevent conflicts.

**Section 4: Admin Information Box**
Warning notice explaining that system page names (Login, Register, etc.) are renamed directly in the WordPress Pages list, not here. The plugin recognizes pages by ID, so changing the slug/title in Pages doesn't break functionality.

## Moderation Queue Page
Displays all reported content in a sortable, filterable table. The reports are like messages sent via the report tab.

**Columns:**
- View report.
- Post Title (linked to view content).
- Post Type (Story/Chapter icon or label).
- Reported By (Username if logged in, or "Anonymous (IP: xxx.xxx.xxx.xxx)").
- Date (when report was submitted).
- Status (Pending/Reviewed/Dismissed).

Statuses: Pending/Reviewed/Dismissed/Deleted (content removed).
Actions: Resolved (marks reviewed), Dismissed (no action), Delete (removes the report, considered useless; does not remove content + report, just report).

Log: "check button that saves which admin or mod checked them as treated and what action they did (per writing)"—meaning when admin clicks on Reviewed, a pop-up asks what they did exactly in a text field, and that is saved for reference and consultation.
