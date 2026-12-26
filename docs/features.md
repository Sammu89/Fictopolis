# Features

## Ratings System
- 1-5 star rating interface; users can choose half stars (stored as float, e.g., 4.5).
- Ratings anonymous, but stored with hashed user_id/IP.
- When user returns to an already evaluated chapter, its rating is retrieved, and the stars scale assumes their rating. Ratings are saved on the chapter post metadata, using transients as a buffer not to overload server and database at each rating.
- Averages use decimals.

## View Counting
- One hit per IP per day for uniqueness.
- Transients buffer, synced daily via cron. If cron fails, retry every 15 minutes; if it fails 10 times, alert admin in a red notification in backend. Until that, keep the info on transients.
- [chapter_views] combines cache + DB.
- [fic-story-view-count] is the sum of all chapters views on the story.

## Notifications
- Notification system has two components: in-app notifications (optional) and email notifications (primary).
- In-app: Code a section called "notification" on the dashboard template that exhibits the user notifications in form of a list, with date and new notifications are bold and with a red dot. How to know if they are new? If their date is after the user last login.
- In-app notification bell icon shows unread count.
- Batch sending every 30 min via WP-Cron.

## Comments System
- Integrate WordPress native comments.
- Threaded comments (4-level depth).
- Edit grace period (30 minutes) for authors on their own comments.
- Delete grace period.
- Mods/admins can edit comments (not just delete).
- No comment approval workflows.
- Certain keywords trigger automatic comment hold (protected by Akismet).
- No collapsible threads.
- No "best comment" feature.
- Anonymous commenters’ IPs should be hashed and stored.
- Authors can edit/delete their own comments within 30 min; mods/admins can override anytime.

## Following System
- For users with large follow collections (e.g., 1,000+), the dashboard loads followed stories in pages.
- Follow data is cached in a transient (fictop_follows_{user_id}) to reduce database queries.
- Queries use indexes on wp_fictop_follows (user_id, story_id) for efficiency.
- Transients are cleared when a follow is added/removed and rebuilt on-demand.
- Someone who follows with an email address receives an email with a link, and gets updates only after opening it. The own address of a logged-in user needs no confirmation. Addresses that nobody confirms are deleted after 7 days.

## Search & Filtering
- Search uses an index of the titles, introductions, chapter titles, authors and tags of the stories.
- "Search in Chapter Text" also searches the text of the visible chapters. It is off by default, because it keeps a second copy of the text: about 30 MB for each 1,000 chapters. WP-Cron builds the index when it is turned on, and turning it off deletes it.
- In the chapter text, all the words must be in the same chapter. Accents do not matter. Words with fewer than three letters, parts of words and languages without spaces between words are not found. Code: `includes/class-fictop-chapter-text-index.php`.
- No advanced operators (AND, OR, NOT).
- Case-insensitive.
- No stop words excluded.
- Results weighted (title matches higher than content).

## User Profile Customization
- Authors can set display name, bio (plain text, 3000 char limit), avatar URL.
- No HTML or Markdown in bios.
- Authors can add social media links (Twitter, Tumblr, etc.).
- No custom profile page appearance (header, etc.).
- No pronouns/identity info.

## Bulk Content Management
- Admins can bulk-edit stories (apply genre to multiple stories, change status, etc.).
- Admins can bulk-delete spam stories.
- Scheduled deletion: Using WordPress's system for post soft delete.
- No undo/rollback for bulk operations.

## Series
- Authors put different stories in a reading order, and can invite stories by other authors.
- Readers follow a series and are notified when a story enters it.
- Admins turn series on or off and set the limits in the settings.
- Rules: see [series-and-collections.md](series-and-collections.md).

## Collections
- Any logged-in user puts stories they like in lists, public or private, with or without an order.
- Authors can take a story out of a collection, or keep all their stories out of collections in their profile.
- Admins turn collections on or off and set the limits in the settings.
- Rules: see [series-and-collections.md](series-and-collections.md).

