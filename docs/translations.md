# Translations

- Source language: English. Text domain: `fanfiction-manager`.
- PHP text uses the WordPress functions (`__()`, `esc_html__()`, `_n()`).
- JavaScript text uses `wp.i18n`. Each script that has text calls `wp_set_script_translations()` right after `wp_enqueue_script()`.
- Use `sprintf()` with a translators comment instead of joining pieces of a sentence.

## Update the files

Run these from the plugin root, with [WP-CLI](https://wp-cli.org/):

```bash
wp i18n make-pot . languages/fanfiction-manager.pot --domain=fanfiction-manager --exclude=node_modules,vendor,tests,scripts,docs,Implementation,database --skip-audit --headers='{"Report-Msgid-Bugs-To":"https://github.com/Sammu89/fanfiction/issues"}'
```

Bring the new texts into the existing translations (European Portuguese and French), then translate the empty ones in the `.po` files:

```bash
wp i18n update-po languages/fanfiction-manager.pot languages
```

Save each new translation as `languages/fanfiction-manager-<locale>.po`, for example `fanfiction-manager-de_DE.po`. Compile after every change:

```bash
wp i18n make-mo languages
```

```bash
wp i18n make-json languages
```

Commit the `.po`, `.mo` and `.json` files.

## What does not follow the language

- Default URL slugs are always English, so a change of language never changes the site's URLs. Admins choose other slugs in the URL settings.
- The story, chapter and profile page templates are stored in the database when the plugin is installed, in the site's language at that moment. After a change of language, use **Reset to Default** on each one in the Layout screen. This discards custom changes to the template.
- Genres, statuses, warnings and fandoms are data. Admins rename them in Taxonomies.
