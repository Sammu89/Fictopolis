# Translations

- Source language: English (American spelling). Text domain: `fictopolis`.
- PHP text uses the WordPress functions (`__()`, `esc_html__()`, `_n()`).
- JavaScript text uses `wp.i18n`. Each script that has text calls `wp_set_script_translations()` right after `wp_enqueue_script()`.
- The translations are `es_ES`, `fr_FR`, `pt_PT`, `pt_BR`, `id_ID`, `tl` (Filipino), `ja`, `zh_CN` and `ru_RU`. AI wrote them, so corrections from native speakers are welcome.
- Other variants of Spanish, French and Portuguese use `es_ES`, `fr_FR` and `pt_PT` (`Fictop_Core::use_similar_translation()`).
- Use `sprintf()` with a translators comment instead of joining pieces of a sentence.

## Update the files

Run these from the plugin root, with [WP-CLI](https://wp-cli.org/) 3 or later. Version 2 removes the script texts from the `.po` files, and gives the wrong name to the translations of `fictopolis-admin.js`.

```bash
wp i18n make-pot . languages/fictopolis.pot --domain=fictopolis --exclude=node_modules,vendor,tests,scripts,docs,Implementation,database,statistics-server --skip-audit --headers='{"Report-Msgid-Bugs-To":"https://github.com/Sammu89/Fictopolis/issues"}'
```

Bring the new texts into the existing translations, then translate the empty ones in the `.po` files:

```bash
wp i18n update-po languages/fictopolis.pot languages
```

## Add a language

1. Copy `languages/fictopolis.pot` to `languages/fictopolis-<locale>.po`. The locale is the one of WordPress, for example `de_DE`.
2. Open it in [Poedit](https://poedit.net/) or another editor and translate. Keep `%s`, `%1$s`, `{{story_title}}` and the HTML tags.
3. Compile it with the two commands below.
4. Add the locale to `LOCALES` in `tests/TranslationsTest.php`. The test checks that no text is missing and that no placeholder was lost.

Save each new translation as `languages/fictopolis-<locale>.po`, for example `fictopolis-de_DE.po`. Compile after every change:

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
- Default genres, statuses and warnings are created in the language that the site has when the plugin is installed. After that they are data: they do not follow a change of language, and admins rename them in Taxonomies. Their slugs are always English.
- Fandoms are data and keep their original names.
