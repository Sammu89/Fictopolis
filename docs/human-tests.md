# Human tests

Tests to do by hand on a real site. **Pending: not done yet.** Do them before installing this version on a site that people use, and back up the database first.

## Login and email

- [ ] Log in with a wrong password. An error message appears, not a blank page.
- [ ] Request a password reset with a real address. The email arrives.

## Database update

- [ ] On a copy of the site, open the admin area after installing. The site works, and followers get no notice about old stories.

## Notifications

- [ ] Follow an author with a second account and publish a chapter. One notice appears and one email arrives.

## Series

- [ ] On a copy of the site, open any page after installing. Existing stories still open, and the settings show "Enable Series".
- [ ] In the dashboard, create a series, add two stories and change their order. The series page shows them in the right order.
- [ ] Open the second story. "Part 2 of the series" appears near the title, with a link to the previous story.
- [ ] Invite a story by a second account. It enters the series only after that account accepts.
- [ ] Follow the series with a third account, then add a story. One notice appears and one email arrives.
- [ ] Follow the series without logging in, with an email address. The email arrives when a story enters.
- [ ] Look at the series page and the edit page on a phone, with the theme of the site.

## Collections

- [ ] As a reader, open a story and use "Add to a collection". The link "In 1 collection" appears on the story.
- [ ] Make the collection private. Another account and a visitor cannot open it.
- [ ] As the author of the story, take it out of the collection. The reader cannot add it again.
- [ ] As the author, choose in the profile not to allow collections. The stories leave the collections of other people.
- [ ] Report a collection. The report appears in Moderation and opens the edit page of the collection.
- [ ] Look at the collection page and the edit page on a phone, with the theme of the site.

## Chapter order

- [ ] Edit a story, move a chapter with the arrows and choose "Save Order". The story page and the previous and next links follow the new order.
- [ ] Do the same on a phone, with the theme of the site.

## Reading mode

- [ ] Open a chapter and choose "Reading mode". Only the title, the text and the chapter navigation remain.
- [ ] Go to the next chapter. The mode stays on. Exit with the × button. The page returns to the same place in the text.
- [ ] Repeat on a phone, with the theme of the site.
- [ ] Turn off "Enable Reading Mode" in the settings. The button disappears.
