![Fictopolis: a home for fanfiction, on your own WordPress site](.wordpress-org/banner-1544x500.png)

**[Support Fictopolis on Patreon](https://www.patreon.com/c/sammu89)**

# Fictopolis – Fanfiction Archive

**Run your own fanfiction archive on WordPress, with authors, readers and moderators, and every feature free.**

Fictopolis turns a WordPress site into a complete community for stories. Authors write and publish, readers follow and collect, and moderators keep order. Authors and readers register, log in, write and read on the pages of your site, and never have to open the WordPress admin area.

![The home page of an archive, with featured stories, search and the latest updates](.wordpress-org/screenshot-1.jpg)

[See the screenshots](#screenshots) · [Install it](#install) · [Read the FAQ](docs/faq.md)

## Why Fictopolis

- **It is made for a community.** Any number of authors can publish on the same site, each with a profile, a dashboard, followers and co-authors.
- **It speaks fanfiction.** About 3,500 fandoms are included, with genres, content warnings, age ratings, series, and links between translations. You can also create your own classifications, such as "Couples".
- **Readers find what they want, and avoid what they don't.** They can filter by fandom, genre, status, language, age and warnings, and exclude the warnings they prefer not to see.
- **Moderation is included.** Reports are grouped by story. A blocked author sees the reason, corrects the text and asks for a new review, and the moderator sees exactly what changed.
- **The stories stay yours.** They live in your own WordPress. You can move the whole archive to another site, even on a small server, and authors can take their own stories with them.
- **Everything is free.** There is no paid version, there are no ads, and no feature is locked.

## What it does

**For authors**

- Stories with chapters, a prologue and an epilogue, and chapters that publish themselves on the date you choose.
- A cover maker with 24 backgrounds and 36 figures, for authors who have no image.
- Up to five co-authors in each story, and series that can include stories by other authors.
- A dashboard with views, invitations, notices and conversations with the moderators.
- Creative Commons licenses, tags, author's notes, and export of their own stories.

**For readers**

- "Continue reading" from the paragraph where they stopped, with a private reading history.
- Reading mode, light or dark, with the text size, width, font and spacing of their choice.
- Chapters read aloud by the voice of the browser.
- Follows for stories, series and authors, with notices on the site and by email. Following by email works without an account.
- Likes, favorites, ratings from half a star to five stars, and comments with replies.
- Public or private collections, and RSS feeds.

**For administrators and moderators**

- A setup wizard that creates the pages and, if you want, three example stories.
- Colors, fonts, backgrounds and page layouts in the WordPress Customizer, with the result in sight.
- 10 widgets, and every piece of the plugin as a shortcode or in the block editor.
- A moderator role that works on the stories without access to your settings, posts or pages.
- Rules for adult content, and a question about age before the stories you choose.
- Descriptions, structured data and social network tags for search engines and sharing.
- Export and import in short steps, for servers with low limits.

**Only you write?** Choose "Only me" in the settings. Registrations close, the community tools hide, and Fictopolis becomes the home of your own stories. You can change your mind at any time.

## Screenshots

| | |
|---|---|
| ![List of stories with its filters](.wordpress-org/screenshot-2.jpg) | ![Page of a story](.wordpress-org/screenshot-3.jpg) |
| ![A chapter on a computer and on a phone](.wordpress-org/screenshot-4.jpg) | ![Reading mode](.wordpress-org/screenshot-5.jpg) |
| ![Comments under a chapter](.wordpress-org/screenshot-6.jpg) | ![Dashboard of an author](.wordpress-org/screenshot-7.jpg) |
| ![Chapter form](.wordpress-org/screenshot-8.jpg) | ![A collection of stories](.wordpress-org/screenshot-9.jpg) |

![The WordPress Customizer, with the page layouts and the live preview](.wordpress-org/screenshot-10.jpg)

## Requirements

- WordPress 6.1 or later
- PHP 7.4 or later
- A permalink structure other than "Plain". The plugin shows a button that changes it for you.

## Install

1. Download [fictopolis.zip](https://github.com/Sammu89/Fictopolis/releases/latest/download/fictopolis.zip), the latest version.
2. In WordPress, go to *Plugins > Add New Plugin > Upload Plugin* and choose the file.
3. Activate **Fictopolis** and follow the setup wizard.

## Questions

The [FAQ](docs/faq.md) explains everything that the plugin does, from the first steps to the hooks for developers. Some places to start:

- [How do I install it?](docs/faq.md#how-do-i-install-it)
- [Who can do what?](docs/faq.md#who-can-do-what)
- [How do I publish a story?](docs/faq.md#how-do-i-publish-a-story)
- [How do I move the whole archive to another site?](docs/faq.md#how-do-i-move-the-whole-archive-to-another-site)

## Languages

English, Spanish, French, European Portuguese, Brazilian Portuguese, Indonesian, Filipino, Japanese, Simplified Chinese and Russian. To correct one or add a language, [open an issue](https://github.com/Sammu89/fictopolis/issues).

## Privacy

Usage statistics are off by default and are sent only if an administrator ticks the box. [What they contain and where they go](docs/statistics-privacy.md). Google reCAPTCHA is also off until an administrator adds keys.

## Development

Current version: 1.0.120. The latest changes are in [readme.txt](readme.txt), which is also the text of the WordPress.org page, and the older ones are in [changelog.txt](changelog.txt).

| Folder | Content |
|---|---|
| `includes/` | PHP classes, with the admin screens, form handlers, shortcodes and widgets |
| `templates/` | Page and email templates |
| `assets/` | CSS, JavaScript, fonts and images |
| `database/` | Lists of fandoms and languages |
| `languages/` | Translations |
| `docs/` | FAQ, list of shortcodes and the statistics policies |
| `.wordpress-org/` | Banner, icon and screenshots of the WordPress.org page |

Found a bug? [Open an issue](https://github.com/Sammu89/fictopolis/issues).

## License

GPL v2 or later. The full text is in [license.txt](license.txt).
