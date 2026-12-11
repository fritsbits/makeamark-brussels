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
- "Make a Mark Brussels" (`$site['name']`) is the h1, in Headline Red, tilted -4°, and bites into the photo (see "Poster left").
- The intro (`$site['hero']['intro']`) sits below the title, left aligned.
- The photo has no monochrome treatment and no colour reveal. It left the day gallery in `2027.json`, so it shows once.
- The navigation is fixed and out of sight until the hero has scrolled past (an `IntersectionObserver` in `site-navigation.js` sets `is-revealed`). It also shows while a link in it has focus or the mobile menu is open. Without scripts it is the plain sticky bar.
- The big homepage wordmark that shrank on scroll is gone; the hero title takes its place.

## No longer on the homepage

- The headline "Design and creativity are for everyone" (`hero.headline`) and the two archive photos (`hero.photos`). Both stay in `site.json` for the preserved messaging comparison and `sections/hero.blade.php`.

## First screen

The owner asked that every screen size shows the photo, title, intro and the flower peeking out, without cropping the photo. [Requests](../../raw/2026-12-11-homepage-hero-first-screen.md)
The second screenshot did not arrive, so "the flower peeking out" is read as the flower's top at the bottom of the first screen.

- Title and intro keep their size; the photo takes the room that is left.
- Checked at 16 sizes from 320×568 to 2560×1300: no cropping, no overlap of intro and flower, no clipped letters.
- Cost: on very short screens the photo is small (168×126 at 320×568).

## Poster left

The owner found the first composition too neat and chose the first of three alternatives. [Requests](../../raw/2026-12-11-homepage-hero-first-screen.md)
The three are on the branch `prototype/hero-composition`.

- The photo is turned 1.5° and has a soft shadow.
- Landscape screens: photo on the right; title and intro in a left column (33% of the width, at most 660px), centred vertically. From 2000px wide they sit low instead.
- Portrait screens: photo on top, the title biting into it, the intro below; the group is centred in the first screen.
- The title breaks as "Make / a Mark / Brussels". Phones (600px and below) use two lines: "Make a Mark / Brussels".

## Title animation

The title fades in once, word by word, with a small rise.
The owner chose the third of three prototypes and asked for it without the stamp effect.
Reduced motion shows the title at once. The prototypes are on the branch `prototype/hero-title-motion`.
