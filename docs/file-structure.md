
UI text localization: Use `__()` for localized defaults. The plugin is translation-ready; translations for main languages will be added when shipping. The UI will be available in multiple languages via translation files.


# File Structure
fictopolis/
├── fictopolis.php (50 lines, main plugin entry point)
│
├── includes/ (Core plugin classes)
│   ├── class-fictop-core.php (Core initialization, activation/deactivation hooks)
│   ├── class-fictop-post-types.php (Register stories/chapters post types)
│   ├── class-fictop-taxonomies.php (Register built-in taxonomies, dynamic custom taxonomies)
│   ├── class-fictop-roles-caps.php (User roles, capabilities, map_meta_cap)
│   ├── class-fictop-shortcodes.php (Shortcode registration and central dispatch)
│   ├── class-fictop-templates.php (Template system, page creation/management)
│   ├── class-fictop-admin.php (Admin pages, menus, settings)
│   ├── class-fictop-frontend.php (Frontend author dashboard, forms)
│   ├── class-fictop-notifications.php (Email, cron, notification logic)
│   ├── class-fictop-moderation.php (Reports, moderation queue, suspension)
│   ├── class-fictop-caching.php (Transients, cache invalidation)
│   ├── class-fictop-ratings.php (Ratings database logic)
│   ├── class-fictop-comments.php (Comment threading, grace period)
│   ├── class-fictop-follows.php (Follow/follow database logic)
│   ├── class-fictop-rewrite.php (URL rewriting, slug management)
│   ├── class-fictop-validation.php (Story validation, draft transitions)
│   ├── class-fictop-security.php (Sanitization, escaping, nonce verification)
│   ├── class-fictop-widgets.php (Custom widgets)
│   └── functions.php (Helper functions, utilities)
│
├── templates/ (Frontend page templates with shortcodes)
│   ├── login.html
│   ├── register.html
│   ├── password-reset.html
│   ├── archive.html
│   ├── dashboard.html
│   ├── create-story.html
│   ├── edit-story.html
│   ├── manage-stories.html
│   ├── edit-chapter.html
│   ├── edit-profile.html
│   ├── search.html
│   └── error.html
│   ├── template-story-view.php (Fallback template if not overridden by theme)
│   ├── template-chapter-view.php (Fallback template if not overridden by theme)
│   ├── archive-fictopolis_story.php (Fallback template if not overridden by theme)
│   ├── taxonomy-fictopolis_genre.php (Fallback template if not overridden by theme)
│   └── taxonomy-fictopolis_status.php (Fallback template if not overridden by theme)
│
├── assets/
│   ├── css/
│   │   ├── fictopolis-frontend.css (Frontend styling)
│   │   ├── fictopolis-admin.css (Admin panel styling)
│   │   └── fictopolis-responsive.css (Mobile/responsive)
│   │
│   ├── js/
│   │   ├── fictopolis-frontend.js (Frontend interactions, keyboard nav)
│   │   ├── fictopolis-admin.js (Admin panel interactions)
│   │   ├── ajax-handlers.js (AJAX endpoints)
│   │   └── lazy-load.js (Lazy loading component)
│   │
│   └── images/ (SVG icons, logos)
│
├── languages/
│   └── fictopolis.pot (Translation strings)
│
├── docs/
│   ├── overview.md (High-level architecture and documentation entry point)
│   └── backend/
│       ├── README.md (Backend documents index)
│       ├── translated-stories.md (Translation groups and synchronization rules)
│       ├── status-system.md (Built-in story status behavior)
│       └── shortcodes.md (Backend shortcode reference)
│
└── README.md (Plugin documentation)
