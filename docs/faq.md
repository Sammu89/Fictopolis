![Fictopolis: a home for fanfiction, on your own WordPress site](../.wordpress-org/banner-1544x500.png)

# Frequently asked questions

Everything that Fictopolis does, from the first steps to the hooks for developers. The first two parts are for everyone. The third is for the people who run a site, and the last one has the technical details.

"Settings", "Members" and the other names of screens are in the Fictopolis menu of the WordPress admin area, unless the answer says otherwise. The numbers are the ones of a new site, and most of them can be changed.

**Part 1: The basics**

- [What it is](#what-it-is)
- [Installation](#installation)
- [Roles](#roles)

**Part 2: Reading and writing**

- [For readers](#for-readers)
- [For authors](#for-authors)

**Part 3: Running the site**

- [Home page, menu and appearance](#home-page-menu-and-appearance)
- [Accounts and roles](#accounts-and-roles)
- [Classifications](#classifications)
- [Comments, votes and robots](#comments-votes-and-robots)
- [Moderation](#moderation)
- [Emails and notices](#emails-and-notices)

**Part 4: Advanced**

- [Addresses and search engines](#addresses-and-search-engines)
- [Search](#search)
- [Export and import](#export-and-import)
- [Privacy and data](#privacy-and-data)
- [Images and server](#images-and-server)
- [Making it yours](#making-it-yours)

## Part 1: The basics

### What it is

#### What is Fictopolis?

A WordPress plugin that turns a site into an archive of stories. Authors write and publish stories in chapters, and readers search, follow, rate, comment and collect them. All of this happens on the pages of the site. Only moderators and administrators use the WordPress admin area.

#### Is it only for fanfiction?

No. An author can mark a story as an original work, and you can turn the fandoms off if your site only has original stories.

#### Can I use it for a site where only I publish?

Yes. In Settings > General, choose "Only me" for who can have an account. [Individual use](#what-does-only-me-change) explains what changes.

#### What does it cost?

Nothing. It is free software under the GPL, version 2 or later. There is no paid version and there are no ads. The only external service it can use, Google reCAPTCHA, has a free tier and is off until you add your keys.

#### In which languages does it work?

English, Spanish, French, European Portuguese, Brazilian Portuguese, Indonesian, Filipino, Japanese, Simplified Chinese and Russian. The plugin follows the language of WordPress. [Corrections and new languages](https://github.com/Sammu89/fictopolis/issues) are welcome.

This is the language of the buttons and texts. Stories can be in any of the languages that you turn on, see [languages](#can-stories-be-in-different-languages).

### Installation

#### What do I need?

- WordPress 6.1 or later.
- PHP 7.4 or later.
- A permalink structure other than "Plain". If your site uses "Plain", the plugin shows a button that changes it.
- A server that can send emails, for new accounts, passwords and notices.

#### How do I install it?

1. Install and activate the plugin in the Plugins screen of WordPress.
2. Follow the setup wizard. Only a WordPress administrator can run it.
3. Add the plugin to the menu of your site, in Settings > General > Menu, if you did not do it in the wizard.

#### What does the setup wizard ask?

- What opens first, whether to add the plugin to a menu, and who can have an account.
- Whether to send usage statistics. The box starts unticked.
- The addresses of the pages.
- Which people are moderators and administrators of the plugin.
- Which classifications to use, and whether to allow co-authors, licenses and dislikes.
- Whether to create three example stories.

Then it creates the pages. You can change all of these choices later in the settings.

#### Does it work with my theme?

The plugin shows its pages between the header and the footer of your theme, both in classic themes and in block themes. The pages have their own colors, fonts and corners, which you change in [Appearance](#how-do-i-change-the-colors-and-the-fonts). For the font and the background, you can also choose "Same as the theme".

#### Does it slow down the rest of my site?

Its scripts and styles load on its own pages, and on the pages where you place one of its shortcodes or widgets. The heavier work, such as cleaning old data, runs once a day at a time that you choose.

### Roles

#### Who can do what?

| Person | What they can do |
|---|---|
| Visitor | Read, search and subscribe by email. Comment, like, rate and report only if you allow it and use reCAPTCHA. |
| Reader | Everything above, plus follow, choose favorites, make collections, and have a profile, a dashboard and a reading history. |
| Author | Everything a reader does, plus write and publish their own stories and series. |
| Moderator | Everything an author does, plus answer reports, edit, hide, block and feature stories, and suspend people. |
| Fictopolis Admin | Everything a moderator does, plus change the settings, classifications and appearance of the plugin, delete the stories of others and change their author. |
| WordPress administrator | Everything above, plus run the setup wizard and delete all the data. |

#### What is the difference between a reader and an author?

An author can write. Who registers on the page of the plugin is a reader, unless the administrator turns on "Allow new users to write" in Fictopolis > Settings > General; then they are authors at once. The accounts that already existed in your WordPress are readers until an administrator uses "Promote to author" in Members.

Nobody gains or loses the role by itself. The public list of authors only shows people with a visible story.

#### Do authors and readers need the WordPress admin area?

No. They register, log in, reset the password, write, read and manage their account on the pages of the site. If they open the admin area, they go to their dashboard, and the WordPress toolbar does not show for them. People who also have another role on the site, such as editor, keep both.

## Part 2: Reading and writing

### For readers

#### Do I need an account to read?

No. Without an account you can read, search, use the reading mode and receive new chapters by email. The browser remembers which chapters you read. When you log in, that goes to your account.

#### How do I find a story?

The list of stories has a search that looks at titles, summaries, authors, tags and names of chapters. The advanced search has filters:

- genre, status, fandom and language;
- age rating;
- warnings to include, and warnings to exclude;
- the classifications that the site created.

"Match all filters" chooses between stories that match every filter and stories that match any of them. The words that you search for and the warnings that you exclude always count.

You can order the results by title, update, publication, likes, comments, views, rating or followers.

#### What is the difference between Follow, Favorite, Like and Rating?

| Button | For | What it does |
|---|---|---|
| Follow | Stories, series and authors | You receive notices about new chapters, new stories and changes of status. |
| Favorite | Chapters | Keeps the chapter in your favorites, and tells you when its text changes. |
| Like | Chapters | Tells the author that you liked it. The likes of a story are the sum of its chapters. |
| Rating | Chapters | From half a star to five stars. The story shows the average. |

#### How do I follow a story without an account?

The button is called "Subscribe" and asks for your email address. The site sends you a link, and the emails start only after you open it. Every email has a link to unsubscribe.

#### How does the site know where I stopped reading?

Fictopolis keeps the paragraph where you stopped, and takes you back to it when you open the chapter again. With an account, this works on all your devices.

A chapter counts as read after the page is open and in sight for about half of the time that it takes to read it, between 20 seconds and 8 minutes. You can also mark it as read or unread with a button. With an account, the dashboard and the home page offer to continue the story from there.

#### What is the reading mode?

A button on each chapter that hides the menus, the sidebar and the comments. The title, the text and the links between chapters stay. It can be light or dark, and follows your device until you choose. You also choose the width of the column. Leave it with the × button or with the Escape key.

#### Can I change the letters?

Yes. The "Aa" button of each chapter changes the size and the font of the text, and the space between lines and between paragraphs. The browser remembers your choice.

#### Can the site read a chapter to me?

Yes, with the button of the loudspeaker. It starts at the paragraph in front of you, and you can pause, jump between paragraphs and change the speed. The voice is the one of your browser or device, so it is not the same everywhere, and some devices have no voice for some languages. Browsers without a voice do not show the button.

#### What is a collection?

A list of stories that you like, by any author, such as "To read on holiday". It can be public or private, with or without a reading order. Any account can create collections, and has 20 collections of 100 stories at most. An administrator can change these limits, or remove them.

#### What is in my dashboard?

- **Reading:** where you stopped, new chapters of what you follow, collections, how much you read, and all that you follow.
- **My stories:** your stories, series, invitations, and who follows you or your stories. Only for people who can write.
- **Notifications:** notices, and conversations with the moderators.
- **Account:** profile, which notices you want by email and on the site, and the export of your stories.

#### Can other people see what I read?

Other members and visitors cannot. Your reading history is a tab of your profile that only you see. The stories that you follow and your favorite chapters are private too, unless you choose "Show my favorites on my profile" in Edit Profile. One exception: the authors see in their dashboard who follows them and their stories.

The owner of a site has access to its database, as on any site.

#### Can I edit or delete a comment?

You can edit and delete your own comments for 30 minutes. After that, only a moderator can.

#### Can I use a feed reader?

Yes. `/feed/fictopolis/` has the newest chapters of the whole site, and the address of a story followed by `feed/fictopolis/` has the chapters of that story. The site can turn this off.

#### How do I delete my account?

Ask the administrator of the site. There is no button for it on the pages of the plugin.

### For authors

#### How do I publish a story?

1. Create the story: title, introduction, at least one genre and a status. Save it. Only you see it.
2. Add a chapter and choose "Publish".

The story becomes visible together with its first chapter. A story without visible chapters is always hidden.

#### Which kinds of chapters are there?

Prologue, numbered chapters and epilogue. A story has one prologue and one epilogue at most, and both are optional. Each chapter can have a title, a cover and author's notes before or after the text. You can change the order of the chapters later. This changes their numbers and their addresses.

#### Can I schedule a chapter?

Yes. Choose a future date and time in the chapter form. Followers receive the notice when the chapter becomes visible, not when you schedule it. If it is the first chapter, the story becomes visible at the same time.

#### What can I use in the text of a chapter?

Bold, italic, underline, lists, quotes, and undo and redo. The editor has no button for images. Pictures go in the cover of the story and of each chapter.

#### Can I hide a story again?

Yes. You can hide and show your stories and chapters whenever you want. If you hide the last visible chapter, the story is hidden too.

Deleting is different: it is permanent, there is no trash, and the chapters go with the story.

#### How do I make a cover?

There are three ways:

- **An image**, from an address on the internet, or from your device if the site allows uploads.
- **A drawing.** Choose a background, change its shapes and colors, and drag up to five figures. The site does not store an image, so this works even without uploads.
- **Nothing.** The story shows a plain cover with its title.

#### What are the statuses of a story?

Ongoing, Finished, On Hiatus and Abandoned. You choose the status, but the plugin also changes it by itself:

- An ongoing story without updates for 4 months becomes On Hiatus.
- A story on hiatus becomes Abandoned 10 months after its last update.
- When you publish a new chapter, the story is ongoing again.

The administrator can change these periods, rename the statuses and add others.

#### Why did the date of my story not change when I corrected a word?

The date only changes with a new chapter, or when about 10% of the text changes. This way, nobody goes back to the top of the list by correcting a comma. In chapters of more than about 5,000 characters, the plugin compares the length of the text, so a long chapter rewritten with the same length does not count.

#### How do I write with other people?

Invite up to 5 co-authors in the story form. An administrator can change this limit, or remove it, in Settings > Authors. An invited person can preview the story, and can accept or refuse. After they accept, they can edit the story and its chapters, and invite or remove other co-authors. The story still belongs to its author, who cannot be removed.

The site must have "Write with other people" on, in Settings > Authors.

#### What is a series?

Different stories that are read in a certain order, such as a trilogy. The page of each story shows its place in the series, with links to the previous and the next one. You can invite stories by other authors, and they enter only if the author accepts. Readers can follow a series.

#### What is the difference between a fandom, a series and a collection?

| | Fandom | Series | Collection |
|---|---|---|---|
| What it is | The book, film or game that the story comes from | Stories that are read in order | Any list of stories |
| Who creates it | Administrators | Authors | Anyone with an account |
| Story by another author | Does not apply | Enters if that author accepts | Enters at once, and that author can take it out |
| Who sees it | Everyone | Everyone | Everyone, or only its owner and the moderators |

#### Can I keep my stories out of other people's collections?

Yes. In Edit Profile you can refuse this for all your stories. You can also take a single story out of a collection, on the page of the story, and it cannot be added to that collection again.

#### How do I link the translations of a story?

Publish each version as a story of its own, with its language, and link them in "Linked Translations", in the story form. Readers can then change the language on the page of the story and of the chapter. Genres, fandoms and warnings stay the same in all versions. You can only link your own stories, one for each language.

#### What are visible and invisible tags?

Visible tags show on the page of the story. Invisible tags are not shown to readers but help the search. A story about magic can have the visible tag "magic" and the invisible tag "magic wand". A story has at most 5 visible and 10 invisible tags. An administrator can change these limits, or remove them, in Settings > Authors.

#### Can I choose a license for my story?

If the site has this option on: All Rights Reserved, one of the six Creative Commons licenses, or Public Domain. The form asks simple questions, such as "Allow commercial use?", and finds the right license. It covers your text, not the characters or the world of the original work.

#### Can I close the comments?

Yes, for a whole story or for a single chapter.

#### Can I take my stories to another site?

Yes, if the other site also uses Fictopolis. In your dashboard, Account > Take your stories with you, export a file and import it on the other site. The stories arrive hidden, so that you can check them. The file does not have the comments, votes and views.

If a site does not have a genre, fandom or warning of your story, the import tells you.

#### What happens if a moderator blocks my story?

Readers stop seeing it. You see the reason and can correct the story, ask for a new review, and write to the moderators. The moderator sees exactly what you changed, and unblocks the story or asks for more corrections.

## Part 3: Running the site

### Home page, menu and appearance

#### What can open first on my site?

In Settings > General you can choose:

- the home page of Fictopolis, made of blocks;
- the list of all the stories;
- a page that you already have;
- the posts of WordPress, for a site that is mostly a blog.

At first, the plugin lives under a main address, `/fanfiction/`, and the front page of your site stays as it is. To open the stories as soon as someone enters the site, turn off the main address in Settings > URLs and names.

#### What can the home page show?

A welcome with the name of the person, featured stories, continue reading, a search, recent updates, a button to all the stories, the most followed stories, popular fandoms, and an invitation to create an account. You choose the blocks and their order. To use them in a page of your own, write `[fictopolis-home]` in it.

#### How do I add the plugin to my menu?

In Settings > General > Menu, choose one of your menus and click "Add to the menu". The links show and hide by themselves: "Login", for example, is only for people who are not logged in.

#### How do I change the colors and the fonts?

In Fictopolis > Appearance, which opens the WordPress Customizer with your site in sight. You can change:

- the main color, the background, the font and the corners;
- the width of the pages;
- the layout of the pages and of the lists, on computers and on phones;
- what each page shows, such as views, ratings or fandoms;
- the blocks and the welcome texts of the home page.

Visitors only see the changes after you publish them. The fonts come from your own server, not from Google.

#### How do I choose the featured stories?

In Settings > General there are three ways: people choose, the plugin chooses, or both. The plugin looks at comments, ratings, likes, followers and views, above all those of the last 30 days, and takes at most two stories by the same author.

#### Which widgets are there?

Reader panel, my readings, my stories, top stories, recent stories, recently rated stories, featured stories, more by this author, similar stories and chapters (the list of chapters of a story).

There are three sidebars: a general one, one for stories and one for chapters. Chapters start without a sidebar, and you can turn it on in Appearance. A sidebar without widgets does not show. On phones, it goes below the text.

#### Can I close the site while I work on it?

Yes, with "Close the site for works" in Fictopolis > Home. The pages of the plugin show a notice, and only administrators can enter. The other pages of your site stay open.

### Accounts and roles

#### Who can have an account?

You choose in Settings > General:

- **Anyone:** visitors can register. They can write at once only if "Allow new users to write" is on; it starts off.
- **Only people I add:** there is no registration. You create the accounts in WordPress, and choose who writes in Members.
- **Only me:** for a personal site.

#### What does "Only me" change?

It closes the registrations and hides the co-authors, the invitations to series, the reports, the list of members, and the links to log in and register. Comments, likes and ratings start turned off, and you can turn them on. Nothing is deleted, and everything comes back if you change your mind.

#### How do people register?

They choose a username and give an email address. The site sends them a link to choose the password, so nobody enters with the address of someone else. With reCAPTCHA keys, the form also asks for that check.

#### How do I choose moderators?

In the setup wizard, or in Fictopolis > Members. Only administrators can do it. The person keeps the other roles that they have in WordPress.

#### What can a moderator not do?

A moderator cannot delete the stories of others, change the author of a story, open the settings, appoint moderators, or suspend someone of the same or a higher rank. The role gives no access to the posts, pages and media of your site.

### Classifications

#### How are the stories organized?

| Classification | Required | How many | You can |
|---|---|---|---|
| Genre | Yes | Several | Change the names, add others |
| Status | Yes | One | Change the names, add others |
| Warnings and age rating | No | Up to 10 | Turn off, add and change |
| Fandoms | No | Up to 5, or what the site sets | Turn off, add and change |
| Language | No | One | Turn off, choose which ones |
| Your own | No | One or several, you choose | Create as many as you need |

They are all in Fictopolis > Classifications.

#### Does it come with a list of fandoms?

Yes, with about 3,500 names, in anime and manga, books, cartoons and comics, and films and series. Only administrators can add, rename or delete fandoms. Authors choose from the list.

#### How do I create my own classification?

Click "New classification". For example, "Couples" with the options "Romeo and Juliet" and "Elizabeth and Darcy". You choose whether authors pick one option or several, how the options look in the form, and whether readers see it. It then shows on the page of the story and in the search filters.

#### Can stories be in different languages?

Yes. The plugin has a list of more than 80 languages, and you choose the ones that your site accepts. Authors can also [link the translations](#how-do-i-link-the-translations-of-a-story) of the same story.

#### How do the warnings and the age rating work?

The author chooses the warnings of the story, and each warning has an age. The age of the story is the highest one: with one warning for 13 and another for 16, the story is 16+. A story without warnings is PG. You can change the name and the age of each warning, turn it off or add others.

#### Can I refuse adult content?

Yes, in Settings > General. There is one switch for sexual content and another for pornographic content. When a switch is off, authors cannot choose those warnings. The plugin does not read the texts, so moderators still have to look at stories without the right warning.

#### Can the site ask for the age of the reader?

Yes. A window asks readers to confirm their age before they open a story above the age that you choose, up to 18. It is a question, not a check of identity. Your country may require more than this.

### Comments, votes and robots

#### How do the comments work?

They are normal WordPress comments, on stories and on chapters, with replies up to four levels. They show at once. The words that you block in Settings > Discussion of WordPress count here too, and moderators approve or refuse the held comments in Reports > Comments. Plugins against spam that work with WordPress comments also see them.

#### Can visitors without an account comment, like, rate and report?

Only with reCAPTCHA keys. Without them, these actions need an account. With them:

- comments and reports of visitors each have their own switch;
- for likes and ratings, visitors confirm once a day that they are not a robot;
- at most 3 different visitors can vote on the same chapter each day from one internet connection. You can change this number.

#### How do I turn on reCAPTCHA?

Get two free keys from Google and paste them in Settings > reCAPTCHA. Choose the same type that you chose at Google: version 2, checkbox or invisible. Google then receives data about the browser of your visitors, so mention it in your privacy policy.

#### How are the views counted?

Only chapters count, and the views of a story are the sum of its chapters. Each browser counts once for each chapter. The visits of the author and of the co-authors, when logged in, do not count.

### Moderation

#### What can people report?

Stories, chapters, collections and comments. The reasons are spam, harassment, inappropriate content, copyright, wrong rating or warning, and other. The author never knows who sent the report. The same person can report again only after the content changes.

#### What can I do with a report?

- **Block:** readers stop seeing the content. The author gets the reason and can correct it.
- **Ignore:** the reports close and the content stays.
- **Write to the author:** to ask for a change without blocking anything.
- **Remove the reports** from the list, without changing the content.

You can also stop someone from sending reports, or messages to the moderators.

#### What is the difference between hiding, blocking and suspending?

| | Hide | Block | Suspend |
|---|---|---|---|
| For | A story or chapter | A story, chapter or comment | A person |
| Readers see it | No | No | They see none of the stories of that person |
| Can the author undo it? | Yes | No, but they can correct a story or chapter and ask for a review | No, but they can write to the moderators |

A suspended person can still log in and export their stories. When the suspension ends, the previous roles and the stories come back.

#### Is there a record of what moderators do?

Yes, in Reports > Log: blocks, suspensions, decisions about messages, deleted stories and changes of author.

### Emails and notices

#### Which emails does the plugin send?

About new comments and replies, new chapters, changed chapters, new stories, stories that enter a series, and changes of status. It also sends the emails for new accounts, passwords and confirmation of addresses.

In Settings > Emails you turn each notice on or off, change its text, see how it looks and send yourself a test. Each person can also choose in their dashboard which ones they want.

#### The emails do not arrive. What do I do?

Settings > Emails shows the ones that failed in the last 7 days. The plugin sends its emails through WordPress, so if WordPress cannot send emails, the plugin cannot either. Ask your hosting company, or install a plugin that sends email through SMTP. Emails that WordPress says it sent but do not arrive are usually in the spam folder.

#### Why do some emails take time?

Emails to many followers leave in groups of 50, so that small servers can cope. They depend on the scheduled tasks of WordPress, see [WP-Cron](#which-tasks-run-by-themselves).

## Part 4: Advanced

### Addresses and search engines

#### Can I change the addresses of the pages?

Yes, in Settings > URLs and names, for example to have them in your language. You can change the words for the stories, chapters, series, collections, dashboard, profiles and login, among others. The old addresses lead to the new ones for 3 months.

An address with the first settings looks like this:

`https://example.com/fanfiction/stories/my-story/chapter-1/`

#### What does it do for search engines and social networks?

Stories and chapters have a description, a canonical address, structured data (JSON-LD), and Open Graph and Twitter tags with the cover. Visible content is in the sitemap of WordPress, and hidden content is not.

The plugin does not turn these tags off when you use an SEO plugin. If the page has them twice, set the SEO plugin to ignore the stories and chapters.

#### Can I use the buttons of my sharing plugin?

Yes, in Settings > General > Share. The plugin finds AddToAny, Sassy Social Share, Super Socializer, ShareThis, Simple Share Buttons Adder, Hubbub, Social Warfare, Shared Counts and Simple Social Buttons. For another one, paste its shortcode, with `{url}` and `{title}` where the address and the title go. The buttons of Jetpack also work, when they are on for the chapters in Jetpack.

### Search

#### Can the search look inside the text of the chapters?

Yes, with "Search inside the chapters" in Settings > Readers. It is off at first, because it keeps a second copy of the text in the database, about 30 MB for each 1,000 chapters, and can be slow on small servers. The plugin prepares it in the background, and the settings show the progress.

It finds whole words with three letters or more, in the same chapter, with or without accents. It does not find parts of words, and does not work with languages that have no spaces between words, such as Japanese and Chinese.

### Export and import

#### How do I move the whole archive to another site?

1. On the old site, in Settings > Export and import, export the stories and the settings.
2. On the new site, install the plugin and finish the setup wizard.
3. Import the settings, and then the stories.

"See first what will be imported" shows what the file has, without changing anything.

#### What is in the export of the stories?

All the stories or the ones you choose, hidden ones too, with chapters, images, classifications, series, translations, comments, votes and views, and the accounts of the authors. The accounts of the readers are optional.

It never has passwords, IP addresses, reports or blocks. It does have email addresses, so keep the file in a safe place.

#### What happens to the accounts?

The import recognizes people by their email address. People without an account on the new site get one, without any email, and choose a password with "Lost your password?".

#### What if I import the same file twice?

The stories that are already there stay as they are, and are not repeated.

#### My server has low limits. Can I still move a big archive?

Yes, this was made for small servers:

- Exports and imports work in short steps of about 20 seconds, and continue by themselves while the page is open.
- A large export is split into files of 50 MB. You can choose another size.
- To import, choose all the files at once. The browser sends them in small pieces, below the upload limit of the server.
- An import that stops continues from the same place when you import the same files again.

The server needs the PHP extension "zip" and enough free disk space. An author can import up to 512 MB, and make 10 exports and 10 imports in an hour.

#### Is the export a full backup?

No. It has the stories and the settings of Fictopolis only, not the theme, your own pages, the other plugins or the passwords. For a full backup, use your hosting company or a backup plugin.

### Privacy and data

#### Which data does the plugin store?

What people write, and what they do on the site: follows, likes, ratings, chapters read, email subscriptions, reports and messages with moderators. A report also stores the IP address. For visitors, likes and ratings use a random number that the browser keeps. The plugin suggests a text for your privacy policy in Settings > Privacy of WordPress.

#### Does it help with requests about personal data?

Yes. The tools of WordPress to export and erase personal data include the data of the plugin. After an erasure, likes, ratings and views stay as anonymous numbers.

#### What happens to the stories when I delete an account?

WordPress asks. With "Delete all content", the stories that belong only to that person are deleted, and a story with a co-author passes to the co-author. With "Attribute all content to", everything goes to the person that you choose.

#### Does the plugin send data about my site?

Only if an administrator ticks the box for usage statistics. The [privacy policy of the statistics](statistics-privacy.md) lists what goes in them and how to erase it. They never have texts of stories, names or email addresses.

#### What happens if I delete the plugin?

The stories stay in the database, and come back if you install it again. To erase everything, use "Delete everything" in Settings > Advanced before you delete the plugin. There is no way back, and the accounts stay.

### Images and server

#### Can people upload images?

Only if you turn on "Keep images on this site" in Settings > General. You choose the maximum size, 1 MB at first. JPG, PNG, GIF and WebP work. When the server can, the plugin makes the images smaller, up to 1024 pixels, and turns them into WebP. Without this option, people can give the address of an image on another site, or draw a cover.

#### Which tasks run by themselves?

Once a day, at the time you choose in Settings > Advanced (3:00 at first), the plugin:

- updates the stories without new chapters;
- chooses the featured stories, if you let it;
- deletes images that were uploaded in its forms and that nothing uses;
- cleans old notices and old data of anonymous votes.

Emails and scheduled chapters use the same system, WP-Cron, which only works when someone visits the site. On a site with few visits, ask your hosting company for a real cron job that calls `wp-cron.php`.

#### A page does not open or shows old information. What do I do?

1. Open Fictopolis > Home. If something is wrong, it says so and has a button to fix it.
2. Click "Repair" in Settings > Advanced. It clears the saved copies and puts back missing pages. Your stories do not change.
3. If it continues, [open an issue](https://github.com/Sammu89/fictopolis/issues). In Settings > Log there is a file with technical information. It has names of accounts, so do not publish it.

### Making it yours

#### Can I make my own page layouts?

Yes, for the story, the chapter and the profile. In Appearance, choose "Make my own layout". The WordPress editor opens with a copy of the ready-made layout, and you add, move and remove pieces with the + button.

#### Can I use parts of the plugin in other pages?

Yes. The + button of the block editor finds the pieces by their common name. You can also write the shortcodes, for example:

| Shortcode | What it shows |
|---|---|
| `[fictopolis-home]` | The blocks of the home page |
| `[fictopolis-search-bar]` and `[fictopolis-search-results]` | The search and its results |
| `[fictopolis-most-followed-stories]` | The most followed stories |
| `[fictopolis-top-rated-stories]` | The stories with the best ratings |
| `[fictopolis-reading-history]` | The last chapters that the person read |

The names start with `fictopolis-story-`, `fictopolis-chapter-` or `fictopolis-author-` when they need a story, a chapter or an author. The full list is in Fictopolis > Help and in [shortcodes.md](backend/shortcodes.md).

#### Can I add my own CSS?

Yes, in Additional CSS, in the WordPress Customizer. The classes of the plugin start with `fictop-`.

#### Can my theme replace the page template?

Yes. Copy `templates/fictopolis-page-template.php` to a folder called `fictopolis` in your child theme and change it there. This is the frame around the content of the pages. For the content, use your own layouts.

#### Are there hooks for developers?

Yes. Some of the most useful:

| Hook | Type | When or what |
|---|---|---|
| `fictop_content_reported` | Action | Someone reported content |
| `fictop_story_blocked`, `fictop_story_unblocked` | Action | A story was blocked or unblocked |
| `fictop_chapter_blocked`, `fictop_chapter_unblocked` | Action | The same, for a chapter |
| `fictop_user_banned`, `fictop_user_unbanned` | Action | A person was suspended, or came back |
| `fictop_notification_created` | Action | A notice was created |
| `fictop_share_buttons` | Filter | HTML of the share buttons |
| `fictop_action_buttons_actions` | Filter | Buttons of a story, chapter or profile |
| `fictop_read_tracking_config` | Filter | When a chapter counts as read |
| `fictop_seo_description`, `fictop_seo_structured_data` | Filter | Data for search engines |
| `fictop_client_ip` | Filter | IP address of the visitor, for sites behind a proxy |
| `fictop_transfer_seconds` | Filter | Length of each step of an export or import |

The stories are the post type `fictopolis_story`, and the chapters are `fictopolis_chapter`, with the story as their parent.

#### Where do I ask a question or report a bug?

On [GitHub](https://github.com/Sammu89/fictopolis/issues). You need an account there, and everyone can read what you write.