## Reading Mode
- A button on each chapter hides everything except the title, the text and the chapter navigation.
- The mode stays on from chapter to chapter of the same story, until the reader exits with the × button or Escape.
- It works in any theme, and with custom chapter templates that use `[fic-chapter-content]`.
- Admins turn it on or off in Settings > Readers.

## Text Size and Width
- Each chapter has buttons for the size of the text. Reading mode also has them for the width of the column. The browser of the reader remembers the choice.

## Scheduled Chapters
- Authors choose a future date and time in the chapter form. WordPress makes the chapter visible at that time with its own scheduled posts, so it depends on WP-Cron like any scheduled post.
- Followers hear about the chapter when it becomes visible, not when it is scheduled.
- A visible chapter cannot be scheduled. It must be hidden first.

## RSS Feeds
- `/feed/fictopolis/` has the newest chapters of the site, and the address of a story followed by `feed/fictopolis/` has the ones of that story. Hidden and blocked content never enters.
- Stories that ask for the reader's age show their summary instead of the start of the chapter.
- "Enable RSS Feeds" in the settings turns them off. Code: `includes/class-fictop-feeds.php`.

## Export/Import
- **Content** (Settings → Export and import): a ZIP file with all the stories or only the chosen ones, hidden ones too, with chapters, images, classification, series, translations, authors, comments, stars, votes and views. Accounts of readers are an option, off by default. Without them, comments keep only the name, votes stay as totals, and follows are left out.
- **Settings**: a JSON file with the options, appearance, home page, email texts and lists, the titles and texts of the pages of the plugin, and the layouts made in the block editor (`Fictop_Own_Layouts::export()`). The reCAPTCHA keys, the addresses of the pages, the widgets and the menus are left out.
- **Stories of an author**: a section of the dashboard. The file has no comments, votes or views. The stories arrive hidden, and only with genres, fandoms, warnings and so on that the other site has. Suspended authors can export but not import.
- Passwords, IP addresses, reports, blocks and moderation messages are never exported.
- Accounts are matched by email and never changed. Missing ones are created as author or reader, whatever they were before, and nobody gets an email.
- **Short requests**: exports and imports work for 20 seconds, or half of `max_execution_time` when the host does not let the plugin change it (filter `fictop_transfer_seconds`), and the page asks again until they end. When the server stops a request, the next one lasts half the time. Suspended authors export in the same way.
- **Export**: `Fictop_Zip_Writer` only adds to the end of the ZIP file, so no request copies it again. The progress is saved every 2 seconds in a file next to it. The finished export waits one day in the temporary folder of the server.
- **Import**: a log next to the file has each image, account, chapter and comment that is done, and the next request continues there, also in the middle of a story. An image that stops the server twice is left out and counted as failed. Importing the same file again skips the stories that are already there.
- **Parts**: an export larger than "Largest size of each file" (50 MB at first) becomes several `.part` files, for the owner and for authors. A part is one line of JSON (set, number, size) and a slice of the ZIP file, so it is not larger than the chosen size, even when one image is. All the parts are needed to import, and they are chosen together, in any order. There are 200 parts at most, so the parts of a huge export are larger.
- **Large files**: the browser sends them in pieces smaller than the upload limit of PHP, repeats a piece when the connection fails, and halves the pieces when the web server refuses them. Before that, the plugin checks the free disk space, when the server tells it. An author can import up to 512 MB, 10 times an hour. If the page is closed, the file must be sent again. Code: `includes/class-fictop-transfer-files.php` and `assets/js/fictopolis-transfer.js`.
- Without JavaScript, the forms do everything in one request, with one ZIP file and the limits of the server. An import that takes too long stops between two stories, and the same file continues it.
- Every value of a file is treated as untrusted. Code: `includes/class-fictop-export.php`, `class-fictop-import.php`, `class-fictop-settings-transfer.php` and `class-fictop-author-transfer.php`.

## Ideas for Upgrade
- Authors invite co-authors to collaborate on stories.
- Reading statistics (time spent reading, reading streaks).
- Stories translatable (multiple language versions).
- Mods issue warnings to authors before deletion (via email/private note?).
