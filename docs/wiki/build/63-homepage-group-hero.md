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

## Opening sequence

The hero arrives as one sequence. [Request](../../raw/2026-12-11-homepage-hero-first-screen.md)

1. The photo shows at once as a blurred 24px placeholder, inlined in the page (`$edition['photoPlaceholder']`).
2. When the full image has loaded, it pulls into focus: from blurred, slightly enlarged and transparent to sharp in 1.3s.
3. The title fades in word by word with a small rise, from 200ms, 150ms apart. The owner chose the third of three title prototypes, without the stamp effect (branch `prototype/hero-title-motion`).
4. The intro comes last, from 950ms, with a short rise and a light blur.

- The photo is now served up to 2400px wide (440, 880, 1200, 1600, 2400), cut from the 4032px original in `docs/raw/assets/photography/edition-2026-group.jpg`.
- The title and intro do not wait for the photo; on a slow line the photo focuses after them.
- Reduced motion: title and intro show at once, the photo fades in over 300ms.
- Without scripts the full image shows as it loads; no blur.

## Room around the intro

The owner found the intro cramped. [Request](../../raw/2026-12-11-homepage-hero-first-screen.md)

- Landscape screens: the intro steps in under "a Mark", at most 27 characters wide, with more room below the title and below the intro. The text column is 35% of the width (was 33%); the title keeps its size.
- The owner chose B, "intro stepped in under 'a Mark'", from three prototypes (branch `prototype/hero-intro-room`). The others were a deeper bite with a narrower intro, and the intro as a caption under the photo.
- Portrait screens and phones: more room above and below the intro.
