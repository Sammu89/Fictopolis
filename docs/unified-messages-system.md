# Unified Messages System

This document describes the unified notification/message system used throughout the Fictopolis plugin.

## Overview

The unified messages system provides a consistent way to display notifications, alerts, success messages, and errors across all templates. All messages flow through a single container and use consistent styling and behavior.

## HTML Structure

### Messages Container

Every page that needs to display dynamic messages should include the messages container:

```html
<div id="fictop-messages" class="fictop-messages-container" role="region" aria-label="System Messages" aria-live="polite">
    <!-- Messages are inserted here -->
</div>
```

The container is empty and invisible by default (uses CSS `:empty` pseudo-selector). Messages appear with fade-in transitions when added.

### Individual Message Structure

```html
<div class="fictop-message fictop-message-{type}" role="status">
    <span class="fictop-message-icon" aria-hidden="true">{icon}</span>
    <span class="fictop-message-content">{message text}</span>
    <button class="fictop-message-close" aria-label="Dismiss message">&times;</button>
</div>
```

**Components:**
- `.fictop-message` - Base class for all messages
- `.fictop-message-{type}` - Type modifier (success, error, warning, info)
- `.fictop-message-icon` - Icon container (uses HTML entities)
- `.fictop-message-content` - Message text container
- `.fictop-message-close` - Dismiss button (optional)

## Message Types

| Type | Class | Icon | Use Case |
|------|-------|------|----------|
| Success | `.fictop-message-success` | &#10003; (checkmark) | Successful operations |
| Error | `.fictop-message-error` | &#10007; (X mark) | Errors, access denied |
| Warning | `.fictop-message-warning` | &#9888; (warning triangle) | Warnings, draft notices |
| Info | `.fictop-message-info` | &#8505; (info symbol) | Informational messages |

## CSS Classes Reference

### Container Classes

| Class | Description |
|-------|-------------|
| `.fictop-messages-container` | Main container, hidden when empty |
| `#fictop-messages` | ID selector for the primary messages container |

### Message Classes

| Class | Description |
|-------|-------------|
| `.fictop-message` | Base message styling |
| `.fictop-message-success` | Green success styling |
| `.fictop-message-error` | Red error styling |
| `.fictop-message-warning` | Orange/amber warning styling |
| `.fictop-message-info` | Blue informational styling |
| `.fictop-message-entering` | Animation class for fade-in |
| `.fictop-message-fullpage` | Centered fullpage variant |

### Content Classes

| Class | Description |
|-------|-------------|
| `.fictop-message-icon` | Icon container |
| `.fictop-message-content` | Text content wrapper |
| `.fictop-message-close` | Dismiss button |
| `.fictop-message-title` | Bold title within content |
| `.fictop-message-text` | Body text within content |
| `.fictop-message-actions` | Button container |
| `.fictop-message-detail` | Additional detail lines |
| `.fictop-message-admin-notice` | Admin-only notice styling |

### Utility Classes

| Class | Description |
|-------|-------------|
| `.fictop-empty-state` | Empty placeholder styling |
| `.fictop-fullpage-message` | Container for fullpage messages |
| `.fictop-draft-warning` | Draft status warning modifier |
| `.fictop-blocked-notice` | Blocked content notice modifier |

## JavaScript API

The `FictopMessages` object provides a programmatic interface for managing messages.

### Methods

#### `FictopMessages.add(type, content, options)`

Add a message to the container.

```javascript
FictopMessages.add('success', 'Your story was saved!', {
    autoDismiss: true,
    duration: 5000
});
```

**Parameters:**
- `type` (string): 'success', 'error', 'warning', or 'info'
- `content` (string): Message text (can include HTML)
- `options` (object): Optional settings
  - `autoDismiss` (boolean): Auto-remove after duration (default: true for success/info)
  - `duration` (number): Milliseconds before auto-dismiss (default: 8000)

**Returns:** Message ID (string)

#### `FictopMessages.success(content, options)`

Shorthand for success messages.

```javascript
FictopMessages.success('Profile updated successfully!');
```

#### `FictopMessages.error(content, options)`

Shorthand for error messages. Errors do not auto-dismiss by default.

```javascript
FictopMessages.error('Failed to save changes. Please try again.');
```

#### `FictopMessages.warning(content, options)`

Shorthand for warning messages.

```javascript
FictopMessages.warning('Your session will expire in 5 minutes.');
```

#### `FictopMessages.info(content, options)`

Shorthand for informational messages.

```javascript
FictopMessages.info('Tip: You can drag chapters to reorder them.');
```

#### `FictopMessages.remove(messageId)`

