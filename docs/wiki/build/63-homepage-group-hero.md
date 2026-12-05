---
title: Homepage group-photo hero
tags: [homepage, hero, photography, navigation]
sources:
  - "../../raw/2026-12-06-homepage-group-hero.md"
  - "../../../resources/views/home.blade.php"
  - "../../../resources/views/sections/nav.blade.php"
  - "../../../resources/js/site-navigation.js"
  - "../../../resources/css/app.css"
  - "../../../resources/content/editions/2027.json"
phase: Build
updated: 2026-12-06
status: implemented and checked in the browser at 1440 and 390px widths
---

# Homepage group-photo hero

## Decision

The homepage opens with the edition's group photo in colour and the site name as the title.
The owner chose variant B1, with the intro and the navigation of variant B2. [Request and choice](../../raw/2026-12-06-homepage-group-hero.md)

## What the page does

- The photo (`$edition['photo']`, now `edition-2026-group.jpg`) sits on the same outer edges as the white edition card below it, with the block radius and a 3:2 crop (4:3.4 at 760px and below).
- "Make a Mark Brussels" (`$site['name']`) is the h1, in Headline Red, on the card's content edges. Its size follows the content width (`100cqi / 7.4`), so it always fills one line; it straddles the bottom of the photo. At 760px and below it wraps to two lines.
- The intro (`$site['hero']['intro']`) is centred below the title, at most 46ch wide.
- The photo has no monochrome treatment and no colour reveal. It left the day gallery in `2027.json`, so it shows once.
- The navigation is fixed and out of sight until the hero has scrolled past (an `IntersectionObserver` in `site-navigation.js` sets `is-revealed`). It also shows while a link in it has focus or the mobile menu is open. Without scripts it is the plain sticky bar.
- The big homepage wordmark that shrank on scroll is gone; the hero title takes its place.

## No longer on the homepage

- The headline "Design and creativity are for everyone" (`hero.headline`) and the two archive photos (`hero.photos`). Both stay in `site.json` for the preserved messaging comparison and `sections/hero.blade.php`.

## Interpretation

On a 1440×900 screen the title sits below the fold at first; the photo fills the first screen.
This matches the chosen prototype. Unknown: whether the owner wants the photo shorter so the title shows at once.
