# Human tests

Tests to do by hand on a real site. **Pending: not done yet.** Do them before installing this version on a site that people use, and back up the database first.

## Registration

- [ ] In Settings, fill in the two Google reCAPTCHA keys. The box appears in the registration page and on the registration screen of WordPress. Without an account, like a chapter, report it and comment. Repeat with keys of the other kind (visible and invisible).
- [ ] Register without solving reCAPTCHA. A message asks for it and no account is created.
- [ ] Register with a real address. The email arrives, not in the spam folder, and its link opens a page of the site that lets you choose a password.
- [ ] With that account, open `/wp-admin/`. The dashboard of the site opens, and the WordPress toolbar never shows.
- [ ] Change the password in Edit Profile, log out with the button in the dashboard and log in again.
- [ ] Log in with that password on the login page of the site.

## Individual use

- [ ] Run the setup wizard on a new site and choose "Only me". The step about roles is skipped. In the site, no link offers to log in or to register, and the menu has no list of members.
- [ ] In Settings, turn on "Likes". The stars and the like button show in the chapters, and a visitor without an account can use them when the reCAPTCHA keys are set.
- [ ] In Settings > General, choose "Anyone" or "Only people I add". Co-authors, Members and Reports come back.

## Look

- [ ] Open the story list, a story, a chapter and the dashboard on a phone and on a computer, with the theme of the site. Nothing overlaps and the text is easy to read.
- [ ] In the appearance settings, change the colours, the corners and the fonts. The pages change and stay readable.
- [ ] Open "Details" on a story in the list. A window opens with the rest of the information. The X, Escape and a click outside close it.
- [ ] In "Information on each page", hide some items. They leave the story list, the story page and the chapter page, and come back when turned on.
- [ ] Open a story by an author with several stories. "More from" shows the other ones.
- [ ] Open a story with a warning for adults. The age rating shows near the title.
- [ ] Repeat with a second theme.

## Home page

- [ ] In the settings, turn blocks on and off and change their order. The home page follows.
- [ ] Mark stories as featured. The carousel moves with a finger, with the arrows and with the keyboard.
- [ ] Read a chapter with an account and go back to the home page. "Continue reading" shows the next chapter.
- [ ] In Settings > General, change "What opens first". The first page of the site changes.
- [ ] In Settings > URLs and names, change the address of the stories and of the members. The old links open the new pages.

## Problems of the site

- [ ] Delete the login page. The Dashboard of WordPress shows a notice, and the Home screen of the plugin shows the problem. "Fix" puts the page back.
- [ ] In Settings > Advanced, press "Repair". The Home screen says that everything is working.

## Fanfiction menu

- [ ] Put the "Fanfiction Automatic Menu" in the main position of the theme. The submenus Browse and Dashboard open on a computer and on a phone.
- [ ] Log in and out with the links of the menu. Logging out does not ask for confirmation.
- [ ] In the layout settings, add Fanfiction to a menu that the site already has. It shows at the end, with the links inside it.

## Login and email

- [ ] Log in with a wrong password. An error message appears, not a blank page.
- [ ] Request a password reset with a real address. The email arrives.

## Database update

- [ ] On a copy of the site, open the admin area after installing. The site works, and followers get no notice about old stories.

## Notifications

- [ ] Follow an author with a second account and publish a chapter. One notice appears and one email arrives.

## Series

- [ ] On a copy of the site, open any page after installing. Existing stories still open, and the settings of the authors show "Series".
- [ ] In the dashboard, create a series, add two stories and change their order. The series page shows them in the right order.
- [ ] Open the second story. "Part 2 of the series" appears near the title, with a link to the previous story.
- [ ] Invite a story by a second account. It enters the series only after that account accepts.
- [ ] Follow the series with a third account, then add a story. One notice appears and one email arrives.
- [ ] Follow the series without logging in, with an email address, and open the link in the email. The notice arrives when a story enters.
- [ ] Look at the series page and the edit page on a phone, with the theme of the site.

