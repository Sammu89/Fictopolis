![Fictopolis: a home for fanfiction, on your own WordPress site](.wordpress-org/banner-1544x500.png)

# Fictopolis – Fanfiction Archive

A WordPress plugin that turns a site into a fanfiction archive. Authors write, edit and publish on the pages of the site, and readers search, follow, comment and collect stories there too. Only moderators and administrators need the WordPress admin area.

![The home page of an archive, with featured stories, search and the latest updates](.wordpress-org/screenshot-1.jpg)

## What it does

**For authors**

- Stories with chapters, a prologue and an epilogue, and chapters scheduled for a later date.
- A dashboard, story and chapter forms, and an editable profile.
- Co-authors, series, and links between translations of the same story.
- Export of their own stories, to take them to another site that uses the plugin.

**For readers**

- Search with filters for fandom, genre, status, language, warning and age rating.
- Follows, likes, ratings, comments, reading progress and collections.
- Reading mode, with the text size and width of their choice.
- Notifications on the site and by email, and RSS feeds.

**For administrators and moderators**

- A setup wizard for the pages, addresses, user roles and taxonomies.
- Reports, blocks, messages to authors and a moderation log.
- Colors, fonts, corners and ready-made page layouts, plus widgets and shortcodes.
- Export and import of the whole archive, also on servers with low limits.
- Individual use, for a site where only the owner publishes.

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

1. Make the package, which leaves the development files out:

   ```bash
   git archive --prefix=fictopolis/ -o fictopolis.zip HEAD
   ```

2. In WordPress, go to *Plugins > Add New Plugin > Upload Plugin* and choose `fictopolis.zip`.
3. Activate **Fictopolis** and follow the setup wizard.

## Languages

English, Spanish, French, European Portuguese, Brazilian Portuguese, Indonesian, Filipino, Japanese, Simplified Chinese and Russian. The translations were made with AI and still need a review by native speakers. To correct one or add a language, see [docs/translations.md](docs/translations.md).

## Privacy

Usage statistics are off by default and are sent only if an administrator ticks the box. [What they contain and where they go](docs/statistics-privacy.md). Google reCAPTCHA is also off until an administrator adds keys.

## Development

Current version: 1.0.105. The changes of each version are in [readme.txt](readme.txt), which is also the text of the WordPress.org page.

| Folder | Content |
|---|---|
| `includes/` | PHP classes, with the admin screens, form handlers, shortcodes and widgets |
| `templates/` | Page and email templates |
| `assets/` | CSS, JavaScript, fonts and images |
| `database/` | Lists of fandoms and languages |
| `languages/` | Translations |
| `docs/` | Technical documentation |
| `tests/` | PHPUnit tests, run by GitHub on every pull request ([how to run them](tests/README.md)) |
| `statistics-server/` | The server that receives the usage statistics |
| `.wordpress-org/` | Banner, icon and screenshots of the WordPress.org page |

For a new version, change the number in `fictopolis.php` (twice), in `readme.txt` (`Stable tag` and `Changelog`) and in this file. The repository also has working files for AI-assisted development (`AGENTS.md`, `claude.md`). The working notes are in Portuguese, in [RETOMAR.md](RETOMAR.md).

Found a bug? [Open an issue](https://github.com/Sammu89/fictopolis/issues).

## License

GPL v2 or later. The full text is in [license.txt](license.txt).
