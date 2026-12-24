# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## High-Level Architecture

Fictopolis is a WordPress plugin that transforms WordPress into a dedicated fanfiction publishing platform. It follows a **modular, singleton-pattern architecture** with clear separation of concerns:

### Core Layers

1. **Foundation (class-fictop-core.php)**
   - Single entry point that loads all dependencies via `load_dependencies()`
   - Loads classes in a specific order: database setup → cache → security → features
   - Implements WordPress hooks (`register_activation_hook`, `register_deactivation_hook`)
   - Main plugin file (`fictopolis.php`) initializes via `Fictop_Core::get_instance()` on the `init` hook

2. **URL & Homepage System (class-fictop-url-manager.php, class-fictop-homepage-state.php)**
   - **Centralized URL management**: `Fictop_URL_Manager` handles rewrite rules, dynamic pages (dashboard, members), and static pages
   - **Homepage state management**: `Fictop_Homepage_State` manages 2 axes of homepage configuration:
     - `use_base_slug` (0/1): Whether fanfiction lives at base slug or uses WP native homepage
     - `homepage_choice`: Which page serves as homepage (stories_archive, fictopolis_page, wordpress_archive, existing_page)
     - Result: 8 homepage scenarios with different WP front page settings
   - **Important**: `resolve_wp_front_page_target()` determines WordPress `show_on_front`/`page_on_front` based on state
   - **Critical lesson**: "Stories Archive" homepage uses the **stories page** (`page_ids['stories']`), NOT the main page

3. **Data Model (class-fictop-post-types.php, class-fictop-taxonomies.php)**
   - Custom post types: `fictopolis_story` (stories container), `fictopolis_chapter` (individual chapters)
   - Core taxonomies: `fictopolis_genre` (hierarchical), `fictopolis_status` (flat)
   - Custom tables: `wp_fictop_ratings`, `wp_fictop_follows`, `wp_fictop_follows`, `wp_fictop_notifications`, `wp_fictop_reports`
   - Database setup in `class-fictop-database-setup.php` runs on activation via `activate()` hook

4. **User System (class-fictop-roles-caps.php)**
   - Roles: `fictopolis_author` (frontend-only), `fictopolis_moderator` (admin access), enhanced `administrator`
   - Capabilities tied to roles; enforced via `current_user_can()` checks throughout
   - User banning logic preserves content (story/chapter records remain, author marked banned)

5. **Security & Performance**
   - `class-fictop-security.php`: Nonce verification, capability checks, input sanitization
   - `class-fictop-ajax-security.php`: Unified AJAX security layer
   - `class-fictop-rate-limit.php`: Prevents abuse of form submissions
   - `class-fictop-cache.php` + `class-fictop-cache-hooks.php`: Transient-based caching with automatic invalidation
   - `class-fictop-performance-monitor.php`: Monitors slow queries/performance issues

6. **Frontend Features (Shortcodes, Handlers, Templates)**
   - **Shortcodes** (`includes/shortcodes/`): ~13 shortcode classes handling story display, search, comments, forms, etc.
   - **Handlers** (`includes/handlers/`): Request processing for stories, chapters, profiles
   - **Templates** (`includes/class-fictop-templates.php`, `templates/`): Theme fallback templates + custom page template
   - **AJAX handlers** (`class-fictop-ajax-handlers.php`): Centralized AJAX endpoints with nonce + capability verification

7. **Wizard (class-fictop-wizard.php)**
   - 5-step setup flow: homepage choice → URL mode + slugs → user roles → taxonomies → review
   - Completion order: `commit_draft()` → `sync_homepage_settings()` → `create_pages()` → `verify_gates()`
   - State stored as WP options; pages created as physical posts

### Key Architecture Patterns

- **Singletons**: All core classes use `private __construct()` + `get_instance()` static method
- **Hooks + Actions**: Heavy use of WordPress hooks (`add_action`, `add_filter`) for extensibility
- **Transients**: Caching via `set_transient()`/`get_transient()` with automatic invalidation on content changes
- **Nonces**: AJAX and form submissions protected via `wp_verify_nonce()`
- **Capabilities**: All admin/moderator actions gated by `current_user_can()`
- **WP_Query**: Stories/chapters queried via `WP_Query` or custom SQL with prepared statements

