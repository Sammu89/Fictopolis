# Admin Interface & Configuration

## Admin Bar Menu Structure
The plugin adds a top-level "Fanfiction" item to the WordPress admin bar (not nested under Tools or Settings). The menu structure is:
Fanfiction
├─ Stories (Admin page listing all stories, when entering the story, the frontend manage story opens, giving the possibility to edit chapters)
├─ Settings (Tabbed admin page with all configuration)
│   ├─ Dashboard (Platform statistics overview)
│   └─ General (Transient cleanup settings, Maintenance mode)
├─ Members (everyone with an account, see below)
├─ Classifications (genres, status, warnings, fandoms, languages and the ones that the site creates)
├─ Settings > URLs and names (folder and address of each page)
└─ Reports (what readers reported, messages from authors, log and blocks, see below)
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

### Readers, Authors, reCAPTCHA and Advanced Tabs (`Fictop_Options_Admin`)
`get_sections()` describes each option once: type, name, explanation, example and the option it depends on. The same description draws the screen and says which fields a form may change, so a tab never changes the options of another one.
- **Readers:** comments, likes, the votes of visitors, collections, reading mode, RSS, search inside the chapters, reports.
- **Authors:** co-authors, series, tags, licence.
- **reCAPTCHA:** the keys, and their kind (visible or invisible), which must be the one chosen in Google. Visitors without an account cannot comment, vote or report without the keys. `assets/js/recaptcha.js` shows it in the forms and asks before a vote or a report.
- **Advanced:** for programmers. Hour of the heaviest scripts, usage statistics, repair the site. Only WordPress administrators see "Delete everything".

Individual use leaves out the options of a community. They keep their values.

### General Tab
What opens first, breadcrumbs, the sidebar and its side, who chooses the featured stories and how many (`featured_mode`, `featured_max_count`), sexual and pornographic content, the age question, accounts and individual use, the share button or the buttons of a sharing plugin (`Fictop_Share`), images, stories without new chapters, the menu of the plugin, and the way back to the wizard (only for WordPress administrators). When the home page has other content, a switch puts the blocks in its place.

The share options only show what is needed. A known sharing plugin is named and used by itself. When there is none, a box takes its shortcode, where `{url}` and `{title}` are replaced with the ones of each page. When the classic sharing buttons of Jetpack are on for the chapters, in the settings of Jetpack, they win over both choices: Fictopolis also shows them on the page of the story, and hides its own button on stories and chapters. Series, collections and profiles keep the button of Fictopolis.

The plugin features stories once a day (`Fictop_Featured_Stories`). The score uses the comments, ratings, likes and followers of the last 30 days and the views of the calendar month, because views have no date. The totals of all time are worth one tenth. An author has at most two stories, and the ones that people chose count for that limit.

### Appearance
The menu item opens the Customizer of WordPress, in the Fictopolis panel (`Fictop_Customizer`). Opening a section opens its page in the preview. Nothing changes for visitors before "Publish". The Fictopolis Admin role can open the Customizer, and only sees this panel.

- **Colors and letters** (`fictop_appearance`, see `Fictop_Appearance`): main color, background, font and corners. The background is a ready-made one, any color, a gradient, an image or drawn paper, and `Fictop_Appearance` keeps the text readable on all of them. The plugin works out the text colors that can be read on the main color, and darkens it for links when needed. The frontend CSS takes these choices from the `--fictop-*` properties.
- **Width of the pages** (`fictop_page_width`): "automatic", pixels or a percentage.
- **Home page** (`fictop_home`, see `Fictop_Home`): the blocks, their order, and the texts of the two welcomes: one for visitors, and one with the name for people who are logged in. While a text is empty, the plugin uses its own. `[fic-home]` shows them. A block with nothing to show is left out.
- **Story list, Story page, Chapter page and Profile page:** the layout (`fictop_layouts`, see `Fictop_Layouts` and `docs/frontend-templates.md`), the column (`fictop_columns`) and what shows (`fictop_display_hidden`, see `Fictop_Display`). That option has the hidden items, so new items show. The parts of the page templates are in `Fictop_Display::TEMPLATE_PARTS`.

The width, the blocks and the items have several fields each. `Fictop_Customize_Control` keeps their value as text in one hidden field, filled in by `assets/js/admin/customizer.js`.

### Sidebar
`Fictop_Columns` registers three widget areas: general, story and chapter. The last two only take the place of the general one when they have widgets. Chapters start without a column. Forms, the home page and the pages of the account never have one.

`Fictop_Widgets::WIDGETS` lists the widgets. They extend `Fictop_Widget`, which draws the title and the settings. A widget with nothing to show hides. When the wizard ends, `Fictop_Widgets::add_defaults()` fills the general and the story columns, once and only if the three are empty.

