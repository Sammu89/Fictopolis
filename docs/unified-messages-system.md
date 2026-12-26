# Notices of the front end

Every notice is a `.fictop-message`. Where it shows, and how, depends on what it says.

| What it says | Where | How long |
| --- | --- | --- |
| The answer to an action: saved, failed, sent, login needed | At the top of the window, over the page (`#fictop-messages`) | `success` and `info` close by themselves. `error` and `warning` stay until the person closes them |
| The state of the page: blocked, hidden, no permission | At the top of the page, in its content | While the state lasts |
| The answer to an action inside an open window (report, write to moderation) | In that window (`.fictop-form-message`, `.fictop-report-form-message`) | While the window is open |
| A hint about a field | Next to the field, as plain text (`.fictop-field-description`) | Always |

Questions before something important use the window of the plugin (`FictopConfirm.open()`, or `data-fictop-confirm` and `data-fictop-confirm-label` in a form), not the `confirm()` of the browser. The WordPress admin keeps `confirm()`.

The four types are `success`, `error`, `warning` and `info`. The answers are a solid dark bar, red for an error. The state of a page is text between two thin lines. Never use a tinted box or a bar on one side.

## From PHP

- `Fictop_Flash_Messages::add_message( $type, $message )` shows it in the next page. Use it before a redirect.
- `Fictop_Flash_Messages::show_now( $type, $message, $items )` shows it in the page that is being built. `$items` is a list below the message, such as the fields to correct.

`Fictop_Flash_Messages::render_messages()` prints `#fictop-messages` in the footer of every page that has the style of the plugin. Templates print nothing for it.

## From JavaScript

- `FictopMessages.show( type, text )` replaces the message that is showing. The text has no HTML.
- `FictopMessages.queue( type, text )` keeps it for the next page. Use it before changing the address.

Do not use `alert()`, and do not write another box for messages.

## State of a page

```html
<div class="fictop-message fictop-message-warning" role="status">
	<div class="fictop-message-content"><p>Text</p></div>
</div>
```

The notice of a blocked story or chapter (`.fictop-block-notice`) has a title and buttons, and shares the look.