Remove a specific message by ID.

```javascript
const id = FictopMessages.success('Saved!');
// Later...
FictopMessages.remove(id);
```

#### `FictopMessages.clear()`

Remove all messages from the container.

```javascript
FictopMessages.clear();
```

### Example: AJAX Response Handling

```javascript
fetch('/api/save-story', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            FictopMessages.success(data.message);
        } else {
            FictopMessages.error(data.error, { autoDismiss: false });
        }
    })
    .catch(() => {
        FictopMessages.error('Network error. Please try again.');
    });
```

## PHP Usage

### Server-Side Messages via URL Parameters

Messages can be triggered via URL parameters that are checked on page load:

```php
// Redirect with success message
wp_redirect( add_query_arg( 'success', 'story_created', $dashboard_url ) );

// Redirect with error message
wp_redirect( add_query_arg( 'error', 'Permission denied', $dashboard_url ) );
```

### Template Integration

```php
<!-- Unified Messages Container -->
<div id="fictop-messages" class="fictop-messages-container" role="region"
     aria-label="<?php esc_attr_e( 'System Messages', 'fictopolis' ); ?>"
     aria-live="polite">
<?php if ( isset( $_GET['success'] ) && $_GET['success'] === 'story_created' ) : ?>
    <div class="fictop-message fictop-message-success" role="status">
        <span class="fictop-message-icon" aria-hidden="true">&#10003;</span>
        <span class="fictop-message-content">
            <?php esc_html_e( 'Story created successfully!', 'fictopolis' ); ?>
        </span>
        <button class="fictop-message-close"
                aria-label="<?php esc_attr_e( 'Dismiss message', 'fictopolis' ); ?>">
            &times;
        </button>
    </div>
<?php endif; ?>
</div>
```

### Inline Error States

For access denied or error pages that don't use the container:

```php
<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
    <span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
    <span class="fictop-message-content">
        <?php esc_html_e( 'You must be logged in.', 'fictopolis' ); ?>
        <a href="<?php echo esc_url( wp_login_url() ); ?>" class="fictop-button">
            <?php esc_html_e( 'Log In', 'fictopolis' ); ?>
        </a>
    </span>
</div>
```

## Fullpage Messages

For error pages, maintenance pages, and access denied screens, use the fullpage variant:

```php
<section class="fictop-content-section fictop-fullpage-message" role="alert">
    <div class="fictop-message fictop-message-error fictop-message-fullpage">
        <span class="fictop-message-icon" aria-hidden="true">&#9888;</span>
        <span class="fictop-message-content">
            <strong class="fictop-message-title">Error</strong>
            <span class="fictop-message-text">Something went wrong.</span>
            <span class="fictop-message-actions">
                <a href="/" class="fictop-button">Go Home</a>
            </span>
        </span>
    </div>
</section>
```

## Accessibility

The message system follows accessibility best practices:

- **`role="region"`** on container with `aria-label`
- **`aria-live="polite"`** for non-urgent messages (container)
- **`aria-live="assertive"`** for error messages
- **`role="status"`** for success/info messages
- **`role="alert"`** for error messages
- **`aria-hidden="true"`** on decorative icons
- **`aria-label`** on close buttons
- Keyboard accessible dismiss buttons
- Sufficient color contrast for all message types

## Animation

Messages use CSS transitions for smooth appearance/removal:

```css
@keyframes fictop-message-fade-in {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.fictop-message-entering {
    animation: fictop-message-fade-in 0.3s ease forwards;
}
```

When removing messages via JavaScript, apply fade-out before removal:

```javascript
message.style.opacity = '0';
message.style.transform = 'translateY(-10px)';
setTimeout(() => message.remove(), 300);
```

## Migration from Legacy System

The following legacy classes have been replaced:

| Legacy Class | New Class |
|--------------|-----------|
| `.fictop-info-box` | `.fictop-message` |
| `.fictop-error-notice` | `.fictop-message.fictop-message-error` |
| `.box-success` | `.fictop-message-success` |
| `.box-error` | `.fictop-message-error` |
| `.box-warning` | `.fictop-message-warning` |
| `.box-info` | `.fictop-message-info` |
| `#fictop-notice-stack` | `#fictop-messages` |
| `.fictop-floating-notice` | `.fictop-message` |
| `.fictop-notice-close` | `.fictop-message-close` |

## Files

- **CSS**: `assets/css/fictopolis-frontend.css` (search for "Unified Messages System")
- **JavaScript**: `assets/js/fictopolis-frontend.js` (FictopMessages module)
- **Templates**: All templates in `templates/` directory use this system
