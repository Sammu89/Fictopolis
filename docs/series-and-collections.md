# Series and collections

Status: **series and collections are built**.

A series is made by people who write. A collection is made by people who read.

| | Fandom | Series | Collection |
|---|---|---|---|
| What it is | The universe a story belongs to | Different stories that form a sequence | Any group of stories |
| Who creates it | Administrators | Authors | Any logged-in user |
| Order | None | Required: part 1, 2, 3 | Optional |
| Story by another author | Does not apply | Enters only if that author accepts | Enters at once; that author can remove it |
| On the story page | Fandom label | "Part 2 of the series X", prominent | "In 3 collections", a small link |
| Visibility | Public | Public | Public or private |

## Series

1. Any author can create a series. The creator chooses its stories and their order.
2. The stories can be by one author or several, and from different fandoms.
3. Another author's story enters only after that author accepts, as with co-authors.
4. A story can be in several series.
5. Each series has its own page with title, description, cover and ordered stories.
6. The story page links to the previous and next story of the series.
7. Readers can follow a series and are notified when a story enters it.
8. Moderators can manage any series.
9. Only the creator and moderators manage a series. Other authors accept or refuse an invitation, and can withdraw their own story later.
10. When the creator's account is deleted, the series stays without an owner. Moderators can still manage it.
11. Followers are notified when readers can see the story, and only once for each story in a series.
12. A series without visible stories has no public page.

Code: `includes/class-fictop-series.php`, `templates/template-series-view.php` and `templates/template-series-form.php`. Stories and their order are in the table `fictop_series_stories`.

## Collections

1. Any logged-in user can create a collection and add any story they can read. No acceptance is needed, because a collection is only a recommendation with links.
2. The owner chooses whether the collection has an order, and whether it is public or private.
3. An author can remove their story from a collection. The owner cannot add it again.
4. An author can choose in their profile not to allow their stories in collections.
5. Users can report a collection's title and description with the existing report system.
6. Moderators can manage any collection. The report of a collection leads to its edit page, because only the title and the description belong to the collection.
7. Readers cannot follow a collection. It is a recommendation, so a notice for each added story would be too much.
8. When the owner's account is deleted, their collections are deleted too. A collection is a personal list and may be private, so nobody else gets it.
9. A private collection is visible only to its owner and to moderators. It does not count in "In 3 collections".
10. When an author does not allow collections, their stories also leave the collections they are already in. They come back if the author changes the choice. The author can still use their own stories in their own collections.
11. The collections of a suspended user are hidden, like their stories.
12. A collection without visible stories has no public page.
13. The owner does not see the title of a story that is hidden at the moment.

Code: `includes/class-fictop-collections.php`, `templates/template-collection-view.php` and `templates/template-collection-form.php`. Stories and their order are in the table `fictop_collection_stories`. What series and collections share is in `includes/class-fictop-story-list.php`.

## Both

- On both edit pages, a search by title or author finds the stories to add, 8 at a time. It only finds stories that readers can see. The link of a story also works.
- The search leaves out the stories that an author took out of the collection, refused for the series, or does not allow in collections.
- Hidden and blocked stories do not show in series or collections.
- Administrators can turn series and collections on or off separately.
- Administrators set the maximum number of series per author and of stories per series. Both start at 50, and 0 means no limit.
- Administrators set the maximum number of collections per user (starts at 20) and of stories per collection (starts at 100). 0 means no limit.

## Avoiding confusion

- Show "Part 2" before the series name, away from the fandom, because many fandoms are television series.
- Help text when creating a series: "Different stories that are read in order. For the universe, use the fandom."
- Fandom is a search filter. Series and collections are links on the story.

## Not included for now

- Several people managing one collection
- Challenges with deadlines
