=== Fictopolis – Fanfiction Archive ===
Contributors: sammu89
Tags: fanfiction, stories, writing, community, archive
Requires at least: 6.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.106
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn a WordPress site into a fanfiction archive, where authors publish stories and chapters without opening the admin area.

== Description ==

Fictopolis adds stories, chapters, member profiles and reader tools to a WordPress site. Authors write, edit and publish from the pages of the site. Administrators and moderators keep their tools in the WordPress admin area.

= For authors =

* Stories with chapters, a prologue and an epilogue, and chapters scheduled for a later date.
* Dashboard, story and chapter forms, and an editable profile.
* Co-authors, series and links between translations of the same story.
* Export of their own stories, to take them to another site that uses this plugin.

= For readers =

* Search with filters for fandom, genre, status, language, warning and age rating.
* Follows, likes, ratings, reading progress and collections.
* Reading mode and text size of their choice.
* Notifications on the site and by email, and RSS feeds.

= For administrators =

* Setup wizard for the pages, addresses, user roles and taxonomies.
* Content warnings, age ratings and custom taxonomies.
* Reports, blocks, messages to authors and a moderation log.
* Export and import of the content and of the settings.
* Widgets, shortcodes, and options for colours, fonts and page layout.

= For a single author =

Individual use is for a site where only its owner publishes. It closes registrations and hides the community tools. You can turn it on or off at any time.

= Languages =