## Implementation Policy

- Do not add legacy or backward-compatibility code paths.
- Always implement clean, fresh, canonical behavior only.
- Do not add alias mappings, compatibility shims, or deprecated fallbacks.

## Commonly Used Commands

### Development Setup
- **WP CLI location**: `wp-content/plugins/fictopolis/` (you are here)
- **Activate plugin**: Log into WP admin, go to Plugins, activate "Fictopolis"
- **Deactivate plugin**: Plugins → Deactivate "Fictopolis"

### Build & Testing
- **npm build** (if applicable): Run from plugin directory if `package.json` and `npm` dependencies exist
  - Check for `node_modules` and scripts in `package.json` first
  - Currently no standard test suite; test manually via WP browser or AJAX calls

### Quick Debugging
- **Check permalinks**: Visit WP Settings → Permalinks to ensure rewrite rules are registered (flush via "Save Changes")
- **View plugin logs**: Enable `WP_DEBUG` in `wp-config.php` and check `wp-content/debug.log`
- **Test AJAX**: Browser DevTools Console → Network tab to inspect AJAX requests to `/wp-admin/admin-ajax.php`
- **Inspect database**: Use phpMyAdmin or `wp db` (WP CLI) to view custom tables (`wp_fictop_*`)

### Common Files to Modify
- **Add/edit shortcodes**: `includes/shortcodes/class-fictop-shortcodes-*.php`
- **Add/edit UI handlers**: `includes/handlers/class-fictop-*-handler.php`
- **Modify URL structure**: `class-fictop-url-manager.php` + `class-fictop-url-config.php`
- **Adjust homepage logic**: `class-fictop-homepage-state.php`
- **Add caching**: Update `class-fictop-cache-hooks.php` to invalidate transients on new actions
- **Modify templates**: `templates/template-*.php` + `class-fictop-templates.php`

## Critical Implementation Notes

### Homepage System Complexity
- **8 scenarios** exist based on 2 axes: `use_base_slug` × homepage choice
- **Never** set `show_on_front = 'posts'` expecting fanfiction stories—that shows WP blog archive
- **Always** sync WordPress front page settings via `Fictop_Homepage_State::sync_homepage_settings()` after option changes
- The `search` page must exist in **both** creation array AND verification array (Gate 3)

### Wizard Flow Timing
- Pages are created **after** `sync_homepage_settings()`, not before
- `sync_homepage_settings()` is safe to call before pages exist (no-op when IDs = 0)
- Verification gates check that all 8 physical pages exist + URL rewrite rules are active

### Database Queries
- Always use `wpdb->prepare()` to prevent SQL injection
- Use `WP_Query` for post queries; custom SQL only for performance-critical aggregations
- Custom table queries must handle table prefix via `$wpdb->prefix . 'fictop_ratings'`

### Frontend vs Admin Access
- Authors and readers should **never** access WordPress admin
- All author tools via shortcodes + AJAX (dashboard, story creation, profile management)
- Moderators + admins only in WP admin (Moderation Queue, Content Moderation, Taxonomies)

### Caching Strategy
- Invalidate transients on post/comment/user changes via hooks in `class-fictop-cache-hooks.php`
- Prefix all transients with `fictop_` to avoid collisions
- Use `fictop_get_transient()` wrapper if custom logic needed (check `class-fictop-cache.php`)

### AJAX Security
- All AJAX calls require nonce verification + capability check
- Use `class-fictop-ajax-security.php::verify_request()` for standard verification
- Response format: `array( 'success' => bool, 'data' => mixed, 'message' => string )`

## Documentation Structure

