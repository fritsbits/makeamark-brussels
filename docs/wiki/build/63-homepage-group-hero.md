---
title: Homepage group-photo hero
tags: [homepage, hero, photography, navigation]
sources:
  - "../../raw/2026-12-06-homepage-group-hero.md"
  - "../../raw/2026-12-11-homepage-hero-first-screen.md"
  - "../../../resources/views/home.blade.php"
  - "../../../resources/views/sections/nav.blade.php"
  - "../../../resources/js/site-navigation.js"
  - "../../../resources/css/app.css"
  - "../../../resources/content/editions/2027.json"
phase: Build
updated: 2026-12-11
status: implemented and checked in the browser from 320 to 2560px wide
---

# Homepage group-photo hero

## Decision

The homepage opens with the edition's group photo in colour and the site name as the title.
The owner chose variant B1, with the intro and the navigation of variant B2. [Request and choice](../../raw/2026-12-06-homepage-group-hero.md)

## What the page does

- The photo (`$edition['photo']`, now `edition-2026-group.jpg`) always shows whole, at its 4:3 ratio, with the block radius. It fills the card width when height allows and gets smaller, centred, when it does not.
- "Make a Mark Brussels" (`$site['name']`) is the h1, in Headline Red, on the card's content edges. Its size follows the content width (`100cqi / 7.4`), so it always fills one line; it straddles the bottom of the photo. At 760px and below it wraps to two lines.
- The intro (`$site['hero']['intro']`) is centred below the title, at most 46ch wide.
- The photo has no monochrome treatment and no colour reveal. It left the day gallery in `2027.json`, so it shows once.
- The navigation is fixed and out of sight until the hero has scrolled past (an `IntersectionObserver` in `site-navigation.js` sets `is-revealed`). It also shows while a link in it has focus or the mobile menu is open. Without scripts it is the plain sticky bar.
- The big homepage wordmark that shrank on scroll is gone; the hero title takes its place.

## No longer on the homepage

- The headline "Design and creativity are for everyone" (`hero.headline`) and the two archive photos (`hero.photos`). Both stay in `site.json` for the preserved messaging comparison and `sections/hero.blade.php`.

## First screen

The owner asked that every screen size shows the photo, title, intro and the flower peeking out, without cropping the photo. [Requests](../../raw/2026-12-11-homepage-hero-first-screen.md)
The second screenshot did not arrive, so "the flower peeking out" is read as the flower's top at the bottom of the first screen.

- The hero is a flex column capped at the screen height minus the flower peek. Title and intro keep their size; the photo takes the height that is left.
- Checked at 16 sizes from 320×568 to 2560×1300: the flower shows at least 52px.
- Cost: on wide screens the photo is narrower than the white card. On very short screens it is small (168×126 at 320×568, 160×120 at 844×390).

## Title animation

The title fades in once, word by word, with a small rise.
The owner chose the third of three prototypes and asked for it without the stamp effect.
Reduced motion shows the title at once. The prototypes are on the branch `prototype/hero-title-motion`.