English, Spanish, French, European Portuguese, Brazilian Portuguese, Indonesian, Filipino, Japanese, Simplified Chinese and Russian. The translations were made with AI and still need a review by native speakers. Corrections are welcome on [GitHub](https://github.com/Sammu89/fictopolis/issues).

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin.
3. Follow the setup wizard. It creates the pages and lets you choose their addresses.

The plugin needs a permalink structure other than "Plain". It shows a notice with a button that changes this for you.

== Frequently Asked Questions ==

= Does it work with my theme? =

The plugin shows its pages inside the header and the footer of your theme. You can change its colours, fonts and corners in Fictopolis > Appearance, which opens the WordPress Customizer.

= What happens to the stories if I delete the plugin? =

They stay in the database. To erase them, use the option to delete everything in Fictopolis > Settings > Advanced before you delete the plugin.

= Do authors and readers need the WordPress admin area? =

No. They register, log in, write, read and manage their account on the pages of the site. Only moderators and administrators use the admin area.

= Can an author move their stories to another site? =

Yes, if the other site also uses this plugin. Authors export their own stories from their dashboard. Administrators can export and import the whole archive, in several files if the server has low limits.

= Does it slow down the rest of the site? =

Its scripts and styles load only on its own pages, and on the pages where you place one of its shortcodes or widgets.

== Screenshots ==

1. The home page of the archive, with featured stories, search and the latest updates.
2. The list of stories, with filters for fandom, genre, language, status, age rating and content warnings.
3. The page of a story, with its cover, summary, series and chapters, and similar stories on the side.
4. A chapter on a computer and on a phone.
5. Reading mode, where the reader sets the size and the width of the text.
6. Comments under a chapter, with replies from the author.
7. The dashboard of an author, with tabs for reading, writing, notifications and the account.
8. The chapter form, with the publication date and the text editor.
9. A collection of stories made by a reader.
10. The WordPress Customizer, where administrators choose colors, fonts and page layouts and see the result at once.

== External services ==

= Google reCAPTCHA =

The plugin can use Google reCAPTCHA to stop automated registrations, and automated reports, comments and votes of visitors. It is off by default. It works only after an administrator adds reCAPTCHA keys in the settings.

When it is on, the registration form, the report form, the comment form for visitors and the votes of visitors load a script from google.com. When a visitor sends one of these forms, the site sends Google the reCAPTCHA answer, the secret key and the IP address of the visitor, and Google replies whether the answer is valid.

This service is provided by Google: [terms of service](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy).

= Usage statistics =

An administrator can choose to send statistics about the site to the author of the plugin, Samuel Leça, to show whether the plugin is useful and where it has problems. This is off by default. It works only after an administrator ticks the box in the setup wizard or in Fictopolis > Settings > Advanced.

When it is on, the site sends these data every two days, and also within about an hour of a fatal error of the plugin: its address, the name of the plugin, the versions of the plugin, WordPress and PHP, the features of the plugin that are on, the total number of published stories, chapters, authors, views, likes and comments, the fatal errors of the plugin (type, file, line, version and number of times, without the message), and a random key that lets the site erase its reports. It never sends the text of stories, nor data about authors or readers. When an administrator unticks the box, the reports stop and the site asks the server to erase the ones it has.

The data goes to sammu.freeboxos.fr. This service is provided by the author of the plugin: [privacy policy](https://github.com/Sammu89/Fictopolis/blob/main/docs/statistics-privacy.md).

== Privacy ==

The plugin stores what members write and what readers do on the site, such as follows, ratings and reports. This data works with the export and erase tools for personal data of WordPress.

== Credits ==

* GLightbox by Biati Digital, MIT licence. Source code: https://github.com/biati-digital/glightbox
* Pictures of the example stories (`assets/img`) by Samuel Leça, made for this plugin, GPLv2 or later.
* Figtree, Gabarito, IBM Plex Sans and Newsreader fonts, SIL Open Font License. The licences are in `assets/fonts`.

== Changelog ==

= 1.0.106 =
* The field that searches stories for a collection or a series has the size and look of the other fields.

= 1.0.105 =
* The numbers in the details of a story also fit on one line on the smallest phones.
* The outline of a tab, for people who use the keyboard, is easier to see and no longer touches the text.

= 1.0.104 =
* On phones, the Favorites tab of the profile shows three covers in each line. Its links have no underline, and the links to other pages of a list have more room.

= 1.0.103 =
* In the details of a story, the rating, likes, views and followers are on one line, below the status and the age.

= 1.0.102 =
* Clicking a tab, a link or a button no longer leaves lines around it. People who use the keyboard still see where they are.

= 1.0.101 =
* Buttons no longer get a line under them on hover, even when the theme underlines links.

= 1.0.100 =
* The notice at the top of your own profile is gone. The Edit Profile button stays.

= 1.0.99 =
* Profiles have a Favorites tab with the stories that the person follows and their favorite chapters. Only that person sees it, unless they choose in Edit Profile to show it.

= 1.0.98 =
* Search the stories of the site by title or author to add them to a collection, or to invite their author to a series. The link of a story also works in the same field.
* The stories of a collection show their covers on its edit page.

= 1.0.97 =
* One choice in Settings > General says who can have an account: anyone, only the people you add, or only you. It takes the place of two switches.

= 1.0.96 =
* Shorter texts in the share options. The box for a shortcode only shows when no known sharing plugin is found.
* When the sharing buttons of Jetpack are on in the chapters, they also show on the page of the story, and the Share button of Fictopolis hides on both.

= 1.0.95 =
* The + button of the block editor finds every shortcode of the plugin, by its common name or by the shortcode, on any page, post or widget area. They are in four groups: general, story, chapter and author.

= 1.0.94 =
* One button to follow a story, series or author. Without an account it is called Subscribe and asks for an email address.
* Bookmark is now Favorite, only for people with an account. It no longer follows the story.
* No more icons inside the titles. Featured, Following, Favorite and Read appear as a small icon and word next to or below the title.
* Stories and chapters only show the date of update when it is not the day of the publication.
* Fixed: opening a chapter in a new browser deleted the like and rating that the account had given.
* Fixed: after logging out, the next account on the same browser received the follows and bookmarks of the previous one.
* Fixed: opening the page of a story counted a view of its first chapter.

= 1.0.93 =
* Authors can draw the cover of a story, chapter or series: 24 backgrounds, 36 figures to drag, and their own colors. No image is stored.
* A cover is either an image or a drawing. Choosing one removes the other.
* A story without a cover shows a plain one with the title, with or without a frame.
* Exports, imports and the review of blocked stories include the drawn covers.

= 1.0.92 =
* When the first chapter is scheduled, the story becomes visible on that date, together with the chapter.

= 1.0.91 =
* Writing a story: the fields stay in their columns, only the age has a color in the list of warnings, and the new chapter is added inside the box of chapters.
* Writing a chapter: type, number and title on one line, and two clear buttons, Publish and Save Draft.
* Publishing the first chapter also makes the story visible.
* The browser warns before a page closes with changes that were not saved. The Reset button is gone.
* Featuring, blocking and deleting are on the right, apart from the buttons of the author.

= 1.0.90 =
* The list of stories shows with an icon and a color which ones are visible, hidden or blocked.
* Notices have a plain look: a dark bar for the answers, red for errors, and text between two lines for the state of a page.
* The questions before deleting, hiding or blocking open in a window of the plugin, not of the browser.

= 1.0.89 =
* All the shortcodes have names of the same kind: fic- for general ones, and fic-story-, fic-chapter- and fic-author- for what belongs to a story, a chapter or an author. The old names no longer work.
* The shortcode of a classification that the site created starts with fic-story-custom-, so it never has the name of another shortcode.
* New widget with the stories that readers rated last. It takes the place of a shortcode.
* On their own profile, people see a tab with their reading history. Nobody else sees it.

= 1.0.88 =
* Members are a normal WordPress table, with search, sorting, filters and actions for several people. The visibility in the list of stories is plain text.
* Classifications no longer show shortcodes, and the page of a new classification explains the three formats with examples.
* The lists have one layout with cards. In the Customizer, the fandoms, the words and other items can stay in Details.
* The settings explain the four choices for the home page and say at which address it opens. A new block of the home page has a large button to see all the stories.
* All the notices have the same look, and the answers to what a person does always show at the top of the window.

= 1.0.87 =
* The share options explain where to paste the shortcode of a sharing plugin, and when to turn the button off, as with Jetpack.

= 1.0.86 =
* Moderators approve or refuse the comments that WordPress holds, in Reports > Comments.
* The settings say where to write the words that WordPress blocks in comments.

= 1.0.85 =
* The home page greets people who are logged in by their name, with texts that change with the time of day and on festive days. The texts, and those for visitors, can be changed in the Customizer.
* The background of the pages can be any color, a gradient, an image, old paper or lined writing paper.
* The share button can give its place to the buttons of a sharing plugin.
* The Save button is at the end of all the settings, and also saves the choice of the menu.
* Clearer texts in the settings, and the same words, export and import, everywhere.
* The statistics, when an administrator allows them, go every two days.

= 1.0.84 =
* The author of a blocked story or chapter can correct it, while readers still do not see it, and ask for a new review.
* Moderators see exactly what changed, chapters included, and unblock or ask for new corrections.
* Unblocking from the messages counts only for the version that the moderator read.

= 1.0.83 =
* New widgets: reader panel, my readings, my stories, top stories (most read, commented, rated or followed), more by this author, similar stories and chapters.
* Recent and featured stories show the covers.
* A new site starts with widgets in the general column and in the story column.

= 1.0.82 =
* The profile has the stories, the series and the public collections in tabs, and the numbers in one line.
* Your own profile no longer offers to follow or report yourself. A line that only you see has the button to edit it.
* New shortcodes: [fic-author-summary] and [fic-author-works].

= 1.0.81 =
* The dashboard has four tabs: Reading, Writing, Notifications and Account.
* Reading shows where you stopped, the new chapters of what you follow, and how much you read.
* Writing shows your stories by views, with a button to add a chapter and a menu to view, edit, hide or delete.
* Fixed: after deleting a story, the page that opened did not exist.

= 1.0.80 =
* Help answers short questions, in all the languages of the plugin, with a button that opens the right place. It has a search, also for the shortcodes.
* My Dashboard and My Profile are in Home, and no longer in the menu.

= 1.0.79 =
* The list of stories in the administration sorts by status when you click on that column. Before, nothing happened.

= 1.0.78 =
* Reports have one row for each story, chapter, collection or comment, with all its reports together. You can search, sort, filter by reason and choose several rows at once.
* Ignore, instead of dismiss. A moderator can also write to the author from the report, without blocking anything.
* On phones, the actions of the reports appear. Before, there was no way to reach them.
* The reason of a report shows in the language of who reads it, not of who sent it.

= 1.0.77 =
* The addresses of the pages have their own tab, Settings > URLs and names.
* Settings > Advanced lists everything that the statistics send and do not send, and explains the heaviest scripts of the day and "Repair the site".
* The field with the name of the folder of the pages appears again. Version 1.0.75 hid it.

= 1.0.76 =
* Settings > Export and import says what each copy has, what it does not have and when to use it, and how to choose several files at once.
* The copy of the settings also takes the titles and texts of the pages of the plugin, and the layouts that you made.
* A copy of the stories is split into files of 50 MB, instead of 100 MB, unless you choose another size.

= 1.0.75 =
* Settings > reCAPTCHA (it was Protection) explains better what it does, and works with the two kinds of keys of Google: always visible or invisible. Before, each kind only worked in some of the forms.
* Visitors without an account need reCAPTCHA to like and rate. They confirm once a day. Without the keys, only people with an account vote.
* The comment form of visitors shows reCAPTCHA. It was missing, so their comments were refused.
* People with an account can report again when the option to ask them too is on.
* When a vote is refused, the page says why and puts the vote back as it was.

= 1.0.74 =
* Settings > Emails turns each email on or off, or all of them at once. The notices in the dashboard stay.
* A story that is finished and a story that is abandoned have their own email.

= 1.0.73 =
* Settings > Authors explains better the stories with several authors, the difference between series and collections, and the visible and invisible tags.

= 1.0.72 =
* Settings > Readers explains better the collections, the reading mode, the search inside the chapters and the reports. The limit of votes of visitors is there too.

= 1.0.71 =
* Settings > General has the choices for the whole site: accounts and individual use, the share button, images, stories without new chapters, the menu and the way back to the wizard.
* The stories that the plugin features are the ones with the most activity in the last 30 days. What they had before counts a little, and an author has at most two.
* The settings explain where to choose the menu of the plugin in WordPress, and when the share button only copies the address.

= 1.0.70 =
* Categories is now called Classifications. One page explains each classification, with its number of options, an address and its shortcode, and turns the optional ones on and off.
* Genres and Status open the page where you change them, without a second step.
* Warnings, languages and your own classifications have the same simple list: search, one switch per option, and one Save button.
* Your own classifications have a page with an easier form. Several options can be created at once, and repeated names no longer stop the others.
* Sexual and pornographic content, and the age question, are in Settings > General, with the difference explained.
* Changes to the fandoms are saved without ending in an error page, and the search of the fandoms works.
* The four statuses that the plugin needs can no longer be deleted.

= 1.0.69 =
* Appearance is now in the WordPress Customizer, in the Fictopolis panel, with the page in sight while you change it. Each page has its own section, with its layouts, its column and what it shows.
* The column next to the text works. There are three widget areas: a general one, one for stories and one for chapters. The last two only replace the general one when they have widgets.
* The list of all the stories is a template of the plugin, and has the breadcrumbs.
* Settings has a General tab: what opens first, breadcrumbs, column, featured stories and the Fanfiction menu.
* The welcome title and text are no longer settings. Write your own text on the home page, in the WordPress editor.

= 1.0.68 =
* The cover image of a chapter is saved.
* With "Match all filters" off, the story list shows the stories that match any of the filters. The words of the search and the excluded warnings always count. The age filter also works together with the warnings, and with the option on a story must have all the chosen warnings.
* Chapter page: larger story title, small arrows between chapters, the reading mode is an icon next to the text size, and the likes are next to the stars.
* The order of the story list no longer looks like a field to fill in.

= 1.0.67 =
* Members is one list with everyone who has an account. Each person has a Manage button that explains each action. Filter by role with one tap, search by name or email, and choose several people at once.
* Making someone a moderator or an administrator keeps their other roles on the site.

= 1.0.66 =
* The texts of the emails are in Settings > Emails. The form shows common names, such as "Story title", that go into the text with a tap. The emails have the colors of the site.

= 1.0.65 =
* Make your own layout of the story, chapter and profile pages in the WordPress editor, starting from a copy of the ready-made one. The pieces have common names, in the + button and in a list to copy. The Page Templates tab is gone.

= 1.0.64 =
* Appearance has four tabs: Colors and letters, Layout, Home page and What shows. Each one saves only its own options, and has simpler texts.

= 1.0.63 =
* Settings > Emails shows the emails that did not go out in the last 7 days, and the Home screen tells you about them.
* Settings > Log saves the security events, the emails and the technical data in one file, for those who help you with a problem.

= 1.0.62 =
* Settings > Export and import has two groups, the stories and the settings, with simpler names. A notice says what the copy does not save.

= 1.0.61 =
* The Cache page is gone. "Repair the site" also clears the saved copies of the pages, and the numbers are in Settings > Log.

= 1.0.60 =
* The Home screen tells you when something on the site is not working, with a button to fix it. One short notice replaces the four long ones that WordPress showed.
* "Repair the site", in Settings > Advanced, puts back missing pages and does the daily cleanup.
* The Stats and Status page is gone. Its technical data is in Settings > Log.
* Fixed: saving the addresses changed the titles of the pages back to the original ones.

= 1.0.59 =
* The addresses of the pages are now in Settings > Advanced, with an example of each address that changes while you type. The setup wizard shows the same fields.
* "What opens first" is now in Appearance, with the home page.
* Fixed: a new address for the member profiles or for the dashboard was lost.
* Fixed: the setup wizard ignored the addresses of the chapters and of the login pages.
* Fixed: old links did not lead to the new addresses after you changed the folder.
* The list of active redirects is gone from the screen. Old addresses still lead to the new ones for 3 months.

= 1.0.58 =
* New menu with common names: Home, Stories, Categories, Members, Reports, Appearance, Settings and Help.
* The new Home screen shows the numbers of the site, the reports and messages that wait for an answer, and a button that closes the site for works.
* The General settings are now four tabs: Readers, Authors, Protection and Advanced. Each option has a sentence that explains it, and some have an example.
* You can now let visitors create an account in Settings > Readers.
* The mode and the number of the featured stories are now in Appearance, with the home page.
* The buttons "Manage Taxonomies" and "Run Author Demotion Now" are gone. The daily cleanup already updates the authors.

= 1.0.57 =
* Taxonomies > General lets you allow sexual and pornographic content. Before, only the setup wizard did, and the link in the list of warnings led to a page without the option.
* The Custom CSS page is gone, because it saved the text and never used it. Use the Additional CSS of WordPress.
* The filter by number of stories, in Users, finds people on every page of the list. "0 Stories" showed everyone.
* On a phone, no button or box is cut off in Layout, Email Templates, Global Users, Taxonomies and Warnings.
* The explanation of the email templates shows a real example of a variable.

= 1.0.56 =
* The role "Fanfiction Admin" is now called "Fictopolis Admin". It opens every screen of the plugin, including Settings, Layout, Taxonomies and Documentation. Before, only WordPress administrators could.
* A Fictopolis Admin no longer has the rights of a WordPress editor over pages, posts, media and categories. Existing sites change by themselves.
* Only WordPress administrators can run the setup wizard again or delete all the data of the plugin.

= 1.0.55 =
* The usage statistics, if you allow them, also say the name of the plugin, because the same server receives those of other plugins of the author.

= 1.0.54 =
* The buttons of a chapter keep working after it is marked as read by itself. A script stopped with an error.
* A prologue or chapter without a title has a name in the browser tab.
* The first comment of a reader shows at once. WordPress held it for approval, without telling the reader.
* The plugin now needs WordPress 6.1 or later. Before, it could stop with an error on older versions, when exporting or when choosing a menu.
* No errors left in Plugin Check, the tool that WordPress.org uses to review plugins.

= 1.0.53 =
* 42 shortcodes that repeated others, only printed an address or did not work were removed. The 73 that remain are listed in Documentation.
* On a profile page, every author shortcode shows the numbers and stories of that member. Several were empty, and [fic-author-stats] could show the numbers of someone else.
* The numbers and the list of stories of an author change as soon as something is published or deleted.
* The number of chapters that visitors see no longer includes drafts.
* The comment shortcodes show nothing on the wrong page, instead of an error message.
* The help in Page Templates and Taxonomies only names shortcodes that exist.

= 1.0.52 =
* Moderators manage the stories, comments and users of the archive only. They no longer have the rights of a WordPress editor over pages, posts, media and categories. Existing sites change by themselves.
* Only administrators can delete the stories and chapters of other people, or change the author of a story. Moderators block or hide them.
* Only administrators can appoint moderators. Moderators can no longer suspend the editors of the site, or lift the suspension of another moderator or an administrator.
* The buttons to block, unblock and feature on the pages of the site work for moderators. They did nothing before.
* The list of reports opens on the pending ones, and its filters and suggested block reason work in every language.
* Conversations with authors stay in the list until a moderator closes them.
* The moderation log also shows deleted stories and chapters, changes of author, unblocked comments and closed chats.
* The links in the moderation screens open the pages of the site instead of screens that moderators cannot use.
* A suspended user gets all previous roles back. A story that changes author takes its chapters with it.
* Authors can search fandoms and original stories in the story form.

= 1.0.51 =
* New individual use, for a site where only its owner publishes. The setup wizard asks who publishes on the site, and the general settings have the same choice with an explanation.
* Individual use closes registrations and hides co-authors, invitations to series, content reports, the Moderation and Users screens, the list of members and the links to log in and register. Comments and votes start turned off, and can be turned on. Nothing is deleted, and the community features come back when it is turned off.

= 1.0.50 =
* Readers and authors never need the WordPress admin. If they open it, they go to their dashboard, and the WordPress toolbar no longer shows for them. Moderators, administrators and people with another role, such as editor, keep both.
* The link in the registration and lost password emails opens a page of the site to choose the password, instead of the WordPress screen.
* "Log In" opens the login page of the site everywhere, and then goes back to the page where the reader was.
* The password can be changed in Edit Profile, and the dashboard has a "Log Out" button.
* The setup wizard asks whether visitors can create an account. Before, registration stayed closed until an administrator opened it in the WordPress settings.
* Suspended users can write to the moderators again.

= 1.0.49 =
* Large exports work on small servers. The file is made in many short requests, with a progress bar, instead of a single long one.
* An import adapts to the time that the server gives to each request, and continues inside a story, so a story with many images or chapters no longer stops it.
* An import checks the free disk space before it sends the file.
* An image that is too large for the memory of the server is left out, and the rest of the import continues.
* Exports are split into files of 100 MB, unless you choose another size.
* Imports with many chapters or accounts are much faster.

= 1.0.48 =
* An export can be split into several files of a size you choose, in the settings and in the dashboard of each author.
* Files larger than the upload limit of the server can be imported. They are sent in small pieces, with a progress bar, and the import continues by itself until it ends.
* The files of a split export are imported together, and the plugin says which ones are missing.
* Images larger than the upload limit of the server are no longer lost when the content of a site is imported.

= 1.0.47 =
* The RSS feeds, the members page and the dashboard keep working after the plugin is deactivated and activated again.

= 1.0.46 =
* The plugin is now called Fictopolis – Fanfiction Archive. All its internal names changed too, so it does not use the data of a site that had Fanfiction Manager, and it does not import files exported by it.

= 1.0.45 =
* New translations: Spanish, Brazilian Portuguese, Indonesian, Filipino, Japanese, Simplified Chinese and Russian. European Portuguese and French are complete.
* Every text of the plugin can be translated. Sentences are no longer built from pieces, so each language can use its own word order.
* On a new site, the default genres, statuses and warnings are created in the language of the site. Sites that already exist keep their names.
* Spanish, French and Portuguese variants without their own translation, such as Spanish (Mexico), use the closest one instead of English.
* Words are counted correctly in Russian, and in Japanese and Chinese each character counts as one.
* The color of a story status in the lists no longer depends on its name.

= 1.0.44 =
* The setup wizard no longer says that continuing accepts statistics. The plugin never sent any.
* An optional box, off by default, can let the site send usage statistics and fatal errors of the plugin to its author.

= 1.0.43 =
* New look for the error and maintenance pages, with a drawn cover in the style of the plugin. The error page also has a search box and the stories updated last.
* The messages for visitors who need to log in, for closed registrations and for chapters that are not public have the same look.

= 1.0.42 =
* The maintenance mode now closes the fanfiction pages. Before, the setting did nothing. Administrators keep their access and the login page stays open.
* The error and maintenance pages are no longer empty in block themes.
* A story, chapter or member that does not exist shows the error page of the plugin, with a link to the main page.
* In classic themes, the login, registration and password pages have a title, and the content width of the settings also applies.
* The buttons of the story cards no longer take the look of the buttons of the theme.
* The registration page keeps the message that registrations are closed.
* Smaller corrections to the layouts on phones and in several themes.

= 1.0.41 =
* The plugin can be activated on a new site again. Versions 1.0.39 and 1.0.40 stopped with a critical error.

= 1.0.40 =
* The Fanfiction menu has a new order, with the submenus Browse and Dashboard, and a link to register.
* The menu follows the settings and the addresses of the site, and keeps the changes that you make to it.
* The logout link in the menu no longer asks for confirmation.
* The menu works the same way in block themes.
* In the setup wizard and in the layout settings, you can add Fanfiction to a menu that the site already has.
* The error, maintenance and password pages no longer show in the automatic page lists of the themes.

= 1.0.39 =
* Ready-made layouts for the story page, the chapter page and the story lists, on computers and on phones. Choose them in Layout. A template that you changed stays as the custom layout.
* Stories without a cover get a drawn one, which is always the same for each story.
* The page templates open as text only, because the visual editor removed parts of them.

= 1.0.37 =
* The setup wizard finishes on slow servers and in WordPress Playground, and says what it is doing.
* Fixed the addresses of the stories after a setup without a base slug.
* The buttons to go forward in the setup wizard are always on the right.

= 1.0.36 =
* Tags keep accents and letters of any language.
* Fixed the average rating on the story page, which changed to 0.0 after the page loaded.

= 1.0.35 =
* Scripts and styles load only on the pages that use them.
* Fixed the buttons to edit and delete comments, and the notifications and follows in the dashboard.
* Fixed the button labels in the story and chapter forms, and the deletion of languages.
* Fixed redirects from old addresses.
* Better protection of the data that members send.
* Removed code that nothing used.