## Settings > Emails
In `includes/admin/class-fictop-emails-admin.php`:
- The emails that the site could not send in the last 7 days.
- The emails (`Fictop_Email_Templates::get_types()`), who receives each one, a switch to stop it (`fictop_emails_off` has the ones that are off), and a form to change its subject and text. A finished and an abandoned story have their own email. The other changes of status share one. The notices in the dashboard do not depend on these switches.

The stored templates have variables, such as `{{story_title}}`. The form shows them with common names (`Fictop_Email_Templates::get_words()`). They also have marks in the place of the colors of the site (`COLOR_MARKS`), so the emails follow the colors of the Customizer.

Emails go out in batches every 30 minutes.

## Classifications (`Fictop_Taxonomies_Admin`)
`admin.php?page=fictopolis-taxonomies`. See data-models.md for the data.

- **General:** one row per classification, with what it is, whether it is required, the number of options, an example address and its shortcodes. Warnings, fandoms and languages have a switch, saved by `Fictop_Settings::save_general_settings()` with the tab `classifications`. One that is off has no tab.
- **Genres and Status:** their tabs are the screens of WordPress (`edit-tags.php`), with the same tabs and an explanation above. `Fictop_Taxonomies::protect_required_statuses()` keeps the four statuses that the plugin needs.
- **Warnings, Languages and the classifications of the site:** the same list (`Fictop_Classification_List`), with a search, a switch per option, a window to change it, and one "Save". The browser only sends the switches that changed.
- **Fandoms:** cards by category.
- **`tab=new`:** the form of a new classification. The same form is below the options of each one.

Sexual and pornographic content, and the age question, are in Settings > General.

## Problems of the site
`Fictop_Health::get_problems()` checks the files, the pages, the first page of the site and the tables of the categories. The Home screen shows each problem with a button, or one line that says that everything is working. The other screens of WordPress show one notice with a link to the Home screen.

"Fix" and Settings > Advanced > Repair the site do the same (`Fictop_Health::repair()`): missing pages, first page, caches, addresses and daily tasks. They never change the text of a page. Only the button of a page that lost its shortcode replaces its text.

Settings > Emails has the emails that did not go out in the last 7 days (`Fictop_Email_Sender::get_failed_emails()`). They show as a problem only in the Home screen.

Settings > Log has the security events and the technical data. "Download" saves them, with the newest 100 emails, in a text file in English (`Fictop_Log_Admin::get_file_text()`).

## Addresses of the pages
Settings > URLs and names (`admin.php?page=fictopolis-settings&tab=addresses`). The setup wizard shows the same fields (`Fictop_URL_Config::render_fields()`).

- **Put all the pages under a main address:** on by default, with `fanfiction`. Off, the pages are at the root of the site.
- **Stories:** stories, series, collections, prologue, chapter and epilogue.
- **Accounts and notices:** dashboard, members, login, register, password reset, error and maintenance.

The list of addresses, with the default of each one, is in `Fictop_URL_Schema::get_slug_config()`. An address has 1 to 50 letters, numbers or hyphens, cannot repeat another one and cannot be a word that WordPress uses. If one is wrong, nothing is saved. Old addresses redirect to the new ones for 3 months.

What opens first (`Fictop_URL_Config::render_first_page_choice()`) is in Settings > General.

## Reports (`Fictop_Moderation`)
Five tabs: Reports, Comments, Author Messages, Log and Blocks. Comments has the ones of stories and chapters that WordPress holds (`Fictop_Held_Comments_Table`), because moderators cannot open the Comments screen of WordPress.

The Reports tab is a `WP_List_Table` (`Fictop_Moderation_Table`) with one row for each reported story, chapter, collection or comment, and status. It is made for hundreds of rows: 20 on each page, with search (title, text of the comment and author), sorting, and filters by type and reason.
- "To review", "Blocked", "Ignored" and "All" count contents, and so do the menu and Home (`count_contents()`).
- `fictop_reports.reason` has the key of `fictop_get_report_reason_labels()`, so each moderator reads it in their language.
- The row after each content has its reports and the forms to block and to write to the author. `assets/js/admin/reports.js` shows them.
- `Fictop_Moderation_Ajax::ajax_decide_reports()` blocks, ignores or deletes. It takes one or more rows, and works on all the reports of each one. Without a reason, as in the actions for several rows, a block has the reason of most reports.
- Collections cannot be blocked: moderators edit or delete them.
- "Write to the author" uses the direct conversation with moderation. The answer arrives in Author Messages.
- In Author Messages, a story or chapter whose author asks for a new review shows what changed since the block, with "Unblock" and "Ask for new corrections" (`Fictop_Block_Review`).

Everything that moderators decide stays in the Log.
