# Before production

Do the [human tests](human-tests.md) first.

Optimizations to do once development is finished, not before.

- [ ] Load the plugin's JS and CSS only where they are needed. They currently load on every page of the site, including regular blog posts (about 500 KB, 100 KB compressed). Pages that use the plugin's widgets or shortcodes must keep working.
- [ ] Minify JS and CSS with a build command, keeping the original files as the source. The four largest files go from about 465 KB to 287 KB.
