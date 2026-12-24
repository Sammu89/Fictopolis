# Theme Template Override System

## How Developers Customize Templates
**CSS Customization:**
- Plugin CSS classes follow BEM naming: `.fictop-story`, `.fictop-story__title`, `.fictop-story--featured`.
- Themes can override via additional CSS or child theme's style.css.
- Custom CSS can be added via Settings > Custom CSS page (applied to all plugin pages).

## Developer Hooks & Filters
**Action Hooks:**
- `fictop_story_published` - Fires when story is published.
- `fictop_chapter_published` - Fires when chapter is published.
- `fictop_user_suspended` - Fires when user is suspended.
- `fictop_user_unsuspended` - Fires when suspension lifted.
- `fictop_report_submitted` - Fires when content is reported.
- `fictop_comment_created` - Fires when comment posted.

**Filter Hooks:**
- `fictop_story_title` - Modify story title before display.
- `fictop_chapter_content` - Modify chapter content before display.
- `fictop_author_bio` - Modify author bio output.
- `fictop_story_rating_stars` - Customize rating display.
