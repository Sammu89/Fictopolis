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

Save each translation as `languages/fanfiction-manager-<locale>.po`, for example `fanfiction-manager-pt_PT.po`, then compile it:

```bash
wp i18n make-mo languages
```

```bash
wp i18n make-json languages
```
