# Backend documents

Rules of the systems that are hard to see in the code. They are for people who change the plugin, and only `shortcodes.md` goes in the package.

- [Co-authors](coauthors.md): invitations and permissions.
- [Translated stories](translated-stories.md): what stays the same in the linked stories.
- [Blocking and suspensions](blocking-and-suspension.md): what moderators do, and what authors and readers see.
- [Status system](status-system.md): automatic changes and limits of the authors.
- [True update dates](true-updates.md): what counts as an update.
- [Shortcodes](shortcodes.md): every shortcode. The Help page shows this list.

The Help page (`admin.php?page=fictopolis-docs`) does not show the other documents. Its questions are in `Fictop_Docs_Admin::get_questions()`, so that they can be translated. In `shortcodes.md`, keep one table for each `## ` heading: the page reads each row `| [tag] | text |`.