- **`docs/coding.md`**: Multi-agent orchestration strategy (historical; for reference)
- **`docs/data-models.md`**: CPTs, taxonomies, custom tables, Multisite behavior
- **`docs/user-roles.md`**: Role definitions, capabilities, inheritance rules
- **`docs/frontend-templates.md`**: Shortcodes, templates, page structure, URL design
- **`docs/shortcodes.md`**: Shortcode reference (categories, parameters, output)
- **`docs/admin-interface.md`**: Admin pages, moderation tools, settings
- **`docs/features.md`**: Ratings, follows, follows, notifications, search, profiles
- **`docs/performance-optimization.md`**: Query optimization, caching, lazy loading
- **`docs/pages_and_url_workflow.md`**: Complete URL/page system documentation
- **`docs/setup-wizard-audit-and-optimization.md`**: Wizard deep dive with Gate verification details

## Code Quality & Debugging

### Security Checklist Before Committing
- [ ] All user input sanitized via `sanitize_text_field()`, `sanitize_email()`, etc.
- [ ] All output escaped via `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`
- [ ] Nonces verified on AJAX/form submissions
- [ ] Capability checks via `current_user_can()` on all restricted actions
- [ ] SQL prepared statements via `$wpdb->prepare()`

### Debugging Tips
- **Trace execution**: Add `error_log( 'DEBUG: ' . print_r( $var, true ) );` and check `debug.log`
- **Test AJAX manually**: Use browser console: `fetch('/wp-admin/admin-ajax.php', { method: 'POST', body: new FormData({ action: 'fictop_action', nonce: '...' }) })`
- **Check transient status**: `wp transient list` (WP CLI) or direct DB query
- **Verify rewrite rules**: Visit Permalinks settings page to flush rules after code changes
- **Test as different roles**: Create test users with fictopolis_author, fictopolis_moderator roles

### When Things Break
- **404 errors on new URLs**: Rewrite rules not flushed. Visit Settings → Permalinks → Save Changes
- **AJAX returning 0**: Nonce verification failed or action hook not registered. Check `add_action( 'wp_ajax_action_name', ... )`
- **Pages not created**: `create_pages()` failed. Check error logs; ensure database tables exist
- **Caching stale data**: Transient not invalidated. Add cache-clearing hook to `class-fictop-cache-hooks.php`
- **Permissions denied**: Check role/capabilities via `current_user_can()` debug output

## File Structure Quick Reference

```
fictopolis.php              # Main plugin entry point
includes/
  class-fictop-core.php            # Core initialization & dependency loader
  class-fictop-database-setup.php  # DB table creation (activation hook)
  class-fictop-wizard.php          # Setup wizard (5-step flow)
  class-fictop-homepage-state.php  # Homepage state management (8 scenarios)
  class-fictop-url-manager.php     # URL/rewrite rule management (centralized)
  class-fictop-post-types.php      # Register stories/chapters CPTs
  class-fictop-taxonomies.php      # Register genres/status taxonomies
  class-fictop-roles-caps.php      # Define user roles & capabilities
  class-fictop-security.php        # Nonce, sanitization, escaping helpers
  class-fictop-ajax-handlers.php   # Unified AJAX endpoints
  class-fictop-cache*.php          # Transient caching + invalidation
  handlers/
    class-fictop-story-handler.php    # Story request processing
    class-fictop-chapter-handler.php  # Chapter request processing
    class-fictop-profile-handler.php  # Author profile processing
  shortcodes/
    class-fictop-shortcodes-*.php     # Shortcode implementations
templates/
  template-*.php                   # Frontend templates
assets/
  css/fictopolis-frontend.css      # Frontend styles
  js/fictopolis-*.js               # Frontend JS
docs/
  *.md                             # Detailed specifications
```

## Recent Changes & Known Issues

Key known areas:
- URL rewrite edge cases in Multisite
- Homepage state sync timing during wizard completion
- Cache invalidation in high-concurrency scenarios

## Getting Help

- **For Claude Code questions**: Use `/help` in Claude Code CLI
- **For codebase questions**: Consult `docs/` files (listed above) for detailed specs
- **For ambiguities**: Ask explicitly rather than assuming (e.g., "Should half-stars be allowed in ratings?")