## Collections

- [ ] As a reader, open a story and use "Add to a collection". The link "In 1 collection" appears on the story.
- [ ] Make the collection private. Another account and a visitor cannot open it.
- [ ] As the author of the story, take it out of the collection. The reader cannot add it again.
- [ ] As the author, choose in the profile not to allow collections. The stories leave the collections of other people.
- [ ] Report a collection. The report appears in Reports and opens the edit page of the collection.
- [ ] Look at the collection page and the edit page on a phone, with the theme of the site.

## Chapter order

- [ ] Edit a story, move a chapter with the arrows and choose "Save Order". The story page and the previous and next links follow the new order.
- [ ] Do the same on a phone, with the theme of the site.

## Emails

- [ ] In Settings > Emails, change a text, add a word that fills itself in, and see how it looks. Send yourself a test, and open it on a phone.

## Layouts

- [ ] In Appearance > Widgets of WordPress, add a widget to each column of Fictopolis. The story page shows the story column, and the other pages show the general one.
- [ ] In Appearance, choose each layout of the story page and of the chapter page. Look at both pages on a phone and on a computer, with the theme of the site.
- [ ] Choose a different list layout for computers and for phones. Each one shows on its screen.
- [ ] In Appearance > Story page, open the layout in the WordPress editor. Move a piece, add one from the + button and publish. The story page changes, and "My layout" is chosen. Go back to the ready-made layout, then choose "My layout" again. Your changes are still there.
- [ ] Do the same with the chapter page, and take out the text of the chapter. The editor says that the layout was not saved.
- [ ] Do the same with the profile page, on a phone.
- [ ] Publish two stories without a cover. Each one gets a plain cover with its title, which stays the same after a reload.
- [ ] Draw the cover of a story, a chapter and a series. Drag a figure, change the colors, save and open the page. Then send an image: it takes the place of the drawing. Remove it and save: the story shows the plain cover again.

## Reading mode

- [ ] Open a chapter and choose "Reading mode". Only the title, the text and the chapter navigation remain.
- [ ] Go to the next chapter. The mode stays on. Exit with the × button. The page returns to the same place in the text.
- [ ] Repeat on a phone, with the theme of the site.
- [ ] Turn off "Reading mode" in the settings. The button disappears.

## Text size

- [ ] Open a chapter on a phone and make the text larger. Open the next chapter. The size stays.
- [ ] On a computer, open reading mode and change the width of the text.

## Follow by email

- [ ] Follow a story without logging in, with an email address. An email with a link arrives. Open it, publish a chapter, and the notice arrives.

## Scheduled chapters

- [ ] Write a chapter with a date a few minutes ahead. The story shows it as "Scheduled", and visitors cannot see it.
- [ ] After that time, open any page of the site. The chapter is visible and followers receive the notice.

## RSS

- [ ] Open a story, choose "RSS" and add the address to a feed reader. The chapters appear.

## Search in chapter text

- [ ] Turn on "Search inside the chapters" in the settings. After some minutes, "Chapters ready to search" shows all the chapters.
- [ ] Search for a rare word from the middle of a chapter. The story appears.

## Story and chapter forms

- [ ] In the story form, hide a chapter, make it visible again and delete it. The buttons show the right texts, and the messages appear above the form.
- [ ] In the chapter form, delete a chapter. A window asks for confirmation, and the story form opens with a message.
- [ ] Edit your own comment within 30 minutes. The field shows the text of the comment, and the new text stays after a reload.

## Plugin directory

- [ ] Install the [Plugin Check](https://wordpress.org/plugins/plugin-check/) plugin on a test site and run it on Fictopolis. It shows no errors.
- [ ] Confirm that the sample pictures in `assets/img` can be shared under the GPL.
- [ ] Put your WordPress.org user name in the `Contributors` line of `readme.txt`.
