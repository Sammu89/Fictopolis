# Admin Interface & Configuration

## Admin Bar Menu Structure
The plugin adds a top-level "Fanfiction" item to the WordPress admin bar (not nested under Tools or Settings). The menu structure is:
Fanfiction
├─ Stories (Admin page listing all stories, when entering the story, the frontend manage story opens, giving the possibility to edit chapters)
├─ Settings (Tabbed admin page with all configuration)
│   ├─ Dashboard (Platform statistics overview)
│   └─ General (Transient cleanup settings, Maintenance mode)
├─ Members (everyone with an account, see below)
├─ Taxonomies (Manage genres, status, and custom taxonomies)
├─ Settings > Advanced > Addresses of the pages (folder and address of each page)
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

## Members (`Fictop_Users_Admin`)
One list with everyone who has an account on the site, newest first.
- The highest role of a person is the one that counts, in the badge and in the filters (`ROLES`). "WordPress only" is someone without a role of the plugin.
- `get_actions()` says what the current user can do to each person. The Manage button and the AJAX handlers use the same answer.
- Changing a role only replaces the roles of the plugin. Taking the role away leaves the person as author or reader, depending on their published stories.
- "Choose several people" sends the same requests, one person at a time.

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
- **Advanced:** hour of the daily cleanup, usage statistics, repair the site. Only WordPress administrators see the setup wizard and "Delete everything".

Individual use leaves out the options of a community. They keep their values.

### Appearance
Four tabs, in `includes/admin/class-fictop-appearance-admin.php`. Each one has its own form, and saves only its own options.

Colors and letters, stored in the `fictop_appearance` option (see `Fictop_Appearance`):
- Main color: the plugin works out the text colours that can be read on it, and darkens it for links when needed.
- Background: white, light grey, paper, a light shade of the main colour, or the background of the theme.
- Fonts: four pairs served from the plugin (no request to other sites), or the font of the theme.
- Corners: straight, soft or round.

The frontend CSS takes these choices from the `--fictop-*` properties.

Layout, stored in the `fictop_layouts` option (see `Fictop_Layouts`): one for the story page, one for the chapter page, one for the profile page, and one for the story lists on computers and on phones. For the first three, the administrator can make a layout in the block editor (see `docs/frontend-templates.md`). The same tab has the column next to the text, the line that shows where the reader is, the width of the pages, and the form that adds the links of the plugin to a menu.

Home page, stored in the `fictop_home` option (see `Fictop_Home`):
- Blocks: featured stories (carousel), continue reading, search, recently updated, most followed, popular fandoms, welcome. Each one can be turned on, turned off and moved up or down.
- Welcome title and text. Empty means the default text.
- Who chooses the featured stories, and how many. Stored in `fictop_settings` (`featured_mode`, `featured_max_count`).
- When the home page has other content, a checkbox puts the blocks in its place.

The `[fictop-home]` shortcode shows the blocks. It is the default content of the main page. A block with nothing to show is left out.

What shows, stored in the `fictop_display_hidden` option (see `Fictop_Display`):
- Checkboxes for what the story list, the story page and the chapter page show. Everything shows by default. The option has the hidden items, so new items show.
- The story and chapter pages take the hidden parts out of the page template, also in a layout made by the administrator. The parts are found by the CSS classes and shortcodes in `Fictop_Display::TEMPLATE_PARTS`.

## Settings > Emails
In `includes/admin/class-fictop-emails-admin.php`:
- The emails that the site could not send in the last 7 days.
- The seven emails (`Fictop_Email_Templates::get_types()`), who receives each one, and a form to change its subject and text.

The stored templates have variables, such as `{{story_title}}`. The form shows them with common names (`Fictop_Email_Templates::get_words()`). They also have marks in the place of the colors of the site (`COLOR_MARKS`), so the emails follow Appearance > Colors and letters.

Emails go out in batches every 30 minutes.

## Categories Page
Displays a table of all content taxonomies (built-in and custom). See data-models.md for full details.

## Problems of the site
`Fictop_Health::get_problems()` checks the files, the pages, the first page of the site and the tables of the categories. The Home screen shows each problem with a button, or one line that says that everything is working. The other screens of WordPress show one notice with a link to the Home screen.

"Fix" and Settings > Advanced > Repair the site do the same (`Fictop_Health::repair()`): missing pages, first page, caches, addresses and daily tasks. They never change the text of a page. Only the button of a page that lost its shortcode replaces its text.

Settings > Emails has the emails that did not go out in the last 7 days (`Fictop_Email_Sender::get_failed_emails()`). They show as a problem only in the Home screen.

Settings > Log has the security events and the technical data. "Download" saves them, with the newest 100 emails, in a text file in English (`Fictop_Log_Admin::get_file_text()`).

## Addresses of the pages
`admin.php?page=fictopolis-settings&tab=addresses`, opened from Settings > Advanced. The setup wizard shows the same fields (`Fictop_URL_Config::render_fields()`).

- **Put the pages together in a folder:** on by default, with the folder `fanfiction`. Off, the pages are at the root of the site.
- **Stories:** stories, series, collections, prologue, chapter and epilogue.
- **Accounts and notices:** dashboard, members, login, register, password reset, error and maintenance.

The list of addresses, with the default of each one, is in `Fictop_URL_Schema::get_slug_config()`. An address has 1 to 50 letters, numbers or hyphens, cannot repeat another one and cannot be a word that WordPress uses. If one is wrong, nothing is saved. Old addresses redirect to the new ones for 3 months.

What opens first (`Fictop_URL_Config::render_first_page_select()`) is in Appearance, with the home page.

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
